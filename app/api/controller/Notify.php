<?php

namespace app\api\controller;

use app\admin\model\ApiInterface as ApiInterfaceModel;
use app\admin\model\ApiIpWhitelist as ApiIpWhitelistModel;
use app\admin\model\ApiLog as ApiLogModel;
use app\admin\model\ApiOrder as ApiOrderModel;
use app\admin\model\ApiUserQuota as ApiQuotaModel;
use app\admin\model\User as UserModel;
use app\common\service\AlipayPayService;
use app\common\service\LogQueue;
use app\common\service\OrderGrantService;
use app\common\service\WechatPayService;
use think\App;
use think\facade\Cache;
use think\facade\Db;
use think\Request;

class Notify
{
    protected App $app;
    protected Request $request;

    public function __construct(App $app)
    {
        $this->app     = $app;
        $this->request = $app->request;
    }

    /**
     * 开放 API 网关入口：/api/{code}
     */
    public function index(string $code = '')
    {
        $start = microtime(true);
        $code  = trim($code);
        if ($code === '') return json(['code' => 404, 'msg' => '缺少接口标识']);

        $interface = ApiInterfaceModel::where('name', $code)->where('status', 1)->find();
        if (!$interface) return json(['code' => 404, 'msg' => '接口不存在或已下架']);

        $method = strtoupper($this->request->method());
        $allow  = array_map('trim', explode(',', (string)$interface->request_method));
        if (!empty($allow) && !in_array($method, $allow, true)) {
            return json(['code' => 405, 'msg' => '该接口不支持 ' . $method . ' 请求']);
        }

        $apiKey = $this->extractApiKey();
        $user   = null;
        if ((int)$interface->auth_required === 1) {
            if ($apiKey === '') return json(['code' => 202, 'msg' => '缺少 API 密钥']);
            $user = UserModel::where('api_key', $apiKey)->where('status', 1)->find();
            if (!$user) return json(['code' => 202, 'msg' => 'API 密钥无效或账号已禁用']);
            if ((int)$interface->need_certify === 1
                && \app\common\service\AlipayCertifyService::enabled()
                && (int)$user->certify_status !== 2) {
                return json(['code' => 401, 'msg' => '该接口需要完成实名认证']);
            }
            if (!$this->ipAllowed($user)) {
                return json(['code' => 403, 'msg' => '当前 IP 不在白名单内']);
            }
        }

        // 每 IP 维度 QPS 限制
        $qps = (int)$interface->qps;
        if ($qps > 0) {
            $key   = 'api:qps:' . $interface->name . ':' . $this->request->ip();
            $count = (int)Cache::get($key, 0);
            if ($count >= $qps) return json(['code' => 429, 'msg' => '请求过于频繁，请稍后再试']);
            Cache::set($key, $count + 1, 1);
        }

        // 计费
        $chargeResult = $this->charge($interface, $user);
        if ($chargeResult !== true) return $chargeResult;

        // 执行
        try {
            $result = $this->execute($interface);
        } catch (\Throwable $e) {
            $result = ['status' => 500, 'body' => json_encode(['code' => 500, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE), 'json' => false];
        }

        $cost = (int)round((microtime(true) - $start) * 1000);
        $body = $result['body'];
        $this->writeLog($interface, $user, $apiKey, $result['status'], $body, $cost);

        try {
            ApiInterfaceModel::where('id', $interface->id)->inc('call_count')->update();
        } catch (\Throwable) {
        }

        if ($result['json']) {
            return response($body)->contentType('application/json');
        }
        return response($body);
    }

    /**
     * 支付宝异步通知
     */
    public function alipay(): string
    {
        $post = $this->request->post();
        if (empty($post['out_trade_no'])) return 'fail';
        if (!AlipayPayService::verifyNotify($post)) return 'fail';
        if (!in_array((string)($post['trade_status'] ?? ''), ['TRADE_SUCCESS', 'TRADE_FINISHED'], true)) return 'success';

        $order = ApiOrderModel::where('order_no', (string)$post['out_trade_no'])->find();
        if (!$order) return 'fail';

        [$ok, $err] = OrderGrantService::grant(
            (string)$order->order_no,
            'alipay',
            (string)($post['trade_no'] ?? ''),
            (float)($post['total_amount'] ?? 0)
        );
        return $ok ? 'success' : 'fail';
    }

    /**
     * 微信支付异步通知（APIv3）
     */
    public function wechat()
    {
        $body = (string)$this->request->getInput();
        $headers = [];
        foreach ($this->request->header() as $key => $value) {
            $headers[$key] = $value;
        }
        try {
            if (!WechatPayService::verifyNotifySignature($headers, (string)$body)) {
                return json(['code' => 'FAIL', 'message' => '签名验证失败'], 401);
            }
            $payload = WechatPayService::decryptNotify((string)$body);
        } catch (\Throwable $e) {
            return json(['code' => 'FAIL', 'message' => $e->getMessage()], 400);
        }
        if (($payload['trade_state'] ?? '') !== 'SUCCESS') {
            return json(['code' => 'SUCCESS', 'message' => '成功']);
        }
        $orderNo = (string)($payload['out_trade_no'] ?? '');
        $order   = ApiOrderModel::where('order_no', $orderNo)->find();
        if (!$order) return json(['code' => 'FAIL', 'message' => '订单不存在'], 400);

        $paid = ((int)($payload['amount']['total'] ?? 0)) / 100;
        [$ok, $err] = OrderGrantService::grant($orderNo, 'wechat', (string)($payload['transaction_id'] ?? ''), $paid);
        return $ok
            ? json(['code' => 'SUCCESS', 'message' => '成功'])
            : json(['code' => 'FAIL', 'message' => $err], 400);
    }

    private function extractApiKey(): string
    {
        $key = (string)($this->request->header('authorization', '') ?: $this->request->header('x-api-key', ''));
        if ($key !== '' && stripos($key, 'Bearer ') === 0) $key = substr($key, 7);
        if ($key === '') $key = (string)$this->request->param('api_key', '');
        return trim($key);
    }

    private function ipAllowed(UserModel $user): bool
    {
        $rules = ApiIpWhitelistModel::where('user_id', $user->id)->column('ip');
        if (empty($rules)) return true;
        $ip = $this->request->ip();
        foreach ($rules as $rule) {
            if (fnmatch((string)$rule, $ip)) return true;
        }
        return false;
    }

    /**
     * @return true|object
     */
    private function charge(ApiInterfaceModel $interface, ?UserModel $user)
    {
        if ((int)$interface->charge_type === 0) return true;
        if (!$user) return json(['code' => 202, 'msg' => '该接口需要 API 密钥']);

        $price = (float)$interface->price;
        $now   = time();

        // 1) 优先扣次数包（接口专属，其次全站通用）
        $quota = ApiQuotaModel::where('user_id', $user->id)
            ->whereIn('interface_id', [(int)$interface->id, 0])
            ->where(function ($q) use ($now) {
                $q->where('expire_at', 0)->whereOr('expire_at', '>', $now);
            })
            ->whereColumn('used', '<', 'total')
            ->order('interface_id desc')
            ->find();
        if ($quota) {
            $affected = Db::name('api_quota')
                ->where('id', $quota->id)
                ->whereColumn('used', '<', 'total')
                ->inc('used')
                ->update(['update_time' => $now]);
            if ($affected > 0) {
                // 次数包消耗也记一笔明细，便于用户核对
                try {
                    (new \app\admin\model\ApiBalanceLog())->save([
                        'user_id'         => $user->id,
                        'type'            => 5,
                        'amount'          => 0,
                        'quota'           => -1,
                        'balance_after'   => (float)$user->balance,
                        'remark'          => '调用扣次数：' . $interface->title,
                        'relate_order_no' => '',
                    ]);
                } catch (\Throwable $e) {
                }
                return true;
            }
        }

        if ((int)$interface->allow_once === 0) {
            return json(['code' => 203, 'msg' => '次数包不足，请先购买次数包']);
        }
        if ($price <= 0) return true;

        try {
            Db::transaction(function () use ($user, $price, $interface) {
                $locked = UserModel::lock(true)->find($user->id);
                if (!$locked) throw new \RuntimeException('用户不存在');
                if ((float)$locked->balance < $price) throw new \RuntimeException('余额不足，请先充值');
                $after = round((float)$locked->balance - $price, 4);
                $locked->save(['balance' => $after]);
                (new \app\admin\model\ApiBalanceLog())->save([
                    'user_id'         => $locked->id,
                    'type'            => 2,
                    'amount'          => -$price,
                    'quota'           => 0,
                    'balance_after'   => $after,
                    'remark'          => '调用接口扣费：' . $interface->title,
                    'relate_order_no' => '',
                ]);
            });
        } catch (\Throwable $e) {
            return json(['code' => 203, 'msg' => $e->getMessage()]);
        }
        return true;
    }

    /**
     * @return array{status:int, body:string, json:bool}
     */
    private function execute(ApiInterfaceModel $interface): array
    {
        $handler = (string)$interface->handler;
        if ($handler !== '' && class_exists($handler)) {
            /** @var \app\api\handler\BaseHandler $instance */
            $instance = new $handler();
            $result   = $instance->handle($this->request, $interface->toArray());
            return ['status' => (int)($result['code'] ?? 200), 'body' => json_encode($result, JSON_UNESCAPED_UNICODE), 'json' => true];
        }

        $target = (string)$interface->target_url;
        if ($target === '') throw new \RuntimeException('接口未配置实现或上游地址');

        $method = strtoupper($this->request->method());
        $params = $this->request->param();
        unset($params['code'], $params['api_key'], $params['s']);
        $url = $target;
        // 支持 {参数名} 占位符，如 https://host/api?key=xx&url={url}（值会自动 urlencode）
        if (preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $url, $matches)) {
            foreach (array_unique($matches[1]) as $key) {
                if (array_key_exists($key, $params)) {
                    $url = str_replace('{' . $key . '}', rawurlencode((string)$params[$key]), $url);
                    unset($params[$key]);
                }
            }
        }
        if ($method === 'GET' && !empty($params)) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
        }

