<template>
  <div class="flex min-h-[calc(100vh-64px)]">
    <!-- 侧边栏 -->
    <aside
      class="flex flex-col bg-white border-r border-gray-200"
      style="width: 256px; min-width: 256px;"
    >
      <!-- 用户信息 -->
      <div class="px-6 py-6 border-b border-gray-200 flex items-center gap-3">
        <el-avatar :size="56" :src="user?.avatar">
          {{ (user?.nickname || user?.phone || 'U')[0] }}
        </el-avatar>
        <div class="flex-1 min-w-0">
          <div class="text-base font-medium text-gray-900 truncate">
            {{ user?.nickname || '未设置昵称' }}
          </div>
          <div class="text-xs text-gray-500 truncate">
            {{ user?.phone || '' }}
          </div>
        </div>
      </div>

      <!-- 菜单 -->
      <el-menu
        :default-active="activeMenu"
        router
        class="user-center-menu flex-1"
      >
        <el-menu-item index="/user-center/profile">
          <el-icon><User /></el-icon>
          <template #title>个人资料</template>
        </el-menu-item>
        <el-menu-item index="/user-center/orders">
          <el-icon><List /></el-icon>
          <template #title>我的订单</template>
        </el-menu-item>
        <el-menu-item index="/user-center/accounts">
          <el-icon><Box /></el-icon>
          <template #title>我的账号</template>
        </el-menu-item>
        <el-menu-item index="/user-center/favorites">
          <el-icon><Star /></el-icon>
          <template #title>我的收藏</template>
        </el-menu-item>
        <el-menu-item index="/user-center/history">
          <el-icon><Clock /></el-icon>
          <template #title>浏览历史</template>
        </el-menu-item>
        <el-menu-item index="/user-center/reviews">
          <el-icon><ChatLineSquare /></el-icon>
          <template #title>我的评价</template>
        </el-menu-item>
        <el-menu-item index="/user-center/appeals">
          <el-icon><WarnTriangleFilled /></el-icon>
          <template #title>我的申诉</template>
        </el-menu-item>
        <el-menu-item index="/user-center/credit">
          <el-icon><GoldMedal /></el-icon>
          <template #title>卖家信用</template>
        </el-menu-item>
        <el-menu-item index="/user-center/coupons">
          <el-icon><Ticket /></el-icon>
          <template #title>优惠券</template>
        </el-menu-item>
        <el-menu-item index="/user-center/balance">
          <el-icon><Wallet /></el-icon>
          <template #title>账户余额</template>
        </el-menu-item>
        <el-menu-item index="/user-center/withdraw-records">
          <el-icon><List /></el-icon>
          <template #title>提现记录</template>
        </el-menu-item>
        <el-menu-item index="/user-center/chat">
          <el-icon><ChatDotRound /></el-icon>
          <template #title>站内消息</template>
        </el-menu-item>
        <el-menu-item index="/user-center/messages">
          <el-icon><Message /></el-icon>
          <template #title>消息中心</template>
        </el-menu-item>
        <el-menu-item index="/user-center/device">
          <el-icon><Monitor /></el-icon>
          <template #title>设备安全</template>
        </el-menu-item>
        <el-menu-item index="/user-center/tickets">
          <el-icon><Tickets /></el-icon>
          <template #title>客服工单</template>
        </el-menu-item>
        <el-menu-item index="/help">
          <el-icon><QuestionFilled /></el-icon>
          <template #title>帮助中心</template>
        </el-menu-item>
      </el-menu>

      <!-- 返回前台 -->
      <div class="p-4 border-t border-gray-200">
        <router-link
          to="/"
          class="flex items-center gap-2 text-sm text-gray-600 hover:text-primary-600 transition-colors mb-2"
        >
          <el-icon><Back /></el-icon>
          <span>返回前台</span>
        </router-link>
        <router-link
          to="/help"
          class="flex items-center gap-2 text-sm text-blue-600 hover:text-blue-700 transition-colors"
        >
          <el-icon><Service /></el-icon>
          <span>联系客服</span>
        </router-link>
      </div>
    </aside>

    <!-- 主内容区 -->
    <main class="flex-1 min-w-0 bg-gray-50 p-6">
      <el-card shadow="never" class="user-center-card">
        <el-breadcrumb separator="/" class="mb-4">
          <el-breadcrumb-item :to="{ path: '/user-center/profile' }">
            个人中心
          </el-breadcrumb-item>
          <el-breadcrumb-item>{{ currentTitle }}</el-breadcrumb-item>
        </el-breadcrumb>

        <router-view />
      </el-card>
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import {
  User, List, Box, Star, Wallet, Message, Tickets,
  QuestionFilled, Back, Service, Clock, ChatLineSquare, WarnTriangleFilled,
  GoldMedal, Ticket, ChatDotRound, Monitor
} from '@element-plus/icons-vue'

const route = useRoute()
const authStore = useAuthStore()

const user = computed(() => authStore.user)
const activeMenu = computed(() => route.path)

const menuTitles = {
  '/user-center/profile': '个人资料',
  '/user-center/orders': '我的订单',
  '/user-center/accounts': '我的账号',
  '/user-center/favorites': '我的收藏',
  '/user-center/history': '浏览历史',
  '/user-center/reviews': '我的评价',
  '/user-center/appeals': '我的申诉',
  '/user-center/credit': '卖家信用',
  '/user-center/coupons': '优惠券',
  '/user-center/balance': '账户余额',
  '/user-center/withdraw-records': '提现记录',
  '/user-center/chat': '站内消息',
  '/user-center/messages': '消息中心',
  '/user-center/device': '设备安全',
  '/user-center/tickets': '客服工单',
  '/help': '帮助中心'
}
const currentTitle = computed(() => menuTitles[route.path] || '')
</script>

<style scoped>
.user-center-menu {
  border-right: none;
}

.user-center-card {
  margin: 0;
}

.user-center-card :deep(.el-card__body) {
  padding: 24px;
}
</style>