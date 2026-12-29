<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiBalanceLog extends TimeModel
{
    protected $name = 'api_balance_log';

    protected $append = ['type_text', 'amount_text', 'balance_before', 'balance_after_text', 'code', 'interface_name'];

    // 金额按 4 位小数保留，去掉末尾多余的 0（0.0001 不会变成 0.00）
    private static function fmt4($v): string
    {
        $s = number_format((float)$v, 4, '.', '');
        if (str_contains($s, '.')) $s = rtrim(rtrim($s, '0'), '.');
        return ($s === '-0' || $s === '') ? '0' : $s;
    }

    protected function getOptions(): array
    {
        return [
            'autoWriteTimestamp' => true,
            'createTime'         => 'create_time',
            'updateTime'         => false,
            'deleteTime'         => false,
        ];
    }

    public function getTypeTextAttr($value, $data): string
    {
        return [
            1 => '充值',
            2 => '接口扣费',
            3 => '后台调整',
            4 => '退款',
            5 => '次数包',
            6 => '邀请返佣',
            7 => '注册赠送',
        ][(int)($data['type'] ?? 0)] ?? '其他';
    }

    public function getAmountTextAttr($value, $data): string
    {
        return self::fmt4($data['amount'] ?? 0);
    }

    public function getBalanceBeforeAttr($value, $data): string
    {
        $after  = (float)($data['balance_after'] ?? 0);
        $amount = (float)($data['amount'] ?? 0);
        return self::fmt4(round($after - $amount, 4));
    }

    public function getBalanceAfterTextAttr($value, $data): string
    {
        return self::fmt4($data['balance_after'] ?? 0);
    }

    public function getCodeAttr($value, $data): string
    {
        return '';
    }

    public function getInterfaceNameAttr($value, $data): string
    {
        return '';
    }
}
