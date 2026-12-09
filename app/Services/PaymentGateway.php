<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SysConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 支付渠道适配器：mock / live
 *
 * 配置优先级：SysConfig(pay_*) > config/payment.php
 * live 下单：使用 Guzzle 直连微信 V3 Native / 支付宝预下单（RSA2），无需额外 composer 包。
 */
class PaymentGateway
{
    protected function cfg(string $sysKey, string $configKey, $default = '')
    {
        $fromDb = SysConfig::getValue($sysKey, '');
        if ($fromDb !== '') {
            return $fromDb;
        }
        return config($configKey, $default);
    }

    public function isMockMode(): bool
    {
        $mode = strtolower((string) $this->cfg('pay_mode', 'payment.mode', 'mock'));
        return $mode !== 'live';
    }

    public function createWechat(Order $order, string $payOrderNo): array
    {
        $expireMinutes = (int) config('payment.order.expire_minutes', 30);
        if ($this->isMockMode()) {
            return $this->mockCreate($order, $payOrderNo, Order::PAY_WECHAT, $expireMinutes);
        }

        $appId = (string) $this->cfg('pay_wechat_app_id', 'payment.wechat.app_id');
        $mchId = (string) $this->cfg('pay_wechat_mch_id', 'payment.wechat.mch_id');
        $notifyUrl = (string) $this->cfg('pay_wechat_notify_url', 'payment.wechat.notify_url');
        $serial = (string) $this->cfg('pay_wechat_serial_no', 'payment.wechat.serial_no', '');
        $keyPath = (string) $this->cfg('pay_wechat_key_path', 'payment.wechat.key_path', '');

        if ($appId === '' || $mchId === '') {
            throw new \RuntimeException('微信支付 live 缺少 AppID/商户号，请在后台支付配置完善');
        }
        if ($notifyUrl === '') {
            throw new \RuntimeException('微信支付 live 缺少回调 URL（pay_wechat_notify_url）');
        }
        if ($keyPath === '' || !is_readable($keyPath)) {
            throw new \RuntimeException('微信支付 live 需要可读的商户私钥文件路径（pay_wechat_key_path）');
        }
        if ($serial === '') {
            throw new \RuntimeException('微信支付 live 需要商户证书序列号（pay_wechat_serial_no）');
        }

        $body = [
            'appid' => $appId,
            'mchid' => $mchId,
            'description' => '订单' . $order->order_no,
            'out_trade_no' => $payOrderNo,
            'notify_url' => $notifyUrl,
            'amount' => [
                'total' => (int) round(((float) $order->pay_amount) * 100),
                'currency' => 'CNY',
            ],
        ];
        $json = json_encode($body, JSON_UNESCAPED_UNICODE);

        $path = '/v3/pay/transactions/native';
        $response = $this->wechatV3Request('POST', $path, $json, $mchId, $serial, $keyPath);

        if (!($response['code_url'] ?? null)) {
            Log::error('微信 Native 下单失败', ['pay_order_no' => $payOrderNo, 'response' => $response]);
            throw new \RuntimeException('微信下单失败：' . ($response['message'] ?? json_encode($response, JSON_UNESCAPED_UNICODE)));
        }

        return [
            'pay_channel' => Order::PAY_WECHAT,
            'pay_order_no' => $payOrderNo,
            'amount' => (float) $order->pay_amount,
            'qr_code' => $response['code_url'],
            'pay_url' => $response['code_url'],
            'expire_time' => now()->addMinutes($expireMinutes)->toIso8601String(),
            'mock' => false,
            'live' => true,
        ];
    }

