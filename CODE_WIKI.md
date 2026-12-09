# 游戏账号交易平台 — CODE WIKI

## 架构概览

```
frontend (Vue3 + Vite + Element Plus)
        │  /api/v1
        ▼
Laravel 8 API (Sanctum)
  ├── Controllers / Services
  ├── PaymentGateway / FaceVerifyService / UploadService (adapter)
  ├── Jobs (SendSmsJob / SendNotificationJob)
  └── Console (orders:expire / orders:timeout-check / credit:restore)
```

## 核心业务流程

1. **注册/登录**：短信验证码（`scene`）→ 注册校验 `sms_code`；支持密码登录与 `/user/login-sms`
2. **发布账号**：上传图片（本地/OSS）→ 审核上架
3. **下单支付**：余额即时扣款；微信/支付宝创建支付单 → 回调验签入账 → 待验号
4. **验号/换绑/确认**：管理员验号 → 卖家换绑 → 买家确认 → 结算
5. **申诉/退款/包赔**：买家申诉 → 后台仲裁；找回包赔胜诉走 `FinanceService::compensate`（不与退款叠加）

## 适配器与 Mock

| 模块 | 配置 | 无密钥行为 |
|------|------|------------|
| 支付 | `config/payment.php` `PAYMENT_MODE=mock\|live` | 返回 `qr_code` + `pay_url`，可用 `/api/v1/pay/mock-pay` 模拟到账 |
| 人脸实名 | `config/face.php` `FACE_VERIFY_MODE=mock\|live` | `/user/real-name/start` 返回 token，无需活体即可 complete |
| 上传 | `OSS_DRIVER=local\|aliyun` | 本地 `public` 盘 + 压缩水印；有密钥走 `oss` disk |
| 短信 | `config/sms.php` | 验证码入缓存，APP_DEBUG 时响应带回 code；运营商发送走队列 |

### 支付统一返回字段

```json
{
  "pay_channel": 1,
  "pay_order_no": "PAY...",
  "amount": 100.00,
  "qr_code": "...",
  "pay_url": "...",
  "expire_time": "...",
  "pay_status": 0
}
```

### Mock 回调验签

字段：`pay_order_no`、`channel_order_no`、`amount`、`sign`  
`sign = HMAC-SHA256(ksort(query), PAYMENT_MOCK_SECRET)`

## 关键 API（v1）

| 方法 | 路径 | 说明 |
|------|------|------|
| POST | `/sms/send` | 发验证码，参数 `phone` + `scene` |
| POST | `/user/register` | 需 `sms_code` |
| POST | `/user/login-sms` | 短信登录 |
| POST | `/user/real-name/start` | 发起实名，返回 `biz_token` |
| POST | `/user/real-name` | 提交实名（可带 `biz_token`） |
| POST | `/upload` | 字段 `file` |
| POST | `/pay/create` | 创建支付 |
| GET | `/pay/query/{orderNo}` | 查询支付状态 |
| POST | `/pay/callback/{wechat\|alipay}` | 支付回调（无需登录，需验签） |
| GET/POST | `/pay/mock-pay` | Mock 一键到账 |
| POST | `/orders/{id}/pay` | 余额即时成功；第三方返回支付参数 |

## 队列与定时任务

- `SendSmsJob`：异步投递短信
- `SendNotificationJob`：异步站内信（超时提醒等）
- `php artisan orders:expire`：每分钟取消过期未支付订单
- `php artisan orders:timeout-check`：每小时超时提醒/自动退款
- `php artisan credit:restore`：每日 03:00 信用分周期恢复

队列：`.env` 中 `QUEUE_CONNECTION=redis`（或 `database`，已提供 `jobs` 表迁移）。无 worker 时可用 `sync`。

### 生产调度（必配）

```bash
# 1) 队列 worker（redis / database）
php artisan queue:work --sleep=3 --tries=3

# 2) 定时任务（每分钟）
* * * * * cd /path/to/game_sell && php artisan schedule:run >> /dev/null 2>&1

# 本地开发可不用 crontab：
php artisan schedule:work
```

Kernel 已注册：`orders:expire`（每分钟）、`orders:timeout-check`（每小时）、`credit:restore`（每天 03:00）。

## 测试账号（db:seed）

| 角色 | 手机号 | 密码 |
|------|--------|------|
| 管理员 | 13800000000 | admin123 |
| 卖家 | 13600000001 | demo123456 |
| 买家 | 13600000002 | demo123456 |

冒烟脚本：`php test_api.php`（需先 `php artisan serve`，默认 mock 支付）。

## 生产上线检查清单

> 完整可勾选清单与代码核对见 **[docs/LAUNCH_CHECKLIST.md](docs/LAUNCH_CHECKLIST.md)**。

1. `APP_ENV=production`、`APP_DEBUG=false`、`SMS_EXPOSE_CODE=false`
2. 支付：后台 `pay_mode` 默认保持 `mock`；密钥与证书就绪、自检通过后再切 `live`（代码已对接微信 V3 / 支付宝，无需额外 SDK 包）
3. `CORS_ALLOWED_ORIGINS` 设为前端域名；`VITE_SHOW_DEMO_TIPS=false` 重新 build
4. `QUEUE_CONNECTION=redis` + `queue:work`；crontab `schedule:run`
5. `SMS_NOTIFY_ENABLED=true` 并配置通知模板（可选）
6. `php artisan storage:link`；HTTPS + 关闭测试种子账号弱口令
7. 迁移含 `id_card_hash`、提现 `payout_*`；提现打款模式按环境配置

## 资金与权限（V1.6）

- 结算/退款/包赔/充值：流水幂等 + 订单行锁；`/pay/refund` 不可重复入账
- 后台 API：`admin` + `permission:xxx` 双层校验（超管/无角色兼容全权限）
- 黑名单：写库同时同步 Cache，下单风控查 Cache + `t_blacklist`
- 超时自动退款统一走 `FinanceService::refund`

## 站点配置与风控处置（V1.7）

- 公开接口：`GET /api/v1/site/config`（站点名/ICP/客服电话微信QQ/邮箱/地址/服务时段）
- 前台 Footer、帮助中心、账号详情、申诉页从 `useSiteStore` 读取，后台「系统设置」可改
- 风控中心「风险预警」支持：强制取消订单、冻结买家、拉黑买家；金额/状态正确展示

## 中间件

- `auth:sanctum`：登录态
- `admin`：管理员（role=3）
- `permission:a,b`：需具备任一权限标识
- `rate.limit:max,minutes`：自定义限流（短信/登录/注册/充值/上传/支付创建）

## 后台菜单

动态路由由 `/admin/my-menus` 下发；组件位于 `frontend/src/views/admin/*.vue`。  
除基础业务菜单外，已包含：公告、优惠券、操作日志、敏感词、代码生成。  
未分配 `admin_role_id` 的管理员兼容为超管可见。

## 前端要点

- `VITE_API_BASE_URL` 默认 `/api/v1`
- 公共组件 `ImageUpload`：走 `POST /upload`
- 支付：创建后展示/打开 `pay_url`，轮询 `GET /pay/query/{orderNo}`

## 本地启动

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan serve

cd frontend && npm install && npm run dev
# 可选：php artisan queue:work
# 可选：php artisan schedule:work
```
