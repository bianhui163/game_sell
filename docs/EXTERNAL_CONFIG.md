# 外部接口与上线说明（2026-08）

## 后台可配（SysConfig，管理端「系统设置」）

| 分组 | 用途 |
|------|------|
| 支付配置 | `pay_mode`(mock/live)、微信/支付宝密钥、回调 URL、证书路径、商户序列号、支付宝网关 |
| 人脸配置 | `face_mode`、阿里云 AccessKey / 场景 ID、H5 核验页、回跳 URL |
| 短信配置 | 阿里云 / 腾讯云模板与密钥 |
| 费率配置 | 佣金、验号费、包赔、提现手续费与最低额、`withdraw_payout_mode` |

运行时读取优先级：**数据库 SysConfig > `.env` / config/*.php**。

### 提现打款模式 `withdraw_payout_mode`

| 值 | 行为 |
|----|------|
| `mock` | 审批通过后自动置「已到账」（开发默认） |
| `manual` | 审批后保持「待打款」，后台点「确认到账」 |
| `live` | 审批后调微信商家转账 / 支付宝单笔转账（需证书与权限） |

### 支付 live

微信 V3 Native + 支付宝预下单已用 HTTP+openssl 直连（无额外 composer 包）。密钥/证书未配齐会 fail-fast。回调验签仍依赖平台公钥配置。

### 人脸 live

- `InitFaceVerify` / `DescribeFaceVerify` 已对接阿里云 CloudAuth RPC（HTTP + HMAC 签名）
- 前端 `/face-verify` 中转页 + 个人资料弹窗轮询 `GET /user/real-name/status`
- 未配密钥或 Init 失败时回退到自建 H5 URL 骨架

## 本轮业务加固

1. **退款统一走渠道**：卖家同意退款、管理员强制取消（已支付）、申诉全额退 → `PaymentService::refund`（先渠道后记账）。
2. **部分退款**：申诉裁决部分退 → `PaymentService::partialRefund`（微信/支付宝按金额退 + 财务记账）。
3. **管理员二次确认**：强制取消需输入 `CONFIRM_CANCEL`；直退需 `CONFIRM_REFUND` + 审计。
4. **身份证**：新增 `id_card_hash`（SHA256）唯一约束，替代仅 last4。
5. **账号凭证**：`GET /orders/{id}/credentials`，买家换绑后/管理员验号阶段可查看，写审计。
6. **提现打款**：审批后走 `WithdrawPayoutService`；支持 mark-paid / retry-payout。
7. **支付自检**：`GET /admin/pay/diagnostics`；`POST /admin/pay/test-callback-verify`（仅验签）。

## 上线前 checklist

完整可勾选清单（含代码核对）：**[LAUNCH_CHECKLIST.md](./LAUNCH_CHECKLIST.md)**

- [ ] `APP_ENV=production`，关闭 demo / 短信回显
- [ ] CORS 白名单域名（禁止 `*`）
- [ ] 后台填支付/短信/人脸/打款模式；确认 `pay_mode=mock` 直到证书与商户权限就绪
- [ ] 队列 worker 常驻（短信 Job）
- [ ] 执行迁移：`php artisan migrate`（含 `id_card_hash`、提现 `payout_*` 字段）
- [ ] 阅读 [PRODUCTION.md](./PRODUCTION.md) 配置队列 worker 与 schedule
