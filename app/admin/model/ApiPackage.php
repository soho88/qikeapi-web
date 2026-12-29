<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiPackage extends TimeModel
{
    protected $name = 'api_package';

    protected $append = ['iface_title', 'expire_text', 'hot_text', 'iface_price', 'charge_type'];

    protected function getOptions(): array
    {
        return [
            'autoWriteTimestamp' => true,
            'createTime'         => 'create_time',
            'updateTime'         => 'update_time',
            'deleteTime'         => 'delete_time',
        ];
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

    public function getExpireTextAttr($value, $data): string
    {
        $days = (int)($data['days'] ?? 0);
        return $days > 0 ? $days . ' 天' : '永久';
    }

    public function getHotTextAttr($value, $data): string
    {
        return (int)($data['is_hot'] ?? 0) === 1 ? '推荐' : '-';
    }

    public function getIfacePriceAttr($value, $data): string
    {
        $interfaceId = (int)($data['interface_id'] ?? 0);
        if ($interfaceId <= 0) return '0.0000';
        static $cache = [];
        if (!isset($cache[$interfaceId])) {
            $cache[$interfaceId] = (string)ApiInterface::where('id', $interfaceId)->value('price');
        }
        return $cache[$interfaceId] !== '' ? $cache[$interfaceId] : '0.0000';
    }

    public function getChargeTypeAttr($value, $data): int
    {
        $interfaceId = (int)($data['interface_id'] ?? 0);
        if ($interfaceId <= 0) return 0;
        static $cache = [];
        if (!isset($cache[$interfaceId])) {
            $cache[$interfaceId] = (int)ApiInterface::where('id', $interfaceId)->value('charge_type');
        }
        return $cache[$interfaceId];
    }
}
