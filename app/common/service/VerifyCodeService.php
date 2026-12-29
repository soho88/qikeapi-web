<?php

namespace app\common\service;

use think\facade\Cache;

/**
 * 验证码生成、发送与校验（60 秒防刷、每日上限、5 次错误锁定）
 */
class VerifyCodeService
{
    public const TTL        = 600;
    public const RESEND_GAP = 60;
    public const DAILY_MAX  = 10;
    public const MAX_TRIES  = 5;

    /**
     * 发送验证码
     * @param string $scene   register|forgot|bind_email|bind_mobile
     * @param string $target  邮箱或手机号
     * @param string $channel email|sms
     */
    public static function send(string $scene, string $target, string $channel): void
    {
        $target = strtolower(trim($target));
        if ($target === '') throw new \RuntimeException('接收地址不能为空');

        $lockKey = 'vcode:lock:' . $scene . ':' . $target;
        if (Cache::get($lockKey)) throw new \RuntimeException('发送过于频繁，请稍后再试');

        $dayKey = 'vcode:day:' . $scene . ':' . $target;
        $count  = (int)Cache::get($dayKey, 0);
        if ($count >= self::DAILY_MAX) throw new \RuntimeException('今日发送次数已达上限');

        $code = (string)random_int(100000, 999999);

        if ($channel === 'email') {
            EmailService::sendCode($target, $code, $scene);
        } elseif ($channel === 'sms') {
            SmsService::sendCode($target, $code, $scene);
        } else {
            throw new \RuntimeException('不支持的发送通道');
        }

        Cache::set('vcode:' . $scene . ':' . $target, [
            'hash'  => hash('sha256', $code . '|' . $scene . '|' . $target),
            'tries' => 0,
        ], self::TTL);
        Cache::set($lockKey, 1, self::RESEND_GAP);
        Cache::set($dayKey, $count + 1, 86400);
    }

    /**
     * 校验验证码（成功即销毁）
     */
    public static function verify(string $scene, string $target, string $code): bool
    {
        $target = strtolower(trim($target));
        $key    = 'vcode:' . $scene . ':' . $target;
        $data   = Cache::get($key);
        if (!is_array($data) || empty($data['hash'])) return false;

        $tries = (int)($data['tries'] ?? 0) + 1;
        if ($tries > self::MAX_TRIES) {
            Cache::delete($key);
            return false;
        }

        if (!hash_equals((string)$data['hash'], hash('sha256', trim($code) . '|' . $scene . '|' . $target))) {
            $data['tries'] = $tries;
            $remain = max(1, self::TTL - self::RESEND_GAP);
            Cache::set($key, $data, $remain);
            return false;
        }

        Cache::delete($key);
        return true;
    }

    public static function clear(string $scene, string $target): void
    {
        Cache::delete('vcode:' . $scene . ':' . strtolower(trim($target)));
    }
}
