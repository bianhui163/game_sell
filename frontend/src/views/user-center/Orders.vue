<template>
  <div class="orders-page">
    <div class="page-header">
      <h2 class="page-title">我的订单</h2>
      <el-radio-group v-model="role" @change="handleRoleChange">
        <el-radio-button value="buyer">我买入的</el-radio-button>
        <el-radio-button value="seller">我卖出的</el-radio-button>
      </el-radio-group>
    </div>

    <el-tabs v-model="currentStatus" @tab-change="handleTabChange" class="status-tabs">
      <el-tab-pane
        v-for="s in statusOptions"
        :key="s.value"
        :label="s.label"
        :name="String(s.value)"
      />
    </el-tabs>

    <div v-loading="loading">
      <el-empty v-if="!loading && orders.length === 0" description="暂无订单" />

      <div v-else class="order-list">
        <el-card v-for="order in orders" :key="order.id" shadow="hover" class="order-card">
          <div class="order-header">
            <div class="order-info">
              <span class="order-no">订单号：{{ order.order_no }}</span>
              <span class="order-time">{{ formatTime(order.create_time) }}</span>
              <span class="order-counterparty">
                {{ role === 'buyer' ? '卖家' : '买家' }}：{{ role === 'buyer' ? (order.seller?.nickname || '-') : (order.buyer?.nickname || '-') }}
              </span>
            </div>
            <el-tag :type="getStatusTagType(order.status)" size="default">
              {{ getStatusText(order.status) }}
            </el-tag>
          </div>

          <div class="order-body">
            <el-image
              :src="getCover(order)"
              :alt="order.account?.game_name"
              class="order-image"
              fit="cover"
            />
            <div class="order-content">
              <h4 class="account-title">
                {{ order.account?.game_name }} - {{ order.account?.role_name || '账号' }}
              </h4>
              <div class="account-meta">
                <span>区服：{{ order.account?.server_name || '-' }}</span>
                <span v-if="order.account?.rank">段位：{{ order.account?.rank }}</span>
                <span v-if="order.account?.level">等级：{{ order.account?.level }}</span>
              </div>
            </div>
            <div class="order-amount">
              <div class="amount">¥{{ order.pay_amount }}</div>
              <div class="amount-label">订单金额</div>
            </div>
          </div>

          <div class="order-footer">
            <!-- 买家操作 -->
            <template v-if="role === 'buyer'">
              <el-button v-if="order.status === 0" type="primary" @click="handlePay(order)">去支付</el-button>
              <el-button v-if="order.status === 0" @click="handleCancel(order)">取消订单</el-button>
              <el-button v-if="order.status === 30" type="success" @click="handleConfirm(order)">确认收货</el-button>
              <el-button v-if="[10, 16, 20].includes(order.status)" type="danger" @click="handleRefund(order)">申请退款</el-button>
              <el-button
                v-if="Number(order.compensate_fee) > 0 && [40, 50].includes(order.status)"
                type="danger"
                @click="handleCompensate(order)"
              >申请包赔</el-button>
              <el-button v-if="[30, 40].includes(order.status)" @click="handleAppeal(order)">申请申诉</el-button>
            </template>

            <!-- 卖家操作 -->
            <template v-if="role === 'seller'">
              <el-button v-if="order.status === 10" type="primary" @click="handleInspect(order)">配合验号</el-button>
              <el-button v-if="order.status === 20" type="warning" @click="handleBindTransfer(order)">配合换绑</el-button>
              <el-tag v-if="order.status === 30" type="success" size="small">等待买家确认收货</el-tag>
              <el-button v-if="[30, 40].includes(order.status)" @click="handleAppeal(order)">申请申诉</el-button>
            </template>

            <el-button type="primary" link @click="viewDetail(order)">查看详情</el-button>
          </div>
        </el-card>
      </div>
    </div>

    <div v-if="pagination.total > 0" class="pagination-wrapper">
      <el-pagination
        v-model:current-page="pagination.current_page"
        v-model:page-size="pagination.page_size"
        :page-sizes="[10, 20, 50]"
        :total="pagination.total"
        layout="total, sizes, prev, pager, next, jumper"
        background
        @size-change="fetchOrders"
        @current-change="fetchOrders"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useRouter } from 'vue-router'
import api from '@/utils/api'

const router = useRouter()
const orders = ref([])
const loading = ref(false)
const currentStatus = ref('all')
const role = ref('buyer')

const buyerStatusOptions = [
  { label: '全部', value: 'all' },
  { label: '待支付', value: 0 },
  { label: '待验号', value: 10 },
  { label: '验号通过', value: 15 },
  { label: '待换绑', value: 20 },
  { label: '待收货', value: 30 },
  { label: '已完成', value: 40 },
  { label: '申诉中', value: 50 },
  { label: '已退款', value: 60 },
  { label: '已取消', value: 70 }
]

const sellerStatusOptions = [
  { label: '全部', value: 'all' },
  { label: '待付款', value: 0 },
  { label: '待验号', value: 10 },
  { label: '验号通过', value: 15 },
  { label: '待换绑', value: 20 },
  { label: '待收款', value: 30 },
  { label: '已完成', value: 40 },
  { label: '申诉中', value: 50 },
  { label: '已退款', value: 60 },
  { label: '已取消', value: 70 }
]

const statusOptions = ref(buyerStatusOptions)

const pagination = reactive({
  current_page: 1,
  page_size: 10,
  total: 0
})

