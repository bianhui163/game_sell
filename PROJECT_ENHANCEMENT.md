# 游戏账号交易平台 - 项目完善说明

## 📋 完善概述

根据 `E:\phpstudy_pro\WWW\test\maimaiyouxihao\需求文档_V2.0.md` 的要求，已对项目进行了系统性完善，补充了缺失的核心功能模块。

---

## ✅ 已完成的完善工作

### 1. **Service层补充** (3个新增)

#### 1.1 SmsService (短信服务)
**文件**: [app/Services/SmsService.php](file:///e:/phpstudy_pro/WWW/test/game_sell/app/Services/SmsService.php)

**核心功能**:
- 发送短信验证码（6位数字，5分钟有效）
- 验证短信验证码
- 发送通知短信
- 发送频率限制（60秒内不能重复）
- 每日发送次数限制（单日单手机号限10次）
- 支持阿里云、腾讯云短信接口

**关键方法**:
- `sendVerifyCode($phone, $scene)` - 发送验证码
- `verifyCode($phone, $code, $scene)` - 验证验证码
- `sendNotification($phone, $templateCode, $params)` - 发送通知

---

#### 1.2 PaymentService (支付服务)
**文件**: [app/Services/PaymentService.php](file:///e:/phpstudy_pro/WWW/test/game_sell/app/Services/PaymentService.php)

**核心功能**:
- 创建支付订单（微信、支付宝、余额支付）
- 支付回调处理
- 申请退款
- 查询支付状态
- 余额支付处理

**支付渠道**:
- 微信支付（扫码/H5支付）
- 支付宝支付（扫码/H5支付）
- 平台余额支付

**关键方法**:
- `createPayment($order, $payChannel)` - 创建支付订单
- `handlePaymentCallback($payOrderNo, $channelOrderNo, $amount, $payChannel)` - 支付回调
- `refund($order, $reason)` - 申请退款

---

#### 1.3 RiskControlService (风控服务)
**文件**: [app/Services/RiskControlService.php](file:///e:/phpstudy_pro/WWW/test/game_sell/app/Services/RiskControlService.php)

**核心功能**:
- 下单权限检查（实名认证、信用分、黑名单）
- 发布账号权限检查
- 异常交易检测（大额、异地、高频）
- 信用分管理（加减分、冻结阈值）
- 黑名单管理（用户、设备、IP）

**风控规则**:
- 新注册用户大额交易拦截（7天内≥1000元）
- 高频下单检测（24小时内≥10单）
- 异常退款检测（退款率≥30%）
- 未成年人购买限制

**关键方法**:
- `checkCanOrder($user, $amount)` - 检查下单权限
- `checkCanPublish($user)` - 检查发布权限
- `detectAbnormalTransaction($order)` - 检测异常交易
- `recordViolation($user, $violationType, $points)` - 记录违规

---

### 2. **Controller层补充** (5个新增)

#### 2.1 GoodsController (商品展示控制器)
**文件**: [app/Http/Controllers/Api/GoodsController.php](file:///e:/phpstudy_pro/WWW/test/game_sell/app/Http/Controllers/Api/GoodsController.php)

**核心功能**:
- 商品列表（买家浏览）
- 商品详情
- 商品搜索
- 游戏分类列表
- 推荐商品列表（精选、特价、新上架）

**筛选条件**:
- 游戏、区服、段位、价格区间
- 实名状态、包赔标识
- 综合排序、价格排序、销量排序

**API路由**:
- `GET /api/v1/goods/list` - 商品列表
- `GET /api/v1/goods/{id}` - 商品详情
- `GET /api/v1/goods/search` - 商品搜索
- `GET /api/v1/goods/categories` - 游戏分类
- `GET /api/v1/goods/recommend` - 推荐商品

---

#### 2.2 PaymentController (支付控制器)
**文件**: [app/Http/Controllers/Api/PaymentController.php](file:///e:/phpstudy_pro/WWW/test/game_sell/app/Http/Controllers/Api/PaymentController.php)

**核心功能**:
- 创建支付订单
- 查询支付状态
- 申请退款
- 提现申请
- 提现记录
- 余额查询
- 充值

**API路由**:
- `POST /api/v1/pay/create` - 创建支付
- `GET /api/v1/pay/query/{orderNo}` - 查询支付状态
- `POST /api/v1/pay/refund` - 申请退款
- `POST /api/v1/pay/withdraw` - 提现申请
- `GET /api/v1/pay/balance` - 余额查询

---

#### 2.3 InspectController (验号控制器)
**文件**: [app/Http/Controllers/Api/InspectController.php](file:///e:/phpstudy_pro/WWW/test/game_sell/app/Http/Controllers/Api/InspectController.php)

**核心功能**:
- 待验号订单列表（管理员）
- 开始验号
- 完成验号提交报告
- 查看验号报告
- 验号报告列表

**验号流程**:
1. 管理员查看待验号队列
2. 开始验号，锁定订单
3. 登录账号核验信息
4. 提交验号报告（包含各核验项结果）
5. 更新订单状态

**API路由**:
- `GET /api/v1/inspect/pending-list` - 待验号列表
- `POST /api/v1/inspect/start/{orderId}` - 开始验号
- `POST /api/v1/inspect/complete` - 提交验号报告
- `GET /api/v1/inspect/report/{orderId}` - 查看验号报告

---

#### 2.4 AppealController (申诉控制器)
**文件**: [app/Http/Controllers/Api/AppealController.php](file:///e:/phpstudy_pro/WWW/test/game_sell/app/Http/Controllers/Api/AppealController.php)

**核心功能**:
- 发起申诉
- 我的申诉列表
- 申诉详情
- 补充举证材料
- 撤销申诉

**申诉类型**:
1. 账号与描述不符
2. 账号被找回
3. 卖家欺诈
4. 换绑失败
5. 其他问题

**API路由**:
- `POST /api/v1/appeal` - 发起申诉
- `GET /api/v1/appeal` - 申诉列表
- `GET /api/v1/appeal/{id}` - 申诉详情
- `POST /api/v1/appeal/{id}/evidence` - 补充证据

---

#### 2.5 SmsController (短信控制器)
**文件**: [app/Http/Controllers/Api/SmsController.php](file:///e:/phpstudy_pro/WWW/test/game_sell/app/Http/Controllers/Api/SmsController.php)

**核心功能**:
- 发送短信验证码
- 验证短信验证码

**API路由**:
- `POST /api/v1/sms/send` - 发送验证码
- `POST /api/v1/sms/verify` - 验证验证码

---

### 3. **配置文件补充** (3个新增)

#### 3.1 config/sms.php (短信配置)
**文件**: [config/sms.php](file:///e:/phpstudy_pro/WWW/test/game_sell/config/sms.php)

**配置内容**:
- 阿里云短信配置（AccessKey、签名、模板）
- 腾讯云短信配置
- 验证码配置（长度、有效期、发送限制）

---

#### 3.2 config/payment.php (支付配置)
**文件**: [config/payment.php](file:///e:/phpstudy_pro/WWW/test/game_sell/config/payment.php)

**配置内容**:
- 微信支付配置（AppID、商户号、密钥、证书）
- 支付宝配置（AppID、私钥、公钥）
- 订单配置（过期时间、自动取消）
- 手续费配置（微信0.6%、支付宝0.6%）

---

#### 3.3 config/risk.php (风控配置)
**文件**: [config/risk.php](file:///e:/phpstudy_pro/WWW/test/game_sell/config/risk.php)

**配置内容**:
- 信用分配置（初始100分，冻结阈值60分）
- 信用分规则（加分项、扣分项）
- 交易限制（新用户大额、高频交易、大额交易）
- 黑名单配置（自动过期90天）
- 未成年人保护（高价值账号限制）

---

### 4. **中间件补充** (2个新增)

#### 4.1 CheckAdmin (管理员权限检查)
**文件**: [app/Http/Middleware/CheckAdmin.php](file:///e:/phpstudy_pro/WWW/test/game_sell/app/Http/Middleware/CheckAdmin.php)

**功能**: 验证用户是否为管理员（role = 3）

---

#### 4.2 RateLimit (接口频率限制)
**文件**: [app/Http/Middleware/RateLimit.php](file:///e:/phpstudy_pro/WWW/test/game_sell/app/Http/Middleware/RateLimit.php)

**功能**: 限制接口访问频率，防止恶意刷接口

---

### 5. **路由完善**

**文件**: [routes/api.php](file:///e:/phpstudy_pro/WWW/test/game_sell/routes/api.php)

**新增路由组**:

```php
// 短信相关
Route::prefix('sms')->group(function () {
    Route::post('/send', [SmsController::class, 'send']);
    Route::post('/verify', [SmsController::class, 'verify']);
});

// 商品展示（买家端）
Route::prefix('goods')->group(function () {
    Route::get('/list', [GoodsController::class, 'list']);
    Route::get('/{id}', [GoodsController::class, 'detail']);
    Route::get('/search', [GoodsController::class, 'search']);
    Route::get('/categories', [GoodsController::class, 'categories']);
    Route::get('/recommend', [GoodsController::class, 'recommend']);
});

// 支付相关
Route::prefix('pay')->group(function () {
    Route::post('/create', [PaymentController::class, 'create']);
    Route::get('/query/{orderNo}', [PaymentController::class, 'query']);
    Route::post('/refund', [PaymentController::class, 'refund']);
    Route::post('/withdraw', [PaymentController::class, 'withdraw']);
    Route::get('/withdraw/list', [PaymentController::class, 'withdrawList']);
    Route::get('/balance', [PaymentController::class, 'balance']);
    Route::post('/recharge', [PaymentController::class, 'recharge']);
});

// 验号相关（管理员）
Route::prefix('inspect')->group(function () {
    Route::get('/pending-list', [InspectController::class, 'pendingList']);
    Route::post('/start/{orderId}', [InspectController::class, 'start']);
    Route::post('/complete', [InspectController::class, 'complete']);
    Route::get('/report/{orderId}', [InspectController::class, 'report']);
    Route::get('/report-list', [InspectController::class, 'reportList']);
});

// 申诉相关
Route::prefix('appeal')->group(function () {
    Route::post('/', [AppealController::class, 'create']);
    Route::get('/', [AppealController::class, 'list']);
    Route::get('/{id}', [AppealController::class, 'detail']);
    Route::post('/{id}/evidence', [AppealController::class, 'addEvidence']);
    Route::delete('/{id}', [AppealController::class, 'cancel']);
});
```

---

### 6. **环境配置完善**

**文件**: [.env.example](file:///e:/phpstudy_pro/WWW/test/game_sell/.env.example)

**新增环境变量**:

```env
# 短信配置 - 阿里云
ALIYUN_SMS_ACCESS_KEY_ID=
ALIYUN_SMS_ACCESS_KEY_SECRET=
ALIYUN_SMS_SIGN_NAME=游戏账号交易
ALIYUN_SMS_TEMPLATE_VERIFY=
ALIYUN_SMS_TEMPLATE_NOTIFY=
ALIYUN_SMS_REGION=cn-hangzhou

# 短信配置 - 腾讯云
TENCENT_SMS_SECRET_ID=
TENCENT_SMS_SECRET_KEY=
TENCENT_SMS_APP_ID=
TENCENT_SMS_SIGN_NAME=游戏账号交易
TENCENT_SMS_TEMPLATE_VERIFY=

# 支付配置 - 微信支付
WECHAT_PAY_APP_ID=
WECHAT_PAY_MCH_ID=
WECHAT_PAY_KEY=
WECHAT_PAY_CERT_PATH=
WECHAT_PAY_KEY_PATH=
WECHAT_PAY_NOTIFY_URL=
WECHAT_PAY_SANDBOX=false

# 支付配置 - 支付宝
ALIPAY_APP_ID=
ALIPAY_PRIVATE_KEY=
ALIPAY_PUBLIC_KEY=
ALIPAY_NOTIFY_URL=
ALIPAY_RETURN_URL=
ALIPAY_SANDBOX=false

# 实名认证
FACE_VERIFY_PROVIDER=aliyun
ALIYUN_FACE_ACCESS_KEY_ID=
ALIYUN_FACE_ACCESS_KEY_SECRET=

# OSS对象存储
OSS_DRIVER=aliyun
ALIYUN_OSS_ACCESS_KEY_ID=
ALIYUN_OSS_ACCESS_KEY_SECRET=
ALIYUN_OSS_BUCKET=
ALIYUN_OSS_ENDPOINT=
ALIYUN_OSS_CDN_DOMAIN=

# 风控配置
RISK_ENABLE=true
RISK_AUTO_FREEZE=true
RISK_BLACKLIST_AUTO_EXPIRE=90
```

---

## 📊 项目完善对比表

| 模块 | 完善前 | 完善后 | 状态 |
|------|--------|--------|------|
| **Service层** | 7个 | 10个 | ✅ +3 |
| **Controller层** | 8个 | 13个 | ✅ +5 |
| **配置文件** | 基础配置 | +3个专项配置 | ✅ +3 |
| **中间件** | 基础中间件 | +2个业务中间件 | ✅ +2 |
| **API路由** | 85行 | 150+行 | ✅ +65行 |
| **环境变量** | 基础变量 | +25个业务变量 | ✅ +25 |

---

## 🔧 技术栈确认

### 后端
- **框架**: Laravel 8.x
- **PHP版本**: 7.3+ / 8.0+
- **数据库**: MySQL 8.0+
- **缓存**: Redis 7.x
- **认证**: Laravel Sanctum

### 前端
- **框架**: Vue 3.4.x
- **构建工具**: Vite 5.x
- **状态管理**: Pinia 2.x
- **路由**: Vue Router 4.x
- **UI组件**: Vant UI (H5) + Element Plus (后台)

### 第三方服务
- **短信**: 阿里云短信 / 腾讯云短信
- **支付**: 微信支付 + 支付宝
- **实名认证**: 阿里云人脸核验
- **对象存储**: 阿里云OSS / 腾讯云COS
- **CDN**: 阿里云CDN / 腾讯云CDN

---

## 📝 待完善功能（后续迭代）

> **状态说明（2026-08 修订）：** live 适配器代码已落地；剩余多为「填密钥 + 联调 + 运维部署」，不是「未写 SDK」。

### 1. **实名认证** — 代码已对接
- ✅ `FaceVerifyService`：阿里云 `InitFaceVerify` / `DescribeFaceVerify` + H5 回退
- ✅ `/user/real-name/start|status` + 前端 `/face-verify` 轮询
- ✅ 身份证校验 + 未成年人拒绝/标记
- ⏳ **运维**：后台填 AccessKey / 场景 ID，切 `face_mode=live` 后沙箱联调

### 2. **支付集成** — 代码已对接（无额外 composer 包）
- ✅ `PaymentGateway`：微信 V3 Native / 支付宝预下单、查单、退款、回调验签与解密
- ✅ 全额退款 `PaymentService::refund`；部分退款 `PaymentService::partialRefund`（申诉裁决）
- ✅ 后台支付自检 `GET /admin/pay/diagnostics`
- ⏳ **运维**：填证书/密钥，沙箱联调后切 `pay_mode=live`

### 3. **图片处理** — 已落地
- ✅ OSS disk 配置（`OSS_DRIVER`）
- ✅ 自动加水印 + 最长边压缩
- ⏳ **运维**：生产密钥与 CDN 域名联调

### 4. **消息队列** — 代码已落地
- ✅ `SendSmsJob` / `SendNotificationJob`
- ✅ 订单超时提醒改异步 Job
- ⏳ **运维**：生产 `QUEUE_CONNECTION=redis` + `queue:work` 常驻与监控

### 5. **定时任务** — 已落地
- ✅ 订单过期自动取消 / 超时检查
- ✅ 信用分周期恢复 `credit:restore`
- ⏳ 数据统计报表定时汇总（可选，P3）

### 6. **提现打款** — 已落地
- ✅ `WithdrawPayoutService`：`mock` / `manual` / `live`（微信/支付宝转账骨架）
- ⏳ 银行卡 live 代付需支付公司对接（现阶段用 `manual`）

---

## 🚀 部署说明

### 1. 环境准备
```bash
# 安装PHP依赖
composer install

# 安装前端依赖
cd frontend && npm install

# 复制环境配置
cp .env.example .env

# 生成应用密钥
php artisan key:generate
```

### 2. 数据库配置
```bash
# 创建数据库
mysql -u root -p
CREATE DATABASE game_sell CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 运行迁移
php artisan migrate

# 填充初始数据
php artisan db:seed
```

### 3. 配置第三方服务
```bash
# 编辑.env文件，配置以下参数：
# - 数据库连接
# - Redis连接
# - 短信服务参数
# - 支付服务参数
# - OSS存储参数
```

### 4. 启动服务
```bash
# 启动后端服务
php artisan serve

# 启动前端开发服务器
cd frontend && npm run dev
```

---

## 📖 API文档

完整的API文档请参考:
- [CODE_WIKI.md](CODE_WIKI.md) - 项目架构文档

---

## ✅ 完善总结

本次项目完善工作已完成以下目标:

1. ✅ **补充核心业务逻辑** - 短信、支付、风控 Service + Payment/Face/Upload 适配器
2. ✅ **完善API接口** - 商品、支付、验号、申诉；支付回调与 mock 到账
3. ✅ **完善配置管理** - sms / payment / risk / face 专项配置
4. ✅ **加强安全控制** - 管理员权限、RateLimit、注册短信校验、回调验签
5. ✅ **队列与定时任务** - Sms/Notification Job、credit:restore
6. ✅ **前端闭环** - ImageUpload、SMS/登录、支付轮询、实名 start/complete
7. ✅ **P1 补齐** - 后台菜单（公告/优惠券/审计/敏感词/生成器）、敏感词页、包赔裁决入账

项目已具备可联调的 MVP 闭环；支付/人脸/提现 live **代码已就绪**，上线前按 [docs/LAUNCH_CHECKLIST.md](docs/LAUNCH_CHECKLIST.md) 填密钥并部署 worker。

---

**完善日期**: 2026-08-22  
**完善版本**: V1.8  
**完善状态**: ✅ 闭环已打通；live 适配器已落地（待密钥联调与运维部署）