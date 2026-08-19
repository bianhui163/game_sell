<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    use ApiResponse;

    public function sessions(Request $request)
    {
        $userId = $request->user()->id;

        $query = ChatSession::with(['buyer:id,nickname,avatar', 'seller:id,nickname,avatar', 'order:id,order_no'])
            ->where(function ($q) use ($userId) {
                $q->where('buyer_id', $userId)->orWhere('seller_id', $userId);
            });

        $list = $query->orderBy('last_time', 'desc')->get();

        $list->each(function ($session) use ($userId) {
            $peer = ($session->buyer_id == $userId) ? $session->seller : $session->buyer;
            $session->peer = $peer;
            $session->unread_count = ChatMessage::where('session_id', $session->id)
                ->where('sender_id', '!=', $userId)
                ->where('is_read', 0)
                ->count();
        });

        return $this->success($list);
    }

    /**
     * 打开或创建会话（与卖家/买家私信）
     */
    public function open(Request $request)
    {
        $this->validate($request, [
            'peer_id' => 'required_without:seller_id|integer',
            'seller_id' => 'sometimes|integer',
            'order_id' => 'nullable|integer',
        ]);

        $userId = $request->user()->id;
        $peerId = (int) ($request->input('seller_id') ?: $request->input('peer_id'));
        $orderId = $request->input('order_id') ? (int) $request->input('order_id') : null;

        if ($peerId === $userId) {
            return $this->error('不能与自己发起会话', 422);
        }

        if (!User::where('id', $peerId)->exists()) {
            return $this->error('对方用户不存在', 404);
        }

        $buyerId = $userId;
        $sellerId = $peerId;

        if ($orderId) {
            $order = Order::find($orderId);
            if (!$order || ($order->buyer_id != $userId && $order->seller_id != $userId)) {
                return $this->error('无权基于此订单发起会话', 403);
            }
            if ($peerId != $order->buyer_id && $peerId != $order->seller_id) {
                return $this->error('对方与订单无关', 422);
            }
            $buyerId = $order->buyer_id;
            $sellerId = $order->seller_id;
        }

        $query = ChatSession::where(function ($q) use ($userId, $peerId) {
            $q->where(function ($q2) use ($userId, $peerId) {
                $q2->where('buyer_id', $userId)->where('seller_id', $peerId);
            })->orWhere(function ($q2) use ($userId, $peerId) {
                $q2->where('buyer_id', $peerId)->where('seller_id', $userId);
            });
        });

        if ($orderId) {
            $query->where('order_id', $orderId);
        }

        $session = $query->first();

        if (!$session) {
            $session = ChatSession::create([
                'buyer_id' => $buyerId,
                'seller_id' => $sellerId,
                'order_id' => $orderId,
                'last_message' => '',
                'last_time' => now(),
            ]);
        }

        $session->load(['buyer:id,nickname,avatar', 'seller:id,nickname,avatar', 'order:id,order_no']);
        $session->peer = ($session->buyer_id == $userId) ? $session->seller : $session->buyer;
        $session->unread_count = ChatMessage::where('session_id', $session->id)
            ->where('sender_id', '!=', $userId)
            ->where('is_read', 0)
            ->count();

        return $this->success($session, '会话已就绪');
    }

    public function messages(Request $request, int $sessionId)
    {
        $userId = $request->user()->id;

        $session = ChatSession::where('id', $sessionId)
            ->where(function ($q) use ($userId) {
                $q->where('buyer_id', $userId)->orWhere('seller_id', $userId);
            })->first();

        if (!$session) {
            return $this->error('会话不存在', 404);
        }

        $perPage = $request->input('page_size', 50);
        $list = ChatMessage::with('sender:id,nickname,avatar')
            ->where('session_id', $sessionId)
            ->orderBy('create_time', 'asc')
            ->paginate($perPage);

        $items = $list->getCollection()->map(function ($item) use ($userId) {
            $item->is_self = ($item->sender_id == $userId) ? 1 : 0;
            return $item;
        });
        $list->setCollection($items);

        return $this->successPaginate($list);
    }

    public function send(Request $request, int $sessionId)
    {
        $this->validate($request, [
            'content' => 'required|string|max:1000',
            'type' => 'sometimes|string|in:text,image',
        ]);

        $userId = $request->user()->id;

        $session = ChatSession::where('id', $sessionId)
            ->where(function ($q) use ($userId) {
                $q->where('buyer_id', $userId)->orWhere('seller_id', $userId);
            })->first();

        if (!$session) {
            return $this->error('会话不存在', 404);
        }

        try {
            $content = app(\App\Services\SensitiveWordService::class)->filter($request->input('content'));

            $message = ChatMessage::create([
                'session_id' => $sessionId,
                'sender_id' => $userId,
                'content' => $content,
                'type' => $request->input('type', 'text'),
                'is_read' => 0,
            ]);

            $session->update([
                'last_message' => $content,
                'last_time' => now(),
            ]);

            $message->load('sender:id,nickname,avatar');
            $messageArray = $message->toArray();
            $messageArray['is_self'] = 1;

            return $this->success($messageArray, '发送成功', 201);
        } catch (\Exception $e) {
            return $this->error('发送失败', 422);
        }
    }
}
