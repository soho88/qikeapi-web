<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiInterface extends TimeModel
{
    protected $name = 'api_interface';

    protected $append = ['cate_title', 'type_text', 'charge_text', 'mode_text', 'auth_text', 'url', 'title_initial', 'call_text'];

    protected function getOptions(): array
    {
        return [
            'autoWriteTimestamp' => true,
            'createTime'         => 'create_time',
            'updateTime'         => 'update_time',
            'deleteTime'         => 'delete_time',
        ];
    }

    public function getCateTitleAttr($value, $data): string
    {
        $cateId = (int)($data['cate_id'] ?? 0);
        if ($cateId <= 0) return '-';
        static $cache = [];
        if (!isset($cache[$cateId])) {
            $cache[$cateId] = (string)ApiCategory::where('id', $cateId)->value('title');
        }
        return $cache[$cateId] ?: '-';
    }

    public function getTypeTextAttr($value, $data): string
    {
        return (int)($data['type'] ?? 1) === 2 ? '转发' : '内置';
    }

    public function getChargeTextAttr($value, $data): string
    {
        if ((int)($data['charge_type'] ?? 0) === 0) return '免费';
        return rtrim(rtrim(number_format((float)($data['price'] ?? 0), 4, '.', ''), '0'), '.') . ' 元/次';
    }

    public function getModeTextAttr($value, $data): string
    {
        return (int)($data['allow_once'] ?? 1) === 1 ? '余额+次数包' : '仅次数包';
    }

    public function getAuthTextAttr($value, $data): string
    {
        return (int)($data['auth_required'] ?? 1) === 1 ? '需密钥' : '免密钥';
    }

    public function getUrlAttr($value, $data): string
    {
        return '/doc/' . (string)($data['name'] ?? '');
    }

    public function getTitleInitialAttr($value, $data): string
    {
        $title = (string)($data['title'] ?? '');
        return $title !== '' ? mb_substr($title, 0, 1) : '-';
    }

    public function getCallTextAttr($value, $data): string
    {
        $count = (int)($data['call_count'] ?? 0);
        if ($count >= 100000000) return round($count / 100000000, 1) . '亿';
        if ($count >= 10000) return round($count / 10000, 1) . '万';
        return (string)$count;
    }
}