    public function createAlipay(Order $order, string $payOrderNo): array
    {
        $expireMinutes = (int) config('payment.order.expire_minutes', 30);
        if ($this->isMockMode()) {
            return $this->mockCreate($order, $payOrderNo, Order::PAY_ALIPAY, $expireMinutes);
        }

        $appId = (string) $this->cfg('pay_alipay_app_id', 'payment.alipay.app_id');
        $privateKey = (string) $this->cfg('pay_alipay_private_key', 'payment.alipay.private_key');
        $notifyUrl = (string) $this->cfg('pay_alipay_notify_url', 'payment.alipay.notify_url');
        $gateway = (string) $this->cfg('pay_alipay_gateway', 'payment.alipay.gateway', 'https://openapi.alipay.com/gateway.do');

        if ($appId === '' || $privateKey === '') {
            throw new \RuntimeException('支付宝 live 缺少 AppID/应用私钥，请在后台支付配置完善');
        }
        if ($notifyUrl === '') {
            throw new \RuntimeException('支付宝 live 缺少异步回调 URL（pay_alipay_notify_url）');
        }

        $bizContent = json_encode([
            'out_trade_no' => $payOrderNo,
            'total_amount' => number_format((float) $order->pay_amount, 2, '.', ''),
            'subject' => '订单' . $order->order_no,
        ], JSON_UNESCAPED_UNICODE);

        $params = [
            'app_id' => $appId,
            'method' => 'alipay.trade.precreate',
            'format' => 'JSON',
            'charset' => 'utf-8',
            'sign_type' => 'RSA2',
            'timestamp' => now()->format('Y-m-d H:i:s'),
            'version' => '1.0',
            'notify_url' => $notifyUrl,
            'biz_content' => $bizContent,
        ];
        $params['sign'] = $this->alipaySign($params, $privateKey);

        $response = Http::asForm()->timeout(15)->post($gateway, $params);
        $data = $response->json();
        $result = $data['alipay_trade_precreate_response'] ?? $data;

        if (($result['code'] ?? '') !== '10000' || empty($result['qr_code'])) {
            Log::error('支付宝预下单失败', ['pay_order_no' => $payOrderNo, 'response' => $data]);
            throw new \RuntimeException('支付宝下单失败：' . ($result['sub_msg'] ?? $result['msg'] ?? '未知错误'));
        }

        return [
            'pay_channel' => Order::PAY_ALIPAY,
            'pay_order_no' => $payOrderNo,
            'amount' => (float) $order->pay_amount,
            'qr_code' => $result['qr_code'],
            'pay_url' => $result['qr_code'],
            'expire_time' => now()->addMinutes($expireMinutes)->toIso8601String(),
            'mock' => false,
            'live' => true,
        ];
    }

    protected function mockCreate(Order $order, string $payOrderNo, int $channel, int $expireMinutes): array
    {
        $base = rtrim((string) config('app.url'), '/');
        if (!app()->runningInConsole()) {
            try {
                $base = rtrim(request()->getSchemeAndHttpHost(), '/');
            } catch (\Throwable $e) {
                // keep config
            }
        }
        $qrCode = $channel === Order::PAY_WECHAT
            ? 'weixin://wxpay/bizpayurl?pr=' . $payOrderNo
            : 'https://qr.alipay.com/' . $payOrderNo;

        $payUrl = $base . '/api/v1/pay/mock-pay?pay_order_no=' . urlencode($payOrderNo)
            . '&amount=' . $order->pay_amount
            . '&channel=' . ($channel === Order::PAY_WECHAT ? 'wechat' : 'alipay');

        return [
            'pay_channel' => $channel,
            'pay_order_no' => $payOrderNo,
            'amount' => (float) $order->pay_amount,
            'qr_code' => $qrCode,
            'pay_url' => $payUrl,
            'expire_time' => now()->addMinutes($expireMinutes)->toIso8601String(),
            'mock' => true,
        ];
    }

    public function verifyCallback(string $channel, array $payload): bool
    {
        if ($this->isMockMode()) {
            $sign = $payload['sign'] ?? '';
            return hash_equals($this->mockSign($payload), (string) $sign);
        }

        $channel = strtolower($channel);
        if (in_array($channel, ['wechat', 'wx', 'weixin'], true)) {
            return $this->verifyWechatV3($payload);
        }
        if (in_array($channel, ['alipay', 'ali'], true)) {
            return $this->verifyAlipay($payload);
        }

        Log::warning('未知支付回调渠道', ['channel' => $channel]);
        return false;
    }

    /**
     * 微信 V3：校验时间戳 + 平台公钥签名（需传入 headers 到 payload）
     * payload 建议含：timestamp, nonce, signature, serial, body(原始报文)
     */
    public function verifyWechatV3(array $payload): bool
    {
        $publicKey = (string) $this->cfg('pay_wechat_platform_public_key', 'payment.wechat.platform_public_key', '');
        $timestamp = (string) ($payload['timestamp'] ?? '');
        $nonce = (string) ($payload['nonce'] ?? '');
        $signature = (string) ($payload['signature'] ?? '');
        $body = (string) ($payload['body'] ?? '');

        if ($publicKey === '' || $timestamp === '' || $nonce === '' || $signature === '') {
            Log::warning('微信 live 验签参数不完整', ['keys' => array_keys($payload)]);
            return false;
        }

        $message = $timestamp . "\n" . $nonce . "\n" . $body . "\n";
        $key = $this->normalizePem($publicKey, 'PUBLIC KEY');
        $ok = openssl_verify($message, base64_decode($signature), $key, OPENSSL_ALGO_SHA256);
        if ($ok !== 1) {
            Log::warning('微信 V3 验签失败');
            return false;
        }
        return true;
    }

