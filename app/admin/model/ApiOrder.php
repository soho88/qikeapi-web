<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiOrder extends TimeModel
{
    protected $name = 'api_order';

    protected $append = ['user_name', 'pay_status_text', 'amount_text', 'type_text', 'pay_text', 'status_text', 'trade_text', 'pay_time_text', 'create_text'];

    protected function getOptions(): array
    {
        return [
            'autoWriteTimestamp' => true,
            'createTime'         => 'create_time',
            'updateTime'         => 'update_time',
            'deleteTime'         => 'delete_time',
        ];
    }

    public function getUserNameAttr($value, $data): string
    {
        $userId = (int)($data['user_id'] ?? 0);
        if ($userId <= 0) return '-';
        static $cache = [];
        if (!isset($cache[$userId])) {
            $cache[$userId] = (string)User::where('id', $userId)->value('username');
        }
        return $cache[$userId] ?: ('用户#' . $userId);
    }

    public function getPayStatusTextAttr($value, $data): string
    {
        return match ((int)($data['pay_status'] ?? 0)) {
            1       => '已支付',
            0       => '待支付',
            default => '已关闭',
        };
    }

    public function getAmountTextAttr($value, $data): string
    {
        return number_format((float)($data['amount'] ?? 0), 2, '.', '');
    }

    public function getTypeTextAttr($value, $data): string
    {
        return ($data['order_type'] ?? '') === 'recharge' ? '余额充值' : '次数包';
    }

    public function getPayTextAttr($value, $data): string
    {
        return [
            'alipay'  => '支付宝',
            'wechat'  => '微信支付',
            'balance' => '余额支付',
            'manual'  => '后台确认',
        ][(string)($data['pay_type'] ?? '')] ?? '-';
    }

    public function getStatusTextAttr($value, $data): string
    {
        return match ((int)($data['pay_status'] ?? 0)) {
            1       => '已支付',
            0       => '待支付',
            default => '已关闭',
        };
    }

    public function getTradeTextAttr($value, $data): string
    {
        $trade = (string)($data['pay_trade_no'] ?? '');
        return $trade !== '' ? $trade : '-';
    }

    public function getPayTimeTextAttr($value, $data): string
    {
        $time = (int)($data['pay_time'] ?? 0);
        return $time > 0 ? date('Y-m-d H:i:s', $time) : '-';
    }

    public function getCreateTextAttr($value, $data): string
    {
        $time = $data['create_time'] ?? null;
        if (is_numeric($time)) return date('Y-m-d H:i:s', (int)$time);
        return $time ? (string)$time : '-';
    }
}
