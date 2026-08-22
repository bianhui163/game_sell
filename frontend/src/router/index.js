import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  {
    path: '/',
    name: 'Home',
    component: () => import('@/views/Home.vue'),
    meta: { title: '首页' }
  },
  {
    path: '/accounts',
    name: 'AccountList',
    component: () => import('@/views/accounts/AccountList.vue'),
    meta: { title: '账号列表' }
  },
  {
    path: '/accounts/:id',
    name: 'AccountDetail',
    component: () => import('@/views/accounts/AccountDetail.vue'),
    meta: { title: '账号详情' }
  },
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/auth/Login.vue'),
    meta: { title: '登录', guest: true }
  },
  {
    path: '/register',
    name: 'Register',
    component: () => import('@/views/auth/Register.vue'),
    meta: { title: '注册', guest: true }
  },
  {
    path: '/help',
    name: 'HelpCenter',
    component: () => import('@/views/Help.vue'),
    meta: { title: '帮助中心' }
  },
  {
    path: '/face-verify',
    name: 'FaceVerify',
    component: () => import('@/views/FaceVerify.vue'),
    meta: { requiresAuth: true, title: '人脸核验' }
  },
  {
    path: '/order/create',
    name: 'OrderCreate',
    component: () => import('@/views/orders/OrderCreate.vue'),
    meta: { requiresAuth: true, title: '确认订单' }
  },
  {
    path: '/user-center',
    name: 'UserCenter',
    component: () => import('@/views/user-center/Index.vue'),
    meta: { requiresAuth: true, title: '个人中心' },
    children: [
      { path: '', redirect: '/user-center/profile' },
      { path: 'profile', name: 'UserProfile', component: () => import('@/views/user-center/Profile.vue'), meta: { title: '个人资料' } },
      { path: 'orders', name: 'UserOrders', component: () => import('@/views/user-center/Orders.vue'), meta: { title: '我的订单' } },
      { path: 'accounts', name: 'UserAccounts', component: () => import('@/views/user-center/Accounts.vue'), meta: { title: '我的账号' } },
      { path: 'favorites', name: 'UserFavorites', component: () => import('@/views/user-center/Favorites.vue'), meta: { title: '我的收藏' } },
      { path: 'balance', name: 'UserBalance', component: () => import('@/views/user-center/Balance.vue'), meta: { title: '账户余额' } },
      { path: 'withdraw-records', name: 'UserWithdrawRecords', component: () => import('@/views/user-center/WithdrawRecords.vue'), meta: { title: '提现记录' } },
      { path: 'messages', name: 'UserMessages', component: () => import('@/views/user-center/Messages.vue'), meta: { title: '消息中心' } },
      { path: 'tickets', name: 'UserTickets', component: () => import('@/views/user-center/Tickets.vue'), meta: { title: '客服工单' } },
      { path: 'reviews', name: 'UserReviews', component: () => import('@/views/user-center/Reviews.vue'), meta: { title: '我的评价' } },
      { path: 'appeals', name: 'UserAppeals', component: () => import('@/views/user-center/Appeals.vue'), meta: { title: '我的申诉' } },
      { path: 'history', name: 'UserHistory', component: () => import('@/views/user-center/History.vue'), meta: { title: '浏览历史' } },
      { path: 'credit', name: 'UserCredit', component: () => import('@/views/user-center/Credit.vue'), meta: { title: '卖家信用' } },
      { path: 'coupons', name: 'UserCoupons', component: () => import('@/views/user-center/Coupon.vue'), meta: { title: '优惠券中心' } },
      { path: 'device', name: 'UserDevice', component: () => import('@/views/user-center/Device.vue'), meta: { title: '设备安全' } },
      { path: 'chat', name: 'UserChat', component: () => import('@/views/user-center/Chat.vue'), meta: { title: '站内消息' } }
    ]
  },
  {
    path: '/orders/:id',
    name: 'OrderDetail',
    component: () => import('@/views/orders/OrderDetail.vue'),
    meta: { requiresAuth: true, title: '订单详情' }
  },
  {
    path: '/orders/:id/appeal',
    name: 'AppealCreate',
    component: () => import('@/views/orders/AppealCreate.vue'),
    meta: { requiresAuth: true, title: '发起申诉' }
  },
  {
    path: '/orders/:id/review',
    name: 'ReviewCreate',
    component: () => import('@/views/orders/ReviewCreate.vue'),
    meta: { requiresAuth: true, title: '订单评价' }
  },
  {
    path: '/orders/:id/compensate',
    name: 'CompensateClaim',
    component: () => import('@/views/orders/CompensateClaim.vue'),
    meta: { requiresAuth: true, title: '找回包赔赔付申请' }
  },
  {
    path: '/orders/:id/bind-transfer',
    name: 'BindTransfer',
    component: () => import('@/views/orders/BindTransfer.vue'),
    meta: { requiresAuth: true, title: '配合换绑' }
  },
  {
    path: '/cart',
    name: 'Cart',
    component: () => import('@/views/Cart.vue'),
    meta: { requiresAuth: true, title: '购物车' }
  },
  {
    path: '/publish',
    name: 'PublishAccount',
    component: () => import('@/views/accounts/Publish.vue'),
    meta: { requiresAuth: true, title: '发布账号' }
  },
  // 管理后台登录页
  {
    path: '/admin/login',
    name: 'AdminLogin',
    component: () => import('@/views/admin/AdminLogin.vue'),
    meta: { title: '管理员登录', adminGuest: true }
  },
  // 管理后台布局（子路由由后端菜单动态注册）
  {
    path: '/admin',
    name: 'AdminLayout',
    component: () => import('@/components/admin/AdminLayout.vue'),
    meta: { requiresAuth: true, requiresAdmin: true },
    children: [
      { path: '', redirect: '/admin/dashboard' }
    ]
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) {
      return savedPosition
    } else {
      return { top: 0 }
    }
  }
})

