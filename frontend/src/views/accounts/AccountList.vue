<template>
  <div class="account-list-page">
    <div class="page-header">
      <h1 class="page-title">账号市场</h1>
      <p class="page-subtitle">发现您心仪的游戏账号，安全交易有保障</p>
    </div>

    <!-- 筛选区 -->
    <el-card shadow="never" class="filter-card">
      <el-form :inline="true" :model="filters" class="filter-form">
        <el-form-item label="游戏分类">
          <el-cascader
            v-model="gameCascaderValue"
            :options="gameOptions"
            :props="{ value: 'id', label: 'name', children: 'children', checkStrictly: true, emitPath: false }"
            placeholder="全部游戏"
            clearable
            style="width: 200px"
            @change="handleGameChange"
          />
        </el-form-item>

        <el-form-item label="区服">
          <el-input
            v-model="filters.server_name"
            placeholder="输入区服"
            clearable
            style="width: 140px"
            @keyup.enter="handleSearch"
            @clear="handleSearch"
          />
        </el-form-item>

        <el-form-item label="段位">
          <el-input
            v-model="filters.rank"
            placeholder="输入段位"
            clearable
            style="width: 140px"
            @keyup.enter="handleSearch"
            @clear="handleSearch"
          />
        </el-form-item>

        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="搜索游戏/区服/角色名"
            clearable
            style="width: 200px"
            @keyup.enter="handleSearch"
            @clear="handleSearch"
          />
        </el-form-item>

        <el-form-item label="价格区间">
          <div class="price-range">
            <el-input
              v-model.number="filters.min_price"
              type="number"
              placeholder="最低"
              style="width: 90px"
              clearable
              @change="handleSearch"
            />
            <span class="range-sep">~</span>
            <el-input
              v-model.number="filters.max_price"
              type="number"
              placeholder="最高"
              style="width: 90px"
              clearable
              @change="handleSearch"
            />
          </div>
          <!-- 价格快捷选项 -->
          <div class="price-presets">
            <el-button
              v-for="preset in pricePresets"
              :key="preset.label"
              size="small"
              :type="activePricePreset === preset.label ? 'primary' : ''"
              link
              @click="selectPricePreset(preset)"
            >
              {{ preset.label }}
            </el-button>
          </div>
        </el-form-item>

        <el-form-item label="排序">
          <el-select
            v-model="filters.sort"
            style="width: 140px"
            @change="handleSearch"
          >
            <el-option
              v-for="opt in sortOptions"
              :key="opt.value"
              :label="opt.label"
              :value="opt.value"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="实名状态">
          <el-select
            v-model="filters.has_real_name"
            placeholder="全部"
            style="width: 120px"
            @change="handleSearch"
          >
            <el-option label="全部" value="" />
            <el-option label="已实名" :value="1" />
            <el-option label="未实名" :value="0" />
          </el-select>
        </el-form-item>

        <el-form-item>
          <el-checkbox v-model="filters.has_compensate" @change="handleSearch">
            仅看包赔
          </el-checkbox>
          <el-checkbox v-model="filters.has_inspect" @change="handleSearch">
            仅看验号
          </el-checkbox>
        </el-form-item>

        <el-form-item>
          <el-button type="primary" :icon="Search" @click="handleSearch">搜索</el-button>
          <el-button :icon="Refresh" @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <!-- 账号列表 -->
    <div v-loading="loading" class="account-grid-wrapper">
      <el-empty v-if="!loading && accounts.length === 0" description="暂无账号数据" />

      <el-row v-else :gutter="20">
        <el-col
          v-for="account in accounts"
          :key="account.id"
          :xs="24"
          :sm="12"
          :md="8"
          :lg="6"
        >
          <el-card
            shadow="hover"
            class="account-card"
            @click="goToDetail(account.id)"
          >
            <div class="card-cover">
              <el-image
                :src="account.cover_image"
                :alt="account.game_name"
                fit="cover"
                lazy
                class="cover-image"
              >
                <template #error>
                  <div class="cover-fallback">
                    <el-icon :size="32"><Picture /></el-icon>
                  </div>
                </template>
              </el-image>

              <!-- 角标标签 -->
              <div class="badge-group">
                <el-tag v-if="account.is_top" type="danger" size="small" effect="dark" class="badge">
                  置顶
                </el-tag>
                <el-tag v-if="hasInspect(account)" type="success" size="small" effect="dark" class="badge">
                  官方验号
                </el-tag>
                <el-tag v-if="hasCompensate(account)" type="warning" size="small" effect="dark" class="badge">
                  7天包赔
                </el-tag>
              </div>
            </div>

            <div class="card-content">
              <!-- 游戏名称 · 区服 -->
              <h3 class="card-title">
                {{ account.game_name }}<span class="title-sep"> · </span>{{ account.server_name || '通用区' }}
              </h3>

              <!-- 角色名 -->
              <div class="card-role">{{ account.role_name || '未设置角色名' }}</div>

              <!-- 段位 · 等级 -->
              <div class="card-meta">
                <span v-if="account.rank">
                  <el-icon><Trophy /></el-icon>{{ account.rank }}
                </span>
                <span v-if="account.level">
                  <el-icon><Histogram /></el-icon>Lv.{{ account.level }}
                </span>
                <span v-if="!account.rank && !account.level" class="meta-empty">暂无段位信息</span>
              </div>

              <!-- 售价 -->
              <div class="price-row">
                <span class="price">¥{{ account.price }}</span>
              </div>

              <!-- 卖家信息 -->
              <div class="seller-row">
                <el-icon class="seller-icon"><User /></el-icon>
                <span class="seller-name">{{ maskName(getSellerName(account)) }}</span>
                <span v-if="getCreditScore(account)" class="seller-tag">
                  信用 {{ getCreditScore(account) }}
                </span>
                <span v-if="getSalesCount(account)" class="seller-tag">
                  成交 {{ getSalesCount(account) }}
                </span>
                <span v-if="getPositiveRate(account) !== null" class="seller-tag">
                  好评 {{ getPositiveRate(account) }}%
                </span>
              </div>

              <!-- 底部：浏览次数 + 立即购买 -->
              <div class="card-footer">
                <span class="views">
                  <el-icon><View /></el-icon>
                  {{ account.view_count || 0 }}
                </span>
                <el-button
                  type="primary"
                  size="small"
                  :icon="ShoppingCart"
                  class="buy-btn"
                  @click.stop="handleBuy(account)"
                >
                  立即购买
                </el-button>
              </div>
            </div>
          </el-card>
        </el-col>
      </el-row>
    </div>

    <!-- 分页 -->
    <div v-if="pagination.total > 0" class="pagination-wrapper">
      <el-pagination
        v-model:current-page="pagination.current_page"
        v-model:page-size="pagination.per_page"
        :page-sizes="[12, 24, 48]"
        :total="pagination.total"
        layout="total, sizes, prev, pager, next, jumper"
        background
        @size-change="fetchAccounts"
        @current-change="fetchAccounts"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  Search, Refresh, Trophy, Histogram, View,
  User, ShoppingCart, Picture
} from '@element-plus/icons-vue'
import api from '@/utils/api'

