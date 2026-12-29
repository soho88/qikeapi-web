<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiArticle extends TimeModel
{
    protected $name = 'article';

    protected $append = ['cate_text', 'date', 'title_initial'];

    public function setPublishTimeAttr($value): int
    {
        if (empty($value)) return time();
        if (is_numeric($value)) return (int)$value;
        return (int)strtotime((string)$value);
    }

    public function getCateTextAttr($value, $data): string
    {
        return [1 => '相关文章', 2 => '平台解答', 3 => '资源分享'][(int)($data['cate'] ?? 0)] ?? '文章';
    }

    public function getDateAttr($value, $data): string
    {
        $time = (int)($data['publish_time'] ?? 0) ?: (int)($data['create_time'] ?? 0);
        return $time > 0 ? date('Y-m-d', $time) : '-';
    }

    public function getTitleInitialAttr($value, $data): string
    {
        $title = (string)($data['title'] ?? '');
        return $title !== '' ? mb_substr($title, 0, 1) : '-';
    }
}
