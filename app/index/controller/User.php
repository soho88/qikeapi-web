<?php

namespace app\index\controller;

use app\admin\model\ApiBalanceLog as ApiBalanceLogModel;
use app\admin\model\ApiCard as ApiCardModel;
use app\admin\model\ApiCategory as ApiCategoryModel;
use app\admin\model\ApiFav as ApiFavModel;
use app\admin\model\ApiInterface as ApiInterfaceModel;
use app\admin\model\ApiIpWhitelist as ApiIpWhitelistModel;
use app\admin\model\ApiLog as ApiLogModel;
use app\admin\model\ApiNotice as ApiNoticeModel;
use app\admin\model\ApiOrder as ApiOrderModel;
use app\admin\model\ApiPackage as ApiPackageModel;
use app\admin\model\ApiTicket as ApiTicketModel;
use app\admin\model\ApiTicketReply as ApiTicketReplyModel;
use app\admin\model\ApiUserQuota as ApiUserQuotaModel;
use app\admin\model\User as UserModel;
use app\common\service\OrderGrantService;
use think\App;
use think\facade\Db;
use think\facade\Session;

class User
{
    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function index()
    {
        $user = $this->currentUser();
        if (!$user) return redirect('/login');
        return view('user/index', [
            'siteName'       => siteName(),
            'user'           => $user,
            'unreadCount'    => 0,
            'certifyEnabled' => \app\common\service\AlipayCertifyService::enabled() ? 1 : 0,
        ]);
    }

