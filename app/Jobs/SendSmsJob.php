<?php

namespace App\Jobs;

use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    protected string $phone;
    protected string $type;
    protected array $payload;

    /**
     * @param string $type verify|notification
     */
    public function __construct(string $phone, string $type, array $payload = [])
    {
        $this->phone = $phone;
        $this->type = $type;
        $this->payload = $payload;
    }

    public function handle(SmsService $smsService): void
    {
        try {
            if ($this->type === 'notification') {
                $smsService->sendNotificationSync(
                    $this->phone,
                    $this->payload['template'] ?? '',
                    $this->payload['params'] ?? []
                );
            }
            // verify 码已在主流程写入缓存，此处仅异步真正调用运营商
            if ($this->type === 'verify_deliver') {
                $smsService->deliverVerifyCode(
                    $this->phone,
                    $this->payload['code'] ?? '',
                    $this->payload['scene'] ?? 'login'
                );
            }
        } catch (\Throwable $e) {
            Log::error('SendSmsJob failed: ' . $e->getMessage(), [
                'phone' => $this->phone,
                'type' => $this->type,
            ]);
            throw $e;
        }
    }
}