    /**
     * 支付宝异步通知：RSA2 验签
     */
    public function verifyAlipay(array $payload): bool
    {
        $publicKey = (string) $this->cfg('pay_alipay_public_key', 'payment.alipay.public_key', '');
        if ($publicKey === '' || empty($payload['sign'])) {
            Log::warning('支付宝 live 验签缺少公钥或 sign');
            return false;
        }

        $sign = $payload['sign'];
        $signType = strtoupper((string) ($payload['sign_type'] ?? 'RSA2'));
        unset($payload['sign'], $payload['sign_type']);
        ksort($payload);
        $pairs = [];
        foreach ($payload as $k => $v) {
            if ($v === '' || $v === null) {
                continue;
            }
            $pairs[] = $k . '=' . $v;
        }
        $content = implode('&', $pairs);
        $key = $this->normalizePem($publicKey, 'PUBLIC KEY');
        $algo = $signType === 'RSA' ? OPENSSL_ALGO_SHA1 : OPENSSL_ALGO_SHA256;
        $ok = openssl_verify($content, base64_decode($sign), $key, $algo);
        if ($ok !== 1) {
            Log::warning('支付宝验签失败');
            return false;
        }
        return true;
    }

    public function mockSign(array $payload): string
    {
        $data = [
            'pay_order_no' => (string) ($payload['pay_order_no'] ?? ''),
            'channel_order_no' => (string) ($payload['channel_order_no'] ?? ''),
            'amount' => number_format((float) ($payload['amount'] ?? 0), 2, '.', ''),
        ];
        ksort($data);
        $secret = config('payment.mock_secret', 'game_sell_mock_pay');
        return hash_hmac('sha256', http_build_query($data), $secret);
    }

    public function queryWechat(Order $order): array
    {
        $local = $this->localQuery($order);
        if ($this->isMockMode() || (int) $order->pay_status === 1) {
            return $local;
        }

        try {
            $mchId = (string) $this->cfg('pay_wechat_mch_id', 'payment.wechat.mch_id');
            $serial = (string) $this->cfg('pay_wechat_serial_no', 'payment.wechat.serial_no', '');
            $keyPath = (string) $this->cfg('pay_wechat_key_path', 'payment.wechat.key_path', '');
            $path = '/v3/pay/transactions/out-trade-no/' . urlencode((string) $order->pay_order_no) . '?mchid=' . urlencode($mchId);
            $remote = $this->wechatV3Request('GET', $path, '', $mchId, $serial, $keyPath);
            return array_merge($local, ['remote' => $remote, 'source' => 'wechat_v3']);
        } catch (\Throwable $e) {
            Log::warning('微信查单失败，返回本地状态', ['order_no' => $order->order_no, 'error' => $e->getMessage()]);
            return $local;
        }
    }

    public function queryAlipay(Order $order): array
    {
        $local = $this->localQuery($order);
        if ($this->isMockMode() || (int) $order->pay_status === 1) {
            return $local;
        }

        try {
            $appId = (string) $this->cfg('pay_alipay_app_id', 'payment.alipay.app_id');
            $privateKey = (string) $this->cfg('pay_alipay_private_key', 'payment.alipay.private_key');
            $gateway = (string) $this->cfg('pay_alipay_gateway', 'payment.alipay.gateway', 'https://openapi.alipay.com/gateway.do');
            $params = [
                'app_id' => $appId,
                'method' => 'alipay.trade.query',
                'format' => 'JSON',
                'charset' => 'utf-8',
                'sign_type' => 'RSA2',
                'timestamp' => now()->format('Y-m-d H:i:s'),
                'version' => '1.0',
                'biz_content' => json_encode(['out_trade_no' => $order->pay_order_no], JSON_UNESCAPED_UNICODE),
            ];
            $params['sign'] = $this->alipaySign($params, $privateKey);
            $data = Http::asForm()->timeout(15)->post($gateway, $params)->json();
            return array_merge($local, ['remote' => $data['alipay_trade_query_response'] ?? $data, 'source' => 'alipay']);
        } catch (\Throwable $e) {
            Log::warning('支付宝查单失败，返回本地状态', ['order_no' => $order->order_no, 'error' => $e->getMessage()]);
            return $local;
        }
    }

