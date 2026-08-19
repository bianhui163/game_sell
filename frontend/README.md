# 游戏账号交易平台 - 前端

基于 Vue 3 + Vite + Tailwind CSS 构建的现代化前端应用。

## 技术栈

- **框架**: Vue 3 (Composition API)
- **构建工具**: Vite 5
- **路由**: Vue Router 4
- **状态管理**: Pinia
- **HTTP 客户端**: Axios
- **样式**: Tailwind CSS
- **图标**: Heroicons

## 项目结构

```
frontend/
├── src/
│   ├── components/          # 公共组件
│   │   ├── Navbar.vue       # 导航栏
│   │   ├── AdminNavbar.vue  # 管理后台导航
│   │   └── Footer.vue       # 页脚
│   ├── views/               # 页面组件
│   │   ├── Home.vue         # 首页
│   │   ├── auth/            # 认证相关
│   │   ├── accounts/        # 账号相关
│   │   ├── orders/          # 订单相关
│   │   ├── user-center/     # 个人中心
│   │   └── admin/           # 管理后台
│   ├── stores/              # Pinia 状态管理
│   │   └── auth.js          # 认证状态
│   ├── utils/               # 工具函数
│   │   └── api.js           # Axios 配置
│   ├── router/              # 路由配置
│   │   └── index.js
│   ├── App.vue              # 根组件
│   ├── main.js              # 入口文件
│   └── style.css            # 全局样式
├── index.html               # HTML 模板
├── vite.config.js           # Vite 配置
├── tailwind.config.js       # Tailwind 配置
├── postcss.config.js        # PostCSS 配置
└── package.json             # 依赖配置
```

## 快速开始

### 安装依赖

```bash
cd frontend
npm install
```

### 开发模式

```bash
npm run dev
```

访问 http://localhost:3000

### 生产构建

```bash
npm run build
```

### 预览生产版本

```bash
npm run preview
```

## 主要功能

### 用户端

- ✅ 用户注册/登录
- ✅ 账号列表浏览（支持筛选、排序、分页）
- ✅ 账号详情查看
- ✅ 账号收藏
- ✅ 发布账号
- ✅ 个人中心
  - 个人资料管理
  - 实名认证
  - 支付密码设置
  - 我的订单
  - 我的账号
  - 我的收藏
  - 账户余额
  - 消息中心

### 管理后台

- ✅ Dashboard 统计
- ✅ 用户管理
- ✅ 账号管理
- ✅ 订单管理
- ✅ 财务管理

## API 集成

前端通过 Axios 与后端 API 交互：

- **API 基础路径**: `/api/v1`
- **认证方式**: Bearer Token (Laravel Sanctum)
- **代理配置**: Vite 开发服务器自动代理到 `http://127.0.0.1:8000`

## 响应式设计

- 移动端优先
- 支持平板和桌面设备
- 使用 Tailwind CSS 响应式类

## 浏览器支持

- Chrome (最新版)
- Firefox (最新版)
- Safari (最新版)
- Edge (最新版)

## 开发规范

- 使用 Composition API (`<script setup>`)
- 遵循 Vue 官方风格指南
- 使用 Tailwind CSS 实用类
- 组件命名采用 PascalCase
- 文件命名采用 PascalCase

## 后续优化

- [ ] 添加单元测试 (Vitest)
- [ ] 添加 E2E 测试 (Playwright)
- [ ] 实现国际化 (vue-i18n)
- [ ] 添加暗黑模式支持
- [ ] 性能优化（懒加载、代码分割）
- [ ] PWA 支持

## 许可证

MIT