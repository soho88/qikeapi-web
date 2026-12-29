<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class User extends TimeModel
{
    protected $name = 'user';

    protected $append = ['api_key_short', 'certify_text', 'id_card_hide', 'login_time_text'];

    protected function getOptions(): array
    {
        return [
            'autoWriteTimestamp' => true,
            'createTime'         => 'create_time',
            'updateTime'         => 'update_time',
            'deleteTime'         => 'delete_time',
        ];
    }

    public function getApiKeyShortAttr($value, $data): string
    {
        $key = (string)($data['api_key'] ?? '');
        if ($key === '') return '-';
        if (strlen($key) <= 12) return $key;
        return substr($key, 0, 8) . '****' . substr($key, -4);
    }

    public function getCertifyTextAttr($value, $data): string
    {
        return [0 => '未认证', 1 => '认证中', 2 => '已认证'][(int)($data['certify_status'] ?? 0)] ?? '未认证';
    }

    public function getIdCardHideAttr($value, $data): string
    {
        $idCard = (string)($data['id_card'] ?? '');
        if ($idCard === '') return '-';
        if (strlen($idCard) < 8) return str_repeat('*', strlen($idCard));
        return substr($idCard, 0, 6) . str_repeat('*', max(0, strlen($idCard) - 10)) . substr($idCard, -4);
    }

    public function getLoginTimeTextAttr($value, $data): string
    {
        $time = (int)($data['login_time'] ?? 0);
        return $time > 0 ? date('Y-m-d H:i:s', $time) : '-';
    }

    /**
     * 生成新的 API 密钥
     */
    public static function generateApiKey(): string
    {
        return 'ak_' . bin2hex(random_bytes(20));
    }
}
