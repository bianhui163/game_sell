<?php

namespace App\Services;

use App\Models\User;
use App\Models\CreditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function register(string $phone, string $password, int $source = 1): array
    {
        return DB::transaction(function () use ($phone, $password, $source) {
            $exists = User::where('phone', $phone)->exists();
            if ($exists) {
                throw new \Exception('该手机号已注册');
            }

            $user = User::create([
                'phone' => $phone,
                'password' => Hash::make($password),
                'nickname' => '用户' . substr($phone, -4),
                'role' => 1,
                'credit_score' => 100,
                'credit_level' => 3,
                'register_source' => $source,
                'status' => 1,
            ]);

            $token = $user->createToken('api')->plainTextToken;

            return [
                'user' => $user,
                'token' => $token,
            ];
        });
    }

    public function login(string $phone, string $password): array
    {
        $user = User::where('phone', $phone)->first();

        if (!$user) {
            throw new \Exception('账号不存在');
        }

        if ($user->status == 3) {
            throw new \Exception('账号已被封禁');
        }

        if (!Hash::check($password, $user->password)) {
            throw new \Exception('密码错误');
        }

        $user->update([
            'last_login_time' => now(),
            'last_login_ip' => request()->ip(),
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function getUserById(int $id): ?User
    {
        return User::find($id);
    }

    public function getUserByPhone(string $phone): ?User
    {
        return User::where('phone', $phone)->first();
    }

    public function updateProfile(int $userId, array $data): User
    {
        $user = User::findOrFail($userId);
        $allowedFields = ['nickname', 'avatar'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                if ($field === 'nickname') {
                    if ($user->nickname !== $data[$field]) {
                        if ($user->nickname_updated_at && $user->nickname_updated_at >= now()->subDays(30)) {
                            throw new \Exception('昵称每30天只能修改一次');
                        }
                        $user->nickname_updated_at = now();
                    }
                }
                $user->$field = $data[$field];
            }
        }

        $user->save();
        return $user;
    }

    public function loginBySms(string $phone): array
    {
        $user = User::where('phone', $phone)->first();

        if (!$user) {
            throw new \Exception('账号不存在，请先注册');
        }

        if ($user->status == 3) {
            throw new \Exception('账号已被封禁');
        }

        $user->update([
            'last_login_time' => now(),
            'last_login_ip' => request()->ip(),
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function realName(int $userId, string $realName, string $idCard): User
    {
        $user = User::findOrFail($userId);

        if ($user->is_real_name) {
            throw new \Exception('您已完成实名认证');
        }

        $idCard = strtoupper(trim($idCard));
        if (!$this->validateIdCard($idCard)) {
            throw new \Exception('身份证号格式不正确');
        }

        $realName = trim($realName);
        if (!preg_match('/^[\x{4e00}-\x{9fa5}a-zA-Z·]{2,20}$/u', $realName)) {
            throw new \Exception('真实姓名格式不正确');
        }

        $hash = hash('sha256', $idCard);
        $exists = User::where('id_card_hash', $hash)
            ->where('is_real_name', 1)
            ->where('id', '!=', $userId)
            ->exists();
        if (!$exists) {
            // 兼容尚未回填 hash 的老数据：仍用 last4 做弱校验
            $last4 = substr($idCard, -4);
            $exists = User::where('id_card_last4', $last4)
                ->where('is_real_name', 1)
                ->where('id', '!=', $userId)
                ->where(function ($q) {
                    $q->whereNull('id_card_hash')->orWhere('id_card_hash', '');
                })
                ->exists();
        }
        if ($exists) {
            throw new \Exception('该身份证已被其他账号绑定');
        }

        $isAdult = true;
        /** @var FaceVerifyService $face */
        $face = app(FaceVerifyService::class);
        $isAdult = $face->isAdult($idCard);

        if (!$isAdult && config('face.reject_minor', true)) {
            throw new \Exception('未成年人无法完成实名认证');
        }

        $user->real_name = $realName;
        $user->id_card = encrypt($idCard);
        $user->id_card_last4 = substr($idCard, -4);
        $user->id_card_hash = $hash;
        $user->is_real_name = 1;
        $user->real_name_time = now();
        if (\Illuminate\Support\Facades\Schema::hasColumn('t_user', 'is_minor')) {
            $user->is_minor = $isAdult ? 0 : 1;
        }
        $user->save();

        return $user;
    }

    /**
     * 校验18位身份证号格式（支持最后一位X）
     */
    private function validateIdCard(string $idCard): bool
    {
        if (!preg_match('/^\d{17}[\dX]$/', $idCard)) {
            return false;
        }

        // 校验位加权因子
        $factor = [7, 9, 10, 5, 8, 4, 2, 1, 6, 3, 7, 9, 10, 5, 8, 4, 2];
        // 校验码对应值
        $checkCodes = ['1', '0', 'X', '9', '8', '7', '6', '5', '4', '3', '2'];

        $sum = 0;
        for ($i = 0; $i < 17; $i++) {
            $sum += (int) $idCard[$i] * $factor[$i];
        }

        $checkCode = $checkCodes[$sum % 11];
        return $idCard[17] === $checkCode;
    }

    /**
     * 从身份证号提取出生日期（YYYYMMDD）
     */
    private function extractBirthday(string $idCard): ?string
    {
        if (strlen($idCard) !== 18) {
            return null;
        }
        $year = substr($idCard, 6, 4);
        $month = substr($idCard, 10, 2);
        $day = substr($idCard, 12, 2);

        if (checkdate((int) $month, (int) $day, (int) $year)) {
            return $year . $month . $day;
        }

        return null;
    }

    /**
     * 校验支付密码（余额支付 / 提现等场景）
     */
    public function assertPayPassword(int $userId, ?string $payPassword): void
    {
        $user = User::findOrFail($userId);

        if (empty($user->pay_password)) {
            throw new \Exception('请先设置支付密码');
        }

        if ($payPassword === null || $payPassword === '') {
            throw new \Exception('请输入支付密码');
        }

        if (!Hash::check($payPassword, $user->pay_password)) {
            throw new \Exception('支付密码错误');
        }
    }

    /**
     * 首次设置可直接写入；已设置则必须提供原支付密码或短信验证码
     */
    public function setPayPassword(
        int $userId,
        string $payPassword,
        ?string $oldPayPassword = null,
        ?string $smsCode = null
    ): User {
        $user = User::findOrFail($userId);

        if (!empty($user->pay_password)) {
            $verified = false;
            if ($oldPayPassword !== null && $oldPayPassword !== '' && Hash::check($oldPayPassword, $user->pay_password)) {
                $verified = true;
            }
            if (!$verified && $smsCode !== null && $smsCode !== '') {
                /** @var SmsService $sms */
                $sms = app(SmsService::class);
                $sms->verifyCode($user->phone, $smsCode, 'pay_password');
                $verified = true;
            }
            if (!$verified) {
                throw new \Exception('修改支付密码需验证原支付密码或短信验证码');
            }
        }

        $user->pay_password = Hash::make($payPassword);
        $user->save();
        return $user;
    }

    public function changeRole(int $userId, int $role): User
    {
        $user = User::findOrFail($userId);
        $user->role = $role;
        $user->save();
        return $user;
    }

    public function updateStatus(int $userId, int $status): User
    {
        $user = User::findOrFail($userId);
        $user->status = $status;
        $user->save();
        return $user;
    }

    public function getCreditInfo(int $userId): array
    {
        $user = User::findOrFail($userId);
        $logs = CreditLog::where('user_id', $userId)
            ->orderBy('create_time', 'desc')
            ->limit(20)
            ->get();

        return [
            'credit_score' => $user->credit_score,
            'credit_level' => $user->credit_level,
            'logs' => $logs,
        ];
    }

    public function listUsers(array $filters, int $perPage = 20)
    {
        $query = User::query();

        // 用户管理页面排除管理员（管理员在单独页面管理）
        if (!empty($filters['exclude_admin'])) {
            $query->where('role', '!=', 3);
        }

        if (!empty($filters['keyword'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('phone', 'like', "%{$filters['keyword']}%")
                  ->orWhere('nickname', 'like', "%{$filters['keyword']}%");
            });
        }

        if (!empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['start_time'])) {
            $query->where('create_time', '>=', $filters['start_time']);
        }

        if (!empty($filters['end_time'])) {
            $query->where('create_time', '<=', $filters['end_time']);
        }

        return $query->orderBy('create_time', 'desc')->paginate($perPage);
    }
}
