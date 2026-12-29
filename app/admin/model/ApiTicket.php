<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiTicket extends TimeModel
{
    protected $name = 'ticket';

    protected $append = ['username', 'category_text', 'priority_text', 'status_text', 'create_text'];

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

    public function getCategoryTextAttr($value, $data): string
    {
        return ['tech' => '技术咨询', 'suggest' => '功能建议', 'bug' => '问题反馈', 'other' => '其他'][(string)($data['category'] ?? '')] ?? (string)($data['category'] ?? '-');
    }

    public function getPriorityTextAttr($value, $data): string
    {
        return [1 => '低', 2 => '中', 3 => '高', 4 => '紧急'][(int)($data['priority'] ?? 2)] ?? '中';
    }

    public function getStatusTextAttr($value, $data): string
    {
        return [0 => '待处理', 1 => '处理中', 2 => '已回复', 3 => '已关闭'][(int)($data['status'] ?? 0)] ?? '待处理';
    }

    public function getCreateTextAttr($value, $data): string
    {
        $time = $data['create_time'] ?? null;
        if (empty($time)) return '-';
        return is_numeric($time) ? date('Y-m-d H:i:s', (int)$time) : (string)$time;
    }
}
