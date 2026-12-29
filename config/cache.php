<?php

// +----------------------------------------------------------------------
// | 缓存设置
// +----------------------------------------------------------------------
return [
    // 默认缓存驱动：可在后台「系统配置 - 缓存设置」切换，实际取值来自 .env 的 CACHE_DRIVER
    // 缺省用文件缓存，避免服务器未装 Redis / 未填密码时首页直接 500
    'default' => env('CACHE_DRIVER', 'file'),

    // 缓存连接方式配置
    'stores'  => [
        'file' => [
            // 驱动方式
            'type'       => 'File',
            // 缓存保存目录
            'path'       => '',
            // 缓存前缀
            'prefix'     => 'EA8TP', // 主要是为了区分不同版本安装后数据的残留
            // 缓存有效期 0表示永久缓存
            'expire'     => 0,
            // 缓存标签前缀
            'tag_prefix' => 'tag:',
            // 序列化机制 例如 ['serialize', 'unserialize']
            'serialize'  => [],
        ],
        'redis' => [
            'type'       => 'redis',
            'host'       => env('REDIS_HOST', '127.0.0.1'),
            'port'       => env('REDIS_PORT', 6379),
            'password'   => env('REDIS_PASSWORD', ''),
            'select'     => (int)env('REDIS_DATABASE', 0),
            'timeout'    => 0,
            'persistent' => false,
            'expire'     => 0,
            'prefix'     => env('REDIS_PREFIX', 'qike:'),
            'tag_prefix' => 'tag:',
        ],
        // 更多的缓存连接
    ],
];
