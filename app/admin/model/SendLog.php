<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class SendLog extends TimeModel
{
    protected $name = 'send_log';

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
