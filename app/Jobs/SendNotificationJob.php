<?php

namespace App\Jobs;

use App\Models\Message;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    protected int $userId;
    protected int $userType;
    protected string $title;
    protected string $content;
    protected int $type;
    protected ?string $linkType;
    protected ?string $linkValue;
    protected bool $withSms;

    public function __construct(
        int $userId,
        int $userType,
        string $title,
        string $content,
        int $type = 1,
        ?string $linkType = null,
        ?string $linkValue = null,
        bool $withSms = false
    ) {
        $this->userId = $userId;
        $this->userType = $userType;
        $this->title = $title;
        $this->content = $content;
        $this->type = $type;
        $this->linkType = $linkType;
        $this->linkValue = $linkValue;
        $this->withSms = $withSms;
    }

    public function handle(SmsService $smsService): void
    {
        try {
            Message::create([
                'user_id' => $this->userId,
                'user_type' => $this->userType,
                'title' => $this->title,
                'content' => $this->content,
                'type' => $this->type,
                'link_type' => $this->linkType,
                'link_value' => $this->linkValue,
            ]);

            if ($this->withSms || config('platform.sms_notify_enabled')) {
                $user = User::find($this->userId);
                if ($user && $user->phone) {
                    $template = (string) config('sms.aliyun.template_code.notification', '');
                    if (config('sms.default') === 'tencent') {
                        $template = (string) config('sms.tencent.template_id.notification', '');
                    }
                    $smsService->sendNotificationSync($user->phone, $template, [
                        'title' => mb_substr($this->title, 0, 20),
                        'content' => mb_substr(strip_tags($this->content), 0, 40),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::error('SendNotificationJob failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
