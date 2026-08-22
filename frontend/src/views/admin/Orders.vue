<template>
  <div class="space-y-6">
    <div class="flex justify-between items-center">
      <h2 class="text-xl font-bold text-gray-900">订单管理</h2>
    </div>

    <div class="card">
      <!-- 筛选区 -->
      <el-form :inline="true" :model="filters" class="mb-4">
        <el-form-item label="订单状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 140px" @change="handleSearch">
            <el-option label="全部" value="" />
            <el-option label="待支付" :value="0" />
            <el-option label="待验号" :value="10" />
            <el-option label="验号不符" :value="16" />
            <el-option label="待换绑" :value="20" />
            <el-option label="待确认收货" :value="30" />
            <el-option label="已完成" :value="40" />
            <el-option label="申诉中" :value="50" />
            <el-option label="已退款" :value="60" />
            <el-option label="已取消" :value="70" />
          </el-select>
        </el-form-item>

        <el-form-item label="支付状态">
          <el-select v-model="filters.pay_status" placeholder="全部" clearable style="width: 140px" @change="handleSearch">
            <el-option label="全部" value="" />
            <el-option label="未支付" :value="0" />
            <el-option label="已支付" :value="1" />
            <el-option label="已退款" :value="2" />
          </el-select>
        </el-form-item>

        <el-form-item label="时间范围">
          <el-date-picker
            v-model="filters.dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="YYYY-MM-DD"
            style="width: 260px"
          />
        </el-form-item>

        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="订单号/买家/卖家"
            clearable
            style="width: 220px"
            @keyup.enter="handleSearch"
          />
        </el-form-item>

        <el-form-item>
          <el-button type="primary" @click="handleSearch">搜索</el-button>
          <el-button @click="handleReset">重置</el-button>
          <el-button type="success" :icon="Download" @click="handleExport">导出CSV</el-button>
        </el-form-item>
      </el-form>

      <!-- 订单表格 -->
      <el-table
        v-loading="loading"
        :data="orders"
        border
        stripe
        style="width: 100%"
      >
        <el-table-column prop="order_no" label="订单号" min-width="200" show-overflow-tooltip />

        <el-table-column label="买家" min-width="140">
          <template #default="{ row }">
            <span>{{ row.buyer?.nickname || row.buyer?.phone || '-' }}</span>
          </template>
        </el-table-column>

        <el-table-column label="卖家" min-width="140">
          <template #default="{ row }">
            <span>{{ row.seller?.nickname || row.seller?.phone || '-' }}</span>
          </template>
        </el-table-column>

        <el-table-column label="金额" min-width="120" align="right">
          <template #default="{ row }">
            <span class="font-bold text-gray-900">¥{{ row.pay_amount || row.total_amount || row.order_amount || '0.00' }}</span>
          </template>
        </el-table-column>

        <el-table-column label="订单状态" width="110">
          <template #default="{ row }">
            <el-tag :type="getStatusType(row.status)" effect="light">
              {{ getStatusText(row.status) }}
            </el-tag>
          </template>
        </el-table-column>

        <el-table-column label="支付渠道" width="110">
          <template #default="{ row }">
            <el-tag v-if="row.pay_channel" effect="plain" size="small">
              {{ getPayChannelText(row.pay_channel) }}
            </el-tag>
            <span v-else class="text-gray-400">-</span>
          </template>
        </el-table-column>

        <el-table-column label="支付状态" width="110">
          <template #default="{ row }">
            <el-tag :type="getPayStatusType(row.pay_status)" size="small" effect="plain">
              {{ getPayStatusText(row.pay_status) }}
            </el-tag>
          </template>
        </el-table-column>

        <el-table-column prop="create_time" label="创建时间" min-width="170">
          <template #default="{ row }">
            <span class="text-gray-600">{{ formatTime(row.create_time) }}</span>
          </template>
        </el-table-column>

        <el-table-column label="验号状态" width="110">
          <template #default="{ row }">
            <el-tag v-if="row.inspect_status !== null && row.inspect_status !== undefined" :type="getInspectStatusType(row.inspect_status)" size="small">
              {{ getInspectStatusText(row.inspect_status) }}
            </el-tag>
            <span v-else class="text-gray-400">-</span>
          </template>
        </el-table-column>

        <el-table-column label="操作" width="120" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="openDetail(row)">详情</el-button>
          </template>
        </el-table-column>

        <template #empty>
          <div class="py-8 text-center text-gray-500">暂无订单数据</div>
        </template>
      </el-table>

      <!-- 分页 -->
      <div class="flex justify-end mt-4">
        <el-pagination
          v-model:current-page="pagination.current_page"
          v-model:page-size="pagination.page_size"
          :page-sizes="[10, 20, 50, 100]"
          :total="pagination.total"
          layout="total, sizes, prev, pager, next, jumper"
          background
          @size-change="handleSizeChange"
          @current-change="handlePageChange"
        />
      </div>
    </div>

    <!-- 订单详情抽屉 -->
    <el-drawer
      v-model="detailVisible"
      title="订单详情"
      size="600px"
      direction="rtl"
      :destroy-on-close="true"
    >
      <div v-loading="detailLoading" class="pr-2">
        <template v-if="orderDetail">
          <!-- 基本信息 -->
          <div class="mb-6">
            <div class="flex items-center justify-between mb-3">
              <h3 class="text-base font-semibold text-gray-900">订单基本信息</h3>
              <el-tag :type="getStatusType(orderDetail.status)" effect="dark">
                {{ getStatusText(orderDetail.status) }}
              </el-tag>
            </div>
            <el-descriptions :column="2" border size="small">
              <el-descriptions-item label="订单号">{{ orderDetail.order_no }}</el-descriptions-item>
              <el-descriptions-item label="金额">
                <span class="font-bold">¥{{ orderDetail.pay_amount || orderDetail.total_amount || '0.00' }}</span>
              </el-descriptions-item>
              <el-descriptions-item label="买家">
                {{ orderDetail.buyer?.nickname || orderDetail.buyer?.phone || '-' }}
              </el-descriptions-item>
              <el-descriptions-item label="卖家">
                {{ orderDetail.seller?.nickname || orderDetail.seller?.phone || '-' }}
              </el-descriptions-item>
              <el-descriptions-item label="支付渠道">
                {{ orderDetail.pay_channel ? getPayChannelText(orderDetail.pay_channel) : '-' }}
              </el-descriptions-item>
              <el-descriptions-item label="支付状态">
                <el-tag :type="getPayStatusType(orderDetail.pay_status)" size="small" effect="plain">
                  {{ getPayStatusText(orderDetail.pay_status) }}
                </el-tag>
              </el-descriptions-item>
              <el-descriptions-item label="创建时间">{{ formatTime(orderDetail.create_time) }}</el-descriptions-item>
              <el-descriptions-item label="支付时间">{{ orderDetail.pay_time ? formatTime(orderDetail.pay_time) : '-' }}</el-descriptions-item>
              <el-descriptions-item label="完成时间" :span="2">{{ orderDetail.complete_time ? formatTime(orderDetail.complete_time) : '-' }}</el-descriptions-item>
            </el-descriptions>
          </div>

          <!-- 账号快照 -->
          <div class="mb-6">
            <h3 class="text-base font-semibold text-gray-900 mb-3">账号快照</h3>
            <div v-if="parsedSnapshot" class="bg-gray-50 rounded p-3">
              <el-descriptions :column="1" border size="small">
                <el-descriptions-item v-for="(value, key) in parsedSnapshot" :key="key" :label="String(key)">
                  {{ value }}
                </el-descriptions-item>
              </el-descriptions>
            </div>
            <div v-else class="text-gray-400 text-sm">暂无快照信息</div>
          </div>

          <!-- 验号信息 -->
          <div class="mb-6">
            <h3 class="text-base font-semibold text-gray-900 mb-3">验号信息</h3>
            <el-descriptions :column="2" border size="small">
              <el-descriptions-item label="验号状态">
                <el-tag v-if="orderDetail.inspect_status !== null && orderDetail.inspect_status !== undefined"
                  :type="getInspectStatusType(orderDetail.inspect_status)" size="small">
                  {{ getInspectStatusText(orderDetail.inspect_status) }}
                </el-tag>
                <span v-else>-</span>
              </el-descriptions-item>
              <el-descriptions-item label="验号员">
                {{ orderDetail.inspector?.nickname || orderDetail.inspector?.phone || '-' }}
              </el-descriptions-item>
              <el-descriptions-item label="验号时间" :span="2">
                {{ orderDetail.inspect_time ? formatTime(orderDetail.inspect_time) : '-' }}
              </el-descriptions-item>
            </el-descriptions>
          </div>

          <!-- 操作历史 -->
          <div class="mb-6">
            <h3 class="text-base font-semibold text-gray-900 mb-3">操作历史</h3>
            <div v-if="operationHistory.length > 0">
              <el-timeline>
                <el-timeline-item
                  v-for="(item, index) in operationHistory"
                  :key="index"
                  :timestamp="formatTime(item.time)"
                  :type="item.type || 'primary'"
                >
                  <div class="font-medium text-gray-900">{{ item.title }}</div>
                  <div v-if="item.desc" class="text-sm text-gray-500 mt-1">{{ item.desc }}</div>
                  <div v-if="item.operator" class="text-xs text-gray-400 mt-1">操作人：{{ item.operator }}</div>
                </el-timeline-item>
              </el-timeline>
            </div>
            <div v-else class="text-gray-400 text-sm">暂无操作记录</div>
          </div>

          <!-- 管理操作 -->
          <div class="border-t pt-4">
            <h3 class="text-base font-semibold text-gray-900 mb-3">管理操作</h3>
            <div class="flex flex-wrap gap-2">
              <el-button type="primary" @click="handleForceInspect">强制验号</el-button>
              <el-button type="success" @click="handleForceFinish">强制完成</el-button>
              <el-button type="danger" @click="handleForceCancel">强制取消</el-button>
            </div>
            <p class="text-xs text-gray-400 mt-2">管理员操作将直接影响订单状态，请谨慎操作。</p>
          </div>
        </template>
      </div>
    </el-drawer>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Download } from '@element-plus/icons-vue'
