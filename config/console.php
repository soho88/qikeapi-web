<?php
// +----------------------------------------------------------------------
// | 控制台配置
// +----------------------------------------------------------------------
return [

    // 指令定义
    'commands' => [
        'curd' => 'app\common\command\Curd',
        'crud' => 'app\common\command\Curd',
        'node' => 'app\common\command\Node',
        'consume-api-log' => 'app\common\command\ConsumeApiLog',
        'clean-api-log' => 'app\common\command\CleanApiLog',
        'clean-balance-log' => 'app\common\command\CleanBalanceLog',
    ],

];
