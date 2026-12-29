<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiIpWhitelist extends TimeModel
{
    protected $name = 'api_ip_whitelist';

    protected $append = ['user_name', 'create_text'];

    protected function getOptions(): array
    {
        return [
            'autoWriteTimestamp' => true,
            'createTime'         => 'create_time',
            'updateTime'         => false,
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

    public function getCreateTextAttr($value, $data): string
    {
        $time = $data['create_time'] ?? null;
        if (is_numeric($time)) return date('Y-m-d H:i:s', (int)$time);
        return $time ? (string)$time : '-';
    }
}