        $headers = ['Accept: application/json'];
        $targetHeaders = json_decode((string)$interface->target_headers, true);
        if (is_array($targetHeaders)) {
            foreach ($targetHeaders as $h) {
                if (!empty($h['name'])) $headers[] = $h['name'] . ': ' . ($h['value'] ?? '');
            }
        }

        $ch = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => max(1, (int)$interface->timeout),
            CURLOPT_FOLLOWLOCATION => true,
        ];
        if ($method !== 'GET') {
            $options[CURLOPT_CUSTOMREQUEST] = $method;
            $raw = $this->request->getInput();
            if ($raw !== '' && $raw !== null) {
                $options[CURLOPT_POSTFIELDS] = $raw;
                if (!str_contains(strtolower((string)$this->request->header('content-type')), 'json')) {
                    $headers[] = 'Content-Type: application/json';
                }
            } else {
                $options[CURLOPT_POSTFIELDS] = http_build_query($params);
            }
            $options[CURLOPT_HTTPHEADER] = $headers;
        }
        curl_setopt_array($ch, $options);
        $body     = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);
        if ($body === false) throw new \RuntimeException('上游请求失败：' . $error);

        $json    = json_decode((string)$body, true);
        $success = true;
        if (is_array($json)) {
            $field = (string)($interface->success_field ?: 'code');
            $codes = array_filter(array_map('trim', explode(',', (string)($interface->success_code ?: '200,1000'))));
            $value = $json[$field] ?? null;
            if ($value !== null) $success = in_array((string)$value, $codes, true);
        } else {
            $success = $httpCode >= 200 && $httpCode < 300;
        }
        return [
            'status' => $success ? 1 : 0,
            'body'   => (string)$body,
            'json'   => is_array($json),
        ];
    }

    private function writeLog(ApiInterfaceModel $interface, ?UserModel $user, string $apiKey, int $status, string $body, int $cost): void
    {
        $log = [
            'app_id'         => 0,
            'app_key'        => mb_substr($apiKey, 0, 64),
            'user_id'        => $user?->id ?? 0,
            'interface_id'   => $interface->id,
            'interface_name' => $interface->name,
            'request_params' => json_encode($this->request->param(), JSON_UNESCAPED_UNICODE),
            'response_code'  => $status,
            'response_msg'   => $status === 1 ? 'success' : 'fail',
            'response_body'  => mb_strcut($body, 0, 60000, 'UTF-8'),
            'response_time'  => $cost,
            'ip'             => $this->request->ip(),
            'user_agent'     => mb_substr((string)$this->request->header('user-agent', ''), 0, 500),
            'create_time'    => time(),
        ];
        try {
            LogQueue::push($log);
        } catch (\Throwable) {
            try {
                ApiLogModel::create($log);
            } catch (\Throwable) {
            }
        }
    }
}
