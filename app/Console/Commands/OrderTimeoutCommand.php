<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Services\AccountService;
use App\Services\PaymentService;
use App\Jobs\SendNotificationJob;

class OrderTimeoutCommand extends Command
{
    protected $signature = 'orders:timeout-check';

    protected $description = '检查订单超时状态，发送提醒或自动处理';

    public function handle(PaymentService $paymentService, AccountService $accountService)
    {
        $now = now();
        $this->info("开始检查订单超时...");

        // 1. 待验号超24h提醒
        $pendingInspectOrders = DB::table('t_order')
            ->where('status', Order::STATUS_PENDING_INSPECT)
            ->where('create_time', '<=', $now->copy()->subHours(24))
            ->where(function ($q) {
                $q->whereNull('inspect_timeout_notified')
                  ->orWhere('inspect_timeout_notified', 0);
            })
            ->get(['id', 'buyer_id', 'seller_id', 'order_no']);

        foreach ($pendingInspectOrders as $order) {
            SendNotificationJob::dispatch(
                (int) $order->seller_id,
                2,
                '验号超时提醒',
                "订单{$order->order_no}已超过24小时未验号，请尽快处理",
                2,
                'order',
                $order->order_no
            );
            DB::table('t_order')->where('id', $order->id)->update(['inspect_timeout_notified' => 1]);
            $this->info("  验号超时提醒: {$order->order_no}");
        }

        // 2. 验号不符超48h自动退款（统一走 PaymentService：渠道退款 + 财务记账）
        $inspectMismatchOrders = DB::table('t_order')
            ->where('status', Order::STATUS_INSPECT_MISMATCH)
            ->where('inspect_time', '<=', $now->copy()->subHours(48))
            ->where(function ($q) {
                $q->whereNull('auto_refunded')
                  ->orWhere('auto_refunded', 0);
            })
            ->get(['id', 'order_no']);

        foreach ($inspectMismatchOrders as $row) {
            try {
                $action = DB::transaction(function () use ($row, $now, $paymentService, $accountService) {
                    $order = Order::lockForUpdate()->find($row->id);
                    if (!$order) {
                        return null;
                    }
                    if ((int) $order->status !== Order::STATUS_INSPECT_MISMATCH || (int) $order->auto_refunded === 1) {
                        return null;
                    }

                    // 兜底：未支付订单不涉及资金，直接取消并解锁，避免永久停留在验号不符
                    if ((int) $order->pay_status !== 1) {
                        $order->status = Order::STATUS_CANCELLED;
                        $order->cancel_time = $now;
                        $order->cancel_reason = '验号不符超48小时自动取消（订单未支付）';
                        $order->save();

                        $accountService->unlock($order->account_id);

                        Log::warning('验号不符订单未支付，已自动取消', [
                            'order_id' => $order->id,
                            'order_no' => $order->order_no,
                        ]);

                        return 'cancelled';
                    }

                    $paymentService->refund($order, '验号超时自动退款', true, false);

                    $order = $order->fresh();
                    $order->pay_status = 2;
                    $order->status = Order::STATUS_REFUNDED;
                    $order->refund_status = 1;
                    $order->refund_reason = '验号超时自动退款';
                    $order->auto_refunded = 1;
                    $order->complete_time = $now;
                    $order->save();

                    // 退款后释放账号锁定，避免账号永久占用
                    $accountService->unlock($order->account_id);

                    SendNotificationJob::dispatch(
                        (int) $order->buyer_id,
                        1,
                        '自动退款通知',
                        "订单{$order->order_no}因验号不符超48小时已自动退款",
                        1,
                        'order',
                        $order->order_no
                    );

                    return 'refunded';
                });

                if ($action === 'cancelled') {
                    $this->info("  自动取消(未支付): {$row->order_no}");
                } elseif ($action === 'refunded') {
                    $this->info("  自动退款: {$row->order_no}");
                }
            } catch (\Throwable $e) {
                $this->error("  自动退款失败 {$row->order_no}: " . $e->getMessage());
            }
        }

        // 3. 待换绑超72h提醒
        $pendingBindOrders = DB::table('t_order')
            ->where('status', Order::STATUS_PENDING_BIND)
            ->where('bind_time', '<=', $now->copy()->subHours(72))
            ->where(function ($q) {
                $q->whereNull('bind_timeout_notified')
                  ->orWhere('bind_timeout_notified', 0);
            })
            ->get(['id', 'buyer_id', 'seller_id', 'order_no']);

        foreach ($pendingBindOrders as $order) {
            SendNotificationJob::dispatch(
                (int) $order->seller_id,
                2,
                '换绑超时提醒',
                "订单{$order->order_no}已超过72小时未完成换绑，请尽快处理",
                2,
                'order',
                $order->order_no
            );
            DB::table('t_order')->where('id', $order->id)->update(['bind_timeout_notified' => 1]);
            $this->info("  换绑超时提醒: {$order->order_no}");
        }

        // 4. 待确认收货超72h提醒
        $pendingConfirmOrders = DB::table('t_order')
            ->where('status', Order::STATUS_PENDING_CONFIRM)
            ->where('update_time', '<=', $now->copy()->subHours(72))
            ->where(function ($q) {
                $q->whereNull('confirm_timeout_notified')
                  ->orWhere('confirm_timeout_notified', 0);
            })
            ->get(['id', 'buyer_id', 'seller_id', 'order_no']);

        foreach ($pendingConfirmOrders as $order) {
            SendNotificationJob::dispatch(
                (int) $order->buyer_id,
                1,
                '确认收货提醒',
                "订单{$order->order_no}已超过72小时未确认收货，请尽快确认",
                1,
                'order',
                $order->order_no
            );
            DB::table('t_order')->where('id', $order->id)->update(['confirm_timeout_notified' => 1]);
            $this->info("  确认收货提醒: {$order->order_no}");
        }

        // 5. 申诉超7天提醒
        $pendingAppeals = DB::table('t_appeal')
            ->where('status', 0)
            ->where('create_time', '<=', $now->copy()->subDays(7))
            ->where(function ($q) {
                $q->whereNull('timeout_notified')
                  ->orWhere('timeout_notified', 0);
            })
            ->get(['id', 'user_id', 'order_no']);

        foreach ($pendingAppeals as $appeal) {
            SendNotificationJob::dispatch(
                0,
                3,
                '申诉超时提醒',
                "申诉单号{$appeal->order_no}已超过7天未处理",
                3,
                'appeal',
                $appeal->order_no
            );
            DB::table('t_appeal')->where('id', $appeal->id)->update(['timeout_notified' => 1]);
            $this->info("  申诉超时提醒: {$appeal->order_no}");
        }

        $this->info("订单超时检查完成。");
    }
}
