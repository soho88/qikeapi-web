<?php

namespace app\common\service;

use app\admin\model\ApiConfig as ApiConfigModel;

/**
 * 支付宝实名认证（alipay.user.certify.open.*）
 */
class AlipayCertifyService
{
    private const GATEWAY = 'https://openapi.alipay.com/gateway.do';

    public static function config(): array
    {
        $map = [];
        foreach (ApiConfigModel::where('group', 'certify')->select() as $row) {
            $map[$row->name] = $row->value;
        }
        return $map;
    }

    public static function enabled(): bool
    {
        return (string)(self::config()['alipay_certify_enabled'] ?? '0') === '1';
    }

    /**
     * 初始化认证，返回 certify_id
     */
    public static function initialize(string $outerOrderNo, string $certName, string $certNo, string $returnUrl): string
    {
        $identity = json_encode([
            'identity_type' => 'CERT_INFO',
            'cert_type'     => 'IDENTITY_CARD',
            'cert_name'     => $certName,
            'cert_no'       => $certNo,
        ], JSON_UNESCAPED_UNICODE);
        $merchant = json_encode(['return_url' => $returnUrl], JSON_UNESCAPED_UNICODE);

        $data = self::request('alipay.user.certify.open.initialize', [
            'outer_order_no'  => $outerOrderNo,
            'biz_code'        => 'FACE',
            'identity_param'  => $identity,
            'merchant_config' => $merchant,
        ]);

        $certifyId = (string)($data['certify_id'] ?? '');
        if ($certifyId === '') throw new \RuntimeException('支付宝未返回 certify_id');
        return $certifyId;
    }

    /**
     * 生成用户认证链接（扫码/跳转）
     * 说明：alipay.user.certify.open.certify 是页面接口，签名后直接拼成网关 URL 即为认证地址
     */
    public static function certifyUrl(string $certifyId): string
    {
        $cfg = self::config();
        $appId      = trim((string)($cfg['alipay_certify_app_id'] ?? ''));
        $privateKey = (string)($cfg['alipay_certify_private_key'] ?? '');
        if ($appId === '' || $privateKey === '') throw new \RuntimeException('实名认证支付宝配置不完整');

        $params = [
            'app_id'      => $appId,
            'method'      => 'alipay.user.certify.open.certify',
            'format'      => 'JSON',
            'charset'     => 'utf-8',
            'sign_type'   => 'RSA2',
            'timestamp'   => date('Y-m-d H:i:s'),
            'version'     => '1.0',
            'biz_content' => json_encode(['certify_id' => $certifyId], JSON_UNESCAPED_UNICODE),
        ];
        ksort($params);
        $pairs = [];
        foreach ($params as $k => $v) {
            if ($v === '' || $v === null) continue;
            $pairs[] = $k . '=' . $v;
        }
        openssl_sign(implode('&', $pairs), $signature, self::formatKey($privateKey, 'PRIVATE'), OPENSSL_ALGO_SHA256);
        $params['sign'] = base64_encode($signature);
        return self::GATEWAY . '?' . http_build_query($params);
    }

    /**
     * 查询认证结果
     * @return array{passed: bool, raw: array}
     */
    public static function query(string $certifyId): array
    {
        $data = self::request('alipay.user.certify.open.query', [
            'certify_id' => $certifyId,
        ]);
        $passed = in_array((string)($data['passed'] ?? ''), ['T', 'true', '1'], true);
        return ['passed' => $passed, 'raw' => $data];
    }

    /**
     * 校验支付宝异步通知签名（使用实名认证应用公钥）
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
        $publicKey = (string)(self::config()['alipay_certify_public_key'] ?? '');
        if ($publicKey === '') return false;
        return openssl_verify(implode('&', $pairs), base64_decode($sign), self::formatKey($publicKey, 'PUBLIC'), OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * 调用支付宝 OpenAPI
     */
    private static function request(string $method, array $biz): array
    {
        $cfg = self::config();
        $appId      = trim((string)($cfg['alipay_certify_app_id'] ?? ''));
        $privateKey = (string)($cfg['alipay_certify_private_key'] ?? '');
        if ($appId === '' || $privateKey === '') throw new \RuntimeException('实名认证支付宝配置不完整');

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
        ksort($params);
        $pairs = [];
        foreach ($params as $k => $v) {
            if ($v === '' || $v === null) continue;
            $pairs[] = $k . '=' . $v;
        }
        openssl_sign(implode('&', $pairs), $signature, self::formatKey($privateKey, 'PRIVATE'), OPENSSL_ALGO_SHA256);
        $params['sign'] = base64_encode($signature);

        $ch = curl_init(self::GATEWAY);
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

    private static function formatKey(string $key, string $type): string
    {
        $key = trim($key);
        if (str_contains($key, '-----BEGIN')) return $key;
        $body = chunk_split(preg_replace('/\s+/', '', $key), 64, "\n");
        return "-----BEGIN {$type} KEY-----\n{$body}-----END {$type} KEY-----\n";
    }
}
