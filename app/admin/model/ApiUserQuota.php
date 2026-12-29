<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiUserQuota extends TimeModel
{
    protected $name = 'api_quota';

    protected $append = ['username', 'iface_title', 'left', 'expire_text', 'expired'];

    public function getUsernameAttr($value, $data): string
    {
        $userId = (int)($data['user_id'] ?? 0);
        if ($userId <= 0) return '-';
        static $cache = [];
        if (!isset($cache[$userId])) {
            $cache[$userId] = (string)User::where('id', $userId)->value('username');
        }
        return $cache[$userId] ?: ('用户#' . $userId);
    }

    public function getIfaceTitleAttr($value, $data): string
    {
        $interfaceId = (int)($data['interface_id'] ?? 0);
        if ($interfaceId <= 0) return '全站通用';
        static $cache = [];
        if (!isset($cache[$interfaceId])) {
            $cache[$interfaceId] = (string)ApiInterface::where('id', $interfaceId)->value('title');
        }
        return $cache[$interfaceId] ?: '-';
    }

    public function getLeftAttr($value, $data): int
    {
        return max(0, (int)($data['total'] ?? 0) - (int)($data['used'] ?? 0));
    }

    public function getExpireTextAttr($value, $data): string
    {
        $expireAt = (int)($data['expire_at'] ?? 0);
        return $expireAt > 0 ? date('Y-m-d H:i:s', $expireAt) : '永久';
    }

    public function getExpiredAttr($value, $data): bool
    {
        $expireAt = (int)($data['expire_at'] ?? 0);
        return $expireAt > 0 && $expireAt < time();
    }

    public function setExpireAtAttr($value): int
    {
        if ($value === '' || $value === null) return 0;
        if (is_numeric($value)) return (int)$value;
        return (int)strtotime((string)$value);
    }

    public function setTotalAttr($value): int
    {
        return max(0, (int)$value);
    }

    public function setUsedAttr($value): int
    {
        return max(0, (int)$value);
    }
}
