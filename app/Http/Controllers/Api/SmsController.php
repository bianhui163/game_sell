<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Services\SmsService;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    use ApiResponse;

    protected SmsService $smsService;

    public function __construct(SmsService $smsService)
    {
        $this->smsService = $smsService;
    }

    /**
     * 发送短信验证码
     */
    public function send(Request $request)
    {
        $this->validate($request, [
            'phone' => 'required|string|max:11',
            'scene' => 'string|in:login,register,real_name,reset_password,pay_password'
        ]);

        try {
            $result = $this->smsService->sendVerifyCode(
                $request->phone,
                $request->get('scene', 'login')
            );

            return $this->success($result);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 400);
        }
    }

    /**
     * 验证短信验证码
     */
    public function verify(Request $request)
    {
        $this->validate($request, [
            'phone' => 'required|string|max:11',
            'code' => 'required|string|size:6',
            'scene' => 'string|in:login,register,real_name,reset_password,pay_password'
        ]);

        try {
            $result = $this->smsService->verifyCode(
                $request->phone,
                $request->code,
                $request->get('scene', 'login')
            );

            return $this->success(['verified' => true], '验证成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 400);
        }
    }
}