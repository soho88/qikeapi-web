<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class ApiTicketReply extends TimeModel
{
    protected $name = 'ticket_reply';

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
