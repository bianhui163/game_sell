<template>
  <nav class="bg-gray-800 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        <div class="flex items-center space-x-8">
          <router-link to="/admin" class="text-xl font-bold">管理后台</router-link>
          
          <div class="hidden md:flex space-x-4">
            <router-link to="/admin" class="admin-nav-link">Dashboard</router-link>
            <router-link to="/admin/users" class="admin-nav-link">用户管理</router-link>
            <router-link to="/admin/accounts" class="admin-nav-link">账号管理</router-link>
            <router-link to="/admin/orders" class="admin-nav-link">订单管理</router-link>
            <router-link to="/admin/finance" class="admin-nav-link">财务管理</router-link>
          </div>
        </div>
        
        <div class="flex items-center space-x-4">
          <router-link to="/" class="text-gray-300 hover:text-white">返回前台</router-link>
          <button @click="handleLogout" class="text-gray-300 hover:text-white">退出</button>
        </div>
      </div>
    </div>
  </nav>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const handleLogout = () => {
  authStore.logout()
  router.push('/login')
}
</script>

<style scoped>
.admin-nav-link {
  @apply px-3 py-2 rounded-md text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200;
}

.admin-nav-link.router-link-active {
  @apply bg-gray-900 text-white;
}
</style>