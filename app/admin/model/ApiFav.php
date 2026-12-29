<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiFav extends TimeModel
{
    protected $name = 'api_fav';

    protected function getOptions(): array
    {
        return [
            'autoWriteTimestamp' => true,
            'createTime'         => 'create_time',
            'updateTime'         => false,
            'deleteTime'         => false,
        ];
    }
}
