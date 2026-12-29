<?php

namespace app\common\service;

use AlibabaCloud\SDK\Dysmsapi\V20170525\Dysmsapi;
use AlibabaCloud\SDK\Dysmsapi\V20170525\Models\SendSmsRequest;
use app\admin\model\ApiConfig as ApiConfigModel;
use Darabonba\OpenApi\Models\Config as OpenApiConfig;

/**
 * 短信发送服务（当前支持阿里云短信）
 */
class SmsService
{
    public static function config(): array
    {
        $map = [];
        foreach (ApiConfigModel::where('group', 'sms')->select() as $row) {
            $map[$row->name] = $row->value;
        }
        return $map;
    }

    public static function enabled(): bool
    {
        return (string)(self::config()['sms_enabled'] ?? '0') === '1';
    }

    /**
     * 使用已保存配置发送验证码
     */
    public static function sendCode(string $mobile, string $code, string $scene = ''): void
    {
        self::sendCodeWithConfig(self::config(), $mobile, $code, $scene);
    }

    /**
     * 使用指定配置发送（后台“测试短信”用当前表单值）
     */
    public static function sendCodeWithConfig(array $cfg, string $mobile, string $code, string $scene = ''): void
    {
        $templateCode = trim((string)($cfg['sms_template_code'] ?? ''));
        try {
            if (!preg_match('/^1[3-9]\d{9}$/', $mobile)) {
                throw new \RuntimeException('手机号格式不正确');
            }
            $accessKeyId     = trim((string)($cfg['sms_access_key_id'] ?? ''));
            $accessKeySecret = (string)($cfg['sms_access_key_secret'] ?? '');
            $signName        = trim((string)($cfg['sms_sign_name'] ?? ''));
            if ($accessKeyId === '' || $accessKeySecret === '' || $signName === '' || $templateCode === '') {
                throw new \RuntimeException('短信配置不完整，请填写 AccessKey、签名和模板 CODE');
            }

            $config = new OpenApiConfig([
                'accessKeyId'     => $accessKeyId,
                'accessKeySecret' => $accessKeySecret,
            ]);
            $config->endpoint = 'dysmsapi.aliyuncs.com';

            $client  = new Dysmsapi($config);
            $request = new SendSmsRequest();
            $request->phoneNumbers  = $mobile;
            $request->signName      = $signName;
            $request->templateCode  = $templateCode;
            $request->templateParam = json_encode(['code' => $code], JSON_UNESCAPED_UNICODE);

            $response = $client->sendSms($request);
            $body     = $response->body ?? null;
            if (!$body || (string)($body->code ?? '') !== 'OK') {
                throw new \RuntimeException('短信发送失败：' . (string)($body->message ?? '未知错误'));
            }
        } catch (\Throwable $e) {
            SendLogService::record('sms', $scene, $mobile, $templateCode, '短信发送', 0, $e->getMessage());
            throw $e;
        }
        SendLogService::record('sms', $scene, $mobile, $templateCode, '短信发送', 1);
    }
}