// 404 路由标记
let notFoundRouteAdded = false

router.beforeEach(async (to, from, next) => {
  document.title = to.meta.title ? `${to.meta.title} - 游戏账号交易平台` : '游戏账号交易平台'

  const authStore = useAuthStore()

  // 有 token 但 user 未加载 -> 先加载 user（刷新场景）
  if (authStore.isAuthenticated && !authStore.user) {
    await authStore.fetchUser()
  }

  // 已登录管理员访问管理登录页 -> 直接进工作台
  if (to.meta.adminGuest && authStore.isAuthenticated && authStore.isAdmin) {
    next({ path: '/admin/dashboard' })
    return
  }

  // admin 路径处理（用 path 判断，不依赖动态路由的 meta）
  const isAdminPath = to.path.startsWith('/admin') && !to.path.startsWith('/admin/login')

  if (isAdminPath) {
    // 未登录 -> 跳管理员登录页
    if (!authStore.isAuthenticated) {
      next({ name: 'AdminLogin', query: { redirect: to.fullPath } })
      return
    }
    // 非管理员 -> 跳管理员登录页
    if (!authStore.isAdmin) {
      next({ name: 'AdminLogin', query: { redirect: to.fullPath } })
      return
    }
    // 动态路由未加载 -> 加载菜单并注册路由
    if (!authStore.dynamicRoutesLoaded) {
      const ok = await authStore.fetchMenus(router)
      if (!ok) {
        // 菜单加载失败（可能权限不足或接口异常），退出登录避免死循环
        authStore.logout()
        next({ name: 'AdminLogin' })
        return
      }
      // 动态路由注册完成后，添加 404 兜底路由（仅一次）
      if (!notFoundRouteAdded) {
        router.addRoute({
          path: '/:pathMatch(.*)*',
          name: 'NotFound',
          component: () => import('@/views/NotFound.vue'),
          meta: { title: '页面未找到' }
        })
        notFoundRouteAdded = true
      }
      // 重新跳转，使新注册的路由生效
      next({ ...to, replace: true })
      return
    }
  } else {
    // 非 admin 路径的权限处理
    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
      next({ name: 'Login', query: { redirect: to.fullPath } })
      return
    }
    if (to.meta.guest && authStore.isAuthenticated) {
      next({ name: 'Home' })
      return
    }
  }

  next()
})

export default router