    public function panel()
    {
        $user = $this->currentUser();
        if (!$user) return response('请先登录', 401);
        $p     = (string)$this->app->request->get('p', 'view');
        $allow = ['view', 'shop', 'myapi', 'debug', 'money', 'packages', 'detail', 'balance_log', 'api_log', 'history', 'orders', 'invite', 'account', 'certify', 'msg', 'fav', 'ticket', 'ipwl'];
        if (!in_array($p, $allow, true)) $p = 'view';
        // 后台关闭实名认证时，直接访问实名面板回落到工作台
        $certifyOn = \app\common\service\AlipayCertifyService::enabled();
        if ($p === 'certify' && !$certifyOn) $p = 'view';

        $todayStart     = strtotime('today');
        $quotaRows      = ApiUserQuotaModel::where('user_id', $user['id'])->select();
        $quotaLeftTotal = 0;
        foreach ($quotaRows as $quota) $quotaLeftTotal += (int)$quota->left;
        $todayCall = ApiLogModel::where('user_id', $user['id'])->where('create_time', '>=', $todayStart)->count();
        $totalCall = ApiLogModel::where('user_id', $user['id'])->count();

        $vars = [
            'siteName'        => siteName(),
            'user'            => $user,
            'p'               => $p,
            'certifyEnabled'  => $certifyOn ? 1 : 0,
            'apiKeyMask'      => $this->maskKey((string)($user['api_key'] ?? '')),
            'avatarUrl'       => (string)($user['avatar'] ?? ''),
            'levelText'       => '普通用户',
            'nowDate'         => date('Y-m-d'),
            'registerTime'    => $this->fmtDate($user['create_time'] ?? null),
            'interfaceTotal'  => ApiInterfaceModel::where('status', 1)->count(),
            'quotaRows'       => $quotaRows,
            'quotaLeftTotal'  => $quotaLeftTotal,
            'todayCall'       => $todayCall,
            'totalCall'       => $totalCall,
            'weekData'        => [],
            'topIfaces'       => [],
            'notices'         => [],
            'cates'           => [],
            'interfaces'      => [],
            'kw'              => '',
            'interfacesPage'  => '',
            'packageIfaces'   => [],
            'curPkgIface'     => 0,
            'packages'        => [],
            'payAlipayOn'     => \app\common\service\AlipayPayService::enabled(),
            'payWechatOn'     => \app\common\service\WechatPayService::enabled(),
            'logs'            => [],
            'balanceLogs'     => [],
            'historyRows'     => [],
            'favList'         => [],
            'favIds'          => [],
            'ipwlRows'        => [],
            'curIp'           => $this->app->request->ip(),
            'orderRows'       => [],
            'orderKw'         => '',
            'orderPage'       => '',
            'orderSt'         => -1,
            'orderStMap'      => [1 => '待支付', 2 => '已支付', 3 => '已关闭'],
            'ticketRows'      => [],
            'ticketKw'        => '',
            'ticketSt'        => 0,
            'ticketStMap'     => [1 => '待处理', 2 => '处理中', 3 => '已回复', 4 => '已关闭'],
            'noticeAlerts'    => [],
            'noticeList'      => [],
            'testInterfaces'  => [],
            'testParamsJson'  => '{}',
            'realNameMask'    => '',
            'idCardMask'      => '',
            'oauthRows'       => [],
            'stat'            => [
                'today'   => $todayCall,
                'total'   => $totalCall,
                'balance' => $user['balance'],
            ],
            'quotas'          => $quotaRows,
        ];

        switch ($p) {
            case 'view':
                $weekData = [];
                $counts   = [];
                for ($i = 6; $i >= 0; $i--) {
                    $day      = date('Y-m-d', strtotime("-{$i} day"));
                    $count    = ApiLogModel::where('user_id', $user['id'])
                        ->whereBetween('create_time', [strtotime($day), strtotime($day) + 86399])
                        ->count();
                    $weekData[] = ['date' => $day, 'count' => $count, 'height' => 0];
                    $counts[]   = $count;
                }
                $max = max(1, ...$counts);
                foreach ($weekData as &$week) {
                    $week['height'] = max(4, (int)round($week['count'] / $max * 100));
                }
                unset($week);

                $topIfaces = [];
                $topList   = ApiInterfaceModel::order('call_count desc')->limit(5)->select();
                $maxTop    = max(1, (int)($topList[0]->call_count ?? 0));
                foreach ($topList as $top) {
                    $cnt = (int)$top->call_count;
                    $topIfaces[] = [
                        'title' => $top->title,
                        'cnt'   => $cnt,
                        'pct'   => (int)round($cnt / $maxTop * 100),
                    ];
                }
                $noticeList = ApiNoticeModel::where('status', 1)->order('sort asc,id desc')->limit(5)->select();
                $vars['notices']   = array_map(static fn($n) => (string)($n['title'] ?? ''), $noticeList->toArray());
                $vars['weekData']  = $weekData;
                $vars['topIfaces'] = $topIfaces;
                break;

            case 'shop':
                $kw    = trim((string)$this->app->request->get('kw', ''));
                $query = ApiInterfaceModel::where('status', 1);
                if ($kw !== '') $query->where('title|name|description', 'like', '%' . $kw . '%');
                $vars['interfaces']     = $query->order('sort asc,id asc')->select();
                $vars['cates']          = ApiCategoryModel::where('status', 1)->order('sort asc,id asc')->select();
                $vars['kw']             = $kw;
                $vars['interfaceTotal'] = ApiInterfaceModel::where('status', 1)->count();
                $vars['favIds']         = ApiFavModel::where('user_id', $user['id'])->column('interface_id');
                break;

            case 'debug':
                $ifaces                 = ApiInterfaceModel::where('status', 1)->order('sort asc,id asc')->select();
                $vars['testInterfaces'] = $ifaces;
                $vars['interfaces']     = $ifaces;
                $vars['favIds']         = ApiFavModel::where('user_id', $user['id'])->column('interface_id');
                // 组装每个接口的调试参数：参数定义 + 上游URL里的 {占位符}
                $paramsMap = [];
                foreach ($ifaces as $iface) {
                    $rows  = json_decode((string)$iface->params, true);
                    $rows  = is_array($rows) ? $rows : [];
                    $clean = [];
                    foreach ($rows as $r) {
                        $n = trim((string)($r['name'] ?? ''));
                        if ($n === '') continue;
                        $clean[] = [
                            'name'     => $n,
                            'type'     => (string)($r['type'] ?? 'string'),
                            'required' => (int)($r['required'] ?? 0),
                            'desc'     => (string)($r['desc'] ?? ''),
                        ];
                    }
                    if (preg_match_all('/\{([a-zA-Z0-9_]+)\}/', (string)$iface->target_url, $m)) {
                        $exists = array_column($clean, 'name');
                        foreach (array_unique($m[1]) as $ph) {
                            if (in_array($ph, $exists, true)) continue;
                            $clean[] = ['name' => $ph, 'type' => 'string', 'required' => 1, 'desc' => '上游占位参数'];
                        }
                    }
                    $paramsMap[(int)$iface->id] = $clean;
                }
                $vars['testParamsJson'] = json_encode($paramsMap, JSON_UNESCAPED_UNICODE);
                break;

            case 'myapi':
                $vars['quotaRows'] = $quotaRows;
                break;

            case 'packages':
                $kw       = trim((string)$this->app->request->get('kw', ''));
                $ifaces   = ApiInterfaceModel::where('status', 1)->order('sort asc,id asc')->select()->toArray();
                $grouped  = [];
                foreach ($ifaces as $iface) {
                    $pkgs = ApiPackageModel::where('interface_id', (int)$iface['id'])
                        ->where('status', 1)->order('sort asc,id asc')->select()->toArray();
                    if (empty($pkgs)) continue;
                    if ($kw !== '' && mb_stripos((string)$iface['title'], $kw) === false) continue;
                    $iface['packages'] = $pkgs;
                    $grouped[]         = $iface;
                }
                $vars['packageIfaces'] = $grouped;
                $vars['curPkgIface']   = (int)$this->app->request->get('iface', 0);
                $vars['kw']            = $kw;
                $vars['packages']      = ApiPackageModel::where('status', 1)->select();
                break;

            case 'detail':
            case 'balance_log':
                $logs = ApiBalanceLogModel::where('user_id', $user['id'])->order('id desc')->limit(50)->select();
                $vars['logs']            = $logs;
                $vars['balanceLogs']     = $logs;
                $vars['balanceLogsPage'] = '';
                break;

            case 'api_log':
            case 'history':
                $raw     = ApiLogModel::withoutField('request_params,response_body,user_agent')
                    ->where('user_id', $user['id'])->order('id desc')->limit(300)->select()->toArray();
                $okCodes = [1, 200, 1000];
                // API日志明细：逐条标记成功/失败
                $logs = [];
                foreach ($raw as $r) {
                    $r['success'] = in_array((int)($r['response_code'] ?? 0), $okCodes, true);
                    $logs[]       = $r;
                }
                // 请求历史：按接口汇总调用次数与成功率
                $agg = [];
                foreach ($raw as $r) {
                    $key = (string)($r['interface_name'] ?? '-');
                    if (!isset($agg[$key])) {
                        $agg[$key] = [
                            'iface_title' => (string)($r['interface_title'] ?? $key),
                            'iface_name'  => $key,
                            'call_count'  => 0,
                            'ok_count'    => 0,
                            'last_text'   => '',
                        ];
                    }
                    $agg[$key]['call_count']++;
                    if (in_array((int)($r['response_code'] ?? 0), $okCodes, true)) $agg[$key]['ok_count']++;
                    if ($agg[$key]['last_text'] === '') $agg[$key]['last_text'] = (string)($r['last_text'] ?? '');
                }
                $history = [];
                foreach ($agg as $a) {
                    $a['ok_rate'] = $a['call_count'] > 0 ? (int)round($a['ok_count'] * 100 / $a['call_count']) : 0;
                    $history[]    = $a;
                }
                $vars['logs']        = $logs;
                $vars['historyRows'] = $history;
                $vars['logIp']       = trim((string)$this->app->request->get('ip', ''));
                $vars['logKw']       = trim((string)$this->app->request->get('kw', ''));
                $vars['logName']     = trim((string)$this->app->request->get('name', ''));
                $vars['logsPage']    = '';
                break;

            case 'orders':
                $orderKw = trim((string)$this->app->request->get('kw', ''));
                $orderSt = (int)$this->app->request->get('st', -1);
                $query   = ApiOrderModel::where('user_id', $user['id']);
                if ($orderKw !== '') $query->where('order_no|title', 'like', '%' . $orderKw . '%');
                if ($orderSt === 0) {
                    $query->where('pay_status', 0);
                } elseif ($orderSt === 1) {
                    $query->where('pay_status', 1);
                } elseif ($orderSt === 2) {
                    $query->where('pay_status', '<', 0);
                }
                $vars['orderRows'] = $query->order('id desc')->limit(50)->select();
                $vars['orderKw']   = $orderKw;
                $vars['orderSt']   = $orderSt;
                break;

            case 'invite':
                $inviteRate = (float)(\app\admin\model\ApiConfig::where(['group' => 'base', 'name' => 'invite_rate'])->value('value') ?: 0);
                $invited    = UserModel::where('inviter_id', $user['id'])->order('id desc')->select();
                $rows       = \app\admin\model\InviteCommission::where('user_id', $user['id'])->order('id desc')->limit(100)->select();
                $nameMap    = [];
                $invitedIds = array_unique(array_map(static fn($r) => (int)$r['invited_user_id'], $rows->toArray()));
                if (!empty($invitedIds)) {
                    $nameMap = UserModel::whereIn('id', $invitedIds)->column('username', 'id');
                }
                $inviteRows = [];
                foreach ($rows as $row) {
                    $inviteRows[] = [
                        'invited_name'    => $nameMap[(int)$row->invited_user_id] ?? ('用户#' . $row->invited_user_id),
                        'order_no'        => $row->order_no,
                        'amount_text'     => number_format((float)$row->amount, 2, '.', ''),
                        'rate'            => rtrim(rtrim(number_format((float)$row->rate, 2, '.', ''), '0'), '.'),
                        'commission_text' => number_format((float)$row->commission, 2, '.', ''),
                        'time_text'       => $row->create_time ? date('Y-m-d H:i:s', (int)$row->create_time) : '-',
                    ];
                }
                $vars['inviteRate']  = rtrim(rtrim(number_format($inviteRate, 2, '.', ''), '0'), '.');
                $vars['inviteCode']  = (string)$user['invite_code'];
                $vars['inviteLink']  = $this->app->request->domain() . '/register?ref=' . urlencode((string)$user['invite_code']);
                $vars['inviteTotal'] = count($invited);
                $vars['inviteValid'] = UserModel::where('inviter_id', $user['id'])->where('status', 1)->count();
                $vars['inviteSum']   = number_format((float)\app\admin\model\InviteCommission::where('user_id', $user['id'])->sum('commission'), 2, '.', '');
                $vars['inviteRows']  = $inviteRows;
                break;

            case 'msg':
                $noticeList = ApiNoticeModel::where('status', 1)->order('sort asc,id desc')->select();
                $alerts     = [];
                foreach ($noticeList as $notice) {
                    if ((int)$notice->level === 2) {
                        $alerts[] = ['title' => $notice->title, 'text' => $notice->summary];
                    }
                }
                $vars['noticeList']   = $noticeList;
                $vars['noticeAlerts'] = $alerts;
                break;

            case 'fav':
                $ids = ApiFavModel::where('user_id', $user['id'])->column('interface_id');
                $vars['favIds']  = $ids;
                $vars['favList'] = empty($ids) ? [] : ApiInterfaceModel::whereIn('id', $ids)->select();
                break;

            case 'ticket':
                $ticketKw = trim((string)$this->app->request->get('kw', ''));
                $ticketSt = (int)$this->app->request->get('st', 0);
                $query    = ApiTicketModel::where('user_id', $user['id']);
                if ($ticketKw !== '') $query->where('title', 'like', '%' . $ticketKw . '%');
                if ($ticketSt > 0) $query->where('status', $ticketSt - 1);
                $vars['ticketRows'] = $query->order('id desc')->limit(50)->select();
                $vars['ticketKw']   = $ticketKw;
                $vars['ticketSt']   = $ticketSt;
                break;

            case 'ipwl':
                $vars['ipwlRows'] = ApiIpWhitelistModel::where('user_id', $user['id'])->order('id desc')->select();
                break;

            case 'certify':
                $realName = (string)($user['real_name'] ?? '');
                $idCard   = (string)($user['id_card'] ?? '');
                $vars['realNameMask'] = $realName !== ''
                    ? mb_substr($realName, 0, 1) . str_repeat('*', max(1, mb_strlen($realName) - 1))
                    : '';
                $vars['idCardMask'] = $idCard !== ''
                    ? substr($idCard, 0, 6) . str_repeat('*', max(0, strlen($idCard) - 10)) . substr($idCard, -4)
                    : '';
                break;

            case 'account':
                $vars['oauthRows'] = [];
                break;
        }

        return view('user/panel_' . $p, $vars);
    }

