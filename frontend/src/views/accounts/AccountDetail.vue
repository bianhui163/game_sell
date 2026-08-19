<template>
  <div class="account-detail-page" v-loading="loading">
    <el-empty v-if="!loading && !account" description="账号不存在或已下架" />

    <template v-else-if="account">
      <!-- 1. 顶部面包屑 -->
      <el-breadcrumb separator=">" class="mb-4">
        <el-breadcrumb-item :to="{ path: '/' }">首页</el-breadcrumb-item>
        <el-breadcrumb-item :to="{ path: '/accounts' }">账号市场</el-breadcrumb-item>
        <el-breadcrumb-item>{{ account.game_name }}</el-breadcrumb-item>
      </el-breadcrumb>

      <el-row :gutter="24">
        <!-- 左侧主区域 -->
        <el-col :xs="24" :md="14">
          <!-- 2. 图片轮播区 -->
          <el-card shadow="never" class="image-card">
            <div class="image-wrapper">
              <el-image
                v-if="allImages.length > 0"
                :src="currentImage"
                :alt="account.game_name"
                :preview-src-list="allImages"
                :initial-index="currentIndex"
                fit="cover"
                class="main-image"
                hide-on-click-modal
              />
              <div v-else class="no-image">暂无图片</div>
              <!-- 水印提示 -->
              <div v-if="allImages.length > 0" class="watermark">仅供预览 · 禁止转载</div>
            </div>

            <div v-if="allImages.length > 1" class="thumb-list">
              <div
                v-for="(img, idx) in allImages"
                :key="idx"
                :class="['thumb-item', { active: idx === currentIndex }]"
                @click="currentIndex = idx"
              >
                <el-image :src="img" :alt="`图片${idx + 1}`" fit="cover" />
              </div>
            </div>
          </el-card>

          <!-- 4. 账号详细描述 -->
          <el-card shadow="never" class="section-card">
            <template #header>
              <span class="card-title">账号详细描述</span>
            </template>
            <div v-if="account.description" class="multi-line">{{ account.description }}</div>
            <el-empty v-else description="暂无描述" :image-size="60" />
          </el-card>

          <!-- 5. 绑定信息说明 -->
          <el-card shadow="never" class="section-card">
            <template #header>
              <span class="card-title">绑定信息说明</span>
            </template>
            <el-descriptions :column="1" border>
              <el-descriptions-item label="手机绑定">
                <span v-if="account.bind_phone" class="bind-status ok">
                  <el-icon><CircleCheckFilled /></el-icon> 已绑定（可换绑）
                </span>
                <span v-else class="bind-status no">
                  <el-icon><CircleCloseFilled /></el-icon> 未绑定
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="邮箱绑定">
                <span v-if="account.bind_email" class="bind-status ok">
                  <el-icon><CircleCheckFilled /></el-icon> 已绑定（可换绑）
                </span>
                <span v-else class="bind-status no">
                  <el-icon><CircleCloseFilled /></el-icon> 未绑定
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="实名认证">
                <span v-if="account.bind_real_name" class="bind-status ok">
                  <el-icon><CircleCheckFilled /></el-icon> 已实名（不可修改）
                </span>
                <span v-else class="bind-status no">
                  <el-icon><CircleCloseFilled /></el-icon> 未实名
                </span>
              </el-descriptions-item>
              <el-descriptions-item label="换绑说明">
                <div class="multi-line">
                  {{ account.can_bind_desc || '交易完成后可联系客服协助完成绑定变更。' }}
                </div>
              </el-descriptions-item>
            </el-descriptions>
          </el-card>

          <!-- 6. 官方验号报告 -->
          <el-card v-if="account.inspect_status === 1" shadow="never" class="section-card">
            <template #header>
              <div class="card-header-flex">
                <span class="card-title">官方验号报告</span>
                <el-tag type="success" size="small" effect="light">已验号</el-tag>
              </div>
            </template>

            <div v-if="account.inspect_report" class="inspect-report">
              <el-descriptions :column="1" border>
                <el-descriptions-item label="验号时间">
                  {{ formatInspectTime(account.inspect_report.start_time, account.inspect_report.end_time) }}
                </el-descriptions-item>
                <el-descriptions-item label="验号结果">
                  <span :class="['inspect-result', inspectPassed ? 'pass' : 'fail']">
                    <el-icon><component :is="inspectPassed ? CircleCheckFilled : CircleCloseFilled" /></el-icon>
                    {{ inspectResultText }}
                  </span>
                </el-descriptions-item>
                <el-descriptions-item v-if="account.inspect_report.summary" label="验号概要">
                  <div class="multi-line">{{ account.inspect_report.summary }}</div>
                </el-descriptions-item>
                <el-descriptions-item v-if="hasInspectDetails" label="核验项对比">
                  <div v-if="Array.isArray(account.inspect_report.inspect_details)" class="inspect-details">
                    <div
                      v-for="(item, idx) in account.inspect_report.inspect_details"
                      :key="idx"
                      class="inspect-detail-row"
                    >
                      <template v-if="typeof item === 'string'">{{ item }}</template>
                      <template v-else>
                        <span v-for="(v, k) in item" :key="k" class="detail-field">
                          <span class="detail-key">{{ k }}</span>：{{ v }}
                        </span>
                      </template>
                    </div>
                  </div>
                  <div v-else class="multi-line">{{ account.inspect_report.inspect_details }}</div>
                </el-descriptions-item>
              </el-descriptions>

              <div class="inspect-actions">
                <el-button type="primary" plain :icon="Document" @click="showInspectDialog = true">
                  查看完整验号报告
                </el-button>
              </div>
            </div>
            <el-empty v-else description="暂无验号报告数据" :image-size="80" />
          </el-card>

          <!-- 10. 用户评价 -->
          <el-card shadow="never" class="section-card">
            <template #header>
              <div class="card-header-flex">
                <span class="card-title">用户评价</span>
                <div v-if="reviews.length > 0" class="reviews-avg">
                  <el-rate
                    :model-value="avgScore"
                    disabled
                    show-score
                    :score-template="`${avgScore.toFixed(1)} 分`"
                  />
                </div>
                <el-tag v-else type="info" size="small">暂无评价</el-tag>
              </div>
            </template>

            <el-empty v-if="reviews.length === 0" description="还没有用户评价" />

            <div v-else class="review-list">
              <div v-for="review in reviews" :key="review.id" class="review-item">
                <div class="review-header">
                  <div class="review-user">
                    <el-avatar :size="36" :src="review.reviewer?.avatar">
                      {{ (review.reviewer?.nickname || 'U')[0] }}
                    </el-avatar>
                    <div class="user-info">
                      <div class="user-name">
                        {{ review.reviewer?.nickname || '匿名用户' }}
                      </div>
                      <div class="user-time">{{ formatTime(review.create_time) }}</div>
                    </div>
                  </div>
                  <el-rate
                    :model-value="review.score"
                    disabled
                    :max="5"
                    show-score
                    :score-template="`${review.score} 分`"
                  />
                </div>
                <div class="review-content">{{ review.content }}</div>
                <div v-if="review.images && review.images.length > 0" class="review-images">
                  <el-image
                    v-for="(img, idx) in review.images"
                    :key="idx"
                    :src="img"
                    :preview-src-list="review.images"
                    :initial-index="idx"
                    fit="cover"
                    class="review-img"
                  />
                </div>
                <div v-if="review.reply" class="review-reply">
                  <span class="reply-tag">卖家回复：</span>{{ review.reply }}
                </div>
              </div>
            </div>
          </el-card>

          <!-- 11. 同类账号推荐 -->
          <el-card shadow="never" class="section-card">
            <template #header>
              <div class="card-header-flex">
                <span class="card-title">同类账号推荐</span>
              </div>
            </template>
            <el-empty v-if="similarAccounts.length === 0" description="暂无同类账号" />
            <div v-else class="similar-grid">
              <div
                v-for="item in similarAccounts"
                :key="item.id"
                class="similar-item"
                @click="goSimilar(item.id)"
              >
                <el-image :src="item.cover_image" fit="cover" class="similar-img" />
                <div class="similar-info">
                  <div class="similar-title">{{ item.game_name }} · {{ item.server_name }}</div>
                  <div class="similar-tags">
                    <span v-if="item.rank" class="similar-tag">{{ item.rank }}</span>
                    <span v-if="item.inspect_status === 1" class="similar-tag verified">已验号</span>
                  </div>
                  <div class="similar-price">¥{{ item.price }}</div>
                </div>
              </div>
            </div>
          </el-card>
        </el-col>

        <!-- 右侧侧边栏 -->
        <el-col :xs="24" :md="10">
          <!-- 3. 账号基础信息区 -->
          <el-card shadow="never" class="info-card">
            <div class="info-title">
              {{ account.game_name }} · {{ account.server_name || '-' }} · {{ account.role_name || '-' }}
            </div>

            <div class="info-stats">
              <div class="stat-item">
                <el-icon class="stat-icon"><Trophy /></el-icon>
                <span class="stat-label">段位</span>
                <span class="stat-value">{{ account.rank || '-' }}</span>
              </div>
              <div class="stat-item">
                <el-icon class="stat-icon"><Histogram /></el-icon>
                <span class="stat-label">等级</span>
                <span class="stat-value">Lv.{{ account.level || 0 }}</span>
              </div>
              <div class="stat-item">
                <el-icon class="stat-icon"><GoldMedal /></el-icon>
                <span class="stat-label">卖家信用</span>
                <span class="stat-value">{{ account.seller?.credit_score ?? 0 }} 分</span>
              </div>
              <div class="stat-item">
                <el-icon class="stat-icon"><ShoppingCart /></el-icon>
                <span class="stat-label">累计成交</span>
                <span class="stat-value">{{ account.seller?.sales_count ?? 0 }} 单</span>
              </div>
              <div class="stat-item">
                <el-icon class="stat-icon"><GoldMedal /></el-icon>
                <span class="stat-label">好评率</span>
                <span class="stat-value">{{ formatRate(account.seller?.review_rate) }}</span>
              </div>
            </div>

            <div class="price-box">
              <div class="price-row">
                <span class="price-label">售价</span>
                <span class="price-value">¥{{ account.price }}</span>
                <span v-if="account.original_price" class="price-original">
                  原价 ¥{{ account.original_price }}
                </span>
              </div>
            </div>

            <div class="info-meta">
              <span class="meta-item">
                <el-icon><View /></el-icon>
                {{ account.view_count || 0 }} 次浏览
              </span>
              <span class="meta-item">
                <el-icon><Clock /></el-icon>
                {{ formatTime(account.create_time) }}
              </span>
            </div>
          </el-card>

          <!-- 7. 价格与服务 -->
          <el-card shadow="never" class="section-card">
            <template #header>
              <span class="card-title">价格与服务</span>
            </template>
            <div class="fee-list">
              <div class="fee-row">
                <span>账号售价</span>
                <span>¥{{ account.price }}</span>
              </div>
              <div class="fee-row">
                <span>平台服务费</span>
                <span class="text-gray-400">¥0.00（含在售价中）</span>
              </div>
              <el-divider class="my-2" />
              <div class="service-title">增值服务</div>
              <div class="service-item">
                <el-checkbox
                  v-model="inspectService"
                  :disabled="account.inspect_status === 1"
                >
                  官方验号服务 ¥{{ inspectFee.toFixed(2) }}
                  <span v-if="account.inspect_status === 1" class="service-tip">（已验号，必选）</span>
                </el-checkbox>
              </div>
              <div class="service-item">
                <el-checkbox v-model="compensate7" @change="onCompensate7Change">
                  7天找回包赔 ¥{{ compensate7Fee.toFixed(2) }}（售价 × 3%）
                </el-checkbox>
              </div>
              <div class="service-item">
                <el-checkbox v-model="compensate15" @change="onCompensate15Change">
                  15天找回包赔 ¥{{ compensate15Fee.toFixed(2) }}（售价 × 5%）
                </el-checkbox>
              </div>
              <el-divider class="my-2" />
              <div class="fee-row fee-total">
                <span>合计金额</span>
                <span class="total-price">¥{{ totalAmount.toFixed(2) }}</span>
              </div>
            </div>
          </el-card>

          <!-- 8. 交易保障说明 -->
          <el-card shadow="never" class="section-card">
            <template #header>
              <span class="card-title">交易保障</span>
            </template>
            <div class="guarantee-list">
              <div class="guarantee-item">
                <el-icon class="g-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <div class="g-text">
                  <div class="g-title">担保交易</div>
                  <div class="g-desc">资金托管，确认后放款</div>
                </div>
              </div>
              <div class="guarantee-item">
                <el-icon class="g-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <div class="g-text">
                  <div class="g-title">验号保障</div>
                  <div class="g-desc">官方验号，货不对板可退</div>
                </div>
              </div>
              <div class="guarantee-item">
                <el-icon class="g-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <div class="g-text">
                  <div class="g-title">换绑协助</div>
                  <div class="g-desc">全程指导绑定变更</div>
                </div>
              </div>
              <div class="guarantee-item">
                <el-icon class="g-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <div class="g-text">
                  <div class="g-title">售后保障</div>
                  <div class="g-desc">7天无理由包赔</div>
                </div>
              </div>
            </div>
          </el-card>

          <!-- 9. 操作按钮 -->
          <el-card shadow="never" class="section-card action-card">
            <div class="action-bar">
              <el-button
                type="primary"
                size="large"
                :icon="Wallet"
                class="buy-btn"
                @click="handleBuy"
              >
                立即购买
              </el-button>
              <el-button
                size="large"
                :icon="ShoppingCart"
                @click="handleAddCart"
              >
                加入购物车
              </el-button>
              <el-button
                size="large"
                :type="isFavorited ? 'danger' : 'default'"
                :icon="isFavorited ? StarFilled : Star"
                @click="toggleFavorite"
              >
                {{ isFavorited ? '已收藏' : '收藏' }}
              </el-button>
              <el-button
                size="large"
                :icon="Service"
                @click="showServiceModal = true"
              >
                联系客服
              </el-button>
            </div>
          </el-card>
        </el-col>
      </el-row>
    </template>

    <!-- 客服微信弹窗 -->
    <el-dialog v-model="showServiceModal" title="联系客服" width="360px" align-center>
      <div class="service-dialog">
        <div class="service-tip-text">扫码添加客服微信，获取专业咨询服务</div>
        <div class="service-qr">
          <el-icon :size="64" color="#07c160"><ChatDotRound /></el-icon>
          <div class="service-qr-text">{{ site.config.site_wechat ? `微信：${site.wechat}` : '客服微信二维码' }}</div>
        </div>
        <div class="service-extra">
          <el-icon><Phone /></el-icon>
          <span>客服热线：{{ site.phone }}</span>
        </div>
      </div>
    </el-dialog>

    <!-- 完整验号报告弹窗 -->
    <el-dialog v-model="showInspectDialog" title="完整验号报告" width="640px" align-center>
      <div v-if="account?.inspect_report" class="inspect-dialog">
        <el-descriptions :column="1" border>
          <el-descriptions-item label="报告编号">
            {{ account.inspect_report.id || account.inspect_report_id || '-' }}
          </el-descriptions-item>
          <el-descriptions-item label="验号时间">
            {{ formatInspectTime(account.inspect_report.start_time, account.inspect_report.end_time) }}
          </el-descriptions-item>
          <el-descriptions-item label="验号结果">
            <span :class="['inspect-result', inspectPassed ? 'pass' : 'fail']">
              <el-icon><component :is="inspectPassed ? CircleCheckFilled : CircleCloseFilled" /></el-icon>
              {{ inspectResultText }}
            </span>
          </el-descriptions-item>
          <el-descriptions-item v-if="account.inspect_report.summary" label="验号概要">
            <div class="multi-line">{{ account.inspect_report.summary }}</div>
          </el-descriptions-item>
          <el-descriptions-item v-if="account.inspect_report.diff_items && account.inspect_report.diff_items.length > 0" label="差异项">
            <el-tag
              v-for="(diff, idx) in account.inspect_report.diff_items"
              :key="idx"
              type="warning"
              size="small"
              class="mr-1"
            >
              {{ typeof diff === 'string' ? diff : JSON.stringify(diff) }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item v-if="hasInspectDetails" label="核验项对比">
            <div v-if="Array.isArray(account.inspect_report.inspect_details)" class="inspect-details">
              <div
                v-for="(item, idx) in account.inspect_report.inspect_details"
                :key="idx"
                class="inspect-detail-row"
              >
                <template v-if="typeof item === 'string'">{{ item }}</template>
                <template v-else>
                  <span v-for="(v, k) in item" :key="k" class="detail-field">
                    <span class="detail-key">{{ k }}</span>：{{ v }}
                  </span>
                </template>
              </div>
            </div>
            <div v-else class="multi-line">{{ account.inspect_report.inspect_details }}</div>
          </el-descriptions-item>
        </el-descriptions>
      </div>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import {
  Star, StarFilled, View, Clock, Wallet, Service,
  Trophy, Histogram, GoldMedal, ShoppingCart,
  CircleCheckFilled, CircleCloseFilled, Document,
  ChatDotRound, Phone
} from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'
import { addToCart, addBrowseHistory } from '@/utils/localStore'
import { useSiteStore } from '@/stores/site'

const site = useSiteStore()
site.fetchConfig()

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const account = ref(null)
const reviews = ref([])
const similarAccounts = ref([])
const loading = ref(true)
const isFavorited = ref(false)
const currentIndex = ref(0)

// 增值服务勾选状态
const inspectFee = 9.90
const inspectService = ref(false)
const compensate7 = ref(false)
const compensate15 = ref(false)

// 弹窗
const showServiceModal = ref(false)
const showInspectDialog = ref(false)

const isAuthenticated = computed(() => authStore.isAuthenticated)

const allImages = computed(() => {
  if (!account.value) return []
  const imgs = []
  if (account.value.cover_image) imgs.push(account.value.cover_image)
  if (Array.isArray(account.value.images) && account.value.images.length > 0) {
    account.value.images.forEach((img) => {
      if (img && !imgs.includes(img)) imgs.push(img)
    })
  }
  return imgs
})

const currentImage = computed(() => allImages.value[currentIndex.value] || '')

const avgScore = computed(() => {
  if (!reviews.value || reviews.value.length === 0) return 0
  const total = reviews.value.reduce((sum, r) => sum + (r.score || 0), 0)
  return total / reviews.value.length
})

// 包赔费用计算
const compensate7Fee = computed(() => Number(account.value?.price || 0) * 0.03)
const compensate15Fee = computed(() => Number(account.value?.price || 0) * 0.05)

// 合计金额实时计算
const totalAmount = computed(() => {
  let total = Number(account.value?.price || 0)
  if (inspectService.value) total += inspectFee
  if (compensate7.value) total += compensate7Fee.value
  if (compensate15.value) total += compensate15Fee.value
  return total
})

// 验号结果判定
const inspectPassed = computed(() => {
  const result = account.value?.inspect_report?.inspect_result
  if (result === '通过' || result === 1 || result === true) return true
  return false
})

const inspectResultText = computed(() => {
  const result = account.value?.inspect_report?.inspect_result
  if (result === '通过' || result === 1 || result === true) return '通过'
  if (result === '不符' || result === 0 || result === false) return '不符'
  return result || (inspectPassed.value ? '通过' : '不符')
})

const hasInspectDetails = computed(() => {
  const details = account.value?.inspect_report?.inspect_details
  if (details === null || details === undefined || details === '') return false
  if (Array.isArray(details)) return details.length > 0
  return true
})

// 7天 / 15天包赔互斥
const onCompensate7Change = (val) => {
  if (val) compensate15.value = false
}
const onCompensate15Change = (val) => {
  if (val) compensate7.value = false
}

const formatTime = (time) => {
  if (!time) return ''
  const date = new Date(time)
  const now = new Date()
  const diff = now - date

  if (diff < 60000) return '刚刚'
  if (diff < 3600000) return `${Math.floor(diff / 60000)} 分钟前`
  if (diff < 86400000) return `${Math.floor(diff / 3600000)} 小时前`
  if (diff < 2592000000) return `${Math.floor(diff / 86400000)} 天前`

  return date.toLocaleDateString('zh-CN')
}

// 格式化好评率
const formatRate = (rate) => {
  if (rate === null || rate === undefined || rate === '') return '100%'
  const num = Number(rate)
  if (isNaN(num)) return `${rate}%`
  return `${num}%`
}

// 格式化验号时间区间
const formatInspectTime = (start, end) => {
  const fmt = (t) => {
    if (!t) return ''
    const d = new Date(t)
    if (isNaN(d.getTime())) return t
    return d.toLocaleString('zh-CN', { hour12: false })
  }
  const s = fmt(start)
  const e = fmt(end)
  if (s && e) return `${s} ~ ${e}`
  return s || e || '-'
}

const fetchAccount = async () => {
  try {
    const response = await api.get(`/accounts/${route.params.id}`)
    account.value = response.data.data
    isFavorited.value = account.value?.is_favorited || false
    if (account.value) {
      addBrowseHistory(account.value)
    }
    // 已验号账号默认勾选且不可取消官方验号服务
    if (account.value?.inspect_status === 1) {
      inspectService.value = true
    }
    fetchSimilarAccounts()
  } catch (error) {
    console.error('Fetch account error:', error)
    account.value = null
  } finally {
    loading.value = false
  }
}

const fetchReviews = async () => {
  try {
    const response = await api.get(`/reviews/accounts/${route.params.id}`)
    reviews.value = response.data.data?.list || []
  } catch (error) {
    console.error('Fetch reviews error:', error)
    reviews.value = []
  }
}

const fetchSimilarAccounts = async () => {
  if (!account.value) return
  try {
    const response = await api.get('/accounts', {
      params: {
        game_id: account.value.game_id,
        page_size: 6,
        exclude: route.params.id
      }
    })
    similarAccounts.value = response.data.data?.list || []
  } catch (error) {
    console.error('Fetch similar accounts error:', error)
    similarAccounts.value = []
  }
}

const goSimilar = (id) => {
  router.push(`/accounts/${id}`)
}

const toggleFavorite = async () => {
  if (!isAuthenticated.value) {
    ElMessage.warning('请先登录')
    router.push('/login')
    return
  }
  try {
    await api.post(`/accounts/${route.params.id}/favorite`)
    isFavorited.value = !isFavorited.value
    ElMessage.success(isFavorited.value ? '收藏成功' : '已取消收藏')
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '操作失败')
  }
}