    protected function localQuery(Order $order): array
    {
        return [
            'pay_status' => (int) $order->pay_status,
            'pay_time' => $order->pay_time,
            'order_status' => (int) $order->status,
            'pay_order_no' => $order->pay_order_no,
            'source' => 'local',
        ];
    }

    /**
     * @param  float|null  $amount  退款金额（元），null 表示全额
     */
    public function refundWechat(Order $order, string $refundNo, ?float $amount = null): array
    {
        $refundAmount = $this->resolveRefundAmount($order, $amount);

        if ($this->isMockMode()) {
            return [
                'refund_no' => $refundNo,
                'amount' => $refundAmount,
                'status' => 'success',
                'mock' => true,
            ];
        }

        $mchId = (string) $this->cfg('pay_wechat_mch_id', 'payment.wechat.mch_id');
        $serial = (string) $this->cfg('pay_wechat_serial_no', 'payment.wechat.serial_no', '');
        $keyPath = (string) $this->cfg('pay_wechat_key_path', 'payment.wechat.key_path', '');
        $notifyUrl = (string) $this->cfg('pay_wechat_notify_url', 'payment.wechat.notify_url');

        $body = [
            'out_trade_no' => $order->pay_order_no,
            'out_refund_no' => $refundNo,
            'notify_url' => $notifyUrl,
            'amount' => [
                'refund' => (int) round($refundAmount * 100),
                'total' => (int) round(((float) $order->pay_amount) * 100),
                'currency' => 'CNY',
            ],
        ];
        $json = json_encode($body, JSON_UNESCAPED_UNICODE);
        $response = $this->wechatV3Request('POST', '/v3/refund/domestic/refunds', $json, $mchId, $serial, $keyPath);

        return [
            'refund_no' => $refundNo,
            'amount' => $refundAmount,
            'status' => $response['status'] ?? 'processing',
            'mock' => false,
            'live' => true,
            'raw' => $response,
        ];
    }

    /**
     * @param  float|null  $amount  退款金额（元），null 表示全额
     */
    public function refundAlipay(Order $order, string $refundNo, ?float $amount = null): array
    {
        $refundAmount = $this->resolveRefundAmount($order, $amount);

        if ($this->isMockMode()) {
            return [
                'refund_no' => $refundNo,
                'amount' => $refundAmount,
                'status' => 'success',
                'mock' => true,
            ];
        }

        $appId = (string) $this->cfg('pay_alipay_app_id', 'payment.alipay.app_id');
        $privateKey = (string) $this->cfg('pay_alipay_private_key', 'payment.alipay.private_key');
        $gateway = (string) $this->cfg('pay_alipay_gateway', 'payment.alipay.gateway', 'https://openapi.alipay.com/gateway.do');

        $params = [
            'app_id' => $appId,
            'method' => 'alipay.trade.refund',
            'format' => 'JSON',
            'charset' => 'utf-8',
            'sign_type' => 'RSA2',
            'timestamp' => now()->format('Y-m-d H:i:s'),
            'version' => '1.0',
            'biz_content' => json_encode([
                'out_trade_no' => $order->pay_order_no,
                'refund_amount' => number_format($refundAmount, 2, '.', ''),
                'out_request_no' => $refundNo,
            ], JSON_UNESCAPED_UNICODE),
        ];
        $params['sign'] = $this->alipaySign($params, $privateKey);
        $data = Http::asForm()->timeout(15)->post($gateway, $params)->json();
        $result = $data['alipay_trade_refund_response'] ?? $data;
        if (($result['code'] ?? '') !== '10000') {
            throw new \RuntimeException('支付宝退款失败：' . ($result['sub_msg'] ?? $result['msg'] ?? '未知错误'));
        }

        return [
            'refund_no' => $refundNo,
            'amount' => $refundAmount,
            'status' => 'success',
            'mock' => false,
            'live' => true,
            'raw' => $result,
        ];
    }