    /**
     * API 密钥脱敏：保留头 7 位与尾 6 位
     */
    private function maskKey(string $key): string
    {
        $len = strlen($key);
        if ($len === 0) return '';
        if ($len <= 12) return substr($key, 0, 3) . str_repeat('*', 4) . substr($key, -3);
        return substr($key, 0, 7) . str_repeat('*', 10) . substr($key, -6);
    }

    /**
     * 日期格式化：兼容 int 时间戳与 datetime 字符串
     */
    private function fmtDate($t): string
    {
        if ($t === null || $t === '' || $t === 0 || $t === '0') return '-';
        if (is_numeric($t)) {
            $ts = (int)$t;
            return $ts > 0 ? date('Y-m-d', $ts) : '-';
        }
        $ts = strtotime((string)$t);
        return ($ts === false || $ts <= 0) ? '-' : date('Y-m-d', $ts);
    }

    public function api()
    {
        $user = $this->currentUser();
        if (!$user) return json(['code' => 0, 'msg' => '请先登录']);
        $action = (string)$this->app->request->post('action', '');

        switch ($action) {
            case 'logout':
                Session::delete('front_user');
                return json(['code' => 1, 'msg' => '已退出']);

            case 'resetKey':
                $newKey = UserModel::generateApiKey();
                UserModel::where('id', $user['id'])->update(['api_key' => $newKey]);
                $user['api_key'] = $newKey;
                Session::set('front_user', $user);
                return json(['code' => 1, 'msg' => '已重置', 'api_key' => $newKey]);

            case 'recharge':
                $amount = round((float)$this->app->request->post('amount', 0), 2);
                $payType = (string)$this->app->request->post('pay_type', 'alipay');
                if ($amount <= 0) return json(['code' => 0, 'msg' => '请输入正确的充值金额']);
                $orderNo = 'R' . date('YmdHis') . random_int(1000, 9999);
                (new ApiOrderModel())->save([
                    'order_no'   => $orderNo,
                    'order_type' => 'recharge',
                    'user_id'    => $user['id'],
                    'package_id' => 0,
                    'title'      => '余额充值',
                    'amount'     => $amount,
                    'quota'      => 0,
                    'pay_type'   => $payType,
                    'pay_status' => 0,
                ]);
                return json(['code' => 1, 'msg' => '', 'url' => '/pay?order_no=' . $orderNo]);

            case 'cardRecharge':
                $cardKey = trim((string)$this->app->request->post('card_key', ''));
                if ($cardKey === '') return json(['code' => 0, 'msg' => '请输入卡密']);
                try {
                    $result = Db::transaction(function () use ($cardKey, $user) {
                        $card = ApiCardModel::where('card_no', $cardKey)->lock(true)->find();
                        if (!$card) throw new \RuntimeException('卡密不存在');
                        if ((int)$card->status === 1) throw new \RuntimeException('卡密已被使用');
                        $u = UserModel::lock(true)->find($user['id']);
                        $after = round((float)$u->balance + (float)$card->amount, 4);
                        $u->save(['balance' => $after]);
                        $card->save(['status' => 1, 'used_user_id' => $u->id, 'used_time' => time()]);
                        (new ApiBalanceLogModel())->save([
                            'user_id' => $u->id, 'type' => 1, 'amount' => (float)$card->amount, 'quota' => 0,
                            'balance_after' => $after, 'remark' => '卡密充值', 'relate_order_no' => '',
                        ]);
                        return $after;
                    });
                } catch (\Throwable $e) {
                    return json(['code' => 0, 'msg' => $e->getMessage()]);
                }
                $user['balance'] = $result;
                Session::set('front_user', $user);
                return json(['code' => 1, 'msg' => '充值成功', 'balance' => $result]);

            case 'packageOrder':
                $packageId = (int)$this->app->request->post('package_id', 0);
                $payType   = (string)$this->app->request->post('pay_type', 'alipay');
                $package   = ApiPackageModel::where('id', $packageId)->where('status', 1)->find();
                if (!$package) return json(['code' => 0, 'msg' => '次数包不存在']);
                $orderNo = 'P' . date('YmdHis') . random_int(1000, 9999);
                (new ApiOrderModel())->save([
                    'order_no' => $orderNo, 'order_type' => 'package', 'user_id' => $user['id'],
                    'package_id' => $package->id, 'title' => $package->title, 'amount' => $package->price,
                    'quota' => $package->quota, 'pay_type' => $payType, 'pay_status' => 0,
                ]);
                if ($payType === 'balance') {
                    if ((float)$user['balance'] < (float)$package->price) return json(['code' => 0, 'msg' => '余额不足', 'url' => '/user/panel?p=money']);
                    $u = UserModel::find($user['id']);
                    $u->save(['balance' => round((float)$u->balance - (float)$package->price, 4)]);
                    [$ok, $err] = OrderGrantService::grant($orderNo, 'balance', '', (float)$package->price);
                    if (!$ok) return json(['code' => 0, 'msg' => $err]);
                    return json(['code' => 1, 'msg' => '购买成功', 'url' => '/user/panel?p=packages']);
                }
                return json(['code' => 1, 'msg' => '', 'url' => '/pay?order_no=' . $orderNo]);

            case 'saveProfile':
                $post = $this->app->request->post();
                $data = [];
                foreach (['nickname', 'email', 'mobile'] as $field) {
                    if (isset($post[$field])) $data[$field] = trim((string)$post[$field]);
                }
                if (isset($data['email']) && $data['email'] !== '' && UserModel::where('email', $data['email'])->where('id', '<>', $user['id'])->find()) {
                    return json(['code' => 0, 'msg' => '邮箱已被其他账号绑定']);
                }
                if (!empty($data)) UserModel::where('id', $user['id'])->update($data);
                return json(['code' => 1, 'msg' => '保存成功']);

            case 'changePwd':
            case 'changePassword':
                $old = (string)$this->app->request->post('old_password', '');
                $new = (string)$this->app->request->post('new_password', '');
                if (strlen($new) < 6 || strlen($new) > 32) return json(['code' => 0, 'msg' => '新密码长度需为 6-32 位']);
                $row = UserModel::find($user['id']);
                if (!$row || password($old) !== (string)$row->password) return json(['code' => 0, 'msg' => '原密码错误']);
                $row->save(['password' => password($new)]);
                return json(['code' => 1, 'msg' => '密码已修改']);

            case 'sendEmailCode':
                $email   = trim((string)$this->app->request->post('email', ''));
                $captcha = strtolower(trim((string)$this->app->request->post('captcha', '')));
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return json(['code' => 0, 'msg' => '请输入正确的邮箱']);
                if ($captcha === '' || $captcha !== strtolower((string)Session::get('captcha_user_email'))) {
                    Session::delete('captcha_user_email');
                    return json(['code' => 0, 'msg' => '图形验证码错误']);
                }
                Session::delete('captcha_user_email');
                if (!\app\common\service\EmailService::enabled()) return json(['code' => 0, 'msg' => '邮件服务未开启']);
                if (UserModel::where('email', $email)->where('id', '<>', $user['id'])->find()) return json(['code' => 0, 'msg' => '邮箱已被其他账号绑定']);
                try {
                    \app\common\service\VerifyCodeService::send('bind_email', $email, 'email');
                } catch (\Throwable $e) {
                    return json(['code' => 0, 'msg' => $e->getMessage()]);
                }
                return json(['code' => 1, 'msg' => '验证码已发送，请查收邮件']);

            case 'sendSmsCode':
                $mobile  = trim((string)$this->app->request->post('mobile', ''));
                $captcha = strtolower(trim((string)$this->app->request->post('captcha', '')));
                if (!preg_match('/^1[3-9]\d{9}$/', $mobile)) return json(['code' => 0, 'msg' => '请输入正确的手机号']);
                if ($captcha === '' || $captcha !== strtolower((string)Session::get('captcha_user_sms'))) {
                    Session::delete('captcha_user_sms');
                    return json(['code' => 0, 'msg' => '图形验证码错误']);
                }
                Session::delete('captcha_user_sms');
                if (!\app\common\service\SmsService::enabled()) return json(['code' => 0, 'msg' => '短信服务未开启']);
                if (UserModel::where('mobile', $mobile)->where('id', '<>', $user['id'])->find()) return json(['code' => 0, 'msg' => '手机号已被其他账号绑定']);
                try {
                    \app\common\service\VerifyCodeService::send('bind_mobile', $mobile, 'sms');
                } catch (\Throwable $e) {
                    return json(['code' => 0, 'msg' => $e->getMessage()]);
                }
                return json(['code' => 1, 'msg' => '验证码已发送，请注意查收']);

            case 'bindEmail':
                $email = trim((string)$this->app->request->post('email', ''));
                $code  = trim((string)$this->app->request->post('code', ''));
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return json(['code' => 0, 'msg' => '请输入正确的邮箱']);
                if (!\app\common\service\VerifyCodeService::verify('bind_email', $email, $code)) return json(['code' => 0, 'msg' => '验证码错误或已过期']);
                if (UserModel::where('email', $email)->where('id', '<>', $user['id'])->find()) return json(['code' => 0, 'msg' => '邮箱已被其他账号绑定']);
                UserModel::where('id', $user['id'])->update(['email' => $email, 'update_time' => time()]);
                return json(['code' => 1, 'msg' => '邮箱绑定成功']);

            case 'bindMobile':
                $mobile = trim((string)$this->app->request->post('mobile', ''));
                $code   = trim((string)$this->app->request->post('code', ''));
                if (!preg_match('/^1[3-9]\d{9}$/', $mobile)) return json(['code' => 0, 'msg' => '请输入正确的手机号']);
                if (!\app\common\service\VerifyCodeService::verify('bind_mobile', $mobile, $code)) return json(['code' => 0, 'msg' => '验证码错误或已过期']);
                if (UserModel::where('mobile', $mobile)->where('id', '<>', $user['id'])->find()) return json(['code' => 0, 'msg' => '手机号已被其他账号绑定']);
                UserModel::where('id', $user['id'])->update(['mobile' => $mobile, 'update_time' => time()]);
                return json(['code' => 1, 'msg' => '手机号绑定成功']);

            case 'certifyInit':
                if (!\app\common\service\AlipayCertifyService::enabled()) {
                    return json(['code' => 0, 'msg' => '支付宝实名认证未开启，请联系管理员']);
                }
                if ((int)$user['certify_status'] === 2) return json(['code' => 0, 'msg' => '您已完成实名认证']);
                $certName = trim((string)$this->app->request->post('cert_name', ''));
                $certNo   = strtoupper(trim((string)$this->app->request->post('cert_no', '')));
                if (mb_strlen($certName) < 2) return json(['code' => 0, 'msg' => '请填写真实姓名']);
                if (!preg_match('/^(\d{15}|\d{17}[\dX])$/', $certNo)) return json(['code' => 0, 'msg' => '身份证号格式不正确']);

                $outerOrderNo = 'C' . date('YmdHis') . random_int(1000, 9999);
                $rowId = Db::name('api_certify')->insertGetId([
                    'user_id'        => $user['id'],
                    'outer_order_no' => $outerOrderNo,
                    'certify_id'     => '',
                    'cert_name'      => $certName,
                    'cert_no'        => $certNo,
                    'status'         => 0,
                    'source'         => 'alipay',
                    'fail_reason'    => '',
                    'raw'            => '',
                    'pass_time'      => 0,
                    'create_time'    => time(),
                    'update_time'    => time(),
                ]);
                try {
                    $certifyId = \app\common\service\AlipayCertifyService::initialize(
                        $outerOrderNo,
                        $certName,
                        $certNo,
                        $this->app->request->domain() . '/user/panel?p=certify'
                    );
                    $url = \app\common\service\AlipayCertifyService::certifyUrl($certifyId);
                } catch (\Throwable $e) {
                    Db::name('api_certify')->where('id', $rowId)->update([
                        'status'      => 2,
                        'fail_reason' => mb_substr($e->getMessage(), 0, 255),
                        'update_time' => time(),
                    ]);
                    return json(['code' => 0, 'msg' => $e->getMessage()]);
                }
                Db::name('api_certify')->where('id', $rowId)->update([
                    'certify_id'  => $certifyId,
                    'update_time' => time(),
                ]);
                return json(['code' => 1, 'msg' => 'ok', 'certify_id' => $certifyId, 'url' => $url]);

            case 'certifyStatus':
                $certifyId = trim((string)$this->app->request->post('certify_id', ''));
                $query     = Db::name('api_certify')->where('user_id', $user['id']);
                if ($certifyId !== '') {
                    $query->where('certify_id', $certifyId);
                } else {
                    $query->order('id desc');
                }
                $certRow = $query->find();
                if (!$certRow) return json(['code' => 0, 'msg' => '未找到认证记录，请重新发起']);
                if ((int)$certRow['status'] === 1) return json(['code' => 1, 'msg' => '已认证']);
                if ((string)$certRow['certify_id'] === '') return json(['code' => 0, 'msg' => '认证记录未初始化，请重新发起']);

                try {
                    $result = \app\common\service\AlipayCertifyService::query((string)$certRow['certify_id']);
                } catch (\Throwable $e) {
                    return json(['code' => 0, 'msg' => $e->getMessage()]);
                }
                if (!$result['passed']) return json(['code' => 0, 'msg' => '尚未完成认证，请先在支付宝完成人脸核验']);

                try {
                    Db::transaction(function () use ($certRow, $result, $user) {
                        Db::name('api_certify')->where('id', $certRow['id'])->update([
                            'status'      => 1,
                            'fail_reason' => '',
                            'raw'         => json_encode($result['raw'], JSON_UNESCAPED_UNICODE),
                            'pass_time'   => time(),
                            'update_time' => time(),
                        ]);
                        UserModel::where('id', $user['id'])->update([
                            'certify_status' => 2,
                            'real_name'      => (string)$certRow['cert_name'],
                            'id_card'        => (string)$certRow['cert_no'],
                            'certify_time'   => time(),
                            'update_time'    => time(),
                        ]);
                    });
                } catch (\Throwable $e) {
                    return json(['code' => 0, 'msg' => '认证状态保存失败：' . $e->getMessage()]);
                }
                return json(['code' => 1, 'msg' => '实名认证成功']);

            case 'favToggle':
                $ifaceId = (int)$this->app->request->post('interface_id', 0);
                if ($ifaceId <= 0) return json(['code' => 0, 'msg' => '参数错误']);
                $fav = ApiFavModel::where(['user_id' => $user['id'], 'interface_id' => $ifaceId])->find();
                if ($fav) {
                    $fav->delete();
                    return json(['code' => 1, 'msg' => '已取消收藏', 'fav' => 0]);
                }
                (new ApiFavModel())->save(['user_id' => $user['id'], 'interface_id' => $ifaceId]);
                return json(['code' => 1, 'msg' => '收藏成功', 'fav' => 1]);

            case 'ipwlAdd':
                $ip = trim((string)$this->app->request->post('ip', ''));
                $remark = trim((string)$this->app->request->post('remark', ''));
                if ($ip === '') return json(['code' => 0, 'msg' => '请输入 IP']);
                $count = ApiIpWhitelistModel::where('user_id', $user['id'])->count();
                if ($count >= 20) return json(['code' => 0, 'msg' => '最多添加 20 条白名单']);
                (new ApiIpWhitelistModel())->save(['user_id' => $user['id'], 'app_id' => 0, 'ip' => $ip, 'remark' => $remark]);
                return json(['code' => 1, 'msg' => '添加成功']);

            case 'ipwlDelete':
                $id = (int)$this->app->request->post('id', 0);
                ApiIpWhitelistModel::where(['id' => $id, 'user_id' => $user['id']])->delete();
                return json(['code' => 1, 'msg' => '删除成功']);

            case 'msgRead':
                $noticeId = (int)$this->app->request->post('notice_id', 0);
                if ($noticeId > 0) {
                    Db::name('notice_read')->insert(['user_id' => $user['id'], 'notice_id' => $noticeId, 'create_time' => time()]);
                }
                return json(['code' => 1, 'msg' => 'ok']);

            case 'ticketCreate':
                $title = trim((string)$this->app->request->post('title', ''));
                $content = trim((string)$this->app->request->post('content', ''));
                $category = (string)$this->app->request->post('category', 'other');
                $priority = (int)$this->app->request->post('priority', 2);
                if ($title === '' || $content === '') return json(['code' => 0, 'msg' => '请填写标题和内容']);
                $ticket = new ApiTicketModel();
                $ticket->save([
                    'user_id' => $user['id'], 'title' => $title, 'category' => $category,
                    'priority' => $priority, 'status' => 0, 'reply_count' => 0, 'last_reply_time' => 0,
                ]);
                (new ApiTicketReplyModel())->save([
                    'ticket_id' => $ticket->id, 'user_id' => $user['id'], 'is_admin' => 0, 'content' => $content,
                ]);
                return json(['code' => 1, 'msg' => '提交成功']);

            case 'ticketReply':
                $ticketId = (int)$this->app->request->post('ticket_id', 0);
                $content  = trim((string)$this->app->request->post('content', ''));
                if ($content === '') return json(['code' => 0, 'msg' => '请输入回复内容']);
                $ticket = ApiTicketModel::where(['id' => $ticketId, 'user_id' => $user['id']])->find();
                if (!$ticket) return json(['code' => 0, 'msg' => '工单不存在']);
                if ((int)$ticket->status === 3) return json(['code' => 0, 'msg' => '工单已关闭']);
                (new ApiTicketReplyModel())->save([
                    'ticket_id' => $ticket->id, 'user_id' => $user['id'], 'is_admin' => 0, 'content' => $content,
                ]);
                $ticket->save(['reply_count' => (int)$ticket->reply_count + 1, 'last_reply_time' => time(), 'status' => 0]);
                return json(['code' => 1, 'msg' => '回复成功']);

            case 'ticketClose':
                $ticketId = (int)$this->app->request->post('ticket_id', 0);
                ApiTicketModel::where(['id' => $ticketId, 'user_id' => $user['id']])->update(['status' => 3, 'update_time' => time()]);
                return json(['code' => 1, 'msg' => '工单已关闭']);

            default:
                return json(['code' => 0, 'msg' => '未知操作']);
        }
    }

