<?php

namespace app\api\controller;

use app\admin\model\User as UserModel;
use app\common\service\AlipayCertifyService;
use think\App;
use think\facade\Db;

class Certify
{
    protected App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    /**
     * 支付宝实名认证回调
     */
    public function callback(): string
    {
        $request = $this->app->request;
        $post    = $request->param();
        if (empty($post)) return 'fail';

        // 有签名则验签，避免伪造回调
        if (!empty($post['sign']) && !AlipayCertifyService::verifyNotify($post)) return 'fail';

        $outerOrderNo = (string)($post['outer_order_no'] ?? $post['out_trade_no'] ?? '');
        $certifyId    = (string)($post['certify_id'] ?? $post['certifyId'] ?? '');
        if ($outerOrderNo === '' && $certifyId === '') return 'fail';

        $row = Db::name('api_certify')
            ->where('outer_order_no', $outerOrderNo)
            ->whereOr('certify_id', $certifyId)
            ->find();
        if (!$row) return 'fail';

        $passed = in_array((string)($post['passed'] ?? $post['status'] ?? 'T'), ['T', '1', 'true', 'PASS'], true);
        try {
            Db::transaction(function () use ($row, $post, $passed, $certifyId) {
                Db::name('api_certify')->where('id', $row['id'])->update([
                    'certify_id' => $certifyId ?: ($row['certify_id'] ?? ''),
                    'cert_name'  => (string)($post['cert_name'] ?? $row['cert_name'] ?? ''),
                    'cert_no'    => (string)($post['cert_no'] ?? $row['cert_no'] ?? ''),
                    'status'     => $passed ? 1 : 2,
                    'fail_reason'=> $passed ? '' : (string)($post['fail_reason'] ?? '认证未通过'),
                    'raw'        => json_encode($post, JSON_UNESCAPED_UNICODE),
                    'pass_time'  => $passed ? time() : 0,
                    'update_time'=> time(),
                ]);
                if ($passed) {
                    $user = UserModel::find((int)$row['user_id']);
                    if ($user) {
                        $user->save([
                            'certify_status' => 2,
                            'real_name'      => (string)($post['cert_name'] ?? $row['cert_name'] ?? ''),
                            'id_card'        => (string)($post['cert_no'] ?? $row['cert_no'] ?? ''),
                            'certify_time'   => time(),
                        ]);
                    }
                } else {
                    UserModel::where('id', (int)$row['user_id'])->update(['certify_status' => 0]);
                }
            });
        } catch (\Throwable $e) {
            return 'fail';
        }
        return 'success';
    }
}