const handleBuy = () => {
  if (!isAuthenticated.value) {
    ElMessage.warning('请先登录')
    router.push('/login')
    return
  }
  const params = new URLSearchParams()
  params.set('account_id', route.params.id)
  if (inspectService.value) params.set('inspect', '1')
  if (compensate7.value) params.set('compensate', '7')
  else if (compensate15.value) params.set('compensate', '15')
  router.push(`/order/create?${params.toString()}`)
}

const handleAddCart = () => {
  if (!account.value) return
  const res = addToCart(account.value)
  if (res.ok) ElMessage.success(res.message)
  else ElMessage.warning(res.message)
}

onMounted(() => {
  fetchAccount()
  fetchReviews()
})
</script>

<style scoped>
.account-detail-page {
  max-width: 1280px;
  margin: 0 auto;
  padding: 24px 16px;
}

.section-card {
  margin-top: 16px;
  border-radius: 8px;
}

.card-title {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
}

.card-header-flex {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

/* 图片轮播 */
.image-card {
  border-radius: 8px;
}

.image-card :deep(.el-card__body) {
  padding: 16px;
}

.image-wrapper {
  position: relative;
}

.main-image {
  width: 100%;
  height: 400px;
  border-radius: 6px;
  overflow: hidden;
}

.no-image {
  height: 400px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f3f4f6;
  color: #9ca3af;
  border-radius: 6px;
}

.watermark {
  position: absolute;
  right: 12px;
  bottom: 12px;
  background: rgba(0, 0, 0, 0.45);
  color: rgba(255, 255, 255, 0.9);
  padding: 4px 10px;
  border-radius: 4px;
  font-size: 12px;
  letter-spacing: 1px;
  pointer-events: none;
}

.thumb-list {
  display: flex;
  gap: 8px;
  margin-top: 12px;
  overflow-x: auto;
  padding-bottom: 4px;
}

.thumb-item {
  flex-shrink: 0;
  width: 70px;
  height: 50px;
  border-radius: 4px;
  overflow: hidden;
  cursor: pointer;
  border: 2px solid transparent;
  transition: border-color 0.2s;
}

.thumb-item.active {
  border-color: #409eff;
}

.thumb-item :deep(.el-image) {
  width: 100%;
  height: 100%;
}

/* 账号基础信息 */
.info-card {
  border-radius: 8px;
}

.info-title {
  font-size: 18px;
  font-weight: 700;
  color: #1f2937;
  line-height: 1.4;
  margin-bottom: 16px;
}

.info-stats {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 16px;
  margin-bottom: 16px;
}

.stat-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 13px;
  color: #4b5563;
  background: #f9fafb;
  padding: 4px 10px;
  border-radius: 4px;
}