const route = useRoute()
const router = useRouter()

const accounts = ref([])
const games = ref([])
const gameOptions = ref([])
const gameCascaderValue = ref(null)
const loading = ref(true)

// 筛选条件
const filters = reactive({
  game_id: '',
  keyword: '',
  server_name: '',
  rank: '',
  min_price: null,
  max_price: null,
  sort: 'view_count:desc',      // 综合推荐（默认）
  has_real_name: '',            // '' 全部 / 1 已实名 / 0 未实名
  has_compensate: false,        // 仅看包赔
  has_inspect: false            // 仅看验号
})

// 排序选项
const sortOptions = [
  { label: '综合推荐', value: 'view_count:desc' },
  { label: '价格升序', value: 'price:asc' },
  { label: '价格降序', value: 'price:desc' },
  { label: '销量最高', value: 'sales_count:desc' },
  { label: '好评率', value: 'positive_rate:desc' },
  { label: '最新上架', value: 'create_time:desc' }
]

// 价格快捷选项
const pricePresets = [
  { label: '0-100', min: 0, max: 100 },
  { label: '100-500', min: 100, max: 500 },
  { label: '500-1000', min: 500, max: 1000 },
  { label: '1000+', min: 1000, max: null }
]

// 当前选中的价格快捷项
const activePricePreset = computed(() => {
  return pricePresets.find(p =>
    filters.min_price === p.min &&
    ((p.max === null && (filters.max_price === null || filters.max_price === '')) ||
     filters.max_price === p.max)
  )?.label || ''
})

const pagination = reactive({
  current_page: 1,
  per_page: 24,
  total: 0
})

// ============ 卡片展示辅助 ============

// 卖家昵称（兼容 seller 对象或扁平字段）
const getSellerName = (account) => account.seller?.nickname || account.seller_name || '匿名卖家'

