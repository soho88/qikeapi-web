<?php

namespace app\common\service;

use app\admin\model\SendLog as SendLogModel;

/**
 * 邮件/短信发送审计
 */
class SendLogService
{
    public static function record(
        string $channel,
        string $scene,
        string $target,
        string $subject,
        string $content,
        int $status,
        string $error = ''
    ): void {
        try {
            $userId = 0;
            try {
                $front = \think\facade\Session::get('front_user');
                if (is_array($front) && !empty($front['id'])) $userId = (int)$front['id'];
                if ($userId === 0) {
                    $admin = \think\facade\Session::get('admin');
                    if (is_array($admin) && !empty($admin['id'])) $userId = (int)$admin['id'];
                }
            } catch (\Throwable) {
            }

            $ip = '';
            try {
                $ip = (string)request()->ip();
            } catch (\Throwable) {
            }

            SendLogModel::create([
                'channel'     => $channel,
                'scene'       => $scene,
                'target'      => mb_substr($target, 0, 190),
                'subject'     => mb_substr($subject, 0, 190),
                'content'     => mb_substr($content, 0, 1000),
                'status'      => $status,
                'error'       => mb_substr($error, 0, 500),
                'ip'          => $ip,
                'user_id'     => $userId,
                'create_time' => time(),
            ]);
        } catch (\Throwable) {
            // 审计失败不影响业务
        }
    }
}
