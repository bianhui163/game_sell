# 上线执行清单（可勾选 + 代码核对）

> 更新日期：2026-08-22  
> 用法：部署前逐项勾选；「代码状态」为仓库现状，**不等于**生产已配置完成。

图例：✅ 代码已具备　⚠️ 需运维配置　❌ 未实现（可选/后续）

---

## A. 环境与安全

| 项 | 代码状态 | 操作 |
|----|----------|------|
| `APP_ENV=production` | ⚠️ | 改 `.env` |
| `APP_DEBUG=false` | ⚠️ | 改 `.env` |
| `SMS_EXPOSE_CODE=false` / 生产不回显验证码 | ✅ 逻辑已强制 | 确认 `.env` |
| `SHOW_DEMO_TIPS=false` + `VITE_SHOW_DEMO_TIPS=false` | ✅ 配置项存在 | 改 env 后前端 rebuild |
| CORS 白名单（禁止生产 `*`） | ✅ `config/cors.php` 生产剔除 `*` | 设 `CORS_ALLOWED_ORIGINS` |
| `APP_URL` / `APP_FRONTEND_URL` 为公网 HTTPS | ⚠️ | 改 `.env` |
| HTTPS + 关闭弱口令种子账号 | ⚠️ | Nginx/证书 + 改密 |
| `php artisan storage:link` | ⚠️ | 部署时执行 |

- [ ] 环境变量已按上表设置
- [ ] 前端生产 build 已关闭 demo 提示
- [ ] CORS 仅白名单域名

---

## B. 数据库与缓存

| 项 | 代码状态 | 操作 |
|----|----------|------|
| `php artisan migrate --force` | ✅ 含 `id_card_hash`、`payout_*` | 执行 |
| `config:cache` / `route:cache` | ⚠️ | 生产执行 |
| Redis（可选 cache/queue） | ⚠️ | 配置 `REDIS_*` |

- [ ] 迁移已执行，无 pending
- [ ] 配置已 cache（生产）

---

## C. 队列与定时任务

| 项 | 代码状态 | 操作 |
|----|----------|------|
| `SendSmsJob` / 通知 Job | ✅ | — |
| `QUEUE_CONNECTION=redis`（或 database） | ⚠️ 默认 example 为 `sync` | 改 `.env` |
| `php artisan queue:work` 常驻 | ⚠️ | Supervisor / 计划任务 |
| `orders:expire` 每分钟 | ✅ `Kernel.php` | crontab `schedule:run` |
| `orders:timeout-check` 每小时 | ✅ | 同上 |
| `credit:restore` 每日 03:00 | ✅ | 同上 |

- [ ] Worker 已常驻且能消费短信 Job
- [ ] crontab 已配置 `* * * * * php artisan schedule:run`

---

## D. 支付（收款 / 退款 / 回调）

| 项 | 代码状态 | 操作 |
|----|----------|------|
| 微信 V3 Native 下单 | ✅ `PaymentGateway::createWechat` | 后台填密钥 |
| 支付宝预下单 | ✅ `createAlipay` | 后台填密钥 |
| 回调验签 + 微信 resource 解密 | ✅ | 配平台公钥 / APIv3 密钥 |
| 全额退款（渠道+记账） | ✅ `PaymentService::refund` | 沙箱测一笔 |
| **部分退款（渠道+记账）** | ✅ `PaymentService::partialRefund` | 申诉裁决测一笔 |
| 支付自检 | ✅ `GET /admin/pay/diagnostics` | 后台点「运行自检」 |
| 验签自测（不入账） | ✅ `POST /admin/pay/test-callback-verify` | 可选 |
| 默认保持 mock 直到就绪 | ✅ `pay_mode` / `PAYMENT_MODE` | 勿过早切 live |

**回调 URL（需公网 HTTPS）：**
- 微信：`{APP_URL}/api/v1/pay/callback/wechat`
- 支付宝：`{APP_URL}/api/v1/pay/callback/alipay`

- [ ] 后台支付配置已保存，自检无 error
- [ ] mock 下全额退 / 部分退流程已测通
- [ ] live 沙箱收款 + 回调入账已测通后再切 `pay_mode=live`

---

## E. 提现打款

| 项 | 代码状态 | 操作 |
|----|----------|------|
| `withdraw_payout_mode=mock` | ✅ 审批即到账 | 开发默认 |
| `manual` + 确认到账 | ✅ 财务页按钮 | 生产初期推荐 |
| `live` 微信/支付宝转账 | ✅ 骨架（需商户权限） | 权限就绪后启用 |
| 银行卡 live 代付 | ❌ | 继续用 `manual` |

- [ ] 打款模式已按环境选定
- [ ] manual 流程：审批 → 线下打款 →「确认到账」已测

---

## F. 人脸 / 短信 / OSS

| 项 | 代码状态 | 操作 |
|----|----------|------|
| 人脸 Init/Describe + 状态轮询 | ✅ | 填 AK/场景 ID 后切 live |
| 短信阿里云/腾讯云 | ✅ | 填模板与密钥 |
| OSS + 水印压缩 | ✅ | 生产密钥与 CDN |

- [ ] 人脸 mock 实名流程 OK；live 仅密钥就绪后开启
- [ ] 短信发送与限流正常
- [ ] 上传图片可访问（local 或 OSS）

---

## G. 业务加固（已实现，回归即可）

| 项 | 代码状态 |
|----|----------|
| 实名必须 `biz_token` | ✅ |
| 余额支付 / 提现需支付密码 | ✅ |
| 管理员强制取消 `CONFIRM_CANCEL` | ✅ |
| 管理员直退 `CONFIRM_REFUND` + 审计 | ✅ |
| 订单凭证 `GET /orders/{id}/credentials` | ✅ |
| 身份证 `id_card_hash` 唯一 | ✅ |

- [ ] 实名 / 支付密码 / 管理员二次确认抽测通过

---

## H. 明确不做或后续（无需阻塞上线）

| 项 | 状态 |
|----|------|
| 银行卡提现 live 代付 | ❌ 用 manual |
| 全文搜索 / ES | ⚠️ 现 LIKE |
| WebSocket 站内信 | ❌ REST 轮询 |
| 统计定时汇总 / 富图表 | ❌ 可选 P3 |
| i18n / 暗色 / PWA / E2E | ❌ 可选 P3 |

---

## 建议执行顺序

1. 本地/预发：迁移 → mock 支付全额/部分退 → 提现 mock/manual → 人脸 mock  
2. 配置队列 + schedule，验证短信 Job  
3. 填支付/人脸密钥，跑自检，沙箱 live  
4. 生产 env + CORS + 关 demo → build 前端 → 切 live  

更多步骤说明见 [PRODUCTION.md](./PRODUCTION.md)、[EXTERNAL_CONFIG.md](./EXTERNAL_CONFIG.md)。
