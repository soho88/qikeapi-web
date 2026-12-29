<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class InviteCommission extends TimeModel
{
    protected $name = 'invite_commission';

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
