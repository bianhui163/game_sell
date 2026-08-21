<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Log;

/**
 * 支付渠道适配器：mock / live 可切换
 *
 * live 模式说明：
 * - 创建支付：密钥齐全时仍先打日志并 fail-fast（抛异常），避免静默回退 mock 造成线上假支付
 * - 回调验签：live 走 verifyWechatV3 / verifyAlipay（当前为可替换骨架）
 * - 查单：优先读本地；live 时可调用 queryWechatRemote / queryAlipayRemote
 */
class PaymentGateway
{
    public function isMockMode(): bool
    {
        return config('payment.mode', 'mock') !== 'live';
    }

    public function createWechat(Order $order, string $payOrderNo): array
    {
        $expireMinutes = (int) config('payment.order.expire_minutes', 30);
        $configured = config('payment.wechat.app_id') && config('payment.wechat.mch_id') && config('payment.wechat.key');

        if ($this->isMockMode()) {
            return $this->mockCreate($order, $payOrderNo, Order::PAY_WECHAT, $expireMinutes);
        }

        if (!$configured) {
            Log::error('微信支付 live 模式密钥未配置', ['pay_order_no' => $payOrderNo]);
            throw new \RuntimeException('微信支付 live 模式密钥未配置，请完善 WECHAT_PAY_* 或改回 PAYMENT_MODE=mock');
        }

        // live：未接 SDK 前明确失败，禁止静默 mock
        Log::error('微信支付 live 尚未对接 SDK', ['pay_order_no' => $payOrderNo]);
        throw new \RuntimeException('微信支付 live 模式尚未对接，请将 PAYMENT_MODE=mock 或完成微信 V3 下单对接');
    }

    public function createAlipay(Order $order, string $payOrderNo): array
    {
        $expireMinutes = (int) config('payment.order.expire_minutes', 30);
        $configured = config('payment.alipay.app_id') && config('payment.alipay.private_key');

        if ($this->isMockMode()) {
            return $this->mockCreate($order, $payOrderNo, Order::PAY_ALIPAY, $expireMinutes);
        }

        if (!$configured) {
            Log::error('支付宝 live 模式密钥未配置', ['pay_order_no' => $payOrderNo]);
            throw new \RuntimeException('支付宝 live 模式密钥未配置，请完善 ALIPAY_* 或改回 PAYMENT_MODE=mock');
        }

        Log::error('支付宝 live 尚未对接 SDK', ['pay_order_no' => $payOrderNo]);
        throw new \RuntimeException('支付宝 live 模式尚未对接，请将 PAYMENT_MODE=mock 或完成支付宝下单对接');
    }

    protected function mockCreate(Order $order, string $payOrderNo, int $channel, int $expireMinutes): array
    {
        $base = rtrim((string) config('app.url'), '/');
        if (!app()->runningInConsole()) {
            try {
                $base = rtrim(request()->getSchemeAndHttpHost(), '/');
            } catch (\Throwable $e) {
                // keep config app.url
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

    /**
     * 校验回调签名
     */
    public function verifyCallback(string $channel, array $payload): bool
    {
        if ($this->isMockMode()) {
            $sign = $payload['sign'] ?? '';
            $expected = $this->mockSign($payload);
            return hash_equals($expected, (string) $sign);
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
     * 微信 V3 回调验签骨架
     * 正式环境应：取 Wechatpay-Signature / Timestamp / Nonce / Serial，用平台证书验签，再解密 resource
     */
    public function verifyWechatV3(array $payload): bool
    {
        $serial = config('payment.wechat.platform_serial', '');
        $publicKey = config('payment.wechat.platform_public_key', '');
        if ($serial === '' || $publicKey === '') {
            Log::warning('微信 live 验签缺少平台证书配置', [
                'hint' => '配置 WECHAT_PAY_PLATFORM_SERIAL / WECHAT_PAY_PLATFORM_PUBLIC_KEY',
            ]);
            return false;
        }

        // TODO: 使用官方 wechatpay-php 验签；当前拒绝未实现的回调，防止伪造入账
        Log::warning('微信 V3 验签尚未接入 SDK，已拒绝回调');
        return false;
    }

    /**
     * 支付宝异步通知验签骨架
     */
    public function verifyAlipay(array $payload): bool
    {
        $publicKey = config('payment.alipay.public_key', '');
        if ($publicKey === '') {
            Log::warning('支付宝 live 验签缺少公钥');
            return false;
        }

        // TODO: openssl_verify(ksort(params), sign, alipay_public_key, OPENSSL_ALGO_SHA256)
        Log::warning('支付宝验签尚未接入 SDK，已拒绝回调');
        return false;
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
            $remote = $this->queryWechatRemote($order);
            return array_merge($local, ['remote' => $remote]);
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
            $remote = $this->queryAlipayRemote($order);
            return array_merge($local, ['remote' => $remote]);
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
     * 微信订单查询占位（需 mch_id / 证书后接入）
     */
    public function queryWechatRemote(Order $order): array
    {
        if (!config('payment.wechat.app_id') || !config('payment.wechat.mch_id')) {
            throw new \RuntimeException('微信查单配置不完整');
        }

        // 占位：正式环境替换为 GET https://api.mch.weixin.qq.com/v3/pay/transactions/out-trade-no/{out_trade_no}
        Log::info('微信远程查单占位', ['pay_order_no' => $order->pay_order_no]);
        return [
            'implemented' => false,
            'message' => '微信远程查单尚未对接 SDK',
            'out_trade_no' => $order->pay_order_no,
        ];
    }

    /**
     * 支付宝订单查询占位
     */
    public function queryAlipayRemote(Order $order): array
    {
        if (!config('payment.alipay.app_id') || !config('payment.alipay.private_key')) {
            throw new \RuntimeException('支付宝查单配置不完整');
        }

        Log::info('支付宝远程查单占位', ['pay_order_no' => $order->pay_order_no]);
        return [
            'implemented' => false,
            'message' => '支付宝远程查单尚未对接 SDK',
            'out_trade_no' => $order->pay_order_no,
        ];
    }

    public function refundWechat(Order $order, string $refundNo): array
    {
        Log::info('微信退款', ['order_no' => $order->order_no, 'refund_no' => $refundNo, 'mode' => config('payment.mode')]);
        if (!$this->isMockMode()) {
            throw new \RuntimeException('微信退款 live 尚未对接');
        }
        return [
            'refund_no' => $refundNo,
            'amount' => (float) $order->pay_amount,
            'status' => 'success',
            'mock' => true,
        ];
    }

    public function refundAlipay(Order $order, string $refundNo): array
    {
        Log::info('支付宝退款', ['order_no' => $order->order_no, 'refund_no' => $refundNo, 'mode' => config('payment.mode')]);
        if (!$this->isMockMode()) {
            throw new \RuntimeException('支付宝退款 live 尚未对接');
        }
        return [
            'refund_no' => $refundNo,
            'amount' => (float) $order->pay_amount,
            'status' => 'success',
            'mock' => true,
        ];
    }
}
