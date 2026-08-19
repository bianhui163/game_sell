<template>
  <div v-loading="loading" class="dashboard">
    <!-- 顶部欢迎横幅 -->
    <el-card class="welcome-banner" shadow="never">
      <div class="welcome-content">
        <div class="welcome-left">
          <h2 class="welcome-title">欢迎回来，{{ nickname }}</h2>
          <p class="welcome-subtitle">
            <el-icon class="welcome-icon-inline"><Calendar /></el-icon>
            <span>{{ currentDate }}</span>
            <el-divider direction="vertical" />
            <el-icon class="welcome-icon-inline"><Sunny /></el-icon>
            <span>{{ weather }}</span>
          </p>
        </div>
        <div class="welcome-right">
          <el-icon :size="56" class="welcome-decor"><Sunny /></el-icon>
        </div>
      </div>
    </el-card>

    <!-- 4 个统计卡片 -->
    <el-row :gutter="20">
      <el-col v-for="card in statCards" :key="card.key" :xs="24" :sm="12" :md="6">
        <el-card shadow="hover" class="stat-card">
          <div class="stat-header">
            <div class="stat-icon" :style="{ background: card.color }">
              <el-icon :size="24" style="color: #fff">
                <component :is="card.icon" />
              </el-icon>
            </div>
            <el-statistic :value="card.total" :precision="card.precision || 0">
              <template #title>
                <div class="stat-label">{{ card.title }}</div>
              </template>
              <template v-if="card.prefix" #prefix>
                <span style="font-size: 14px; color: #606266">{{ card.prefix }}</span>
              </template>
            </el-statistic>
          </div>
          <div class="stat-footer">
            <span class="stat-today">今日新增：{{ card.today }}</span>
            <el-tag
              :type="card.diff > 0 ? 'success' : card.diff < 0 ? 'danger' : 'info'"
              size="small"
              effect="light"
            >
              较昨日 {{ card.diff > 0 ? '+' : '' }}{{ card.diff }}
            </el-tag>
          </div>
        </el-card>
      </el-col>
    </el-row>

    <!-- 待处理任务 -->
    <el-card class="section-card" shadow="hover">
      <template #header>
        <span class="section-title">待处理任务</span>
      </template>
      <el-row :gutter="20">
        <el-col v-for="task in pendingTasks" :key="task.key" :xs="12" :sm="6">
          <div class="task-card" @click="goTo(task.path)">
            <el-badge
              :value="task.count"
              :max="99"
              :type="task.badgeType"
              :show-zero="true"
            >
              <el-icon :size="28" :style="{ color: task.color }">
                <component :is="task.icon" />
              </el-icon>
            </el-badge>
            <div class="task-label">{{ task.title }}</div>
          </div>
        </el-col>
      </el-row>
    </el-card>

    <!-- 数据走势图 -->
    <el-card class="section-card" shadow="hover">
      <template #header>
        <div class="chart-header">
          <span class="section-title">数据走势（最近 7 天）</span>
          <div class="chart-legend">
            <span class="legend-item">
              <span class="legend-line" style="background: #409eff"></span>订单数
            </span>
            <span class="legend-item">
              <span class="legend-line" style="background: #67c23a"></span>收入
            </span>
          </div>
        </div>
      </template>
      <svg
        class="trend-chart"
        viewBox="0 0 600 240"
        preserveAspectRatio="none"
        xmlns="http://www.w3.org/2000/svg"
      >
        <line
          v-for="i in 4"
          :key="'grid-' + i"
          x1="30"
          :y1="20 + (i - 1) * 40"
          x2="570"
          :y2="20 + (i - 1) * 40"
          stroke="#ebeef5"
          stroke-dasharray="4 4"
        />
        <polyline
          :points="orderLinePoints"
          fill="none"
          stroke="#409eff"
          stroke-width="2"
        />
        <polyline
          :points="revenueLinePoints"
          fill="none"
          stroke="#67c23a"
          stroke-width="2"
        />
        <g v-for="(p, i) in orderPoints" :key="'order-dot-' + i">
          <circle :cx="p.x" :cy="p.y" r="3" fill="#409eff" />
        </g>
        <g v-for="(p, i) in revenuePoints" :key="'revenue-dot-' + i">
          <circle :cx="p.x" :cy="p.y" r="3" fill="#67c23a" />
        </g>
        <text
          v-for="(d, i) in trend.dates"
          :key="'date-' + i"
          :x="xPos(i)"
          y="232"
          text-anchor="middle"
          fill="#909399"
          font-size="11"
        >
          {{ d }}
        </text>
      </svg>
    </el-card>

    <!-- 最近订单 -->
    <el-card class="section-card" shadow="hover">
      <template #header>
        <span class="section-title">最近订单</span>
      </template>
      <el-table :data="recentOrders" stripe style="width: 100%">
        <el-table-column prop="order_no" label="订单号" min-width="160" />
        <el-table-column label="买家昵称" min-width="120">
          <template #default="{ row }">
            {{ row.buyer?.nickname || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="卖家昵称" min-width="120">
          <template #default="{ row }">
            {{ row.seller?.nickname || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="金额" width="120">
          <template #default="{ row }">
            <span style="color: #f56c6c; font-weight: 600">¥{{ row.pay_amount }}</span>
          </template>
        </el-table-column>
        <el-table-column label="订单状态" width="100">
          <template #default="{ row }">
            <el-tag :type="statusTagType(row.status)" effect="light" size="small">
              {{ statusText(row.status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="创建时间" min-width="170">
          <template #default="{ row }">
            {{ formatTime(row.create_time) }}
          </template>
        </el-table-column>
      </el-table>
      <el-empty v-if="!loading && recentOrders.length === 0" description="暂无订单" />
    </el-card>

    <!-- 快速入口 -->
    <el-card class="section-card" shadow="hover">
      <template #header>
        <span class="section-title">快速入口</span>
      </template>
      <el-row :gutter="20">
        <el-col v-for="action in quickActions" :key="action.key" :xs="12" :sm="6">
          <el-button
            class="quick-btn"
            size="large"
            :color="action.color"
            @click="goTo(action.path)"
          >
            <el-icon :size="20" style="color: #fff">
              <component :is="action.icon" />
            </el-icon>
            <span>{{ action.title }}</span>
          </el-button>
        </el-col>
      </el-row>
    </el-card>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import {
  ShoppingCart,
  Money,
  User,
  Box,
  Document,
  List,
  ChatLineRound,
  Wallet,
  Plus,
  View,
  DataAnalysis,
  Sunny,
  Calendar
} from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'

const router = useRouter()
const authStore = useAuthStore()

const loading = ref(true)
const stats = ref({})

const trend = ref({
  dates: ['07-23', '07-24', '07-25', '07-26', '07-27', '07-28', '07-29'],
  order_counts: [12, 19, 8, 25, 17, 30, 22],
  revenues: [1200, 1900, 800, 2500, 1700, 3000, 2200]
})

const nickname = computed(() => authStore.user?.nickname || '管理员')

const currentDate = computed(() => {
  const d = new Date()
  const weeks = ['星期日', '星期一', '星期二', '星期三', '星期四', '星期五', '星期六']
  return `${d.getFullYear()}年${d.getMonth() + 1}月${d.getDate()}日 ${weeks[d.getDay()]}`
})

const weather = ref('晴 26°C 微风')

const statCards = computed(() => [
  {
    key: 'order',
    title: '总订单数',
    icon: ShoppingCart,
    color: '#409eff',
    total: stats.value.order_stats?.total ?? 0,
    today: stats.value.order_stats?.today ?? 0,
    diff: stats.value.order_stats?.diff ?? 0
  },
  {
    key: 'finance',
    title: '平台收入',
    icon: Money,
    color: '#67c23a',
    total: stats.value.finance_stats?.platform_income ?? 0,
    today: stats.value.finance_stats?.today_income ?? 0,
    diff: stats.value.finance_stats?.diff ?? 0,
    prefix: '¥'
  },
  {
    key: 'user',
    title: '总用户数',
    icon: User,
    color: '#a855f7',
    total: stats.value.user_stats?.total ?? 0,
    today: stats.value.user_stats?.today_new ?? 0,
    diff: stats.value.user_stats?.diff ?? 0
  },
  {
    key: 'account',
    title: '在售账号',
    icon: Box,
    color: '#f97316',
    total: stats.value.account_stats?.on_sale ?? 0,
    today: stats.value.account_stats?.today_new ?? 0,
    diff: stats.value.account_stats?.diff ?? 0
  }
])

const pendingTasks = computed(() => [
  {
    key: 'accounts',
    title: '待审核账号',
    icon: Document,
    count: stats.value.pending_tasks?.audit_accounts ?? 0,
    badgeType: 'warning',
    color: '#e6a23c',
    path: '/admin/accounts'
  },
  {
    key: 'orders',
    title: '待验号订单',
    icon: List,
    count: stats.value.pending_tasks?.inspect_orders ?? 0,
    badgeType: 'primary',
    color: '#409eff',
    path: '/admin/orders'
  },
  {
    key: 'appeals',
    title: '待处理申诉',
    icon: ChatLineRound,
    count: stats.value.pending_tasks?.appeals ?? 0,
    badgeType: 'danger',
    color: '#f56c6c',
    path: '/admin/appeals'
  },
  {
    key: 'withdraws',
    title: '待审核提现',
    icon: Wallet,
    count: stats.value.pending_tasks?.withdraws ?? 0,
    badgeType: 'success',
    color: '#67c23a',
    path: '/admin/finance'
  }
])

const quickActions = [
  {
    key: 'publish',
    title: '发布账号',
    icon: Plus,
    color: '#409eff',
    path: '/publish'
  },
  {
    key: 'pending',
    title: '查看待审',
    icon: View,
    color: '#e6a23c',
    path: '/admin/accounts'
  },
  {
    key: 'appeals',
    title: '处理申诉',
    icon: ChatLineRound,
    color: '#f56c6c',
    path: '/admin/appeals'
  },
  {
    key: 'finance',
    title: '财务报表',
    icon: DataAnalysis,
    color: '#67c23a',
    path: '/admin/finance'
  }
]

const recentOrders = computed(() => stats.value.recent_orders || [])

const CHART_W = 600
const CHART_PAD_X = 30
const CHART_PAD_TOP = 20
const CHART_PAD_BOTTOM = 40
const CHART_PLOT_H = 240 - CHART_PAD_TOP - CHART_PAD_BOTTOM

const xPos = (i) => {
  const n = trend.value.dates.length
  if (n <= 1) return CHART_W / 2
  return CHART_PAD_X + (i * (CHART_W - 2 * CHART_PAD_X)) / (n - 1)
}

const buildPoints = (values) => {
  if (!values || values.length === 0) return []
  const max = Math.max(...values, 1)
  return values.map((v, i) => ({
    x: xPos(i),
    y: CHART_PAD_TOP + (1 - v / max) * CHART_PLOT_H
  }))
}

const orderPoints = computed(() => buildPoints(trend.value.order_counts))
const revenuePoints = computed(() => buildPoints(trend.value.revenues))

const orderLinePoints = computed(() =>
  orderPoints.value.map((p) => `${p.x},${p.y}`).join(' ')
)
const revenueLinePoints = computed(() =>
  revenuePoints.value.map((p) => `${p.x},${p.y}`).join(' ')
)

const statusTagType = (status) => {
  const map = {
    0: 'info',       // 待付款
    10: 'primary',   // 待验号
    15: 'success',   // 验号通过
    16: 'warning',   // 验号不符
    20: 'primary',   // 待换绑
    30: 'warning',   // 待确认收货
    40: 'success',   // 已完成
    50: 'danger',    // 申诉中
    60: 'info',      // 已退款
    70: 'info'       // 已取消
  }
  return map[status] || 'info'
}

const statusText = (status) => {
  const map = {
    0: '待付款',
    10: '待验号',
    15: '验号通过',
    16: '验号不符',
    20: '待换绑',
    30: '待确认收货',
    40: '已完成',
    50: '申诉中',
    60: '已退款',
    70: '已取消'
  }
  return map[status] || '未知'
}

const formatTime = (time) => {
  if (!time) return '-'
  return new Date(time).toLocaleString('zh-CN')
}

const goTo = (path) => {
  router.push(path)
}

const fetchDashboard = async () => {
  loading.value = true
  try {
    const response = await api.get('/admin/dashboard')
    stats.value = response.data?.data || {}
    if (stats.value.trend) {
      trend.value = stats.value.trend
    }
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '获取工作台数据失败')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchDashboard()
})
</script>

<style scoped>
.dashboard {
  display: flex;
  flex-direction: column;
  gap: 20px;
  position: relative;
}

/* 欢迎横幅 */
.welcome-banner {
  background: linear-gradient(135deg, #409eff 0%, #6366f1 100%);
  border: none;
  color: #fff;
}

.welcome-banner :deep(.el-card__body) {
  padding: 24px 28px;
}

.welcome-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.welcome-title {
  font-size: 22px;
  font-weight: 600;
  margin: 0 0 8px;
  color: #fff;
}

.welcome-subtitle {
  display: flex;
  align-items: center;
  font-size: 14px;
  color: rgba(255, 255, 255, 0.9);
  margin: 0;
  gap: 6px;
}

.welcome-subtitle :deep(.el-divider--vertical) {
  border-left-color: rgba(255, 255, 255, 0.4);
  height: 14px;
  margin: 0 4px;
}

.welcome-icon-inline {
  font-size: 14px;
  color: rgba(255, 255, 255, 0.9);
}

.welcome-decor {
  color: rgba(255, 255, 255, 0.85);
}

/* 统计卡片 */
.stat-card :deep(.el-card__body) {
  padding: 20px;
}

.stat-header {
  display: flex;
  align-items: center;
  gap: 16px;
}

.stat-icon {
  width: 48px;
  height: 48px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.stat-label {
  font-size: 13px;
  color: #909399;
  margin-bottom: 4px;
}

.stat-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 16px;
  padding-top: 14px;
  border-top: 1px solid #f0f2f5;
}

.stat-today {
  font-size: 12px;
  color: #909399;
}

/* 通用 section 卡片 */
.section-card :deep(.el-card__header) {
  padding: 16px 20px;
}

.section-title {
  font-size: 15px;
  font-weight: 600;
  color: #303133;
}

/* 待处理任务 */
.task-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 22px 12px;
  border-radius: 8px;
  background: #f8fafc;
  cursor: pointer;
  transition: all 0.2s ease;
  gap: 12px;
}

.task-card:hover {
  background: #eef2ff;
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(64, 158, 255, 0.15);
}

.task-label {
  font-size: 13px;
  color: #303133;
}

/* 数据走势 */
.chart-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.chart-legend {
  display: flex;
  gap: 18px;
  font-size: 13px;
  color: #606266;
}

.legend-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.legend-line {
  width: 18px;
  height: 3px;
  border-radius: 2px;
  display: inline-block;
}

.trend-chart {
  width: 100%;
  height: 240px;
  display: block;
}

/* 快速入口 */
.quick-btn {
  width: 100%;
  height: 64px;
  font-size: 15px;
  font-weight: 500;
  border: none;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.quick-btn:hover {
  opacity: 0.92;
  transform: translateY(-1px);
}
</style>