// 信用分（兼容 seller.credit_score / seller_credit）
const getCreditScore = (account) =>
  account.seller?.credit_score ?? account.seller_credit ?? null

// 累计成交单数（兼容 sales_count / seller_sales）
const getSalesCount = (account) =>
  account.sales_count ?? account.seller_sales ?? null

// 好评率（兼容 seller.positive_rate / seller_review_rate，0-100 整数）
const getPositiveRate = (account) => {
  const rate = account.seller?.positive_rate ?? account.seller_review_rate ?? null
  if (rate === null || rate === undefined) return null
  // 若返回的是 0-1 小数则转为百分比
  return rate <= 1 ? Math.round(rate * 100) : Math.round(rate)
}

// 是否官方验号（兼容 has_inspect 布尔 / inspect_status == 1）
const hasInspect = (account) =>
  account.has_inspect === true || account.inspect_status === 1

// 是否 7 天包赔（兼容 has_compensate_7d / has_compensate）
const hasCompensate = (account) =>
  account.has_compensate_7d === true || account.has_compensate === true

// 昵称脱敏：保留首尾字符，中间用 * 替换
const maskName = (name) => {
  if (!name) return '匿名卖家'
  const len = name.length
  if (len <= 1) return name + '*'
  if (len === 2) return name[0] + '*'
  if (len === 3) return name[0] + '*' + name[2]
  return name[0] + '*'.repeat(len - 2) + name[len - 1]
}

// ============ 路由跳转 ============

const goToDetail = (id) => {
  router.push(`/accounts/${id}`)
}

// 立即购买：跳转详情页进入购买流程
const handleBuy = (account) => {
  router.push(`/accounts/${account.id}`)
}

// ============ 筛选操作 ============

const selectPricePreset = (preset) => {
  // 再次点击同一快捷项时取消
  if (activePricePreset.value === preset.label) {
    filters.min_price = null
    filters.max_price = null
  } else {
    filters.min_price = preset.min
    filters.max_price = preset.max
  }
  handleSearch()
}

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.per_page
  }
  // 排序参数拆分
  const [sortField, sortDir] = filters.sort.split(':')
  params.sort_field = sortField
  params.sort_dir = sortDir
  if (filters.game_id) params.game_id = filters.game_id
  if (filters.keyword) params.keyword = filters.keyword
  if (filters.server_name) params.server_name = filters.server_name
  if (filters.rank) params.rank = filters.rank
  if (filters.min_price !== null && filters.min_price !== '') params.min_price = filters.min_price
  if (filters.max_price !== null && filters.max_price !== '') params.max_price = filters.max_price
  if (filters.has_real_name !== '') params.has_real_name = filters.has_real_name
  if (filters.has_compensate) params.has_compensate = 1
  if (filters.has_inspect) params.has_inspect = 1
  return params
}

const fetchGames = async () => {
  try {
    const response = await api.get('/games')
    const data = response.data.data || []
    // 处理空 children 数组，避免级联选择器显示空面板
    gameOptions.value = data.map(g => ({
      ...g,
      children: g.children && g.children.length ? g.children : undefined
    }))
    // 扁平化游戏列表用于兼容
    const flat = []
    data.forEach(g => {
      flat.push(g)
      if (g.children) {
        g.children.forEach(c => flat.push(c))
      }
    })
    games.value = flat
  } catch (error) {
    console.error('Fetch games error:', error)
  }
}

