<?php

namespace app\common\service;

use app\admin\model\ApiConfig as ApiConfigModel;

/**
 * 支付宝电脑网站支付（RSA2，直连官方网关，不依赖第三方 SDK）
 */
class AlipayPayService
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
        return (string)(self::config()['alipay_enabled'] ?? '0') === '1';
    }

    /**
     * 生成电脑网站支付跳转地址
     */
    public static function pagePayUrl(string $orderNo, string $subject, string $amount, string $notifyUrl, string $returnUrl): string
    {
        $cfg = self::config();
        $biz = [
            'out_trade_no' => $orderNo,
            'product_code' => 'FAST_INSTANT_TRADE_PAY',
            'total_amount' => number_format((float)$amount, 2, '.', ''),
            'subject'      => $subject,
        ];
        $params = [
            'app_id'      => (string)($cfg['alipay_app_id'] ?? ''),
            'method'      => 'alipay.trade.page.pay',
            'format'      => 'JSON',
            'charset'     => 'utf-8',
            'sign_type'   => 'RSA2',
            'timestamp'   => date('Y-m-d H:i:s'),
            'version'     => '1.0',
            'notify_url'  => $notifyUrl,
            'return_url'  => $returnUrl,
            'biz_content' => json_encode($biz, JSON_UNESCAPED_UNICODE),
        ];
        $params['sign'] = self::sign($params, (string)($cfg['alipay_private_key'] ?? ''));
        return 'https://openapi.alipay.com/gateway.do?' . http_build_query($params);
    }

    /**
     * 校验支付宝异步通知
     */
    public static function verifyNotify(array $post): bool
    {
        if (empty($post['sign'])) return false;
        $sign = (string)$post['sign'];
        unset($post['sign'], $post['sign_type']);
        ksort($post);
        $pairs = [];
        foreach ($post as $k => $v) {
            if ($v === '' || $v === null) continue;
            $pairs[] = $k . '=' . $v;
        }
        $signString = implode('&', $pairs);
        $publicKey  = (string)(self::config()['alipay_public_key'] ?? '');
        if ($publicKey === '') return false;
        $key = self::formatKey($publicKey, 'PUBLIC');
        $ok  = openssl_verify($signString, base64_decode($sign), $key, OPENSSL_ALGO_SHA256);
        return $ok === 1;
    }

    /**
     * 当面付：预下单生成二维码内容（alipay.trade.precreate）
     */
    public static function precreate(string $orderNo, string $subject, string $amount, string $notifyUrl): string
    {
        $biz = [
            'out_trade_no'    => $orderNo,
            'total_amount'    => number_format((float)$amount, 2, '.', ''),
            'subject'         => $subject,
            'timeout_express' => '15m',
        ];
        $data = self::request('alipay.trade.precreate', $biz, $notifyUrl);
        $qr   = (string)($data['qr_code'] ?? '');
        if ($qr === '') throw new \RuntimeException('支付宝未返回当面付二维码');
        return $qr;
    }

    /**
     * 调用支付宝 OpenAPI（JSON 响应）
     */
    private static function request(string $method, array $biz, string $notifyUrl = ''): array
    {
        $cfg        = self::config();
        $appId      = trim((string)($cfg['alipay_app_id'] ?? ''));
        $privateKey = (string)($cfg['alipay_private_key'] ?? '');
        if ($appId === '' || $privateKey === '') throw new \RuntimeException('支付宝配置不完整');

        $params = [
            'app_id'      => $appId,
            'method'      => $method,
            'format'      => 'JSON',
            'charset'     => 'utf-8',
            'sign_type'   => 'RSA2',
            'timestamp'   => date('Y-m-d H:i:s'),
            'version'     => '1.0',
            'biz_content' => json_encode($biz, JSON_UNESCAPED_UNICODE),
        ];
        if ($notifyUrl !== '') $params['notify_url'] = $notifyUrl;
        $params['sign'] = self::sign($params, $privateKey);

        $ch = curl_init('https://openapi.alipay.com/gateway.do');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($params),
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded;charset=utf-8'],
        ]);
        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);
        if ($response === false) throw new \RuntimeException('支付宝请求失败：' . $error);

        $json = json_decode((string)$response, true);
        if (!is_array($json)) throw new \RuntimeException('支付宝返回格式异常');
        $key  = str_replace('.', '_', $method) . '_response';
        $data = $json[$key] ?? null;
        if (!is_array($data)) {
            $errorData = $json['error_response'] ?? [];
            throw new \RuntimeException((string)($errorData['sub_msg'] ?? $errorData['msg'] ?? '支付宝返回异常'));
        }
        if ((string)($data['code'] ?? '') !== '10000') {
            throw new \RuntimeException((string)($data['sub_msg'] ?? $data['msg'] ?? '支付宝接口调用失败'));
        }
        return $data;
    }

    private static function sign(array $params, string $privateKey): string
    {
        ksort($params);
        $pairs = [];
        foreach ($params as $k => $v) {
            if ($v === '' || $v === null) continue;
            $pairs[] = $k . '=' . $v;
        }
        $signString = implode('&', $pairs);
        $key = self::formatKey($privateKey, 'PRIVATE');
        openssl_sign($signString, $signature, $key, OPENSSL_ALGO_SHA256);
        return base64_encode($signature);
    }

    private static function formatKey(string $key, string $type): string
    {
        $key = trim($key);
        if (str_contains($key, '-----BEGIN')) return $key;
        $body = chunk_split(preg_replace('/\s+/', '', $key), 64, "\n");
        return "-----BEGIN {$type} KEY-----\n{$body}-----END {$type} KEY-----\n";
    }
}
