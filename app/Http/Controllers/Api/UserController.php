<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RealNameRequest;
use App\Traits\ApiResponse;
use App\Services\UserService;
use App\Services\SmsService;
use App\Services\FaceVerifyService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ApiResponse;

    protected UserService $userService;
    protected SmsService $smsService;
    protected FaceVerifyService $faceVerifyService;

    public function __construct(
        UserService $userService,
        SmsService $smsService,
        FaceVerifyService $faceVerifyService
    ) {
        $this->userService = $userService;
        $this->smsService = $smsService;
        $this->faceVerifyService = $faceVerifyService;
    }

    public function register(Request $request)
    {
        $this->validate($request, [
            'phone' => 'required|string|max:11',
            'password' => 'required|string|min:6|max:32',
            'sms_code' => 'required|string|size:6',
        ]);

        try {
            $this->smsService->verifyCode(
                $request->input('phone'),
                $request->input('sms_code'),
                'register'
            );

            $result = $this->userService->register(
                $request->input('phone'),
                $request->input('password'),
                $request->input('source', 1)
            );
            return $this->success($result, '注册成功', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function login(Request $request)
    {
        $this->validate($request, [
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        try {
            $result = $this->userService->login(
                $request->input('phone'),
                $request->input('password')
            );
            return $this->success($result, '登录成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 401);
        }
    }

    public function loginBySms(Request $request)
    {
        $this->validate($request, [
            'phone' => 'required|string|max:11',
            'sms_code' => 'required|string|size:6',
        ]);

        try {
            $this->smsService->verifyCode(
                $request->input('phone'),
                $request->input('sms_code'),
                'login'
            );
            $result = $this->userService->loginBySms($request->input('phone'));
            return $this->success($result, '登录成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 401);
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return $this->success(null, '退出成功');
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        $data = $user->toArray();
        $data['has_pay_password'] = !empty($user->pay_password);
        return $this->success($data);
    }

    public function updateProfile(Request $request)
    {
        $this->validate($request, [
            'nickname' => 'sometimes|string|max:20',
            'avatar' => 'sometimes|string|max:500',
        ]);

        try {
            $user = $this->userService->updateProfile($request->user()->id, $request->only(['nickname', 'avatar']));
            return $this->success($user, '更新成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 发起实名（返回 biz_token，mock 模式可直接 complete）
     */
    public function realNameStart(RealNameRequest $request)
    {
        try {
            $user = $request->user();
            if ($user->is_real_name) {
                return $this->error('您已完成实名认证', 422);
            }

            $realName = $request->input('real_name');
            $idCard = strtoupper(trim($request->input('id_card')));

            if (!$this->faceVerifyService->isAdult($idCard) && config('face.reject_minor', true)) {
                return $this->error('未成年人无法完成实名认证', 422);
            }

            $result = $this->faceVerifyService->startVerify($user->id, $realName, $idCard);
            return $this->success($result, '请完成核验');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 查询人脸核验状态（live 模式轮询）
     */
    public function realNameStatus(Request $request)
    {
        $this->validate($request, [
            'biz_token' => 'required|string',
        ]);

        try {
            $status = $this->faceVerifyService->getVerifyStatus(
                $request->input('biz_token'),
                $request->user()->id
            );
            return $this->success($status);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * 完成实名（必须携带 biz_token，禁止无核验直接落库）
     */
    public function realName(Request $request)
    {
        $this->validate($request, [
            'biz_token' => 'required|string',
        ]);

        try {
            $userId = $request->user()->id;
            $payload = $this->faceVerifyService->completeVerify($request->input('biz_token'));
            $user = $this->userService->realName(
                $userId,
                $payload['real_name'],
                $payload['id_card']
            );
            $this->faceVerifyService->forget($request->input('biz_token'));
            return $this->success($user, '实名认证成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function credit(Request $request)
    {
        try {
            $data = $this->userService->getCreditInfo($request->user()->id);
            return $this->success($data);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    public function setPayPassword(Request $request)
    {
        $this->validate($request, [
            'pay_password' => 'required|string|min:6|max:32',
            'old_pay_password' => 'sometimes|nullable|string|max:32',
            'sms_code' => 'sometimes|nullable|string|size:6',
        ]);

        try {
            $this->userService->setPayPassword(
                $request->user()->id,
                $request->input('pay_password'),
                $request->input('old_pay_password'),
                $request->input('sms_code')
            );
            return $this->success(null, '支付密码设置成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 422);
        }
    }
}
