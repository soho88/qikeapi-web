<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiCategory extends TimeModel
{
    protected $name = 'api_category';

    protected function getOptions(): array
    {
        return [
            'autoWriteTimestamp' => true,
            'createTime'         => 'create_time',
            'updateTime'         => 'update_time',
            'deleteTime'         => 'delete_time',
        ];
    }
}
