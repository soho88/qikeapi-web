<?php

namespace app\common\service;

use app\admin\model\ApiConfig as ApiConfigModel;
use think\facade\Db;

/**
 * 调用日志队列（Redis List，失败自动回退同步落库）
 */
class LogQueue
{
    public const QUEUE_KEY = 'qike:api:log:queue';

    public static function push(array $log): void
    {
        if (self::asyncEnabled()) {
            try {
                $redis = self::connection();
                $redis->lPush(self::QUEUE_KEY, json_encode($log, JSON_UNESCAPED_UNICODE));
                return;
            } catch (\Throwable) {
                // 队列不可用时回退同步写入，保证日志不丢
            }
        }
        try {
            Db::name('api_log')->insert($log);
        } catch (\Throwable $e) {
            // 兼容旧表结构：app_key 字段若仍是 varchar(32)，截断后重试，避免日志静默丢失
            $log['app_key'] = mb_substr((string)($log['app_key'] ?? ''), 0, 32);
            Db::name('api_log')->insert($log);
        }
    }

    public static function popBatch(int $limit = 500): array
    {
        $redis = self::connection();
        $rows  = [];
        for ($i = 0; $i < $limit; $i++) {
            $item = $redis->rPop(self::QUEUE_KEY);
            if ($item === false || $item === null) break;
            $row = json_decode((string)$item, true);
            if (is_array($row)) $rows[] = $row;
        }
        return $rows;
    }

    public static function asyncEnabled(): bool
    {
        $value = ApiConfigModel::where(['group' => 'base', 'name' => 'log_async'])->value('value');
        return (string)$value === '1';
    }

    public static function connection(): \Redis
    {
        if (!extension_loaded('redis')) {
            throw new \RuntimeException('PHP 未安装 redis 扩展');
        }
        $redis = new \Redis();
        $ok    = $redis->connect((string)env('REDIS_HOST', '127.0.0.1'), (int)env('REDIS_PORT', 6379), 2.0);
        if (!$ok) throw new \RuntimeException('Redis 连接失败');
        $password = (string)env('REDIS_PASSWORD', '');
        if ($password !== '') $redis->auth($password);
        $db = (int)env('REDIS_DATABASE', 0);
        if ($db > 0) $redis->select($db);
        return $redis;
    }
}
