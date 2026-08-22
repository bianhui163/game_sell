<?php

namespace App\Services;

use App\Models\SysConfig;
use App\Models\Withdraw;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 提现打款：mock 自动到账 / manual 待人工确认 / live 调渠道转账
 */
class WithdrawPayoutService
{
    protected PaymentGateway $paymentGateway;

    public function __construct(PaymentGateway $paymentGateway)
    {
        $this->paymentGateway = $paymentGateway;
    }

    protected function cfg(string $sysKey, string $default = ''): string
    {
        $v = SysConfig::getValue($sysKey, '');
        return $v !== '' ? $v : $default;
    }

    public function mode(): string
    {
        return strtolower($this->cfg('withdraw_payout_mode', 'mock'));
    }

    /**
     * 审批通过后发起打款
     *
     * @return array{ok:bool,status:int,message:string,payout_no?:string}
     */
    public function payout(Withdraw $withdraw): array
    {
        $mode = $this->mode();

        if ($mode === 'manual') {
            return [
                'ok' => true,
                'status' => 1,
                'message' => '已审批，等待人工打款确认',
            ];
        }

        if ($mode === 'mock') {
            return [
                'ok' => true,
                'status' => 3,
                'message' => 'mock 打款成功',
                'payout_no' => 'MOCK' . date('YmdHis') . Str::upper(Str::random(4)),
            ];
        }

        try {
            switch ((int) $withdraw->channel) {
                case 1:
                    return $this->payoutWechat($withdraw);
                case 2:
                    return $this->payoutAlipay($withdraw);
                case 3:
                    return [
                        'ok' => false,
                        'status' => 1,
                        'message' => '银行卡 live 代付需对接支付公司，请改用 manual 模式线下打款后标记到账',
                    ];
                default:
                    throw new \RuntimeException('未知提现渠道');
            }
        } catch (\Throwable $e) {
            Log::error('提现打款失败', [
                'withdraw_id' => $withdraw->id,
                'error' => $e->getMessage(),
            ]);
            return [
                'ok' => false,
                'status' => 1,
                'message' => '打款失败：' . $e->getMessage(),
            ];
        }
    }

    protected function payoutWechat(Withdraw $withdraw): array
    {
        $mchId = $this->cfg('pay_wechat_mch_id');
        $appId = $this->cfg('pay_wechat_app_id');
        $keyPath = $this->cfg('pay_wechat_key_path');
        $serial = $this->cfg('pay_wechat_serial_no');

        if ($mchId === '' || $appId === '' || $keyPath === '' || $serial === '') {
            throw new \RuntimeException('微信打款配置不完整（商户号/AppID/私钥路径/证书序列号）');
        }
        if (!is_readable($keyPath)) {
            throw new \RuntimeException('微信商户私钥不可读');
        }

        $outBatchNo = 'WB' . $withdraw->id . date('YmdHis');
        $body = [
            'appid' => $appId,
            'out_batch_no' => $outBatchNo,
            'batch_name' => '用户提现',
            'batch_remark' => '提现单' . $withdraw->id,
            'total_amount' => (int) round(((float) $withdraw->actual_amount) * 100),
            'total_num' => 1,
            'transfer_detail_list' => [[
                'out_detail_no' => $outBatchNo . 'D1',
                'transfer_amount' => (int) round(((float) $withdraw->actual_amount) * 100),
                'transfer_remark' => '提现到账',
                'openid' => $withdraw->account,
            ]],
        ];
        $json = json_encode($body, JSON_UNESCAPED_UNICODE);

        Log::info('微信提现打款请求', ['withdraw_id' => $withdraw->id, 'batch' => $outBatchNo]);

        $resp = $this->paymentGateway->wechatV3Request(
            'POST',
            '/v3/transfer/batches',
            $json,
            $mchId,
            $serial,
            $keyPath
        );

        return [
            'ok' => true,
            'status' => 3,
            'message' => '微信打款已受理',
            'payout_no' => $resp['batch_id'] ?? $outBatchNo,
        ];
    }

    protected function payoutAlipay(Withdraw $withdraw): array
    {
        $appId = $this->cfg('pay_alipay_app_id');
        $privateKey = $this->cfg('pay_alipay_private_key');
        $gatewayUrl = $this->cfg('pay_alipay_gateway', 'https://openapi.alipay.com/gateway.do');
        if ($appId === '' || $privateKey === '') {
            throw new \RuntimeException('支付宝打款配置不完整');
        }

        $outBizNo = 'WA' . $withdraw->id . date('YmdHis');
        $biz = [
            'out_biz_no' => $outBizNo,
            'trans_amount' => number_format((float) $withdraw->actual_amount, 2, '.', ''),
            'product_code' => 'TRANS_ACCOUNT_NO_PWD',
            'biz_scene' => 'DIRECT_TRANSFER',
            'payee_info' => [
                'identity' => $withdraw->account,
                'identity_type' => 'ALIPAY_LOGON_ID',
                'name' => $withdraw->account_name ?: '',
            ],
            'order_title' => '用户提现',
        ];

        $params = [
            'app_id' => $appId,
            'method' => 'alipay.fund.trans.uni.transfer',
            'format' => 'JSON',
            'charset' => 'utf-8',
            'sign_type' => 'RSA2',
            'timestamp' => now()->format('Y-m-d H:i:s'),
            'version' => '1.0',
            'biz_content' => json_encode($biz, JSON_UNESCAPED_UNICODE),
        ];
        $params['sign'] = $this->paymentGateway->alipaySign($params, $privateKey);

        $data = Http::asForm()->timeout(20)->post($gatewayUrl, $params)->json();
        $result = $data['alipay_fund_trans_uni_transfer_response'] ?? $data;
        if (($result['code'] ?? '') !== '10000') {
            throw new \RuntimeException($result['sub_msg'] ?? $result['msg'] ?? '支付宝打款失败');
        }

        return [
            'ok' => true,
            'status' => 3,
            'message' => '支付宝打款成功',
            'payout_no' => $result['order_id'] ?? $outBizNo,
        ];
    }
}
