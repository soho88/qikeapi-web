<?php

namespace app\common\service;

use app\admin\model\ApiBalanceLog as ApiBalanceLogModel;
use app\admin\model\ApiOrder as ApiOrderModel;
use app\admin\model\ApiPackage as ApiPackageModel;
use app\admin\model\ApiUserQuota as ApiUserQuotaModel;
use app\admin\model\User as UserModel;
use app\common\service\InviteCommissionService;
use think\facade\Db;

/**
 * 订单到账处理（支付回调与后台确认共用）
 */
class OrderGrantService
{
    /**
     * @return array{0: bool, 1: string}
     */
    public static function grant(string $orderNo, string $payType, string $tradeNo, float $paidAmount): array
    {
        try {
            Db::transaction(function () use ($orderNo, $payType, $tradeNo, $paidAmount) {
                $order = ApiOrderModel::where('order_no', $orderNo)->lock(true)->find();
                if (!$order) throw new \RuntimeException('订单不存在');
                if ((int)$order->pay_status === 1) return; // 幂等
                if ((int)$order->pay_status === -1) throw new \RuntimeException('订单已关闭');

                if (abs((float)$order->amount - $paidAmount) > 0.011) {
                    throw new \RuntimeException('支付金额与订单金额不一致');
                }

                $user = UserModel::lock(true)->find($order->user_id);
                if (!$user) throw new \RuntimeException('下单用户不存在');

                $order->save([
                    'pay_status'     => 1,
                    'pay_type'       => $payType,
                    'pay_time'       => time(),
                    'pay_trade_no'   => $tradeNo,
                ]);

                if ($order->order_type === 'recharge') {
                    $balanceAfter = round((float)$user->balance + (float)$order->amount, 4);
                    $user->save(['balance' => $balanceAfter]);
                    (new ApiBalanceLogModel())->save([
                        'user_id'         => $user->id,
                        'type'            => 1,
                        'amount'          => (float)$order->amount,
                        'quota'           => 0,
                        'balance_after'   => $balanceAfter,
                        'remark'          => '在线充值到账',
                        'relate_order_no' => $order->order_no,
                    ]);
                } else {
                    $package     = ApiPackageModel::find((int)$order->package_id);
                    $interfaceId = $package ? (int)$package->interface_id : 0;
                    $quota       = (int)($order->quota ?: ($package->quota ?? 0));
                    $days        = (int)($package->days ?? 0);

                    $userQuota = ApiUserQuotaModel::where(['user_id' => $user->id, 'interface_id' => $interfaceId])->lock(true)->find();
                    if ($userQuota) {
                        $baseExpire = (int)$userQuota->expire_at;
                        $expireAt   = $baseExpire;
                        if ($days > 0) {
                            $expireAt = max(time(), $baseExpire > 0 ? $baseExpire : time()) + $days * 86400;
                        }
                        $userQuota->save([
                            'total'     => (int)$userQuota->total + $quota,
                            'expire_at' => $expireAt,
                        ]);
                    } else {
                        $expireAt = $days > 0 ? time() + $days * 86400 : 0;
                        (new ApiUserQuotaModel())->save([
                            'user_id'      => $user->id,
                            'interface_id' => $interfaceId,
                            'total'        => $quota,
                            'used'         => 0,
                            'expire_at'    => $expireAt,
                        ]);
                    }

                    (new ApiBalanceLogModel())->save([
                        'user_id'         => $user->id,
                        'type'            => 5,
                        'amount'          => 0,
                        'quota'           => $quota,
                        'balance_after'   => (float)$user->balance,
                        'remark'          => '次数包购买到账',
                        'relate_order_no' => $order->order_no,
                    ]);
                }

            });
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }

        // 邀请返佣单独结算：失败只记录日志，不回滚已到账的订单
        try {
            InviteCommissionService::settle($orderNo);
        } catch (\Throwable $e) {
            \think\facade\Log::error('邀请返佣结算失败 order=' . $orderNo . ' ' . $e->getMessage());
        }
        return [true, ''];
    }
}
