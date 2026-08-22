<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\GameController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\UserCenterController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SmsController;
use App\Http\Controllers\Api\GoodsController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\InspectController;
use App\Http\Controllers\Api\AppealController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\GenerateController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\ChatController;

Route::prefix('v1')->group(function () {

    // 公开站点信息（客服电话等）
    Route::get('/site/config', function () {
        return response()->json([
            'code' => 200,
            'message' => 'success',
            'data' => \App\Models\SysConfig::getPublicSite(),
            'timestamp' => time(),
        ]);
    });

    // 短信相关
    Route::prefix('sms')->group(function () {
        Route::post('/send', [SmsController::class, 'send'])->middleware('rate.limit:10,1');
        Route::post('/verify', [SmsController::class, 'verify'])->middleware('rate.limit:5,1');
    });

    // 用户相关
    Route::prefix('user')->group(function () {
        Route::post('/register', [UserController::class, 'register'])->middleware('rate.limit:10,1');
        Route::post('/login', [UserController::class, 'login'])->middleware('rate.limit:20,1');
        Route::post('/login-sms', [UserController::class, 'loginBySms'])->middleware('rate.limit:20,1');
    });

    // 支付回调与 mock（无需登录）
    Route::prefix('pay')->group(function () {
        Route::post('/callback/{channel}', [PaymentController::class, 'callback']);
        Route::match(['get', 'post'], '/mock-pay', [PaymentController::class, 'mockPay']);
    });

    // 商品展示（买家端）
    Route::prefix('goods')->group(function () {
        Route::get('/list', [GoodsController::class, 'list']);
        Route::get('/search', [GoodsController::class, 'search']);
        Route::get('/categories', [GoodsController::class, 'categories']);
        Route::get('/recommend', [GoodsController::class, 'recommend']);
        Route::get('/{id}', [GoodsController::class, 'detail'])->where('id', '[0-9]+');
    });

    // 游戏分类
    Route::prefix('games')->group(function () {
        Route::get('/', [GameController::class, 'index']);
        Route::get('/{id}/children', [GameController::class, 'children']);
    });

    // Banner
    Route::prefix('banners')->group(function () {
        Route::get('/', [BannerController::class, 'index']);
    });

    Route::middleware('auth:sanctum')->group(function () {

        Route::prefix('user')->group(function () {
            Route::post('/logout', [UserController::class, 'logout']);
            Route::get('/profile', [UserController::class, 'profile']);
            Route::put('/profile', [UserController::class, 'updateProfile']);
            Route::post('/real-name', [UserController::class, 'realName']);
            Route::post('/real-name/start', [UserController::class, 'realNameStart']);
            Route::get('/real-name/status', [UserController::class, 'realNameStatus']);
            Route::get('/credit', [UserController::class, 'credit']);
            Route::post('/pay-password', [UserController::class, 'setPayPassword']);
        });

        // 文件上传
        Route::prefix('upload')->group(function () {
            Route::post('/', [UploadController::class, 'upload'])->middleware('rate.limit:30,1');
        });

        // 优惠券
        Route::prefix('coupons')->group(function () {
            Route::get('/available', [CouponController::class, 'available']);
            Route::get('/mine', [CouponController::class, 'mine']);
            Route::post('/{id}/receive', [CouponController::class, 'receive']);
        });

        // 站内聊天
        Route::prefix('chat')->group(function () {
            Route::get('/sessions', [ChatController::class, 'sessions']);
            Route::post('/sessions', [ChatController::class, 'open']);
            Route::get('/sessions/{sessionId}/messages', [ChatController::class, 'messages']);
            Route::post('/sessions/{sessionId}/messages', [ChatController::class, 'send']);
        });

        Route::prefix('accounts')->group(function () {
            Route::get('/my', [AccountController::class, 'myAccounts']);
            Route::post('/', [AccountController::class, 'store']);
            Route::put('/{id}', [AccountController::class, 'update']);
            Route::post('/{id}/top', [AccountController::class, 'toggleTop']);
            Route::post('/{id}/off-shelf', [AccountController::class, 'offShelf']);
            Route::post('/{id}/on-shelf', [AccountController::class, 'onShelf']);
        });

        Route::prefix('orders')->group(function () {
            Route::post('/', [OrderController::class, 'store']);
            Route::get('/buyer', [OrderController::class, 'buyerOrders']);
            Route::get('/seller', [OrderController::class, 'sellerOrders']);
            Route::get('/{id}', [OrderController::class, 'show']);
            Route::get('/{id}/credentials', [OrderController::class, 'credentials']);
            Route::post('/{id}/pay', [OrderController::class, 'pay']);
            Route::post('/{id}/cancel', [OrderController::class, 'cancel']);
            Route::post('/{id}/confirm', [OrderController::class, 'confirm']);
            Route::post('/{id}/appeal', [OrderController::class, 'createAppeal']);
            Route::post('/{id}/inspect', [OrderController::class, 'confirmInspect']);
            Route::post('/{id}/bind-complete', [OrderController::class, 'completeBind']);
            Route::post('/{id}/bind-transfer', [OrderController::class, 'bindTransfer']);
            Route::post('/{id}/refund-request', [OrderController::class, 'requestRefund']);
            Route::post('/{id}/refund-approve', [OrderController::class, 'approveRefund']);
            Route::post('/{id}/refund-reject', [OrderController::class, 'rejectRefund']);
        });

        // 支付相关
        Route::prefix('pay')->group(function () {
            Route::post('/create', [PaymentController::class, 'create'])->middleware('rate.limit:20,1');
            Route::get('/query/{orderNo}', [PaymentController::class, 'query']);
            Route::post('/refund', [PaymentController::class, 'refund']);
            Route::post('/withdraw', [PaymentController::class, 'withdraw']);
            Route::get('/withdraw/list', [PaymentController::class, 'withdrawList']);
            Route::get('/balance', [PaymentController::class, 'balance']);
            Route::post('/recharge', [PaymentController::class, 'recharge'])->middleware('rate.limit:10,1');
        });

        // 验号相关（管理员）
        Route::prefix('inspect')->group(function () {
            Route::get('/pending-list', [InspectController::class, 'pendingList']);
            Route::post('/start/{orderId}', [InspectController::class, 'start']);
            Route::post('/complete', [InspectController::class, 'complete']);
            // report-list 必须在 report/{orderId} 之前，避免 "list" 被当成 orderId
            Route::get('/report-list', [InspectController::class, 'reportList']);
            Route::get('/report/{orderId}', [InspectController::class, 'report'])->where('orderId', '[0-9]+');
        });

        // 申诉相关
        Route::prefix('appeal')->group(function () {
            Route::post('/', [AppealController::class, 'create']);
            Route::get('/', [AppealController::class, 'list']);
            Route::get('/{id}', [AppealController::class, 'detail']);
            Route::post('/{id}/evidence', [AppealController::class, 'addEvidence']);
            Route::delete('/{id}', [AppealController::class, 'cancel']);
        });

        // 申诉别名（前端部分页面使用 /appeals）
        Route::post('/appeals', [AppealController::class, 'create']);

        // 财务别名（前端下单页使用 /finance/balance）
        Route::prefix('finance')->group(function () {
            Route::get('/balance', [PaymentController::class, 'balance']);
        });

        // 用户中心
        Route::prefix('user-center')->group(function () {
            Route::get('/messages', [UserCenterController::class, 'messages']);
            Route::get('/messages/unread', [UserCenterController::class, 'unreadCount']);
            Route::get('/message/unread-count', [UserCenterController::class, 'unreadCount']);
            Route::post('/messages/{id}/read', [UserCenterController::class, 'markRead']);
            Route::post('/messages/read-all', [UserCenterController::class, 'markAllRead']);
            Route::get('/transactions', [UserCenterController::class, 'transactions']);
            Route::get('/withdraws', [UserCenterController::class, 'withdraws']);
            Route::post('/withdraws', [UserCenterController::class, 'applyWithdraw']);
            Route::get('/balance', [UserCenterController::class, 'balance']);
            Route::post('/recharge', [UserCenterController::class, 'recharge'])->middleware('rate.limit:10,1');
            Route::get('/credit-records', [UserCenterController::class, 'creditRecords']);
            Route::get('/credit', [UserCenterController::class, 'credit']);
            Route::get('/credit/records', [UserCenterController::class, 'creditRecords']);
            Route::get('/devices', [UserCenterController::class, 'devices']);
            Route::delete('/devices/{id}', [UserCenterController::class, 'deleteDevice']);
            Route::get('/login-logs', [UserCenterController::class, 'loginLogs']);
            Route::get('/security-settings', [UserCenterController::class, 'securitySettings']);
            Route::put('/security-settings', [UserCenterController::class, 'securitySettings']);
            Route::get('/seller-stats', [UserCenterController::class, 'sellerStats']);
        });

        // 用户端工单
        Route::prefix('tickets')->group(function () {
            Route::get('/', [TicketController::class, 'list']);
            Route::post('/', [TicketController::class, 'create']);
            Route::get('/{id}', [TicketController::class, 'detail']);
            Route::post('/{id}/reply', [TicketController::class, 'reply']);
        });

        Route::prefix('admin')->middleware('admin')->group(function () {
            Route::get('/dashboard', [AdminController::class, 'dashboard'])->middleware('permission:dashboard.view');

            Route::get('/users', [AdminController::class, 'userList'])->middleware('permission:user.view');
            Route::get('/users/{id}/credit', [AdminController::class, 'userCreditDetail'])->middleware('permission:user.view');
            Route::post('/users/{id}/status', [AdminController::class, 'updateUserStatus'])->middleware('permission:user.status');
            Route::post('/users/{id}/role', [AdminController::class, 'changeUserRole'])->middleware('permission:user.role');
            Route::post('/users/{id}/credit', [AdminController::class, 'adjustCredit'])->middleware('permission:user.credit');
            Route::post('/users/{id}/reset-password', [AdminController::class, 'resetUserPassword'])->middleware('permission:user.status');

            Route::get('/accounts', [AdminController::class, 'accountList'])->middleware('permission:account.view');
            Route::post('/accounts/{id}/audit', [AdminController::class, 'auditAccount'])->middleware('permission:account.audit');
            Route::post('/accounts/{id}/violation-off-shelf', [AdminController::class, 'violationOffShelf'])->middleware('permission:account.audit');
            Route::post('/accounts/{id}/recommend', [AdminController::class, 'toggleRecommend'])->middleware('permission:account.audit');

            Route::get('/orders', [AdminController::class, 'orderList'])->middleware('permission:order.view');
            Route::get('/inspect/pending', [AdminController::class, 'inspectPending'])->middleware('permission:inspect.view');
            Route::get('/inspect/reports', [AdminController::class, 'inspectList'])->middleware('permission:inspect.view');
            Route::post('/orders/{id}/inspect', [AdminController::class, 'createInspectReport'])->middleware('permission:inspect.create');
            Route::get('/appeals', [AdminController::class, 'appealList'])->middleware('permission:appeal.view');
            Route::get('/appeals/{id}', [AdminController::class, 'appealDetail'])->middleware('permission:appeal.view');
            Route::post('/appeals/{id}/handle', [AdminController::class, 'handleAppeal'])->middleware('permission:appeal.handle');

            Route::get('/transactions', [AdminController::class, 'transactionList'])->middleware('permission:finance.view');
            Route::get('/finance/stats', [AdminController::class, 'financeStats'])->middleware('permission:finance.view');
            Route::get('/withdraws', [AdminController::class, 'withdrawList'])->middleware('permission:finance.view');
            Route::post('/withdraws/{id}/approve', [AdminController::class, 'approveWithdraw'])->middleware('permission:finance.withdraw');
            Route::post('/withdraws/{id}/mark-paid', [AdminController::class, 'markWithdrawPaid'])->middleware('permission:finance.withdraw');
            Route::post('/withdraws/{id}/retry-payout', [AdminController::class, 'retryWithdrawPayout'])->middleware('permission:finance.withdraw');

            Route::post('/orders/expire', [AdminController::class, 'expireOrders'])->middleware('permission:order.operate');
            Route::post('/orders/{id}/force-inspect', [AdminController::class, 'forceInspect'])->middleware('permission:order.operate');
            Route::post('/orders/{id}/force-finish', [AdminController::class, 'forceFinish'])->middleware('permission:order.operate');
            Route::post('/orders/{id}/force-cancel', [AdminController::class, 'forceCancel'])->middleware('permission:order.operate');

            Route::get('/games', [GameController::class, 'adminIndex'])->middleware('permission:game.manage');
            Route::post('/games', [GameController::class, 'store'])->middleware('permission:game.manage');
            Route::put('/games/{id}', [GameController::class, 'update'])->middleware('permission:game.manage');
            Route::delete('/games/{id}', [GameController::class, 'destroy'])->middleware('permission:game.manage');

            Route::get('/banners', [BannerController::class, 'adminList'])->middleware('permission:banner.manage');
            Route::post('/banners', [BannerController::class, 'store'])->middleware('permission:banner.manage');
            Route::put('/banners/{id}', [BannerController::class, 'update'])->middleware('permission:banner.manage');
            Route::delete('/banners/{id}', [BannerController::class, 'destroy'])->middleware('permission:banner.manage');

            // 管理员管理
            Route::get('/admins', [AdminController::class, 'adminList'])->middleware('permission:system.admin');
            Route::post('/admins', [AdminController::class, 'createAdmin'])->middleware('permission:system.admin');
            Route::put('/admins/{id}', [AdminController::class, 'updateAdmin'])->middleware('permission:system.admin');
            Route::post('/admins/{id}/reset-password', [AdminController::class, 'resetAdminPassword'])->middleware('permission:system.admin');
            Route::delete('/admins/{id}', [AdminController::class, 'deleteAdmin'])->middleware('permission:system.admin');

            // 角色权限管理
            Route::get('/roles', [AdminController::class, 'roleList'])->middleware('permission:system.role');
            Route::get('/roles/active', [AdminController::class, 'activeRoles'])->middleware('permission:system.role,system.admin');
            Route::post('/roles', [AdminController::class, 'createRole'])->middleware('permission:system.role');
            Route::put('/roles/{id}', [AdminController::class, 'updateRole'])->middleware('permission:system.role');
            Route::delete('/roles/{id}', [AdminController::class, 'deleteRole'])->middleware('permission:system.role');
            Route::get('/permissions', [AdminController::class, 'permissionList'])->middleware('permission:system.role');
            // 当前管理员自身菜单/权限：仅需 admin
            Route::get('/my-permissions', [AdminController::class, 'myPermissions']);
            Route::get('/my-menus', [AdminController::class, 'myMenus']);

            // 评价管理
            Route::get('/reviews', [AdminController::class, 'reviewList'])->middleware('permission:review.view');
            Route::delete('/reviews/{id}', [AdminController::class, 'deleteReview'])->middleware('permission:review.manage');
            Route::post('/reviews/{id}/reply', [AdminController::class, 'replyReview'])->middleware('permission:review.manage');

            // 换绑进度管理
            Route::get('/bindings', [AdminController::class, 'bindingList'])->middleware('permission:order.view');
            Route::post('/bindings/{orderId}/status', [AdminController::class, 'updateBindStatus'])->middleware('permission:order.operate');

            // 风控安全中心
            Route::get('/credit-logs', [AdminController::class, 'creditLogs'])->middleware('permission:risk.view');
            Route::get('/risk-orders', [AdminController::class, 'riskOrders'])->middleware('permission:risk.view');
            Route::get('/blacklist', [AdminController::class, 'blacklistList'])->middleware('permission:risk.view');
            Route::post('/blacklist', [AdminController::class, 'addBlacklist'])->middleware('permission:risk.manage');
            Route::delete('/blacklist/{id}', [AdminController::class, 'removeBlacklist'])->middleware('permission:risk.manage');

            // 客服工单
            Route::get('/tickets', [TicketController::class, 'adminList'])->middleware('permission:ticket.view');
            Route::get('/tickets/{id}', [TicketController::class, 'adminDetail'])->middleware('permission:ticket.view');
            Route::post('/tickets/{id}/reply', [TicketController::class, 'adminReply'])->middleware('permission:ticket.handle');
            Route::post('/tickets/{id}/close', [TicketController::class, 'closeTicket'])->middleware('permission:ticket.handle');
            Route::get('/ticket-templates', [TicketController::class, 'templates'])->middleware('permission:ticket.view');

            // 系统设置
            Route::get('/configs', [AdminController::class, 'getConfigs'])->middleware('permission:system.config');
            Route::put('/configs', [AdminController::class, 'updateConfigs'])->middleware('permission:system.config');
            Route::get('/pay/diagnostics', [AdminController::class, 'payDiagnostics'])->middleware('permission:system.config');
            Route::post('/pay/test-callback-verify', [AdminController::class, 'payTestCallbackVerify'])->middleware('permission:system.config');

            // 菜单管理
            Route::get('/menus', [AdminController::class, 'menuTree'])->middleware('permission:system.menu');
            Route::post('/menus', [AdminController::class, 'menuStore'])->middleware('permission:system.menu');
            Route::put('/menus/{id}', [AdminController::class, 'menuUpdate'])->middleware('permission:system.menu');
            Route::delete('/menus/{id}', [AdminController::class, 'menuDestroy'])->middleware('permission:system.menu');

            // 优惠券管理
            Route::get('/coupons', [CouponController::class, 'adminList'])->middleware('permission:coupon.manage');
            Route::post('/coupons', [CouponController::class, 'adminCreate'])->middleware('permission:coupon.manage');
            Route::put('/coupons/{id}', [CouponController::class, 'adminUpdate'])->middleware('permission:coupon.manage');
            Route::delete('/coupons/{id}', [CouponController::class, 'adminDestroy'])->middleware('permission:coupon.manage');

            // 订单导出
            Route::get('/orders/export', [AdminController::class, 'orderExport'])->middleware('permission:order.view');

            // 代码生成器
            Route::get('/generate/tables', [GenerateController::class, 'tables'])->middleware('permission:system.generate');
            Route::get('/generate/tables/{table}/columns', [GenerateController::class, 'columns'])->middleware('permission:system.generate');
            Route::post('/generate', [GenerateController::class, 'generate'])->middleware('permission:system.generate');

            // 公告管理
            Route::get('/announcements', [AdminController::class, 'announcementList'])->middleware('permission:announcement.manage');
            Route::post('/announcements', [AdminController::class, 'announcementCreate'])->middleware('permission:announcement.manage');
            Route::get('/announcements/{id}', [AdminController::class, 'announcementDetail'])->middleware('permission:announcement.manage');
            Route::put('/announcements/{id}', [AdminController::class, 'announcementUpdate'])->middleware('permission:announcement.manage');
            Route::delete('/announcements/{id}', [AdminController::class, 'announcementDestroy'])->middleware('permission:announcement.manage');

            // 敏感词管理
            Route::get('/sensitive-words', [AdminController::class, 'sensitiveWordList'])->middleware('permission:system.sensitive');
            Route::post('/sensitive-words', [AdminController::class, 'sensitiveWordCreate'])->middleware('permission:system.sensitive');
            Route::put('/sensitive-words/{id}', [AdminController::class, 'sensitiveWordUpdate'])->middleware('permission:system.sensitive');
            Route::delete('/sensitive-words/{id}', [AdminController::class, 'sensitiveWordDestroy'])->middleware('permission:system.sensitive');

            // 操作日志审计
            Route::get('/audit-logs', [AdminController::class, 'auditLogList'])->middleware('permission:system.audit');
        });
    });

    Route::prefix('accounts')->group(function () {
        Route::get('/', [AccountController::class, 'index']);
        Route::get('/{id}', [AccountController::class, 'show']);
    });

    // 公告（公开接口）
    Route::get('/announcements', function (\Illuminate\Http\Request $request) {
        $query = \App\Models\Announcement::active()->orderBy('is_top', 'desc')->orderBy('sort', 'desc')->orderBy('create_time', 'desc');
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        $list = $query->limit(10)->get();
        return response()->json(['code' => 200, 'message' => 'success', 'data' => $list, 'timestamp' => time()]);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/accounts/{id}/favorite', [AccountController::class, 'toggleFavorite']);
        Route::get('/favorites', [AccountController::class, 'myFavorites']);
    });

    Route::prefix('reviews')->group(function () {
        Route::get('/accounts/{accountId}', [ReviewController::class, 'accountReviews']);
    });

    Route::middleware('auth:sanctum')->group(function () {

        Route::prefix('reviews')->group(function () {
            Route::post('/', [ReviewController::class, 'create']);
            Route::get('/seller', [ReviewController::class, 'sellerReviews']);
            Route::get('/me', [ReviewController::class, 'myReviews']);
            Route::post('/{id}/reply', [ReviewController::class, 'reply']);
            Route::post('/{id}/append', [ReviewController::class, 'append']);
        });
    });
});

// 自动加载代码生成器生成的路由文件（生产环境禁用）
$generatedPath = base_path('routes/api_generated');
if (!app()->environment('production') && is_dir($generatedPath)) {
    foreach (glob($generatedPath . '/*.php') as $generatedFile) {
        require $generatedFile;
    }
}
