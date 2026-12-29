<?php

namespace app\common\service;

use app\admin\model\ApiBalanceLog as ApiBalanceLogModel;
use app\admin\model\ApiConfig as ApiConfigModel;
use app\admin\model\ApiOrder as ApiOrderModel;
use app\admin\model\InviteCommission as InviteCommissionModel;
use app\admin\model\User as UserModel;
use think\facade\Db;

/**
 * 邀请返佣结算（独立事务，失败不影响订单到账）
 */
class InviteCommissionService
{
    public static function settle(string $orderNo): void
    {
        Db::transaction(function () use ($orderNo) {
            $order = ApiOrderModel::where('order_no', $orderNo)->find();
            if (!$order) return;

            $buyer = UserModel::find((int)$order->user_id);
            if (!$buyer || (int)$buyer->inviter_id <= 0) return;

            // 幂等：同一订单只结算一次
            if (InviteCommissionModel::where('order_no', $orderNo)->find()) return;

            $rate = (float)(ApiConfigModel::where(['group' => 'base', 'name' => 'invite_rate'])->value('value') ?: 0);
            if ($rate <= 0) return;

            $amount     = (float)$order->amount;
            $commission = round($amount * $rate / 100, 4);
            if ($commission <= 0) return;

            $inviter = UserModel::lock(true)->find((int)$buyer->inviter_id);
            if (!$inviter) return;

            $balanceAfter = round((float)$inviter->balance + $commission, 4);
            $inviter->save(['balance' => $balanceAfter]);

            (new ApiBalanceLogModel())->save([
                'user_id'         => $inviter->id,
                'type'            => 6,
                'amount'          => $commission,
                'quota'           => 0,
                'balance_after'   => $balanceAfter,
                'remark'          => '邀请返佣：' . $buyer->username,
                'relate_order_no' => $orderNo,
            ]);

            (new InviteCommissionModel())->save([
                'user_id'         => $inviter->id,
                'invited_user_id' => $buyer->id,
                'order_no'        => $orderNo,
                'order_type'      => $order->order_type,
                'amount'          => $amount,
                'rate'            => $rate,
                'commission'      => $commission,
            ]);
        });
    }
}
