<template>
  <div class="admin-layout">
    <!-- 侧边栏 -->
    <aside class="sidebar" :class="{ collapsed: isCollapsed }">
      <div class="logo">
        <el-icon :size="22"><Platform /></el-icon>
        <span v-if="!isCollapsed" class="logo-text">管理后台</span>
      </div>

      <el-menu
        :default-active="activeMenu"
        :collapse="isCollapsed"
        :unique-opened="true"
        background-color="#1e293b"
        text-color="#cbd5e1"
        active-text-color="#ffffff"
        router
        class="sidebar-menu"
      >
        <template v-for="menu in menus" :key="menu.id">
          <!-- 顶级目录（有子菜单） -->
          <el-sub-menu v-if="menu.children && menu.children.length" :index="`/admin/${menu.path}`">
            <template #title>
              <el-icon v-if="menu.icon"><component :is="getIcon(menu.icon)" /></el-icon>
              <span>{{ menu.title }}</span>
            </template>
            <el-menu-item
              v-for="child in menu.children"
              :key="child.id"
              :index="`/admin/${child.path}`"
            >
              <el-icon v-if="child.icon"><component :is="getIcon(child.icon)" /></el-icon>
              <template #title>{{ child.title }}</template>
            </el-menu-item>
          </el-sub-menu>

          <!-- 普通菜单项 -->
          <el-menu-item v-else :index="`/admin/${menu.path}`">
            <el-icon v-if="menu.icon"><component :is="getIcon(menu.icon)" /></el-icon>
            <template #title>{{ menu.title }}</template>
          </el-menu-item>
        </template>
      </el-menu>
    </aside>

    <!-- 主内容区 -->
    <div class="main-area">
      <!-- 顶栏 -->
      <header class="topbar">
        <div class="topbar-left">
          <el-button
            text
            @click="isCollapsed = !isCollapsed"
            class="collapse-btn"
          >
            <el-icon :size="20">
              <Fold v-if="!isCollapsed" />
              <Expand v-else />
            </el-icon>
          </el-button>

          <el-breadcrumb separator="/">
            <el-breadcrumb-item :to="{ path: '/admin/dashboard' }">管理后台</el-breadcrumb-item>
            <el-breadcrumb-item>{{ currentTitle }}</el-breadcrumb-item>
          </el-breadcrumb>
        </div>

        <div class="topbar-right">
          <el-button text @click="goHome">
            <el-icon><HomeFilled /></el-icon>
            <span>返回前台</span>
          </el-button>

          <el-dropdown @command="handleCommand">
            <span class="user-info">
              <el-avatar :size="32" :src="user?.avatar">
                {{ (user?.nickname || 'A')[0] }}
              </el-avatar>
              <span class="username">{{ user?.nickname || '管理员' }}</span>
              <el-icon><ArrowDown /></el-icon>
            </span>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="home">
                  <el-icon><HomeFilled /></el-icon>返回前台
                </el-dropdown-item>
                <el-dropdown-item divided command="logout">
                  <el-icon><SwitchButton /></el-icon>退出登录
                </el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </header>

      <!-- 内容区 -->
      <main class="content">
        <router-view v-slot="{ Component }">
          <transition name="fade" mode="out-in">
            <component :is="Component" />
          </transition>
        </router-view>
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessageBox, ElMessage } from 'element-plus'
import { useAuthStore } from '@/stores/auth'
import {
  Platform, Odometer, User, Box, Document, List, ChatLineRound,
  Money, Grid, Picture, Setting, UserFilled, Key,
  Fold, Expand, HomeFilled, ArrowDown, SwitchButton,
  Connection, Star, WarnTriangleFilled, Service, Tools, Menu, MagicStick
} from '@element-plus/icons-vue'

// 图标映射表：菜单 icon 字段名 -> 组件
const iconMap = {
  Platform, Odometer, User, Box, Document, List, ChatLineRound,
  Money, Grid, Picture, Setting, UserFilled, Key,
  Connection, Star, WarnTriangleFilled, Service, Tools, Menu, MagicStick
}

function getIcon(name) {
  return iconMap[name] || null
}

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const isCollapsed = ref(false)
const user = computed(() => authStore.user)
const menus = computed(() => authStore.menus)

const activeMenu = computed(() => route.path)

// 从菜单树中按 path 查找标题
function findTitleByPath(menuList, targetPath) {
  for (const menu of menuList) {
    if (`/admin/${menu.path}` === targetPath) {
      return menu.title
    }
    if (menu.children && menu.children.length) {
      const found = findTitleByPath(menu.children, targetPath)
      if (found) return found
    }
  }
  return ''
}

const currentTitle = computed(() => findTitleByPath(menus.value, route.path))

const goHome = () => {
  router.push('/')
}

const handleCommand = async (command) => {
  if (command === 'home') {
    router.push('/')
  } else if (command === 'logout') {
    try {
      await ElMessageBox.confirm('确定要退出登录吗？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      })
      authStore.logout()
      ElMessage.success('已退出登录')
      router.push('/login')
    } catch (e) {
      // 取消
    }
  }
}
</script>

<style scoped>
.admin-layout {
  display: flex;
  min-height: 100vh;
  background: #f0f2f5;
}

.sidebar {
  width: 220px;
  background: #1e293b;
  transition: width 0.25s ease;
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0;
  left: 0;
  bottom: 0;
  z-index: 100;
}

.sidebar.collapsed {
  width: 64px;
}

.logo {
  height: 60px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  color: #fff;
  font-size: 18px;
  font-weight: 600;
  border-bottom: 1px solid #334155;
  background: #0f172a;
  letter-spacing: 1px;
}

.logo-text {
  white-space: nowrap;
}

.sidebar-menu {
  flex: 1;
  border-right: none;
  overflow-y: auto;
  overflow-x: hidden;
  --el-menu-bg-color: #1e293b;
  --el-menu-hover-bg-color: #334155;
  --el-menu-text-color: #cbd5e1;
  --el-menu-active-color: #ffffff;
}

/* 滚动条样式 */
.sidebar-menu::-webkit-scrollbar {
  width: 6px;
}
.sidebar-menu::-webkit-scrollbar-track {
  background: #1e293b;
}
.sidebar-menu::-webkit-scrollbar-thumb {
  background: #475569;
  border-radius: 3px;
}
.sidebar-menu::-webkit-scrollbar-thumb:hover {
  background: #64748b;
}

.sidebar-menu:not(.el-menu--collapse) {
  width: 220px;
}

.main-area {
  flex: 1;
  margin-left: 220px;
  transition: margin-left 0.25s ease;
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.sidebar.collapsed + .main-area {
  margin-left: 64px;
}

.topbar {
  height: 60px;
  background: #fff;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 24px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
  position: sticky;
  top: 0;
  z-index: 50;
}

.topbar-left {
  display: flex;
  align-items: center;
  gap: 16px;
}

.collapse-btn {
  padding: 4px;
}

.topbar-right {
  display: flex;
  align-items: center;
  gap: 8px;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  padding: 4px 12px;
  border-radius: 6px;
  transition: background 0.2s;
}

.user-info:hover {
  background: #f1f5f9;
}

.username {
  font-size: 14px;
  color: #334155;
  font-weight: 500;
}

.content {
  flex: 1;
  padding: 20px;
  overflow-y: auto;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
