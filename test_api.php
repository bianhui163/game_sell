<?php
/**
 * 本地冒烟：依赖 php artisan serve + db:seed + PAYMENT_MODE=mock
 * 用法：php test_api.php
 */
function apiRequest($url, $method = 'GET', $data = null, $token = null)
{
    $ch = curl_init('http://127.0.0.1:8000' . $url);
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $resp = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $httpCode, 'data' => json_decode($resp, true), 'raw' => $resp];
}

$pass = 0;
$fail = 0;
function test($name, $result, $ok = null)
{
    global $pass, $fail;
    if ($ok === null) {
        $code = $result['data']['code'] ?? -1;
        $httpCode = $result['code'];
        $ok = ($code >= 200 && $code < 300) || ($httpCode >= 200 && $httpCode < 300 && isset($result['data']['data']));
    }
    if ($ok) {
        echo "✅ $name\n";
        $pass++;
    } else {
        $msg = $result['data']['message'] ?? 'N/A';
        echo "❌ $name (HTTP: {$result['code']}, Code: " . ($result['data']['code'] ?? -1) . ", Msg: $msg)\n";
        $fail++;
    }
}

echo "========== game_sell API 冒烟 ==========\n\n";

echo "--- 公开接口 ---\n";
test('游戏列表', apiRequest('/api/v1/games'));
test('Banner', apiRequest('/api/v1/banners'));
test('账号列表', apiRequest('/api/v1/accounts'));

echo "\n--- 短信（mock 缓存） ---\n";
$phone = '139' . rand(10000000, 99999999);
$sms = apiRequest('/api/v1/sms/send', 'POST', ['phone' => $phone, 'scene' => 'register']);
test('发送注册短信', $sms);
$smsCode = $sms['data']['data']['code'] ?? null;
if (!$smsCode) {
    echo "⚠️ 响应未带回验证码（需 APP_DEBUG=true 且非 production）；跳过注册\n";
}

echo "\n--- 注册 / 登录 ---\n";
if ($smsCode) {
    $r = apiRequest('/api/v1/user/register', 'POST', [
        'phone' => $phone,
        'password' => 'test123456',
        'sms_code' => $smsCode,
        'source' => 1,
    ]);
    test('用户注册', $r);
}

$buyer = apiRequest('/api/v1/user/login', 'POST', [
    'phone' => '13600000002',
    'password' => 'demo123456',
]);
test('买家登录', $buyer);
$buyerToken = $buyer['data']['data']['token'] ?? null;

$admin = apiRequest('/api/v1/user/login', 'POST', [
    'phone' => '13800000000',
    'password' => 'admin123',
]);
test('管理员登录', $admin);
$adminToken = $admin['data']['data']['token'] ?? null;

if ($buyerToken) {
    echo "\n--- 买家 ---\n";
    test('资料', apiRequest('/api/v1/user/profile', 'GET', null, $buyerToken));
    test('余额', apiRequest('/api/v1/pay/balance', 'GET', null, $buyerToken));
    test('申诉列表(分页)', apiRequest('/api/v1/appeal?page=1&page_size=5', 'GET', null, $buyerToken));

    $recharge = apiRequest('/api/v1/pay/recharge', 'POST', [
        'amount' => 1,
        'pay_channel' => 1,
    ], $buyerToken);
    test('创建充值单', $recharge);
    $payOrderNo = $recharge['data']['data']['pay_order_no'] ?? null;
    if ($payOrderNo) {
        $payload = [
            'pay_order_no' => $payOrderNo,
            'channel_order_no' => 'MOCK' . time(),
            'amount' => number_format(1, 2, '.', ''),
        ];
        $signData = [
            'pay_order_no' => $payload['pay_order_no'],
            'channel_order_no' => $payload['channel_order_no'],
            'amount' => $payload['amount'],
        ];
        ksort($signData);
        $secret = 'game_sell_mock_pay';
        $payload['sign'] = hash_hmac('sha256', http_build_query($signData), $secret);
        test('充值 mock 回调', apiRequest('/api/v1/pay/callback/wechat', 'POST', $payload));
        test('充值查单', apiRequest('/api/v1/pay/query/' . urlencode($payOrderNo), 'GET', null, $buyerToken));
    }

    $accounts = apiRequest('/api/v1/accounts?page_size=1');
    $list = $accounts['data']['data']['list'] ?? [];
    $accountId = $list[0]['id'] ?? null;
    if ($accountId) {
        test('账号详情', apiRequest("/api/v1/accounts/$accountId"));
    }
}

if ($adminToken) {
    echo "\n--- 管理后台 ---\n";
    test('我的菜单', apiRequest('/api/v1/admin/my-menus', 'GET', null, $adminToken));
    test('敏感词列表', apiRequest('/api/v1/admin/sensitive-words?page_size=5', 'GET', null, $adminToken));
    test('申诉列表', apiRequest('/api/v1/admin/appeals?page_size=5', 'GET', null, $adminToken));
}

echo "\n========== 结果: {$pass} 通过 / {$fail} 失败 ==========\n";
exit($fail > 0 ? 1 : 0);