.stat-icon {
  color: #f59e0b;
}

.stat-label {
  color: #6b7280;
}

.stat-value {
  font-weight: 600;
  color: #1f2937;
}

.price-box {
  background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
  border-radius: 8px;
  padding: 18px 20px;
  margin-bottom: 14px;
}

.price-row {
  display: flex;
  align-items: baseline;
  gap: 10px;
  flex-wrap: wrap;
}

.price-label {
  font-size: 13px;
  color: #6b7280;
}

.price-value {
  font-size: 34px;
  font-weight: 700;
  color: #ef4444;
  line-height: 1.1;
}

.price-original {
  font-size: 13px;
  color: #9ca3af;
  text-decoration: line-through;
}

.info-meta {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 16px;
  font-size: 13px;
  color: #6b7280;
}

.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

/* 绑定信息 */
.bind-status {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-weight: 500;
}

.bind-status.ok {
  color: #10b981;
}

.bind-status.no {
  color: #ef4444;
}

.multi-line {
  white-space: pre-wrap;
  word-break: break-all;
  line-height: 1.6;
}

/* 验号报告 */
.inspect-result {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-weight: 600;
}

.inspect-result.pass {
  color: #10b981;
}

.inspect-result.fail {
  color: #ef4444;
}

.inspect-details {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.inspect-detail-row {
  padding: 4px 0;
  border-bottom: 1px dashed #f0f0f0;
  font-size: 13px;
  line-height: 1.6;
}

.inspect-detail-row:last-child {
  border-bottom: none;
}

.detail-field {
  margin-right: 12px;
}

.detail-key {
  color: #6b7280;
}

.inspect-actions {
  margin-top: 12px;
  text-align: center;
}

/* 价格与服务 */
.fee-list {
  font-size: 14px;
}

.fee-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 6px 0;
  color: #374151;
}

