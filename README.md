# 游戏账号交易平台

Laravel 8 + Vue 3 全栈游戏账号交易系统，含用户端、卖家中心与管理后台。

## 技术栈

- **后端**：Laravel 8 / PHP 8.0+ / MySQL / Sanctum
- **前端**：Vue 3 / Vite / Element Plus / Tailwind CSS / Pinia

## 功能概览

- 账号发布、浏览、搜索与下单
- 支付（支持 mock / 微信 / 支付宝配置）
- 验号、申诉、评价、站内信与聊天
- 优惠券、信用分、余额提现
- 管理后台：用户 / 订单 / 财务 / RBAC / 风控 / 工单等

## 快速开始

### 1. 后端

```bash
composer install
cp .env.example .env
php artisan key:generate
# 编辑 .env 配置数据库等
php artisan migrate
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

要求 PHP **8.0+**（勿用 7.4）。

### 2. 前端

```bash
cd frontend
npm install
cp .env.example .env   # 可选
npm run dev            # http://localhost:3000
```

开发模式下 Vite 会将 `/api` 代理到 `http://127.0.0.1:8000`。

生产构建：

```bash
cd frontend
npm run build
```

### 3. 关键配置

详见 `.env.example` 与 `frontend/.env.example`。常见项：

| 变量 | 说明 |
|------|------|
| `APP_URL` | 后端地址 |
| `DB_*` | 数据库 |
| `CORS_ALLOWED_ORIGINS` | 前端域名 |
| `PAYMENT_MODE` | `mock` / `live` |
| `VITE_API_BASE_URL` | 前端 API 前缀，默认 `/api/v1` |

## 目录结构

```
├── app/                 # Laravel 业务代码
├── routes/api.php       # API 路由
├── database/migrations/ # 数据库迁移
├── frontend/            # Vue 前端
└── .env.example         # 环境变量模板
```

## 安全说明

- 请勿提交 `.env`、密钥与证书
- 生产环境务必设置 `APP_DEBUG=false`、`PAYMENT_MODE=live`（若真实收款）并收紧 CORS
