<template>
  <nav class="navbar">
    <div class="navbar-inner">
      <!-- Logo -->
      <div class="navbar-left">
        <router-link to="/" class="navbar-logo">
          <el-icon :size="24" color="#4f46e5"><Goods /></el-icon>
          <span class="logo-text">游戏账号交易</span>
        </router-link>
      </div>

      <!-- 桌面端导航链接 -->
      <div class="navbar-nav">
        <router-link to="/" class="nav-link">首页</router-link>
        <router-link to="/accounts" class="nav-link">账号市场</router-link>
        <router-link to="/help" class="nav-link">帮助中心</router-link>
        <router-link v-if="isAuthenticated" to="/publish" class="nav-link">发布账号</router-link>
      </div>

      <!-- 全站搜索框（桌面端） -->
      <div class="navbar-search">
        <el-input
          v-model="searchKeyword"
          placeholder="搜索游戏、账号、卖家"
          clearable
          size="default"
          @keyup.enter="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
          <template #append>
            <el-button :icon="Search" @click="handleSearch" />
          </template>
        </el-input>
      </div>

      <!-- 右侧操作区 -->
      <div class="navbar-right">
        <!-- 客服入口 -->
        <router-link to="/help#contact" class="nav-icon-btn" title="联系客服">
          <el-icon :size="20"><Service /></el-icon>
          <span class="icon-label">客服</span>
        </router-link>

        <!-- 购物车 -->
        <router-link to="/cart" class="nav-icon-btn" title="购物车">
          <el-badge :value="cartCount" :hidden="cartCount === 0" :max="99">
            <el-icon :size="20"><ShoppingCart /></el-icon>
          </el-badge>
          <span class="icon-label">购物车</span>
        </router-link>

        <template v-if="isAuthenticated">
          <!-- 消息通知 -->
          <router-link to="/user-center/messages" class="nav-icon-btn" title="消息中心">
            <el-badge :value="unreadCount" :hidden="unreadCount === 0" :max="99">
              <el-icon :size="20"><Bell /></el-icon>
            </el-badge>
            <span class="icon-label">消息</span>
          </router-link>

          <!-- 用户下拉菜单 -->
          <el-dropdown trigger="click" @command="onCommand">
            <div class="user-trigger">
              <el-avatar :size="32" :src="user?.avatar">
                {{ (user?.nickname || user?.phone || 'U')[0] }}
              </el-avatar>
              <span class="user-name">{{ user?.nickname || user?.phone }}</span>
              <el-icon><ArrowDown /></el-icon>
            </div>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="/user-center/profile">
                  <el-icon><User /></el-icon>
                  个人中心
                </el-dropdown-item>
                <el-dropdown-item command="/user-center/orders">
                  <el-icon><List /></el-icon>
                  我的订单
                </el-dropdown-item>
                <el-dropdown-item command="/user-center/favorites">
                  <el-icon><Star /></el-icon>
                  我的收藏
                </el-dropdown-item>
                <el-dropdown-item command="/user-center/balance">
                  <el-icon><Wallet /></el-icon>
                  账户余额
                </el-dropdown-item>
                <el-dropdown-item command="/user-center/tickets">
                  <el-icon><Tickets /></el-icon>
                  客服工单
                </el-dropdown-item>
                <el-dropdown-item v-if="isAdmin" command="/admin/dashboard" divided>
                  <el-icon><Setting /></el-icon>
                  管理后台
                </el-dropdown-item>
                <el-dropdown-item command="logout" divided>
                  <el-icon color="#ef4444"><SwitchButton /></el-icon>
                  <span style="color: #ef4444">退出登录</span>
                </el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </template>

        <template v-else>
          <router-link to="/login" class="btn-login">登录</router-link>
          <router-link to="/register" class="btn-register">注册</router-link>
        </template>

        <!-- 移动端菜单按钮 -->
        <el-icon class="mobile-menu-btn" :size="22" @click="mobileMenuVisible = true">
          <Menu />
        </el-icon>
      </div>
    </div>

    <!-- 移动端抽屉菜单 -->
    <el-drawer
      v-model="mobileMenuVisible"
      direction="rtl"
      size="70%"
      :show-close="false"
      title="导航菜单"
    >
      <div class="mobile-menu">
        <!-- 移动端搜索 -->
        <el-input
          v-model="searchKeyword"
          placeholder="搜索游戏、账号、卖家"
          clearable
          @keyup.enter="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
          <template #append>
            <el-button :icon="Search" @click="handleSearch" />
          </template>
        </el-input>

        <el-menu :default-active="activePath" router @select="mobileMenuVisible = false">
          <el-menu-item index="/">
            <el-icon><HomeFilled /></el-icon>
            <span>首页</span>
          </el-menu-item>
          <el-menu-item index="/accounts">
            <el-icon><Goods /></el-icon>
            <span>账号市场</span>
          </el-menu-item>
          <el-menu-item index="/help">
            <el-icon><QuestionFilled /></el-icon>
            <span>帮助中心</span>
          </el-menu-item>
          <el-menu-item v-if="isAuthenticated" index="/publish">
            <el-icon><EditPen /></el-icon>
            <span>发布账号</span>
          </el-menu-item>
          <el-sub-menu v-if="isAuthenticated" index="user-center">
            <template #title>
              <el-icon><User /></el-icon>
              <span>个人中心</span>
            </template>
            <el-menu-item index="/user-center/profile">个人资料</el-menu-item>
            <el-menu-item index="/user-center/orders">我的订单</el-menu-item>
            <el-menu-item index="/user-center/accounts">我的账号</el-menu-item>
            <el-menu-item index="/user-center/favorites">我的收藏</el-menu-item>
            <el-menu-item index="/user-center/balance">账户余额</el-menu-item>
            <el-menu-item index="/user-center/messages">消息中心</el-menu-item>
            <el-menu-item index="/user-center/tickets">客服工单</el-menu-item>
          </el-sub-menu>
          <el-menu-item v-if="isAdmin" index="/admin/dashboard">
            <el-icon><Setting /></el-icon>
            <span>管理后台</span>
          </el-menu-item>
        </el-menu>

        <div v-if="!isAuthenticated" class="mobile-auth-btns">
          <router-link to="/login" class="btn-login" @click="mobileMenuVisible = false">登录</router-link>
          <router-link to="/register" class="btn-register" @click="mobileMenuVisible = false">注册</router-link>
        </div>

        <div v-if="isAuthenticated" class="mobile-logout">
          <el-button type="danger" plain class="w-full" @click="handleLogout">退出登录</el-button>
        </div>
      </div>
    </el-drawer>
  </nav>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ElMessage } from 'element-plus'
