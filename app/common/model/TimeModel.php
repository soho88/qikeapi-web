<?php

namespace app\common\model;

use think\Model;
use think\model\concern\SoftDelete;

class TimeModel extends Model
{

    use SoftDelete;

    protected function getOptions(): array
    {
        return [
            'autoWriteTimestamp' => true,
            'createTime'         => 'create_time',
            'updateTime'         => 'update_time',
            'deleteTime'         => false,
        ];
    }

}