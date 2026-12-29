<?php

namespace app\common\service;

use app\admin\model\ApiConfig as ApiConfigModel;

/**
 * 微信支付 APIv3（Native 扫码）
 */
class WechatPayService
{
    public static function config(): array
    {
        $map = [];
        foreach (ApiConfigModel::where('group', 'pay')->select() as $row) {
            $map[$row->name] = $row->value;
        }
        return $map;
    }

    public static function enabled(): bool
    {
        return (string)(self::config()['wechat_enabled'] ?? '0') === '1';
    }

    /**
     * Native 下单，返回二维码链接
     */
    public static function nativePay(string $orderNo, string $subject, string $amount, string $notifyUrl): string
    {
        $cfg  = self::config();
        $body = json_encode([
            'appid'        => (string)($cfg['wechat_app_id'] ?? ''),
            'mchid'        => (string)($cfg['wechat_mch_id'] ?? ''),
            'description'  => $subject,
            'out_trade_no' => $orderNo,
            'notify_url'   => $notifyUrl,
            'amount'       => [
                'total'    => (int)round((float)$amount * 100),
                'currency' => 'CNY',
            ],
        ], JSON_UNESCAPED_UNICODE);

        $path = '/v3/pay/transactions/native';
        $resp = self::request('POST', $path, $body, $cfg);
        $data = json_decode($resp, true);
        if (empty($data['code_url'])) {
            throw new \RuntimeException('微信下单失败：' . ($data['message'] ?? $resp));
        }
        return (string)$data['code_url'];
    }

    /**
     * 解密支付通知资源
     * @return array 解密后的通知内容
     */
    public static function decryptNotify(string $body): array
    {
        $payload = json_decode($body, true);
        if (!is_array($payload) || empty($payload['resource'])) {
            throw new \RuntimeException('通知数据格式错误');
        }
        $resource = $payload['resource'];
        $key  = (string)(self::config()['wechat_api_v3_key'] ?? '');
        $data = base64_decode((string)($resource['ciphertext'] ?? ''));
        $nonce = (string)($resource['nonce'] ?? '');
        $aad   = (string)($resource['associated_data'] ?? '');
        $tag   = substr($data, -16);
        $cipher = substr($data, 0, -16);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, $aad);
        if ($plain === false) throw new \RuntimeException('通知解密失败');
        $result = json_decode($plain, true);
        if (!is_array($result)) throw new \RuntimeException('通知内容解析失败');
        return $result;
    }

    /**
     * 校验微信支付回调签名（平台证书，APIv3）
     * @param array $headers 请求头（不区分大小写）
     */
    public static function verifyNotifySignature(array $headers, string $body): bool
    {
        $cfg = self::config();
        $cert = trim((string)($cfg['wechat_platform_cert'] ?? ''));
        if ($cert === '') {
            throw new \RuntimeException('未配置微信支付平台证书，无法验签');
        }

        $get = static function (array $headers, string $name): string {
            foreach ($headers as $key => $value) {
                if (strcasecmp((string)$key, $name) === 0) return (string)$value;
            }
            return '';
        };

        $timestamp = $get($headers, 'Wechatpay-Timestamp');
        $nonce     = $get($headers, 'Wechatpay-Nonce');
        $signature = $get($headers, 'Wechatpay-Signature');
        $serial    = $get($headers, 'Wechatpay-Serial');
        if ($timestamp === '' || $nonce === '' || $signature === '') return false;

        // 防重放：时间戳偏差不超过 5 分钟
        if (abs(time() - (int)$timestamp) > 300) return false;

        $expectSerial = trim((string)($cfg['wechat_platform_serial'] ?? ''));
        if ($expectSerial !== '' && strcasecmp($expectSerial, $serial) !== 0) return false;

        $message = $timestamp . "\n" . $nonce . "\n" . $body . "\n";
        if (!str_contains($cert, '-----BEGIN')) {
            $cert = "-----BEGIN CERTIFICATE-----\n" . chunk_split(preg_replace('/\s+/', '', $cert), 64, "\n") . "-----END CERTIFICATE-----\n";
        }
        return openssl_verify($message, base64_decode($signature), $cert, OPENSSL_ALGO_SHA256) === 1;
    }

    private static function request(string $method, string $path, string $body, array $cfg): string
    {
        $mchId     = (string)($cfg['wechat_mch_id'] ?? '');
        $serialNo  = (string)($cfg['wechat_serial_no'] ?? '');
        $privateKey = (string)($cfg['wechat_private_key'] ?? '');
        if ($mchId === '' || $serialNo === '' || $privateKey === '') {
            throw new \RuntimeException('微信支付配置不完整');
        }

        $timestamp = (string)time();
        $nonce     = bin2hex(random_bytes(16));
        $message   = $method . "\n" . $path . "\n" . $timestamp . "\n" . $nonce . "\n" . $body . "\n";
        $key       = str_contains($privateKey, '-----BEGIN') ? $privateKey : "-----BEGIN PRIVATE KEY-----\n" . chunk_split(preg_replace('/\s+/', '', $privateKey), 64, "\n") . "-----END PRIVATE KEY-----\n";
        openssl_sign($message, $signature, $key, OPENSSL_ALGO_SHA256);
        $auth = sprintf(
            'WECHATPAY2-SHA256-RSA2048 mchid="%s",nonce_str="%s",timestamp="%s",serial_no="%s",signature="%s"',
            $mchId, $nonce, $timestamp, $serialNo, base64_encode($signature)
        );

        $ch = curl_init('https://api.mch.weixin.qq.com' . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => $method === 'POST',
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: ' . $auth,
                'User-Agent: qike-api/1.0',
            ],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($resp === false) throw new \RuntimeException('微信请求失败：' . $err);
        return (string)$resp;
    }
}