import {
  Search, Service, Bell, ArrowDown, User, List, Star, Wallet,
  Tickets, Setting, SwitchButton, Goods, Menu, HomeFilled,
  QuestionFilled, EditPen, ShoppingCart
} from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()

const user = computed(() => authStore.user)
const isAuthenticated = computed(() => authStore.isAuthenticated)
const isAdmin = computed(() => authStore.isAdmin)

const searchKeyword = ref('')
const unreadCount = ref(0)
const cartCount = ref(0)
const mobileMenuVisible = ref(false)

const activePath = computed(() => route.path)

watch(() => route.query.keyword, (val) => {
  if (val) searchKeyword.value = val
}, { immediate: true })

const handleSearch = () => {
  const kw = searchKeyword.value.trim()
  router.push({ path: '/accounts', query: kw ? { keyword: kw } : {} })
  mobileMenuVisible.value = false
}

const onCommand = (command) => {
  if (command === 'logout') {
    handleLogout()
    return
  }
  router.push(command)
}

const handleLogout = async () => {
  try {
    await api.post('/user/logout')
  } catch (error) {
    console.error('Logout error:', error)
  }
  authStore.logout()
  mobileMenuVisible.value = false
  ElMessage.success('已退出登录')
  router.push('/')
}

const fetchUnreadCount = async () => {
  if (!isAuthenticated.value) return
  try {
    const response = await api.get('/user-center/messages/unread')
    unreadCount.value = response.data.data?.count || 0
  } catch (error) {
    console.error('Fetch unread count error:', error)
  }
}

onMounted(() => {
  fetchUnreadCount()
  refreshCartCount()
  window.addEventListener('local-store-updated', onLocalStoreUpdated)
  window.addEventListener('storage', onLocalStoreUpdated)
})

onUnmounted(() => {
  window.removeEventListener('local-store-updated', onLocalStoreUpdated)
  window.removeEventListener('storage', onLocalStoreUpdated)
})

