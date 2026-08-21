<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    use ApiResponse;

    // 管理员：工单列表
    public function adminList(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $query = Ticket::with(['user:id,nickname,phone,avatar', 'handler:id,nickname']);

        $status = $request->input('status');
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        $type = $request->input('type');
        if ($type !== null && $type !== '') {
            $query->where('type', $type);
        }

        $priority = $request->input('priority');
        if ($priority !== null && $priority !== '') {
            $query->where('priority', $priority);
        }

        $keyword = $request->input('keyword');
        if (!empty($keyword)) {
            $query->where(function ($q) use ($keyword) {
                $q->where('ticket_no', 'like', "%{$keyword}%")
                  ->orWhere('title', 'like', "%{$keyword}%");
            });
        }

        $list = $query->orderByRaw('CASE WHEN status IN (0,1) THEN 0 ELSE 1 END')
            ->orderByDesc('priority')
            ->orderBy('create_time', 'desc')
            ->paginate($perPage);
        return $this->successPaginate($list);
    }

    // 管理员：工单详情
    public function adminDetail(int $id)
    {
        $ticket = Ticket::with([
            'user:id,nickname,phone,avatar',
            'handler:id,nickname',
            'replies.user:id,nickname,avatar',
        ])->findOrFail($id);

        return $this->success($ticket);
    }

    // 管理员：回复工单
    public function adminReply(Request $request, int $id)
    {
        $this->validate($request, [
            'content' => 'required|string|max:1000',
        ]);

        try {
            $ticket = Ticket::findOrFail($id);

            // 首次处理，设置 handler
            if ($ticket->status === 0) {
                $ticket->status = 1;
                $ticket->handler_id = $request->user()->id;
                $ticket->handle_time = now();
            }

            $ticket->save();

            $reply = TicketReply::create([
                'ticket_id' => $id,
                'user_id' => $request->user()->id,
                'content' => $request->input('content'),
                'is_admin' => 1,
            ]);

            return $this->success($reply, '回复成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    // 管理员：关闭工单
    public function closeTicket(Request $request, int $id)
    {
        $this->validate($request, [
            'remark' => 'sometimes|string|max:500',
        ]);

        try {
            $ticket = Ticket::findOrFail($id);
            $ticket->status = 2;
            $ticket->close_time = now();
            $ticket->close_remark = $request->input('remark', '');
            $ticket->save();
            return $this->success(null, '工单已关闭');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    // 常用话术模板
    public function templates()
    {
        $templates = [
            ['id' => 1, 'title' => '欢迎语', 'content' => '您好，欢迎咨询游戏账号交易平台客服，请问有什么可以帮您？'],
            ['id' => 2, 'title' => '订单查询', 'content' => '请您提供订单号，我帮您查询订单状态。'],
            ['id' => 3, 'title' => '验号进度', 'content' => '您的订单正在验号中，验号完成后会通过站内信通知您，请耐心等待。'],
            ['id' => 4, 'title' => '退款说明', 'content' => '退款将在1-3个工作日内原路退回您的支付账户，请注意查收。'],
            ['id' => 5, 'title' => '换绑指导', 'content' => '换绑流程：1.卖家提供账号信息 2.买家登录验证 3.修改绑定手机/邮箱 4.确认完成。如有问题请随时联系。'],
            ['id' => 6, 'title' => '结束语', 'content' => '感谢您的咨询，如有其他问题请随时联系我们。祝您游戏愉快！'],
        ];
        return $this->success($templates);
    }

    // 用户端：工单列表
    public function list(Request $request)
    {
        $perPage = $request->input('page_size', 20);
        $query = Ticket::where('user_id', $request->user()->id);

        $status = $request->input('status');
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        $type = $request->input('type');
        if ($type !== null && $type !== '') {
            $query->where('type', $type);
        }

        $list = $query->orderBy('create_time', 'desc')->paginate($perPage);

        $list->getCollection()->transform(function (Ticket $ticket) {
            $lastReply = TicketReply::where('ticket_id', $ticket->id)
                ->orderByDesc('id')
                ->first();
            // 最近一条为管理员回复时，视为用户侧有未读
            $ticket->unread_count = ($lastReply && (int) $lastReply->is_admin === 1) ? 1 : 0;
            return $ticket;
        });

        return $this->successPaginate($list);
    }

    // 用户端：新建工单
    public function create(Request $request)
    {
        $this->validate($request, [
            'title' => 'required|string|max:100',
            'content' => 'required|string|max:1000',
            'type' => 'required|integer|in:1,2,3,4,5',
            'images' => 'sometimes|array|max:9',
            'images.*' => 'string|max:500',
            'order_no' => 'nullable|string|max:64',
            'contact' => 'nullable|string|max:50',
        ]);

        try {
            $content = $request->input('content');
            if ($request->filled('order_no')) {
                $content = "关联订单：{$request->input('order_no')}\n" . $content;
            }
            if ($request->filled('contact')) {
                $content .= "\n联系方式：{$request->input('contact')}";
            }
            $images = $request->input('images', []);
            if (is_array($images) && count($images) > 0) {
                $content .= "\n\n[附件图片]\n" . implode("\n", $images);
            }

            $ticket = Ticket::create([
                'ticket_no' => 'TK' . date('YmdHis') . mt_rand(1000, 9999),
                'user_id' => $request->user()->id,
                'title' => $request->input('title'),
                'content' => $content,
                'type' => $request->input('type'),
                'priority' => 1,
                'status' => 0,
            ]);

            return $this->success($ticket, '工单创建成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    // 用户端：工单详情
    public function detail(Request $request, int $id)
    {
        $userId = $request->user()->id;
        $ticket = Ticket::with(['replies.user:id,nickname,avatar'])
            ->where('user_id', $userId)
            ->findOrFail($id);

        return $this->success($ticket);
    }

    // 用户端：回复工单
    public function reply(Request $request, int $id)
    {
        $this->validate($request, [
            'content' => 'required_without:images|string|max:1000',
            'images' => 'sometimes|array|max:9',
            'images.*' => 'string|max:500',
        ]);

        try {
            $ticket = Ticket::where('id', $id)
                ->where('user_id', $request->user()->id)
                ->firstOrFail();

            if ($ticket->status === 2) {
                return $this->error('工单已关闭，无法回复', 422);
            }

            $content = (string) $request->input('content', '');
            $images = $request->input('images', []);
            if (is_array($images) && count($images) > 0) {
                $content = trim($content . "\n\n[附件图片]\n" . implode("\n", $images));
            }
            if ($content === '') {
                return $this->error('回复内容不能为空', 422);
            }

            $reply = TicketReply::create([
                'ticket_id' => $id,
                'user_id' => $request->user()->id,
                'content' => $content,
                'is_admin' => 0,
            ]);

            return $this->success($reply, '回复成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