const getStatusText = (s) => ({
  0: '待支付', 10: '待验号', 15: '验号通过', 16: '验号不符',
  20: '待换绑', 30: '待收货', 40: '已完成', 50: '申诉中', 60: '已退款', 70: '已取消'
}[s] || '未知')

const getStatusTagType = (s) => ({
  0: 'warning', 10: 'primary', 15: 'success', 16: 'danger',
  20: 'primary', 30: 'warning', 40: 'success', 50: 'danger', 60: 'info', 70: 'info'
}[s] || 'info')

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const getCover = (order) => {
  if (!order.account) return ''
  return order.account.cover_image || ''
}

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (currentStatus.value !== 'all') {
    params.status = currentStatus.value
  }
  return params
}

const fetchOrders = async () => {
  loading.value = true
  try {
    const url = role.value === 'buyer' ? '/orders/buyer' : '/orders/seller'
    const res = await api.get(url, { params: buildParams() })
    const data = res.data.data || {}
    orders.value = data.list || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch orders error:', e)
    ElMessage.error(e.response?.data?.message || '获取订单失败')
  } finally {
    loading.value = false
  }
}

const handleRoleChange = () => {
  statusOptions.value = role.value === 'buyer' ? buyerStatusOptions : sellerStatusOptions
  currentStatus.value = 'all'
  pagination.current_page = 1
  fetchOrders()
}

const handleTabChange = () => {
  pagination.current_page = 1
  fetchOrders()
}

const handlePay = (order) => {
  router.push(`/orders/${order.id}`)
}

const handleCancel = async (order) => {
  try {
    await ElMessageBox.confirm('确定要取消该订单吗？', '提示', { type: 'warning' })
    await api.post(`/orders/${order.id}/cancel`)
    ElMessage.success('订单已取消')
    fetchOrders()
  } catch (e) {
    if (e !== 'cancel') ElMessage.error(e.response?.data?.message || '取消失败')
  }
}

const handleConfirm = async (order) => {
  try {
    await ElMessageBox.confirm('确认收货后资金将打给卖家，请确保已验证账号无误。', '重要提示', { type: 'warning' })
    await api.post(`/orders/${order.id}/confirm`)
    ElMessage.success('已确认收货')
    fetchOrders()
  } catch (e) {
    if (e !== 'cancel') ElMessage.error(e.response?.data?.message || '确认失败')
  }
}

const handleAppeal = (order) => {
  router.push(`/orders/${order.id}/appeal`)
}

const handleRefund = async (order) => {
  try {
    const { value: reason } = await ElMessageBox.prompt('请输入退款原因', '申请退款', {
      confirmButtonText: '提交',
      cancelButtonText: '取消',
      inputType: 'textarea',
      inputPlaceholder: '请详细描述退款原因（不少于10字）',
      inputValidator: (val) => (val && val.length >= 10) || '退款原因不少于10字'
    })
    await api.post(`/orders/${order.id}/refund-request`, { reason })
    ElMessage.success('退款申请已提交，等待卖家处理')
    fetchOrders()
  } catch (error) {
    if (error !== 'cancel' && error?.toString() !== 'cancel') {
      ElMessage.error(error.response?.data?.message || '提交失败')
    }
  }
}

const handleInspect = (order) => {
  // 验号由平台验号员执行，卖家进入详情查看进度与配合说明
  router.push(`/orders/${order.id}`)
}

const handleBindTransfer = (order) => {
  router.push(`/orders/${order.id}/bind-transfer`)
}

const handleCompensate = (order) => {
  router.push(`/orders/${order.id}/compensate`)
}

const viewDetail = (order) => {
  router.push(`/orders/${order.id}`)
}

onMounted(() => {
  fetchOrders()
})
</script>

<style scoped>
.orders-page { padding: 0; }

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
  flex-wrap: wrap;
  gap: 12px;
}

.page-title {
  font-size: 20px; font-weight: 600; color: #303133; margin: 0;
}

.status-tabs { margin-bottom: 16px; }
.status-tabs :deep(.el-tabs__nav-wrap)::after { background-color: transparent; }

.order-list { display: flex; flex-direction: column; gap: 16px; }

.order-card { transition: transform 0.2s, box-shadow 0.2s; }
.order-card:hover { transform: translateY(-1px); }

.order-header {
  display: flex; justify-content: space-between; align-items: center;
  padding-bottom: 12px; border-bottom: 1px solid #ebeef5; margin-bottom: 12px;
}

.order-info { display: flex; gap: 16px; color: #909399; font-size: 13px; flex-wrap: wrap; }

.order-no { color: #303133; font-weight: 500; }

.order-counterparty { color: #6b7280; }

.order-body { display: flex; gap: 16px; align-items: center; }

.order-image {
  width: 96px; height: 96px; border-radius: 6px;
  flex-shrink: 0; background: #f5f7fa;
}

.order-content { flex: 1; min-width: 0; }

.account-title {
  font-size: 15px; font-weight: 600; color: #303133;
  margin: 0 0 8px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
}

.account-meta {
  display: flex; gap: 16px; color: #606266;
  font-size: 13px; flex-wrap: wrap;
}

.order-amount { text-align: right; flex-shrink: 0; }

.amount { font-size: 20px; font-weight: 700; color: #f56c6c; }
.amount-label { font-size: 12px; color: #909399; margin-top: 4px; }

.order-footer {
  display: flex; justify-content: flex-end; gap: 8px; align-items: center;
  padding-top: 12px; border-top: 1px solid #ebeef5; margin-top: 12px;
}

.pagination-wrapper { display: flex; justify-content: flex-end; margin-top: 20px; }
</style>
