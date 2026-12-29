<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiLog extends TimeModel
{
    protected $name = 'api_log';

    protected $append = ['user_name', 'code_text', 'title', 'title_initial', 'icon_color', 'call_text', 'interface_title', 'call_count', 'iface_name', 'iface_title', 'last_text', 'ok_rate'];

    private function resolveInterfaceTitle(array $data): string
    {
        $interfaceId = (int)($data['interface_id'] ?? 0);
        if ($interfaceId > 0) {
            static $cache = [];
            if (!isset($cache[$interfaceId])) {
                $cache[$interfaceId] = (string)ApiInterface::where('id', $interfaceId)->value('title');
            }
            if ($cache[$interfaceId] !== '') return $cache[$interfaceId];
        }
        $name = (string)($data['interface_name'] ?? '');
        return $name !== '' ? $name : '-';
    }

    public function getTitleAttr($value, $data): string
    {
        return $this->resolveInterfaceTitle($data);
    }

    public function getTitleInitialAttr($value, $data): string
    {
        return mb_substr($this->resolveInterfaceTitle($data), 0, 1);
    }

    public function getIconColorAttr($value, $data): string
    {
        $palette = ['#409eff', '#67c23a', '#e6a23c', '#f56c6c', '#909399', '#9b59b6', '#16a085'];
        $seed    = crc32($this->resolveInterfaceTitle($data));
        return $palette[$seed % count($palette)];
    }

    public function getCallTextAttr($value, $data): string
    {
        return '1';
    }

    public function getInterfaceTitleAttr($value, $data): string
    {
        return $this->resolveInterfaceTitle($data);
    }

    public function getIfaceNameAttr($value, $data): string
    {
        return (string)($data['interface_name'] ?? '-');
    }

    public function getIfaceTitleAttr($value, $data): string
    {
        return $this->resolveInterfaceTitle($data);
    }

    public function getCallCountAttr($value, $data): int
    {
        return 1;
    }

    public function getLastTextAttr($value, $data): string
    {
        $time = $data['create_time'] ?? null;
        if (is_numeric($time)) return date('Y-m-d H:i:s', (int)$time);
        return $time ? (string)$time : '-';
    }

    public function getOkRateAttr($value, $data): string
    {
        return in_array((int)($data['response_code'] ?? 0), [1, 200, 1000], true) ? '100%' : '0%';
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

    public function getCodeTextAttr($value, $data): string
    {
        return in_array((int)($data['response_code'] ?? 0), [1, 200, 1000], true) ? '成功' : '失败';
    }
}
