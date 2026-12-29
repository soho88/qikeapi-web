<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiCard extends TimeModel
{
    protected $name = 'api_card';

    protected $append = ['user_name'];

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
        $userId = (int)($data['used_user_id'] ?? 0);
        if ($userId <= 0) return '-';
        static $cache = [];
        if (!isset($cache[$userId])) {
            $cache[$userId] = (string)User::where('id', $userId)->value('username');
        }
        return $cache[$userId] ?: ('用户#' . $userId);
    }

    public static function generateCardNo(): string
    {
        return strtoupper(bin2hex(random_bytes(16)));
    }
}