    protected function resolveRefundAmount(Order $order, ?float $amount): float
    {
        $payAmount = (float) $order->pay_amount;
        $refundAmount = $amount !== null ? round((float) $amount, 2) : $payAmount;
        if ($refundAmount <= 0) {
            throw new \InvalidArgumentException('退款金额必须大于 0');
        }
        if ($refundAmount - $payAmount > 0.001) {
            throw new \InvalidArgumentException('退款金额不能超过实付金额');
        }
        return $refundAmount;
    }

    public function wechatV3Request(string $method, string $path, string $body, string $mchId, string $serial, string $keyPath): array
    {
        $timestamp = (string) time();
        $nonce = Str::random(32);
        $message = $method . "\n" . $path . "\n" . $timestamp . "\n" . $nonce . "\n" . $body . "\n";
        $privateKey = openssl_pkey_get_private('file://' . $keyPath);
        if ($privateKey === false) {
            // 兼容直接 PEM 路径读取失败时用 file_get_contents
            $pem = @file_get_contents($keyPath);
            $privateKey = $pem ? openssl_pkey_get_private($pem) : false;
        }
        if ($privateKey === false) {
            throw new \RuntimeException('无法加载微信商户私钥，请检查 pay_wechat_key_path');
        }
        openssl_sign($message, $rawSign, $privateKey, OPENSSL_ALGO_SHA256);
        $signature = base64_encode($rawSign);
        $token = sprintf(
            'WECHATPAY2-SHA256-RSA2048 mchid="%s",nonce_str="%s",signature="%s",timestamp="%s",serial_no="%s"',
            $mchId,
            $nonce,
            $signature,
            $timestamp,
            $serial
        );

        $url = 'https://api.mch.weixin.qq.com' . $path;
        $req = Http::withHeaders([
            'Authorization' => $token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'User-Agent' => 'game-sell-pay/1.0',
        ])->timeout(20);

        $response = strtoupper($method) === 'GET'
            ? $req->get($url)
            : $req->withBody($body, 'application/json')->post($url);

        $json = $response->json();
        if ($response->failed()) {
            Log::error('微信 V3 请求失败', ['path' => $path, 'status' => $response->status(), 'body' => $json]);
            throw new \RuntimeException('微信接口错误：' . ($json['message'] ?? $response->body()));
        }

        return is_array($json) ? $json : [];
    }

    public function alipaySign(array $params, string $privateKey): string
    {
        ksort($params);
        $pairs = [];
        foreach ($params as $k => $v) {
            if ($v === '' || $v === null || $k === 'sign') {
                continue;
            }
            $pairs[] = $k . '=' . $v;
        }
        $content = implode('&', $pairs);
        $key = $this->normalizePem($privateKey, 'PRIVATE KEY');
        if (!openssl_sign($content, $sign, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('支付宝签名失败，请检查应用私钥格式');
        }
        return base64_encode($sign);
    }

    protected function normalizePem(string $key, string $type): string
    {
        $key = trim($key);
        if (strpos($key, 'BEGIN') !== false) {
            return $key;
        }
        $key = str_replace(["\r", "\n", ' '], '', $key);
        $chunks = chunk_split($key, 64, "\n");
        return "-----BEGIN {$type}-----\n{$chunks}-----END {$type}-----\n";
    }

    /**
     * 微信 V3 回调 resource 解密（AEAD_AES_256_GCM）
     */
    public function decryptWechatResource(array $resource): ?array
    {
        $ciphertext = (string) ($resource['ciphertext'] ?? '');
        $nonce = (string) ($resource['nonce'] ?? '');
        $aad = (string) ($resource['associated_data'] ?? '');
        if ($ciphertext === '' || $nonce === '') {
            return null;
        }

        $apiKey = (string) $this->cfg('pay_wechat_key', 'payment.wechat.key', '');
        if (strlen($apiKey) !== 32) {
            Log::warning('微信 APIv3 密钥未配置或长度非 32，无法解密回调');
            return null;
        }

        $raw = base64_decode($ciphertext, true);
        if ($raw === false || strlen($raw) < 17) {
            return null;
        }

        $tag = substr($raw, -16);
        $data = substr($raw, 0, -16);
        $plain = openssl_decrypt($data, 'aes-256-gcm', $apiKey, OPENSSL_RAW_DATA, $nonce, $tag, $aad);
        if ($plain === false) {
            Log::warning('微信回调 resource 解密失败');
            return null;
        }

        $json = json_decode($plain, true);
        return is_array($json) ? $json : null;
    }
}
