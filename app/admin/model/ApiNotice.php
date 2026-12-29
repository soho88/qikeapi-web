<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiNotice extends TimeModel
{
    protected $name = 'notice';

    protected $append = ['date', 'summary', 'is_read'];

    public function getDateAttr($value, $data): string
    {
        $time = $data['create_time'] ?? null;
        if (is_numeric($time)) return date('Y-m-d', (int)$time);
        return $time ? substr((string)$time, 0, 10) : '-';
    }

    public function getSummaryAttr($value, $data): string
    {
        return mb_substr(trim(strip_tags((string)($data['content'] ?? ''))), 0, 100);
    }

    public function getIsReadAttr($value, $data): int
    {
        return 0;
    }
}
