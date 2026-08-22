<?php

namespace App\Services;

use App\Models\SysConfig;
use Illuminate\Http\Request;

/**
 * 支付 / 提现 live 配置自检与回调验签测试（不落账）
 */
class PaymentDiagnosticsService
{
    protected PaymentGateway $gateway;

    public function __construct(PaymentGateway $gateway)
    {
        $this->gateway = $gateway;
    }

    public function getReport(): array
    {
        SysConfig::ensureDefaults();

        $payMode = strtolower(SysConfig::getValue('pay_mode', config('payment.mode', 'mock')));
        $payoutMode = strtolower(SysConfig::getValue('withdraw_payout_mode', 'mock'));
        $faceMode = strtolower(SysConfig::getValue('face_mode', config('face.mode', 'mock')));

        $appUrl = rtrim((string) config('app.url'), '/');
        $frontendUrl = rtrim((string) config('app.frontend_url', $appUrl), '/');

        $wechat = $this->checkWechatPay($payMode, $appUrl);
        $alipay = $this->checkAlipayPay($payMode, $appUrl);
        $payout = $this->checkWithdrawPayout($payoutMode, $payMode);
        $queue = $this->checkQueue();
        $app = $this->checkAppEnv($frontendUrl);

        $groups = [$wechat, $alipay, $payout, $queue, $app];
        $items = [];
        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                $items[] = $item;
            }
        }

        $ready = collect($items)->every(function ($item) {
            return in_array($item['level'], ['ok', 'info', 'warn'], true);
        }) && !collect($items)->contains('level', 'error');

        return [
            'ready_for_live' => $ready && $payMode === 'live',
            'pay_mode' => $payMode,
            'withdraw_payout_mode' => $payoutMode,
            'face_mode' => $faceMode,
            'callback_urls' => [
                'wechat' => $appUrl . '/api/v1/pay/callback/wechat',
                'alipay' => $appUrl . '/api/v1/pay/callback/alipay',
            ],
            'groups' => $groups,
            'summary' => [
                'total' => count($items),
                'error' => collect($items)->where('level', 'error')->count(),
                'warn' => collect($items)->where('level', 'warn')->count(),
                'ok' => collect($items)->where('level', 'ok')->count(),
            ],
        ];
    }

    /**
     * 仅验签，不触发入账
     */
    public function testCallbackVerify(string $channel, array $payload): array
    {
        $channel = strtolower($channel);
        if (!in_array($channel, ['wechat', 'alipay', 'mock'], true)) {
            throw new \InvalidArgumentException('channel 仅支持 wechat / alipay / mock');
        }

        if ($channel === 'mock') {
            $channel = 'wechat';
            if (empty($payload['sign'])) {
                $payload['sign'] = $this->gateway->mockSign($payload);
            }
        }

        $ok = $this->gateway->verifyCallback($channel, $payload);
        return [
            'channel' => $channel,
            'verified' => $ok,
            'message' => $ok ? '验签通过（未执行入账）' : '验签失败，请检查密钥/签名参数',
        ];
    }

    public function buildCallbackPayloadFromRequest(Request $request, string $channel): array
    {
        return app(PaymentService::class)->buildCallbackPayload($request, $channel);
    }

    protected function checkWechatPay(string $payMode, string $appUrl): array
    {
        $items = [];
        $keys = [
            'pay_wechat_app_id' => 'AppID',
            'pay_wechat_mch_id' => '商户号',
            'pay_wechat_key_path' => '商户私钥路径',
            'pay_wechat_serial_no' => '商户证书序列号',
            'pay_wechat_platform_public_key' => '平台公钥',
            'pay_wechat_notify_url' => '回调 URL',
        ];

        if ($payMode !== 'live') {
            $items[] = $this->item('微信支付模式', 'mock 模式，无需 live 证书', 'info');
            return ['name' => '微信支付', 'items' => $items];
        }

        foreach ($keys as $key => $label) {
            $val = SysConfig::getValue($key, '');
            if ($val === '') {
                $items[] = $this->item($label, '未配置（' . $key . '）', 'error');
                continue;
            }
            if ($key === 'pay_wechat_key_path' && !is_readable($val)) {
                $items[] = $this->item($label, '路径不可读：' . $val, 'error');
                continue;
            }
            if ($key === 'pay_wechat_notify_url' && strpos($val, 'http') !== 0) {
                $items[] = $this->item($label, '应为公网 https URL', 'warn');
                continue;
            }
            $items[] = $this->item($label, '已配置', 'ok');
        }

        $expected = $appUrl . '/api/v1/pay/callback/wechat';
        $notify = SysConfig::getValue('pay_wechat_notify_url', '');
        if ($notify !== '' && rtrim($notify, '/') !== $expected) {
            $items[] = $this->item('回调路径一致性', '建议设为 ' . $expected, 'warn');
        }

        return ['name' => '微信支付', 'items' => $items];
    }

    protected function checkAlipayPay(string $payMode, string $appUrl): array
    {
        $items = [];
        $keys = [
            'pay_alipay_app_id' => 'AppID',
            'pay_alipay_private_key' => '应用私钥',
            'pay_alipay_public_key' => '支付宝公钥',
            'pay_alipay_notify_url' => '异步回调 URL',
        ];

        if ($payMode !== 'live') {
            $items[] = $this->item('支付宝模式', 'mock 模式，无需 live 密钥', 'info');
            return ['name' => '支付宝', 'items' => $items];
        }

        foreach ($keys as $key => $label) {
            $val = SysConfig::getValue($key, '');
            if ($val === '') {
                $items[] = $this->item($label, '未配置（' . $key . '）', 'error');
            } else {
                $items[] = $this->item($label, '已配置', 'ok');
            }
        }

        $expected = $appUrl . '/api/v1/pay/callback/alipay';
        $notify = SysConfig::getValue('pay_alipay_notify_url', '');
        if ($notify !== '' && rtrim($notify, '/') !== $expected) {
            $items[] = $this->item('回调路径一致性', '建议设为 ' . $expected, 'warn');
        }

        return ['name' => '支付宝', 'items' => $items];
    }

    protected function checkWithdrawPayout(string $payoutMode, string $payMode): array
    {
        $items = [];
        $items[] = $this->item('提现打款模式', $payoutMode, $payoutMode === 'mock' ? 'info' : 'ok');

        if ($payoutMode === 'manual') {
            $items[] = $this->item('人工打款', '审批后需在财务页「确认到账」', 'info');
            return ['name' => '提现打款', 'items' => $items];
        }

        if ($payoutMode === 'mock') {
            $items[] = $this->item('自动到账', '审批后 mock 直接置已到账', 'info');
            return ['name' => '提现打款', 'items' => $items];
        }

        if ($payMode !== 'live') {
            $items[] = $this->item('支付 live', 'live 打款建议同时开启 pay_mode=live', 'warn');
        }

        $items[] = $this->item('银行卡 live', '未对接代付，请用 manual', 'warn');
        $items[] = $this->item('微信/支付宝打款', '依赖支付密钥与商户转账权限', 'warn');

        return ['name' => '提现打款', 'items' => $items];
    }

    protected function checkQueue(): array
    {
        $conn = config('queue.default', 'sync');
        $items = [];
        if ($conn === 'sync') {
            $items[] = $this->item('队列驱动', 'sync（开发可用，生产建议 redis/database）', 'warn');
        } else {
            $items[] = $this->item('队列驱动', $conn, 'ok');
        }
        $items[] = $this->item('Worker', '生产需常驻：php artisan queue:work', 'info');
        $items[] = $this->item('定时任务', '生产需 crontab：* * * * * php artisan schedule:run', 'info');
        return ['name' => '队列与调度', 'items' => $items];
    }

    protected function checkAppEnv(string $frontendUrl): array
    {
        $items = [];
        $env = config('app.env');
        $debug = config('app.debug');

        if ($env === 'production') {
            $items[] = $this->item('APP_ENV', 'production', 'ok');
        } else {
            $items[] = $this->item('APP_ENV', $env, 'warn');
        }

        if (!$debug) {
            $items[] = $this->item('APP_DEBUG', 'false', 'ok');
        } else {
            $items[] = $this->item('APP_DEBUG', 'true（生产应关闭）', 'error');
        }

        $items[] = $this->item('APP_URL', config('app.url'), 'info');
        $items[] = $this->item('前端地址', $frontendUrl, 'info');

        return ['name' => '运行环境', 'items' => $items];
    }

    protected function item(string $name, string $detail, string $level): array
    {
        return compact('name', 'detail', 'level');
    }
}