    public function apiLogDetail()
    {
        $user = $this->currentUser();
        if (!$user) return json(['code' => 0, 'msg' => '请先登录']);
        $row = ApiLogModel::where(['id' => (int)$this->app->request->get('id', 0), 'user_id' => $user['id']])->find();
        if (!$row) return json(['code' => 0, 'msg' => '记录不存在']);
        return json(['code' => 1, 'data' => $row->toArray()]);
    }

    public function notice()
    {
        $notice = ApiNoticeModel::where(['id' => (int)$this->app->request->get('id', 0), 'status' => 1])->find();
        if (!$notice) return json(['code' => 0, 'msg' => '公告不存在']);
        return json(['code' => 1, 'data' => $notice->toArray()]);
    }

    public function captcha()
    {
        $k = (string)$this->app->request->get('k', 'email');
        $k = in_array($k, ['email', 'sms'], true) ? $k : 'email';
        $code = (string)random_int(1000, 9999);
        Session::set('captcha_user_' . $k, $code);
        return $this->renderCaptcha($code);
    }

    protected function renderCaptcha(string $code)
    {
        if (!function_exists('imagecreatetruecolor')) {
            return response($code)->contentType('text/plain');
        }
        $width = 120; $height = 40;
        $img = imagecreatetruecolor($width, $height);
        $bg  = imagecolorallocate($img, 245, 247, 250);
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);
        for ($i = 0; $i < 5; $i++) {
            $color = imagecolorallocate($img, random_int(150, 220), random_int(150, 220), random_int(150, 220));
            imageline($img, 0, random_int(0, $height), $width, random_int(0, $height), $color);
        }
        $x = 18;
        foreach (str_split($code) as $ch) {
            $color = imagecolorallocate($img, random_int(0, 120), random_int(0, 120), random_int(0, 120));
            imagestring($img, 5, $x, random_int(8, 18), $ch, $color);
            $x += 24;
        }
        ob_start();
        imagepng($img);
        $content = ob_get_clean();
        imagedestroy($img);
        return response($content)->contentType('image/png');
    }

    protected function currentUser(): ?array
    {
        $session = Session::get('front_user');
        if (empty($session['id'])) return null;
        $user = UserModel::find((int)$session['id']);
        if (!$user || (int)$user->status !== 1) return null;
        $data = $user->toArray();
        unset($data['password']);
        return $data;
    }
}