function refreshCartCount() {
  try {
    const cart = JSON.parse(localStorage.getItem('cart_items') || '[]')
    cartCount.value = Array.isArray(cart) ? cart.length : 0
  } catch (e) {
    cartCount.value = 0
  }
}

function onLocalStoreUpdated(e) {
  if (!e?.detail?.key || e.detail.key === 'cart_items') {
    refreshCartCount()
  }
}
</script>

<style scoped>
.navbar {
  background: #fff;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
  position: sticky;
  top: 0;
  z-index: 100;
}

.navbar-inner {
  max-width: 1280px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  gap: 16px;
  height: 64px;
  padding: 0 16px;
}

.navbar-left {
  flex-shrink: 0;
}

.navbar-logo {
  display: flex;
  align-items: center;
  gap: 6px;
  text-decoration: none;
}

.logo-text {
  font-size: 20px;
  font-weight: 700;
  color: #1f2937;
  white-space: nowrap;
}

/* 桌面导航 */
.navbar-nav {
  display: flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
}

.nav-link {
  padding: 8px 14px;
  font-size: 14px;
  font-weight: 500;
  color: #4b5563;
  text-decoration: none;
  border-radius: 6px;
  transition: all 0.2s;
  white-space: nowrap;
}

.nav-link:hover {
  color: #4f46e5;
  background: #eef2ff;
}

.nav-link.router-link-active {
  color: #4f46e5;
}

/* 搜索框 */
.navbar-search {
  flex: 1;
  max-width: 360px;
  margin: 0 auto;
}

.navbar-search :deep(.el-input__wrapper) {
  border-radius: 20px 0 0 20px;
}

.navbar-search :deep(.el-input-group__append) {
  border-radius: 0 20px 20px 0;
  padding: 0;
}

.navbar-search :deep(.el-input-group__append .el-button) {
  margin: 0;
  border-radius: 0 20px 20px 0;
}

/* 右侧操作 */
.navbar-right {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.nav-icon-btn {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  padding: 4px 8px;
  text-decoration: none;
  color: #4b5563;
  border-radius: 6px;
  transition: all 0.2s;
  cursor: pointer;
}

.nav-icon-btn:hover {
  color: #4f46e5;
  background: #eef2ff;
}

.icon-label {
  font-size: 11px;
  line-height: 1;
}

.user-trigger {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 4px 8px;
  border-radius: 20px;
  cursor: pointer;
  transition: background 0.2s;
}

.user-trigger:hover {
  background: #f3f4f6;
}

.user-name {
  font-size: 13px;
  color: #374151;
  max-width: 100px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.btn-login {
  padding: 8px 20px;
  font-size: 14px;
  font-weight: 500;
  color: #4f46e5;
  text-decoration: none;
  border: 1px solid #4f46e5;
  border-radius: 6px;
  transition: all 0.2s;
  white-space: nowrap;
}

.btn-login:hover {
  background: #eef2ff;
}

.btn-register {
  padding: 8px 20px;
  font-size: 14px;
  font-weight: 500;
  color: #fff;
  text-decoration: none;
  background: #4f46e5;
  border-radius: 6px;
  transition: all 0.2s;
  white-space: nowrap;
}

.btn-register:hover {
  background: #4338ca;
}

.mobile-menu-btn {
  display: none;
  cursor: pointer;
  color: #4b5563;
  padding: 4px;
}

/* 移动端菜单 */
.mobile-menu {
  padding: 16px;
}

.mobile-menu :deep(.el-menu) {
  border-right: none;
  margin-top: 16px;
}

.mobile-auth-btns {
  display: flex;
  gap: 12px;
  margin-top: 24px;
  padding: 0 12px;
}

.mobile-auth-btns .btn-login,
.mobile-auth-btns .btn-register {
  flex: 1;
  text-align: center;
}

.mobile-logout {
  margin-top: 16px;
  padding: 0 12px;
}

.w-full {
  width: 100%;
}

/* 响应式 */
@media (max-width: 768px) {
  .navbar-nav {
    display: none;
  }

  .navbar-search {
    display: none;
  }

  .icon-label {
    display: none;
  }

  .user-name {
    display: none;
  }

  .mobile-menu-btn {
    display: flex;
  }

  .navbar-inner {
    gap: 8px;
    padding: 0 12px;
  }
}
</style>
