<?php

namespace App\Services;

use App\Models\InspectReport;
use App\Models\Order;
use App\Models\Account;

class InspectService
{
    public function createReport(int $orderId, int $inspectorId, string $inspectorName, array $data): InspectReport
    {
        $order = Order::findOrFail($orderId);
        $account = Account::findOrFail($order->account_id);

        $startTime = $data['start_time'] ?? now();
        $endTime = $data['end_time'] ?? now();

        $report = InspectReport::create([
            'order_id' => $orderId,
            'account_id' => $account->id,
            'inspector_id' => $inspectorId,
            'inspector_name' => $inspectorName,
            'inspect_result' => $data['inspect_result'],
            'inspect_details' => $data['inspect_details'] ?? [],
            'diff_items' => $data['diff_items'] ?? [],
            'security_assessment' => $data['security_assessment'] ?? [],
            'summary' => $data['summary'] ?? '',
            'suggestion' => $data['suggestion'] ?? null,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'duration' => $data['duration'] ?? 0,
            'images' => $data['images'] ?? [],
        ]);

        $order->inspect_report_id = $report->id;
        $order->save();

        return $report;
    }

    public function getReport(int $orderId): ?InspectReport
    {
        return InspectReport::where('order_id', $orderId)->first();
    }

    public function listPending(int $inspectorId = null, int $perPage = 20)
    {
        $query = Order::where('status', Order::STATUS_PENDING_INSPECT)
            ->with(['account', 'buyer:id,nickname', 'seller:id,nickname']);

        if ($inspectorId !== null) {
            $query->where('inspector_id', $inspectorId);
        }

        $query->orderBy('create_time', 'asc');
        return $query->paginate($perPage);
    }

    public function listReports(array $filters, int $perPage = 20)
    {
        $query = InspectReport::with([
            'order:id,order_no',
            'account:id,game_name,role_name',
            'inspector:id,nickname',
        ]);

        if (!empty($filters['inspect_result'])) {
            $query->where('inspect_result', $filters['inspect_result']);
        }

        if (!empty($filters['inspector_id'])) {
            $query->where('inspector_id', $filters['inspector_id']);
        }

        $query->orderBy('create_time', 'desc');
        return $query->paginate($perPage);
    }
}