import api from '@/utils/api'

const orders = ref([])
const loading = ref(false)

const filters = reactive({
  status: '',
  pay_status: '',
  dateRange: [],
  keyword: ''
})

const pagination = reactive({
  current_page: 1,
  page_size: 20,
  total: 0
})

const detailVisible = ref(false)
const detailLoading = ref(false)
const orderDetail = ref(null)

const parsedSnapshot = computed(() => {
  if (!orderDetail.value?.account_snapshot) return null
  try {
    const raw = typeof orderDetail.value.account_snapshot === 'string'
      ? JSON.parse(orderDetail.value.account_snapshot)
      : orderDetail.value.account_snapshot
    return raw && typeof raw === 'object' ? raw : null
  } catch (e) {
    return null
  }
})

const operationHistory = computed(() => {
  if (!orderDetail.value) return []
  const list = []
  const o = orderDetail.value
  if (o.create_time) {
    list.push({ time: o.create_time, title: '订单创建', desc: '买家下单', type: 'primary' })
  }
  if (o.pay_time) {
    list.push({ time: o.pay_time, title: '支付完成', desc: `支付渠道：${o.pay_channel ? getPayChannelText(o.pay_channel) : '-'}`, type: 'success' })
  }
  if (o.inspect_time) {
    list.push({
      time: o.inspect_time,
      title: '完成验号',
      desc: `验号结果：${getInspectStatusText(o.inspect_status)}`,
      operator: o.inspector?.nickname,
      type: o.inspect_status === 1 ? 'success' : 'danger'
    })
  }
  if (o.bind_time) {
    list.push({ time: o.bind_time, title: '完成换绑', type: 'warning' })
  }
  if (o.complete_time) {
    list.push({ time: o.complete_time, title: '订单完成', type: 'success' })
  }
  if (o.cancel_time) {
    list.push({ time: o.cancel_time, title: '订单取消', type: 'info' })
  }
  if (Array.isArray(o.logs)) {
    o.logs.forEach(log => {
      list.push({
        time: log.create_time || log.time,
        title: log.action || log.title || '操作',
        desc: log.remark || log.desc || '',
        operator: log.operator?.nickname || log.operator_name,
        type: log.type || 'primary'
      })
    })
  }
  return list
})

