# 生产部署指南

## 1. 环境变量（复制 `.env.example`）

| 变量 | 生产建议 |
|------|----------|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | 后端 API 公网地址，如 `https://api.example.com` |
| `APP_FRONTEND_URL` | 前端站点地址，如 `https://www.example.com` |
| `CORS_ALLOWED_ORIGINS` | 前端域名白名单，逗号分隔 |
| `QUEUE_CONNECTION` | `redis` 或 `database` |
| `CACHE_DRIVER` | `redis`（可选） |
| `SHOW_DEMO_TIPS` / `SMS_EXPOSE_CODE` | `false` |

支付 / 人脸 / 短信密钥优先在后台「系统设置」写入 `SysConfig`，`.env` 作兜底。

## 2. 数据库与迁移

```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
```

## 3. 队列 Worker（短信等异步任务）

`SendSmsJob` 走队列；`QUEUE_CONNECTION=sync` 时同步执行，生产请改为 `redis`：

```bash
# 方式 A：Supervisor 常驻
php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600

# 方式 B：Windows 开发机可手动开终端运行上述命令
```

`database` 驱动需已执行 `jobs` 表迁移：

```bash
php artisan queue:work database --sleep=3 --tries=3
```

## 4. 定时任务（订单超时等）

`app/Console/Kernel.php` 已注册：

- `orders:expire` — 每分钟
- `orders:timeout-check` — 每小时
- `credit:restore` — 每天 03:00

Linux crontab：

```cron
* * * * * cd /path/to/game_sell && php artisan schedule:run >> /dev/null 2>&1
```

Windows 可用计划任务每分钟执行 `php artisan schedule:run`。

## 5. 前端构建

```bash
cd frontend
cp .env.example .env.production
# 设置 VITE_API_BASE_URL=https://api.example.com/api/v1
# 设置 VITE_SHOW_DEMO_TIPS=false
npm ci
npm run build
```

将 `frontend/dist` 部署到 Nginx / CDN，并反向代理 `/api` 到 Laravel。

## 6. 支付 live 上线前

1. 后台「系统设置 → 支付配置」：`pay_mode=live`，填齐微信/支付宝密钥与回调 URL  
2. 点击「运行自检」，确认无 error  
3. 回调地址（需公网 HTTPS）：
   - 微信：`{APP_URL}/api/v1/pay/callback/wechat`
   - 支付宝：`{APP_URL}/api/v1/pay/callback/alipay`
4. 微信 V3 回调解密需配置 **32 位 APIv3 密钥**（`pay_wechat_key` / `WECHAT_PAY_KEY`）

## 7. 提现打款

| `withdraw_payout_mode` | 说明 |
|------------------------|------|
| `mock` | 审批即到账（开发） |
| `manual` | 线下打款后财务页「确认到账」 |
| `live` | 调渠道转账（需商户权限） |

## 8. 自检 API（管理员）

- `GET /api/v1/admin/pay/diagnostics` — 配置检查报告  
- `POST /api/v1/admin/pay/test-callback-verify` — 仅验签不入账  

完整可勾选清单（含代码核对）：[LAUNCH_CHECKLIST.md](./LAUNCH_CHECKLIST.md)  
配置说明：[EXTERNAL_CONFIG.md](./EXTERNAL_CONFIG.md)。