.service-title {
  font-size: 13px;
  font-weight: 600;
  color: #6b7280;
  margin-bottom: 8px;
}

.service-item {
  padding: 6px 0;
}

.service-tip {
  font-size: 12px;
  color: #9ca3af;
}

.fee-total {
  font-size: 15px;
  font-weight: 600;
}

.total-price {
  color: #ef4444;
  font-size: 20px;
  font-weight: 700;
}

/* 交易保障 */
.guarantee-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.guarantee-item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
}

.g-icon {
  font-size: 18px;
  margin-top: 2px;
}

.g-title {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.g-desc {
  font-size: 12px;
  color: #6b7280;
  margin-top: 2px;
}

/* 操作按钮 */
.action-card :deep(.el-card__body) {
  padding: 16px;
}

.action-bar {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.buy-btn {
  flex: 1;
  min-width: 140px;
  font-size: 15px;
  font-weight: 600;
  letter-spacing: 2px;
}

/* 用户评价 */
.reviews-avg {
  display: flex;
  align-items: center;
}

.review-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.review-item {
  padding: 16px;
  background: #f9fafb;
  border-radius: 6px;
}

.review-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 10px;
}

.review-user {
  display: flex;
  align-items: center;
  gap: 10px;
}

.user-info {
  display: flex;
  flex-direction: column;
}

.user-name {
  font-size: 14px;
  font-weight: 500;
  color: #1f2937;
}

.user-time {
  font-size: 12px;
  color: #9ca3af;
  margin-top: 2px;
}

.review-content {
  font-size: 14px;
  color: #374151;
  line-height: 1.6;
  white-space: pre-wrap;
}

.review-images {
  display: flex;
  gap: 8px;
  margin-top: 10px;
  flex-wrap: wrap;
}

.review-img {
  width: 80px;
  height: 80px;
  border-radius: 4px;
  cursor: pointer;
}

.review-reply {
  margin-top: 10px;
  padding: 8px 12px;
  background: #fff7ed;
  border-left: 3px solid #fb923c;
  border-radius: 4px;
  font-size: 13px;
  color: #57534e;
  line-height: 1.6;
}

.reply-tag {
  color: #fb923c;
  font-weight: 600;
}

/* 客服弹窗 */
.service-dialog {
  text-align: center;
  padding: 8px 0;
}

.service-tip-text {
  font-size: 14px;
  color: #6b7280;
  margin-bottom: 16px;
}

.service-qr {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 20px;
  background: #f9fafb;
  border-radius: 8px;
  margin-bottom: 16px;
}

.service-qr-text {
  font-size: 13px;
  color: #6b7280;
}

.service-extra {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: #4b5563;
}

.mr-1 {
  margin-right: 4px;
}

/* 同类账号推荐 */
.similar-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
}

.similar-item {
  cursor: pointer;
  border: 1px solid #ebeef5;
  border-radius: 8px;
  overflow: hidden;
  transition: all 0.2s;
}

.similar-item:hover {
  border-color: #c0c4cc;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
  transform: translateY(-2px);
}

.similar-img {
  width: 100%;
  height: 90px;
  display: block;
  background: #f5f7fa;
}

.similar-info {
  padding: 8px 10px;
}

.similar-title {
  font-size: 12px;
  font-weight: 600;
  color: #303133;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-bottom: 4px;
}

.similar-tags {
  display: flex;
  gap: 4px;
  margin-bottom: 4px;
  flex-wrap: wrap;
}

.similar-tag {
  font-size: 10px;
  padding: 1px 5px;
  border-radius: 3px;
  background: #f3f4f6;
  color: #6b7280;
}

.similar-tag.verified {
  background: #d1fae5;
  color: #059669;
}

.similar-price {
  font-size: 15px;
  font-weight: 700;
  color: #ef4444;
}

@media (max-width: 768px) {
  .similar-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}
</style>
