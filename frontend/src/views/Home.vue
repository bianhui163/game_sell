<template>
  <div class="home-page">
    <!-- 顶部 Hero 区 + 搜索框 -->
    <section class="hero-section bg-gradient-to-r from-primary-600 to-primary-800 text-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-20">
        <div class="text-center">
          <h1 class="text-3xl md:text-5xl font-bold mb-4">安全便捷的游戏账号交易平台</h1>
          <p class="text-lg md:text-xl mb-8 text-primary-100">海量优质账号，官方验号，担保交易，让买卖更放心</p>

          <!-- 搜索框 -->
          <div class="max-w-2xl mx-auto">
            <div class="search-box">
              <el-input
                v-model="searchKeyword"
                placeholder="搜索游戏、账号、卖家"
                size="large"
                class="search-input"
                @keyup.enter="handleSearch"
              >
                <template #prefix>
                  <MagnifyingGlassIcon class="h-5 w-5 text-gray-400" />
                </template>
              </el-input>
              <el-button type="primary" size="large" class="search-btn" @click="handleSearch">
                搜索
              </el-button>
            </div>

            <div class="flex justify-center space-x-4 mt-6">
              <router-link
                to="/accounts"
                class="bg-white text-primary-600 px-6 py-2 rounded-lg font-semibold hover:bg-primary-50 transition-colors"
              >
                浏览账号
              </router-link>
              <router-link
                v-if="isAuthenticated"
                to="/publish"
                class="border-2 border-white text-white px-6 py-2 rounded-lg font-semibold hover:bg-white hover:text-primary-600 transition-colors"
              >
                发布账号
              </router-link>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Banner 轮播 -->
    <section v-if="banners.length > 0" class="bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <el-carousel height="320px" :interval="4000" arrow="hover" class="banner-carousel">
          <el-carousel-item v-for="banner in banners" :key="banner.id">
            <div class="banner-item" @click="handleBannerClick(banner)">
              <img :src="banner.image" :alt="banner.title" class="banner-img" />
              <div v-if="banner.title" class="banner-title-overlay">{{ banner.title }}</div>
            </div>
          </el-carousel-item>
        </el-carousel>
      </div>
    </section>

    <!-- 平台公告滚动条 -->
    <section v-if="announcements.length > 0" class="announcement-bar-section">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="announcement-bar">
          <div class="announcement-label">
            <MegaphoneIcon class="h-4 w-4" />
            <span>公告</span>
          </div>
          <div class="announcement-marquee">
            <div class="marquee-track">
              <span
                v-for="item in announcements"
                :key="`a-${item.id}`"
                class="marquee-item"
                @click="showAnnouncement(item)"
              >
                <el-tag size="small" :type="announcementTagType(item.type)" effect="plain" class="marquee-tag">
                  {{ announcementTypeText(item.type) }}
                </el-tag>
                <span class="marquee-title">{{ item.title }}</span>
              </span>
              <span
                v-for="item in announcements"
                :key="`b-${item.id}`"
                class="marquee-item"
                @click="showAnnouncement(item)"
              >
                <el-tag size="small" :type="announcementTagType(item.type)" effect="plain" class="marquee-tag">
                  {{ announcementTypeText(item.type) }}
                </el-tag>
                <span class="marquee-title">{{ item.title }}</span>
              </span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 热门游戏分类入口 -->
    <section v-if="games.length > 0" class="py-8">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-5">
          <h2 class="text-xl md:text-2xl font-bold text-gray-900">热门游戏分类</h2>
          <router-link to="/accounts" class="text-primary-600 hover:text-primary-700 text-sm font-medium">
            全部游戏 →
          </router-link>
        </div>
        <div class="games-scroll">
          <div
            v-for="game in games"
            :key="game.id"
            class="game-item"
            @click="goToGameAccounts(game.id)"
          >
            <div class="game-icon">
              <img v-if="game.icon" :src="game.icon" :alt="game.name" class="game-icon-img" />
              <span v-else class="game-icon-text">{{ game.name?.charAt(0) || '游' }}</span>
            </div>
            <div class="game-name">{{ game.name }}</div>
          </div>
        </div>
      </div>
    </section>

    <!-- 精选账号推荐专区 -->
    <section class="py-8 bg-gray-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-5">
          <div class="flex items-center gap-2">
            <StarIcon class="h-6 w-6 text-primary-600" />
            <h2 class="text-xl md:text-2xl font-bold text-gray-900">精选账号推荐</h2>
          </div>
          <router-link
            to="/accounts?sort_field=view_count&sort_dir=desc"
            class="text-primary-600 hover:text-primary-700 text-sm font-medium"
          >
            查看更多 →
          </router-link>
        </div>

        <div v-loading="loadingFeatured" class="accounts-scroll-wrapper">
          <div v-if="!loadingFeatured && featuredAccounts.length === 0" class="empty-text">暂无精选账号</div>
          <div class="accounts-scroll">
            <div
              v-for="account in featuredAccounts"
              :key="account.id"
              class="account-card"
              @click="goToDetail(account.id)"
            >
              <div class="card-cover">
                <img :src="account.cover_image" :alt="account.game_name" class="cover-image" />
                <div class="cover-badges">
                  <span v-if="isInspected(account)" class="badge badge-inspect">
                    <ShieldCheckIcon class="h-3 w-3" />官方验号
                  </span>
                  <span v-if="isInspected(account)" class="badge badge-guarantee">7天包赔</span>
                </div>
              </div>
              <div class="card-body">
                <h3 class="card-title">{{ account.game_name }} · {{ account.role_name }}</h3>
                <div class="card-meta">
                  <span v-if="account.server_name" class="meta-item">
                    <MapPinIcon class="h-3.5 w-3.5" />{{ account.server_name }}
                  </span>
                  <span v-if="account.rank" class="meta-item">
                    <TrophyIcon class="h-3.5 w-3.5" />{{ account.rank }}
                  </span>
                </div>
                <div class="seller-row">
                  <UserIcon class="h-3.5 w-3.5 text-gray-400" />
                  <span class="seller-name">{{ account.seller?.nickname || '匿名卖家' }}</span>
                  <el-tag size="small" :type="sellerCreditType(account.seller)" effect="plain" class="credit-tag">
                    信用 {{ account.seller?.credit_score ?? 0 }}
                  </el-tag>
                </div>
                <div class="card-footer">
                  <div class="price-group">
                    <span class="price">¥{{ account.price }}</span>
                    <span
                      v-if="account.original_price && Number(account.original_price) > Number(account.price)"
                      class="original-price"
                    >¥{{ account.original_price }}</span>
                  </div>
                  <span class="views">
                    <EyeIcon class="h-3.5 w-3.5" />{{ account.view_count || 0 }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 特价捡漏专区 -->
    <section class="py-8">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-5">
          <div class="flex items-center gap-2 flex-wrap">
            <FireIcon class="h-6 w-6 text-red-500" />
            <h2 class="text-xl md:text-2xl font-bold text-gray-900">特价捡漏</h2>
            <span class="text-sm text-gray-500">100元以下低价好账号</span>
          </div>
          <router-link
            to="/accounts?max_price=100&sort_field=price&sort_dir=asc"
            class="text-primary-600 hover:text-primary-700 text-sm font-medium"
          >
            查看更多 →
          </router-link>
        </div>

        <div v-loading="loadingDiscount" class="accounts-scroll-wrapper">
          <div v-if="!loadingDiscount && discountAccounts.length === 0" class="empty-text">暂无特价账号</div>
          <div class="accounts-scroll">
            <div
              v-for="account in discountAccounts"
              :key="account.id"
              class="account-card"
              @click="goToDetail(account.id)"
            >
              <div class="card-cover">
                <img :src="account.cover_image" :alt="account.game_name" class="cover-image" />
                <div class="cover-badges">
                  <span v-if="isInspected(account)" class="badge badge-inspect">
                    <ShieldCheckIcon class="h-3 w-3" />官方验号
                  </span>
                  <span v-if="isInspected(account)" class="badge badge-guarantee">7天包赔</span>
                </div>
              </div>
              <div class="card-body">
                <h3 class="card-title">{{ account.game_name }} · {{ account.role_name }}</h3>
                <div class="card-meta">
                  <span v-if="account.server_name" class="meta-item">
                    <MapPinIcon class="h-3.5 w-3.5" />{{ account.server_name }}
                  </span>
                  <span v-if="account.rank" class="meta-item">
                    <TrophyIcon class="h-3.5 w-3.5" />{{ account.rank }}
                  </span>
                </div>
                <div class="seller-row">
                  <UserIcon class="h-3.5 w-3.5 text-gray-400" />
                  <span class="seller-name">{{ account.seller?.nickname || '匿名卖家' }}</span>
                  <el-tag size="small" :type="sellerCreditType(account.seller)" effect="plain" class="credit-tag">
                    信用 {{ account.seller?.credit_score ?? 0 }}
                  </el-tag>
                </div>
                <div class="card-footer">
                  <div class="price-group">
                    <span class="price">¥{{ account.price }}</span>
                    <span
                      v-if="account.original_price && Number(account.original_price) > Number(account.price)"
                      class="original-price"
                    >¥{{ account.original_price }}</span>
                  </div>
                  <span class="views">
                    <EyeIcon class="h-3.5 w-3.5" />{{ account.view_count || 0 }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 新上架账号专区 -->
    <section class="py-8 bg-gray-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-5">
          <div class="flex items-center gap-2">
            <ClockIcon class="h-6 w-6 text-primary-600" />
            <h2 class="text-xl md:text-2xl font-bold text-gray-900">新上架账号</h2>
          </div>
          <router-link
            to="/accounts?sort_field=create_time&sort_dir=desc"
            class="text-primary-600 hover:text-primary-700 text-sm font-medium"
          >
            查看更多 →
          </router-link>
        </div>

        <div v-loading="loadingNewest" class="newest-grid">
          <div v-if="!loadingNewest && newestAccounts.length === 0" class="empty-text col-span-full">
            暂无新上架账号
          </div>
          <div
            v-for="account in newestAccounts"
            :key="account.id"
            class="account-card"
            @click="goToDetail(account.id)"
          >
            <div class="card-cover">
              <img :src="account.cover_image" :alt="account.game_name" class="cover-image" />
              <div class="cover-badges">
                <span v-if="isInspected(account)" class="badge badge-inspect">
                  <ShieldCheckIcon class="h-3 w-3" />官方验号
                </span>
                <span v-if="isInspected(account)" class="badge badge-guarantee">7天包赔</span>
              </div>
            </div>
            <div class="card-body">
              <h3 class="card-title">{{ account.game_name }} · {{ account.role_name }}</h3>
              <div class="card-meta">
                <span v-if="account.server_name" class="meta-item">
                  <MapPinIcon class="h-3.5 w-3.5" />{{ account.server_name }}
                </span>
                <span v-if="account.rank" class="meta-item">
                  <TrophyIcon class="h-3.5 w-3.5" />{{ account.rank }}
                </span>
              </div>
              <div class="seller-row">
                <UserIcon class="h-3.5 w-3.5 text-gray-400" />
                <span class="seller-name">{{ account.seller?.nickname || '匿名卖家' }}</span>
                <el-tag size="small" :type="sellerCreditType(account.seller)" effect="plain" class="credit-tag">
                  信用 {{ account.seller?.credit_score ?? 0 }}
                </el-tag>
              </div>
              <div class="card-footer">
                <div class="price-group">
                  <span class="price">¥{{ account.price }}</span>
                  <span
                    v-if="account.original_price && Number(account.original_price) > Number(account.price)"
                    class="original-price"
                  >¥{{ account.original_price }}</span>
                </div>
                <span class="views">
                  <EyeIcon class="h-3.5 w-3.5" />{{ account.view_count || 0 }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 底部交易保障说明 -->
    <section class="py-12 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-xl md:text-2xl font-bold text-gray-900 mb-8 text-center">交易保障</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
          <div class="guarantee-card">
            <ShieldCheckIcon class="h-10 w-10 text-primary-600 mx-auto mb-3" />
            <h3 class="guarantee-title">担保交易</h3>
            <p class="guarantee-desc">资金第三方托管，确认收货后卖家才能收款</p>
          </div>
          <div class="guarantee-card">
            <CheckBadgeIcon class="h-10 w-10 text-primary-600 mx-auto mb-3" />
            <h3 class="guarantee-title">官方验号</h3>
            <p class="guarantee-desc">平台专业团队核验账号信息，杜绝虚假描述</p>
          </div>
          <div class="guarantee-card">
            <KeyIcon class="h-10 w-10 text-primary-600 mx-auto mb-3" />
            <h3 class="guarantee-title">换绑协助</h3>
            <p class="guarantee-desc">协助完成账号换绑，确保账号归属清晰无风险</p>
          </div>
          <div class="guarantee-card">
            <LifebuoyIcon class="h-10 w-10 text-primary-600 mx-auto mb-3" />
            <h3 class="guarantee-title">售后保障</h3>
            <p class="guarantee-desc">7天包赔期内遇到问题，平台介入快速维权</p>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  ShieldCheckIcon,
  ClockIcon,
  StarIcon,
  FireIcon,
  MapPinIcon,
  TrophyIcon,
  UserIcon,
  EyeIcon,
  CheckBadgeIcon,
  KeyIcon,
  LifebuoyIcon,
  MagnifyingGlassIcon,
  MegaphoneIcon
} from '@heroicons/vue/24/outline'
import { useAuthStore } from '@/stores/auth'
import { ElMessageBox } from 'element-plus'
import api from '@/utils/api'

const router = useRouter()
const authStore = useAuthStore()

const isAuthenticated = computed(() => authStore.isAuthenticated)

// 顶部搜索关键词
const searchKeyword = ref('')

// 各模块数据
const banners = ref([])
const announcements = ref([])
const games = ref([])
const featuredAccounts = ref([])
const discountAccounts = ref([])
const newestAccounts = ref([])

// 各模块加载状态
const loadingFeatured = ref(false)
const loadingDiscount = ref(false)
const loadingNewest = ref(false)

// 跳转账号详情
const goToDetail = (id) => {
  router.push(`/accounts/${id}`)
}

// 跳转游戏分类账号列表
const goToGameAccounts = (gameId) => {
  router.push(`/accounts?game_id=${gameId}`)
}

// 顶部搜索提交
const handleSearch = () => {
  const keyword = searchKeyword.value.trim()
  if (keyword) {
    router.push({ path: '/accounts', query: { keyword } })
  } else {
    router.push('/accounts')
  }
}

// Banner 点击：按 link_type 跳转（1=账号 2=外链 3=游戏分类）
const handleBannerClick = (banner) => {
  const link = (banner.link_value || '').trim()
  if (!link) return
  const linkType = Number(banner.link_type || 0)
  if (linkType === 2 || /^https?:\/\//i.test(link)) {
    const url = /^https?:\/\//i.test(link) ? link : `https://${link}`
    window.open(url, '_blank', 'noopener,noreferrer')
    return
  }
  if (linkType === 3) {
    router.push({ path: '/accounts', query: { game_id: link } })
    return
  }
  if (link.startsWith('/')) {
    router.push(link)
    return
  }
  // link_type=1 或默认：账号详情
  router.push(`/accounts/${link}`)
}

// 判断账号是否已通过官方验号（inspect_status === 1 视为通过）
const isInspected = (account) => Number(account?.inspect_status) === 1

// 根据卖家信用分返回 el-tag 类型
const sellerCreditType = (seller) => {
  const score = Number(seller?.credit_score ?? 0)
  if (score >= 80) return 'success'
  if (score >= 60) return 'warning'
  return 'info'
}

// 公告类型文字
const announcementTypeText = (v) => ({ notice: '公告', activity: '活动', maintenance: '维护' }[v] || '公告')
// 公告类型对应的 el-tag 类型
const announcementTagType = (v) => ({ notice: '', activity: 'success', maintenance: 'warning' }[v] || '')
// 点击公告查看详情
const showAnnouncement = (item) => {
  ElMessageBox.alert(item.content || '暂无内容', item.title || '公告详情', {
    confirmButtonText: '知道了'
  })
}

// 获取轮播图
const fetchBanners = async () => {
  try {
    const response = await api.get('/banners')
    banners.value = response.data.data || []
  } catch (error) {
    console.error('Fetch banners error:', error)
  }
}

// 获取平台公告
const fetchAnnouncements = async () => {
  try {
    const response = await api.get('/announcements')
    announcements.value = response.data.data || []
  } catch (error) {
    console.error('Fetch announcements error:', error)
  }
}

// 获取游戏分类
const fetchGames = async () => {
  try {
    const response = await api.get('/games')
    const tree = response.data.data || []
    // 展平树结构：父级 + 子级都显示
    const flat = []
    tree.forEach(g => {
      flat.push(g)
      if (g.children && g.children.length) {
        g.children.forEach(c => flat.push(c))
      }
    })
    games.value = flat
  } catch (error) {
    console.error('Fetch games error:', error)
  }
}

// 获取精选账号（按浏览量倒序）
const fetchFeaturedAccounts = async () => {
  loadingFeatured.value = true
  try {
    const response = await api.get('/accounts', {
      params: {
        sort_field: 'view_count',
        sort_dir: 'desc',
        page_size: 10
      }
    })
    featuredAccounts.value = response.data.data?.list || []
  } catch (error) {
    console.error('Fetch featured accounts error:', error)
  } finally {
    loadingFeatured.value = false
  }
}

// 获取特价账号（价格 <= 100，按价格升序）
const fetchDiscountAccounts = async () => {
  loadingDiscount.value = true
  try {
    const response = await api.get('/accounts', {
      params: {
        max_price: 100,
        sort_field: 'price',
        sort_dir: 'asc',
        page_size: 10
      }
    })
    discountAccounts.value = response.data.data?.list || []
  } catch (error) {
    console.error('Fetch discount accounts error:', error)
  } finally {
    loadingDiscount.value = false
  }
}

// 获取新上架账号（按创建时间倒序）
const fetchNewestAccounts = async () => {
  loadingNewest.value = true
  try {
    const response = await api.get('/accounts', {
      params: {
        sort_field: 'create_time',
        sort_dir: 'desc',
        page_size: 8
      }
    })
    newestAccounts.value = response.data.data?.list || []
  } catch (error) {
    console.error('Fetch newest accounts error:', error)
  } finally {
    loadingNewest.value = false
  }
}

onMounted(() => {
  fetchBanners()
  fetchAnnouncements()
  fetchGames()
  fetchFeaturedAccounts()
  fetchDiscountAccounts()
  fetchNewestAccounts()
})
</script>

<style scoped>
.home-page {
  padding-bottom: 40px;
}

/* 平台公告滚动条 */
.announcement-bar-section {
  background: #fff;
  border-bottom: 1px solid #f0f0f0;
}

.announcement-bar {
  display: flex;
  align-items: center;
  height: 44px;
  overflow: hidden;
}

.announcement-label {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
  padding: 4px 10px;
  margin-right: 12px;
  background: linear-gradient(135deg, #2563eb, #4f46e5);
  color: #fff;
  font-size: 13px;
  font-weight: 600;
  border-radius: 4px;
}

.announcement-marquee {
  flex: 1;
  overflow: hidden;
  min-width: 0;
}

.marquee-track {
  display: inline-flex;
  align-items: center;
  white-space: nowrap;
  animation: marquee-scroll 30s linear infinite;
}

.marquee-track:hover {
  animation-play-state: paused;
}

.marquee-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding-right: 48px;
  font-size: 14px;
  color: #374151;
  cursor: pointer;
}

.marquee-item:hover .marquee-title {
  color: #2563eb;
}

.marquee-tag {
  transform: scale(0.9);
  transform-origin: center;
}

.marquee-title {
  font-weight: 500;
  transition: color 0.2s;
}

@keyframes marquee-scroll {
  0% {
    transform: translateX(0);
  }
  100% {
    transform: translateX(-50%);
  }
}

/* 顶部搜索框 */
.search-box {
  display: flex;
  background: #fff;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
}

.search-input {
  flex: 1;
}

.search-input :deep(.el-input__wrapper) {
  box-shadow: none !important;
  border-radius: 0;
  padding-left: 14px;
}

.search-btn {
  border-radius: 0;
  padding: 0 28px;
  font-weight: 600;
  font-size: 15px;
}

/* Banner 轮播 */
.banner-carousel {
  border-radius: 10px;
  overflow: hidden;
}

.banner-carousel :deep(.el-carousel__container) {
  height: 320px;
}

.banner-carousel :deep(.el-carousel__indicators--horizontal) {
  bottom: 14px;
}

.banner-carousel :deep(.el-carousel__indicator--horizontal button) {
  background-color: rgba(255, 255, 255, 0.6);
}

.banner-carousel :deep(.el-carousel__indicator--horizontal.is-active button) {
  background-color: #fff;
}

.banner-item {
  position: relative;
  display: block;
  width: 100%;
  height: 100%;
  overflow: hidden;
  cursor: pointer;
}

.banner-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.4s ease;
}

.banner-item:hover .banner-img {
  transform: scale(1.02);
}

.banner-title-overlay {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  padding: 20px 24px;
  background: linear-gradient(to top, rgba(0, 0, 0, 0.6), transparent);
  color: #fff;
  font-size: 18px;
  font-weight: 600;
}

/* 游戏分类横向滚动 */
.games-scroll {
  display: flex;
  gap: 16px;
  overflow-x: auto;
  padding-bottom: 8px;
  scrollbar-width: thin;
}

.games-scroll::-webkit-scrollbar {
  height: 6px;
}

.games-scroll::-webkit-scrollbar-thumb {
  background-color: #d1d5db;
  border-radius: 3px;
}

.game-item {
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  width: 96px;
  padding: 14px 8px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  cursor: pointer;
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.game-item:hover {
  transform: translateY(-3px);
  border-color: #2563eb;
  box-shadow: 0 6px 14px rgba(37, 99, 235, 0.12);
}

.game-icon {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background: linear-gradient(135deg, #dbeafe, #bfdbfe);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 8px;
  overflow: hidden;
}

.game-icon-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.game-icon-text {
  font-size: 22px;
  font-weight: 700;
  color: #2563eb;
}

.game-name {
  font-size: 13px;
  color: #374151;
  font-weight: 500;
  text-align: center;
  max-width: 84px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* 账号卡片通用样式 */
.accounts-scroll-wrapper {
  min-height: 240px;
}

.accounts-scroll {
  display: flex;
  gap: 16px;
  overflow-x: auto;
  padding-bottom: 8px;
  scrollbar-width: thin;
}

.accounts-scroll::-webkit-scrollbar {
  height: 6px;
}

.accounts-scroll::-webkit-scrollbar-thumb {
  background-color: #d1d5db;
  border-radius: 3px;
}

.account-card {
  flex-shrink: 0;
  width: 240px;
  background: #fff;
  border-radius: 10px;
  overflow: hidden;
  cursor: pointer;
  border: 1px solid #f0f0f0;
  transition: transform 0.25s ease, box-shadow 0.25s ease;
}

.account-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.1);
}

.card-cover {
  position: relative;
  width: 100%;
  height: 150px;
  overflow: hidden;
  background: #f3f4f6;
}

.cover-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.3s ease;
}

.account-card:hover .cover-image {
  transform: scale(1.06);
}

.cover-badges {
  position: absolute;
  top: 8px;
  left: 8px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.badge {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  padding: 3px 8px;
  border-radius: 4px;
  font-size: 11px;
  font-weight: 500;
  line-height: 1;
}

.badge-inspect {
  background: rgba(37, 99, 235, 0.92);
  color: #fff;
}

.badge-guarantee {
  background: rgba(239, 68, 68, 0.92);
  color: #fff;
}

.card-body {
  padding: 12px 14px 14px;
}

.card-title {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
  margin: 0 0 8px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  font-size: 12px;
  color: #6b7280;
  margin-bottom: 8px;
}

.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 3px;
}

.seller-row {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: #6b7280;
  margin-bottom: 8px;
}

.seller-name {
  max-width: 80px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.credit-tag {
  margin-left: 4px;
  transform: scale(0.9);
  transform-origin: left center;
}

.card-footer {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  padding-top: 8px;
  border-top: 1px solid #f3f4f6;
}

.price-group {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.price {
  color: #ef4444;
  font-size: 18px;
  font-weight: 700;
  line-height: 1;
}

.original-price {
  font-size: 11px;
  color: #9ca3af;
  text-decoration: line-through;
}

.views {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  color: #9ca3af;
  font-size: 12px;
}

/* 新上架账号网格 */
.newest-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  min-height: 240px;
}

.newest-grid .account-card {
  width: auto;
}

/* 空状态文字 */
.empty-text {
  grid-column: 1 / -1;
  text-align: center;
  color: #9ca3af;
  padding: 40px 0;
  font-size: 14px;
}

/* 底部保障卡片 */
.guarantee-card {
  background: #fff;
  border: 1px solid #f0f0f0;
  border-radius: 12px;
  padding: 24px 16px;
  text-align: center;
  transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
}

.guarantee-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
  border-color: #bfdbfe;
}

.guarantee-title {
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
  margin: 0 0 6px;
}

.guarantee-desc {
  font-size: 13px;
  color: #6b7280;
  line-height: 1.5;
  margin: 0;
}

/* 响应式适配 */
@media (max-width: 1024px) {
  .newest-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media (max-width: 768px) {
  .banner-carousel :deep(.el-carousel__container) {
    height: 200px;
  }

  .newest-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 480px) {
  .newest-grid {
    grid-template-columns: 1fr;
  }

  .account-card {
    width: 200px;
  }
}
</style>
