import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/utils/api'

export const useSiteStore = defineStore('site', () => {
  const config = ref({
    site_name: '游戏账号交易平台',
    site_icp: '',
    site_logo: '',
    site_phone: '',
    site_wechat: '',
    site_email: '',
    site_qq: '',
    site_address: '',
    site_service_hours: '9:00 - 22:00'
  })
  const loaded = ref(false)
  const loading = ref(false)

  const phone = computed(() => config.value.site_phone || '暂未配置')
  const wechat = computed(() => config.value.site_wechat || '暂未配置')
  const email = computed(() => config.value.site_email || '暂未配置')
  const qq = computed(() => config.value.site_qq || '')
  const address = computed(() => config.value.site_address || '')
  const serviceHours = computed(() => config.value.site_service_hours || '9:00 - 22:00')
  const siteName = computed(() => config.value.site_name || '游戏账号交易平台')
  const hasPhone = computed(() => !!config.value.site_phone)

  async function fetchConfig(force = false) {
    if (loaded.value && !force) return config.value
    if (loading.value) return config.value
    loading.value = true
    try {
      const res = await api.get('/site/config')
      const data = res.data?.data || {}
      config.value = { ...config.value, ...data }
      loaded.value = true
    } catch (e) {
      console.warn('加载站点配置失败', e)
    } finally {
      loading.value = false
    }
    return config.value
  }

  return {
    config,
    loaded,
    loading,
    phone,
    wechat,
    email,
    qq,
    address,
    serviceHours,
    siteName,
    hasPhone,
    fetchConfig
  }
})