const fetchAccounts = async () => {
  loading.value = true
  try {
    const response = await api.get('/accounts', { params: buildParams() })
    const data = response.data.data || {}
    accounts.value = data.list || []
    pagination.current_page = data.page || 1
    pagination.per_page = data.page_size || 24
    pagination.total = data.total || 0
  } catch (error) {
    console.error('Fetch accounts error:', error)
    accounts.value = []
    pagination.total = 0
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.current_page = 1
  fetchAccounts()
}

const handleReset = () => {
  filters.game_id = ''
  filters.keyword = ''
  filters.server_name = ''
  filters.rank = ''
  filters.min_price = null
  filters.max_price = null
  filters.sort = 'view_count:desc'
  filters.has_real_name = ''
  filters.has_compensate = false
  filters.has_inspect = false
  gameCascaderValue.value = null
  pagination.current_page = 1
  fetchAccounts()
}

const handleGameChange = (val) => {
  filters.game_id = val || ''
  handleSearch()
}

// ============ URL 参数同步 ============

// 从 route.query 初始化筛选条件（从首页跳转携带参数）
const initFromRoute = () => {
  const query = route.query
  if (query.game_id) {
    const gid = Number(query.game_id)
    filters.game_id = isNaN(gid) ? query.game_id : gid
    gameCascaderValue.value = filters.game_id
  }
  if (query.keyword) filters.keyword = String(query.keyword)
  if (query.server_name) filters.server_name = String(query.server_name)
  if (query.rank) filters.rank = String(query.rank)
  if (query.min_price !== undefined && query.min_price !== '') {
    filters.min_price = Number(query.min_price)
  }
  if (query.max_price !== undefined && query.max_price !== '') {
    filters.max_price = Number(query.max_price)
  }
  if (query.sort) filters.sort = String(query.sort)
  if (query.has_real_name !== undefined && query.has_real_name !== '') {
    filters.has_real_name = Number(query.has_real_name)
  }
  if (query.has_compensate === '1' || query.has_compensate === 'true') {
    filters.has_compensate = true
  }
  if (query.has_inspect === '1' || query.has_inspect === 'true') {
    filters.has_inspect = true
  }
}

onMounted(() => {
  initFromRoute()
  fetchGames()
  fetchAccounts()
})
</script>

<style scoped>
.account-list-page {
  max-width: 1280px;
  margin: 0 auto;
  padding: 24px 16px;
}

.page-header {
  margin-bottom: 24px;
}

.page-title {
  font-size: 24px;
  font-weight: 700;
  color: #1f2937;
  margin: 0 0 6px;
}

.page-subtitle {
  font-size: 14px;
  color: #6b7280;
  margin: 0;
}

.filter-card {
  margin-bottom: 20px;
  border-radius: 8px;
}

.filter-card :deep(.el-card__body) {
  padding-bottom: 0;
}

.filter-form {
  display: flex;
  flex-wrap: wrap;
}

.filter-form .el-form-item {
  margin-bottom: 18px;
}

.price-range {
  display: flex;
  align-items: center;
  gap: 8px;
}

.range-sep {
  color: #9ca3af;
}

.price-presets {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-top: 6px;
  margin-left: -4px;
}

.account-grid-wrapper {
  min-height: 240px;
}

.account-card {
  margin-bottom: 20px;
  border-radius: 8px;
  cursor: pointer;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  overflow: hidden;
}

.account-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.account-card :deep(.el-card__body) {
  padding: 0;
}

.card-cover {
  position: relative;
  width: 100%;
  height: 180px;
  overflow: hidden;
  background: #f3f4f6;
}

.cover-image {
  width: 100%;
  height: 100%;
  transition: transform 0.3s ease;
}

.account-card:hover .cover-image {
  transform: scale(1.05);
}

.cover-fallback {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #d1d5db;
  background: #f9fafb;
}

/* 角标标签组 */
.badge-group {
  position: absolute;
  top: 8px;
  left: 8px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  z-index: 2;
}

.badge {
  border: 0;
  font-size: 12px;
  font-weight: 600;
  line-height: 1;
  padding: 3px 7px;
}

.card-content {
  padding: 14px 16px 14px;
}

.card-title {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
  margin: 0 0 6px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.title-sep {
  color: #d1d5db;
  font-weight: 400;
}

.card-role {
  font-size: 13px;
  color: #6b7280;
  margin-bottom: 8px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  font-size: 12px;
  color: #6b7280;
  margin-bottom: 10px;
}

.card-meta span {
  display: inline-flex;
  align-items: center;
  gap: 3px;
}

.meta-empty {
  color: #d1d5db;
}

/* 售价 */
.price-row {
  margin-bottom: 8px;
}

.price {
  color: #ef4444;
  font-size: 20px;
  font-weight: 700;
  line-height: 1;
}

/* 卖家信息 */
.seller-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
  font-size: 12px;
  color: #9ca3af;
  margin-bottom: 10px;
  padding: 6px 8px;
  background: #f9fafb;
  border-radius: 4px;
}

.seller-icon {
  color: #9ca3af;
  flex-shrink: 0;
}

.seller-name {
  color: #6b7280;
  font-weight: 500;
}

.seller-tag {
  color: #6b7280;
  white-space: nowrap;
}

/* 底部操作区 */
.card-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 8px;
  border-top: 1px solid #f3f4f6;
}

.views {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  color: #9ca3af;
  font-size: 12px;
}

.buy-btn {
  font-weight: 600;
}

.pagination-wrapper {
  display: flex;
  justify-content: center;
  margin-top: 24px;
}
</style>
