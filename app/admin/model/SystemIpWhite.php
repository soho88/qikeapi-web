<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class SystemIpWhite extends TimeModel
{
    protected $name = 'system_ip_white';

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
