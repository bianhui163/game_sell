import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/utils/api'

// 预加载所有 admin 视图组件，用于动态路由注册
const viewModules = import.meta.glob('../views/admin/*.vue')

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('token') || null)
  const permissions = ref([])
  const adminRole = ref(null)
  const menus = ref([])
  const dynamicRoutesLoaded = ref(false)

  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => user.value?.role === 3)
  const isSeller = computed(() => user.value?.role === 2)

  function hasPermission(perm) {
    if (!isAdmin.value) return false
    if (!perm) return true
    return permissions.value.includes(perm)
  }

  /**
   * 根据菜单数据动态注册 /admin 子路由
   * 递归遍历菜单树，对有 component 的菜单注册路由
   */
  function registerDynamicRoutes(router, menuList) {
    menuList.forEach(menu => {
      // 目录型（无 component）只递归不注册
      if (menu.component) {
        const modulePath = `../views/admin/${menu.component}.vue`
        const loader = viewModules[modulePath]
        if (loader) {
          router.addRoute('AdminLayout', {
            path: menu.path,
            name: `Admin${menu.path.replace(/(^|-)(\w)/g, (_, a, b) => b.toUpperCase())}`,
            component: loader,
            meta: { title: menu.title }
          })
        }
      }
      if (menu.children && menu.children.length > 0) {
        registerDynamicRoutes(router, menu.children)
      }
    })
  }

  /**
   * 加载当前管理员的菜单并注册动态路由
   * 一次请求同时返回 menus + permissions + role
   */
  async function fetchMenus(router) {
    try {
      const response = await api.get('/admin/my-menus')
      const data = response.data.data
      menus.value = data.menus || []
      permissions.value = data.permissions || []
      adminRole.value = data.role || null

      // 动态注册路由
      if (router && !dynamicRoutesLoaded.value) {
        registerDynamicRoutes(router, menus.value)
        dynamicRoutesLoaded.value = true
      }
      return true
    } catch (error) {
      menus.value = []
      permissions.value = []
      adminRole.value = null
      return false
    }
  }

  async function login(phone, password) {
    try {
      const response = await api.post('/user/login', { phone, password })
      token.value = response.data.data.token
      user.value = response.data.data.user
      localStorage.setItem('token', token.value)
      // 权限和菜单由路由守卫触发 fetchMenus 加载，避免重复请求
      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || '登录失败'
      }
    }
  }

  async function loginBySms(phone, smsCode) {
    try {
      const response = await api.post('/user/login-sms', { phone, sms_code: smsCode })
      token.value = response.data.data.token
      user.value = response.data.data.user
      localStorage.setItem('token', token.value)
      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || '登录失败'
      }
    }
  }

  async function register(phone, password, smsCode) {
    try {
      const response = await api.post('/user/register', { phone, password, sms_code: smsCode })
      return { success: true, data: response.data }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || '注册失败'
      }
    }
  }

  /**
   * 拉取用户信息（不加载权限/菜单，统一由路由守卫的 fetchMenus 处理）
   */
  async function fetchUser() {
    if (!token.value) return

    try {
      const response = await api.get('/user/profile')
      user.value = response.data.data
    } catch (error) {
      logout()
    }
  }

  function logout() {
    user.value = null
    token.value = null
    permissions.value = []
    adminRole.value = null
    menus.value = []
    dynamicRoutesLoaded.value = false
    localStorage.removeItem('token')
  }

  async function updateProfile(data) {
    try {
      const response = await api.put('/user/profile', data)
      user.value = response.data.data
      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || '更新失败'
      }
    }
  }

  return {
    user,
    token,
    permissions,
    adminRole,
    menus,
    dynamicRoutesLoaded,
    isAuthenticated,
    isAdmin,
    isSeller,
    hasPermission,
    login,
    loginBySms,
    register,
    fetchUser,
    fetchMenus,
    logout,
    updateProfile
  }
})
