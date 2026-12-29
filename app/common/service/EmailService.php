<?php

namespace app\common\service;

use app\admin\model\ApiConfig as ApiConfigModel;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * 邮件发送服务（SMTP）
 */
class EmailService
{
    public static function config(): array
    {
        $map = [];
        foreach (ApiConfigModel::where('group', 'mail')->select() as $row) {
            $map[$row->name] = $row->value;
        }
        return $map;
    }

    public static function enabled(): bool
    {
        return (string)(self::config()['mail_enabled'] ?? '0') === '1';
    }

    /**
     * 使用已保存的配置发送
     */
    public static function send(string $to, string $subject, string $html, string $text = '', string $scene = ''): void
    {
        self::sendWithConfig(self::config(), $to, $subject, $html, $text, $scene);
    }

    /**
     * 使用指定配置发送（后台“测试邮件”用当前表单值）
     */
    public static function sendWithConfig(array $cfg, string $to, string $subject, string $html, string $text = '', string $scene = ''): void
    {
        try {
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('收件邮箱格式不正确');
            }
            $host = trim((string)($cfg['mail_host'] ?? ''));
            $user = trim((string)($cfg['mail_username'] ?? ''));
            $pass = (string)($cfg['mail_password'] ?? '');
            $from = trim((string)($cfg['mail_from'] ?? '')) ?: $user;
            if ($host === '' || $user === '' || $pass === '' || $from === '') {
                throw new \RuntimeException('SMTP 配置不完整，请先填写主机、账号、授权码和发件地址');
            }

            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $user;
            $mail->Password   = $pass;
            $mail->Port       = (int)($cfg['mail_port'] ?? 465);
            $encryption       = (string)($cfg['mail_encryption'] ?? 'ssl');
            $mail->SMTPSecure = $encryption === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
            $mail->CharSet    = 'UTF-8';
            $mail->Timeout    = 15;
            $mail->setFrom($from, (string)($cfg['mail_from_name'] ?? ''));
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $text !== '' ? $text : strip_tags($html);
            $mail->send();
        } catch (\Throwable $e) {
            SendLogService::record('email', $scene, $to, $subject, '邮件发送', 0, $e->getMessage());
            throw $e;
        }
        SendLogService::record('email', $scene, $to, $subject, '邮件发送', 1);
    }

    /**
     * 发送验证码邮件
     */
    public static function sendCode(string $to, string $code, string $scene = 'register'): void
    {
        $siteName = siteName();
        $sceneMap = [
            'register'   => '注册验证码',
            'forgot'     => '找回密码验证码',
            'bind_email' => '邮箱绑定验证码',
        ];
        $title = $sceneMap[$scene] ?? '验证码';
        $html  = '<div style="max-width:520px;margin:0 auto;padding:24px;border:1px solid #eee;border-radius:8px;font-family:Arial,\'Microsoft YaHei\',sans-serif;color:#333">'
            . '<h2 style="margin:0 0 16px;font-size:18px">' . htmlspecialchars($siteName) . ' · ' . $title . '</h2>'
            . '<p style="line-height:1.8;color:#555">您的验证码是：</p>'
            . '<div style="font-size:32px;font-weight:700;letter-spacing:4px;color:#2d8cf0;margin:18px 0">' . $code . '</div>'
            . '<p style="line-height:1.8;color:#888;font-size:13px">验证码 10 分钟内有效，请勿泄露给他人。如非本人操作，请忽略本邮件。</p>'
            . '</div>';
        self::send($to, $siteName . ' - ' . $title, $html, '您的验证码是：' . $code . '，10 分钟内有效。', $scene);
    }
}