// 订单状态映射（值与后端 Order 模型常量一致）
const getStatusType = (status) => {
  const map = {
    0: 'warning',
    10: 'primary',
    15: 'success',
    16: 'danger',
    20: 'primary',
    30: 'warning',
    40: 'success',
    50: 'danger',
    60: 'info',
    70: 'info'
  }
  return map[status] || 'info'
}

const getStatusText = (status) => {
  const map = {
    0: '待支付',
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

// 支付状态
const getPayStatusType = (status) => {
  if (status === 1) return 'success'
  if (status === 2) return 'warning'
  return 'info'
}

const getPayStatusText = (status) => {
  if (status === 1) return '已支付'
  if (status === 2) return '已退款'
  return '未支付'
}

// 支付渠道
const getPayChannelText = (channel) => {
  const map = { 1: '微信', 2: '支付宝', 3: '余额', 4: '银行卡' }
  return map[channel] || `渠道${channel}`
}

// 验号状态
const getInspectStatusType = (status) => {
  if (status === 1) return 'success'
  if (status === 2) return 'danger'
  return 'info'
}

const getInspectStatusText = (status) => {
  if (status === 1) return '验号通过'
  if (status === 2) return '验号不符'
  return '待验号'
}

const formatTime = (time) => {
  if (!time) return '-'
  return new Date(time).toLocaleString('zh-CN')
}

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (filters.status !== '' && filters.status !== null) params.status = filters.status
  if (filters.pay_status !== '' && filters.pay_status !== null) params.pay_status = filters.pay_status
  if (filters.keyword) params.keyword = filters.keyword
  if (filters.dateRange && filters.dateRange.length === 2) {
    params.start_date = filters.dateRange[0]
    params.end_date = filters.dateRange[1]
  }
  return params
}

const fetchOrders = async () => {
  loading.value = true
  try {
    const response = await api.get('/admin/orders', { params: buildParams() })
    const data = response.data?.data || {}
    orders.value = data.list || []
    pagination.total = data.total || 0
    if (data.page) pagination.current_page = data.page
    if (data.page_size) pagination.page_size = data.page_size
  } catch (error) {
    console.error('Fetch orders error:', error)
    ElMessage.error(error.response?.data?.message || '获取订单列表失败')
    orders.value = []
    pagination.total = 0
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.current_page = 1
  fetchOrders()
}

const handleReset = () => {
  filters.status = ''
  filters.pay_status = ''
  filters.dateRange = []
  filters.keyword = ''
  pagination.current_page = 1
  fetchOrders()
}

const handleExport = () => {
  const params = new URLSearchParams()
  if (filters.status) params.append('status', filters.status)
  if (filters.keyword) params.append('keyword', filters.keyword)
  const token = localStorage.getItem('token')
  const url = `/api/v1/admin/orders/export?${params.toString()}`
  // Use fetch with auth header
  fetch(url, {
    headers: { 'Authorization': `Bearer ${token}` }
  }).then(res => res.blob()).then(blob => {
    const link = document.createElement('a')
    link.href = URL.createObjectURL(blob)
    link.download = `orders_${new Date().getTime()}.csv`
    link.click()
    URL.revokeObjectURL(link.href)
  }).catch(() => {
    ElMessage.error('导出失败')
  })
}

const handlePageChange = (page) => {
  pagination.current_page = page
  fetchOrders()
}

const handleSizeChange = (size) => {
  pagination.page_size = size
  pagination.current_page = 1
  fetchOrders()
}

const openDetail = async (row) => {
  detailVisible.value = true
  detailLoading.value = true
  orderDetail.value = null
  try {
    // 管理员通过列表数据展示详情，避免调用用户端接口被404
    orderDetail.value = row
  } catch (error) {
    console.error('Fetch order detail error:', error)
    ElMessage.error(error.response?.data?.message || '获取订单详情失败')
    orderDetail.value = row
  } finally {
    detailLoading.value = false
  }
}

const handleForceInspect = () => {
  if (!orderDetail.value) return
  ElMessageBox.confirm('确定要对该订单执行强制验号吗？', '强制验号', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消'
  }).then(async () => {
    try {
      await api.post(`/admin/orders/${orderDetail.value.id}/force-inspect`)
      ElMessage.success('已强制进入验号')
      fetchOrders()
      openDetail({ id: orderDetail.value.id })
    } catch (e) {
      ElMessage.error(e.response?.data?.message || '操作失败')
    }
  }).catch(() => {})
}

const handleForceFinish = () => {
  if (!orderDetail.value) return
  ElMessageBox.confirm('确定要强制完成该订单吗？此操作不可撤销。', '强制完成', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消'
  }).then(async () => {
    try {
      await api.post(`/admin/orders/${orderDetail.value.id}/force-finish`)
      ElMessage.success('已强制完成订单')
      fetchOrders()
      openDetail({ id: orderDetail.value.id })
    } catch (e) {
      ElMessage.error(e.response?.data?.message || '操作失败')
    }
  }).catch(() => {})
}

const handleForceCancel = () => {
  if (!orderDetail.value) return
  const paid = Number(orderDetail.value.pay_status) === 1
  const tip = paid
    ? '该订单已支付，强制取消将发起原路退款并解锁账号。请在下方输入 CONFIRM_CANCEL 确认。'
    : '确定强制取消该订单？请在下方输入 CONFIRM_CANCEL 确认。'
  ElMessageBox.prompt(tip, '强制取消（二次确认）', {
    type: 'warning',
    confirmButtonText: '确认取消并退款',
    cancelButtonText: '返回',
    inputPattern: /^CONFIRM_CANCEL$/,
    inputErrorMessage: '请输入 CONFIRM_CANCEL',
    inputPlaceholder: 'CONFIRM_CANCEL'
  }).then(async ({ value }) => {
    try {
      await api.post(`/admin/orders/${orderDetail.value.id}/force-cancel`, {
        confirm_text: value
      })
      ElMessage.success(paid ? '已取消订单并处理退款' : '已强制取消订单')
      fetchOrders()
      openDetail({ id: orderDetail.value.id })
    } catch (e) {
      ElMessage.error(e.response?.data?.message || '操作失败')
    }
  }).catch(() => {})
}

onMounted(() => {
  fetchOrders()
})
</script>
