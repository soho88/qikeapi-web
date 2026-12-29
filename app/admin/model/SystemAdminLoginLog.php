<?php

namespace app\admin\model;

use app\common\model\TimeModel;

class SystemAdminLoginLog extends TimeModel
{
    protected $name = 'admin_login_log';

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
