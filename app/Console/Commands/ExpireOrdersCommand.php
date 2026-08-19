<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Services\AccountService;

class ExpireOrdersCommand extends Command
{
    protected $signature = 'orders:expire';
    protected $description = '自动取消过期未支付的订单';

    protected AccountService $accountService;

    public function __construct(AccountService $accountService)
    {
        parent::__construct();
        $this->accountService = $accountService;
    }

    public function handle()
    {
        $orders = Order::where('status', Order::STATUS_PENDING_PAY)
            ->where('expire_time', '<', now())
            ->get();

        $count = 0;
        foreach ($orders as $order) {
            try {
                \DB::transaction(function () use ($order, &$count) {
                    $order->status = Order::STATUS_CANCELLED;
                    $order->cancel_time = now();
                    $order->cancel_reason = '订单超时自动取消';
                    $order->save();

                    $this->accountService->unlock($order->account_id);

                    if ($order->pay_status == 1) {
                        \Log::info('过期订单已退款', ['order_id' => $order->id]);
                    }

                    $count++;
                });
            } catch (\Exception $e) {
                \Log::error('订单过期处理失败', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            }
        }

        $this->info("已处理 {$count} 个过期订单");
        return 0;
    }
}