<template>
  <div class="risk-control-page">
    <h2 class="page-title">风控安全中心</h2>

    <el-tabs v-model="activeTab" @tab-change="handleTabChange">
      <!-- Tab 1: 信用分记录 -->
      <el-tab-pane label="信用分记录" name="credit">
        <div class="tab-content">
          <el-card shadow="never">
            <el-table
              v-loading="creditLoading"
              :data="creditLogs"
              stripe
              border
              style="width: 100%"
            >
              <el-table-column prop="id" label="ID" width="80" />
              <el-table-column label="用户" min-width="140" show-overflow-tooltip>
                <template #default="{ row }">
                  {{ row.user?.nickname || row.user?.phone || '-' }}
                </template>
              </el-table-column>
              <el-table-column label="变动值" width="100" align="center">
                <template #default="{ row }">
                  <span :class="['credit-change', row.change_value >= 0 ? 'positive' : 'negative']">
                    {{ row.change_value >= 0 ? '+' : '' }}{{ row.change_value }}
                  </span>
                </template>
              </el-table-column>
              <el-table-column prop="before_score" label="变动前" width="100" align="center" />
              <el-table-column prop="after_score" label="变动后" width="100" align="center" />
              <el-table-column prop="rule_name" label="规则" min-width="140" show-overflow-tooltip />
              <el-table-column prop="operator" label="操作人" width="120" show-overflow-tooltip />
              <el-table-column label="时间" width="180">
                <template #default="{ row }">{{ formatTime(row.create_time) }}</template>
              </el-table-column>
              <template #empty>
                <el-empty description="暂无信用分记录" />
              </template>
            </el-table>

            <div class="pagination-wrapper">
              <el-pagination
                v-model:current-page="creditPagination.page"
                v-model:page-size="creditPagination.page_size"
                :page-sizes="[20, 50, 100]"
                :total="creditPagination.total"
                background
                layout="total, sizes, prev, pager, next, jumper"
                @size-change="fetchCreditLogs"
                @current-change="fetchCreditLogs"
              />
            </div>
          </el-card>
        </div>
      </el-tab-pane>

      <!-- Tab 2: 风险预警 -->
      <el-tab-pane label="风险预警" name="risk">
        <div class="tab-content">
          <el-card class="filter-card" shadow="never">
            <el-form :inline="true" :model="riskFilters" @submit.prevent="handleRiskSearch">
              <el-form-item label="风险类型">
                <el-select
                  v-model="riskFilters.risk_type"
                  placeholder="全部"
                  clearable
                  style="width: 160px"
                >
                  <el-option label="全部" value="" />
                  <el-option label="大额交易" value="large_amount" />
                  <el-option label="新用户大额" value="new_user" />
                  <el-option label="高频交易" value="high_freq" />
                  <el-option label="异常退款" value="high_refund" />
                </el-select>
              </el-form-item>
              <el-form-item>
                <el-button type="primary" :icon="Search" @click="handleRiskSearch">查询</el-button>
                <el-button :icon="Refresh" @click="handleRiskReset">重置</el-button>
              </el-form-item>
            </el-form>
          </el-card>

          <el-card shadow="never">
            <el-table
              v-loading="riskLoading"
              :data="riskOrders"
              stripe
              border
              style="width: 100%"
            >
              <el-table-column prop="order_no" label="订单号" width="200" show-overflow-tooltip />
              <el-table-column label="买家" min-width="120" show-overflow-tooltip>
                <template #default="{ row }">{{ row.buyer?.nickname || '-' }}</template>
              </el-table-column>
              <el-table-column label="卖家" min-width="120" show-overflow-tooltip>
                <template #default="{ row }">{{ row.seller?.nickname || '-' }}</template>
              </el-table-column>
              <el-table-column label="金额" width="120" align="right">
                <template #default="{ row }">
                  <span class="amount">¥{{ row.pay_amount ?? row.amount ?? 0 }}</span>
                </template>
              </el-table-column>
              <el-table-column label="订单状态" width="120" align="center">
                <template #default="{ row }">
                  <el-tag :type="getOrderStatusType(row.status)" size="small">
                    {{ getOrderStatusText(row.status) }}
                  </el-tag>
                </template>
              </el-table-column>
              <el-table-column label="创建时间" width="180">
                <template #default="{ row }">{{ formatTime(row.create_time) }}</template>
              </el-table-column>
              <el-table-column label="处置" width="260" fixed="right" align="center">
                <template #default="{ row }">
                  <el-button
                    type="danger"
                    link
                    size="small"
                    :disabled="isTerminalOrder(row.status)"
                    @click="handleForceCancel(row)"
                  >强制取消</el-button>
                  <el-button
                    type="warning"
                    link
                    size="small"
                    :disabled="!row.buyer_id"
                    @click="handleFreezeBuyer(row)"
                  >冻结买家</el-button>
                  <el-button
                    type="danger"
                    link
                    size="small"
                    :disabled="!row.buyer_id"
                    @click="handleBlacklistBuyer(row)"
                  >拉黑买家</el-button>
                </template>
              </el-table-column>
              <template #empty>
                <el-empty description="暂无风险订单" />
              </template>
            </el-table>

            <div class="pagination-wrapper">
              <el-pagination
                v-model:current-page="riskPagination.page"
                v-model:page-size="riskPagination.page_size"
                :page-sizes="[20, 50, 100]"
                :total="riskPagination.total"
                background
                layout="total, sizes, prev, pager, next, jumper"
                @size-change="fetchRiskOrders"
                @current-change="fetchRiskOrders"
              />
            </div>
          </el-card>
        </div>
      </el-tab-pane>

      <!-- Tab 3: 黑名单管理 -->
      <el-tab-pane label="黑名单管理" name="blacklist">
        <div class="tab-content">
          <el-card class="filter-card" shadow="never">
            <el-form :inline="true" :model="blacklistFilters" @submit.prevent="handleBlacklistSearch">
              <el-form-item label="类型">
                <el-select
                  v-model="blacklistFilters.type"
                  placeholder="全部"
                  clearable
                  style="width: 140px"
                >
                  <el-option label="全部" value="" />
                  <el-option label="用户" :value="1" />
                  <el-option label="IP" :value="2" />
                  <el-option label="设备" :value="3" />
                  <el-option label="账号" :value="4" />
                </el-select>
              </el-form-item>
              <el-form-item label="状态">
                <el-select
                  v-model="blacklistFilters.status"
                  placeholder="全部"
                  clearable
                  style="width: 140px"
                >
                  <el-option label="全部" value="" />
                  <el-option label="生效" :value="1" />
                  <el-option label="已解除" :value="0" />
                </el-select>
              </el-form-item>
              <el-form-item label="关键词">
                <el-input
                  v-model="blacklistFilters.keyword"
                  placeholder="值"
                  clearable
                  style="width: 200px"
                  @keyup.enter="handleBlacklistSearch"
                />
              </el-form-item>
              <el-form-item>
                <el-button type="primary" :icon="Search" @click="handleBlacklistSearch">查询</el-button>
                <el-button :icon="Refresh" @click="handleBlacklistReset">重置</el-button>
                <el-button type="success" :icon="Plus" @click="openBlacklistDialog">添加黑名单</el-button>
              </el-form-item>
            </el-form>
          </el-card>

          <el-card shadow="never">
            <el-table
              v-loading="blacklistLoading"
              :data="blacklist"
              stripe
              border
              style="width: 100%"
            >
              <el-table-column prop="id" label="ID" width="80" />
              <el-table-column label="类型" width="100" align="center">
                <template #default="{ row }">
                  <el-tag :type="getBlacklistTypeTag(row.type)">{{ getBlacklistTypeText(row.type) }}</el-tag>
                </template>
              </el-table-column>
              <el-table-column prop="value" label="值" min-width="160" show-overflow-tooltip />
              <el-table-column prop="reason" label="原因" min-width="180" show-overflow-tooltip />
              <el-table-column label="状态" width="100" align="center">
                <template #default="{ row }">
                  <el-tag :type="row.status === 1 ? 'danger' : 'success'">
                    {{ row.status === 1 ? '生效' : '已解除' }}
                  </el-tag>
                </template>
              </el-table-column>
              <el-table-column label="过期时间" width="180">
                <template #default="{ row }">{{ formatExpireTime(row.expire_time) }}</template>
              </el-table-column>
              <el-table-column label="创建时间" width="180">
                <template #default="{ row }">{{ formatTime(row.create_time) }}</template>
              </el-table-column>
              <el-table-column label="操作" width="100" fixed="right" align="center">
                <template #default="{ row }">
                  <el-popconfirm
                    v-if="row.status === 1"
                    title="确定解除该黑名单吗?"
                    confirm-button-text="确定"
                    cancel-button-text="取消"
                    @confirm="handleRemoveBlacklist(row)"
                  >
                    <template #reference>
                      <el-button type="danger" link size="small" :icon="Delete">解除</el-button>
                    </template>
                  </el-popconfirm>
                  <span v-else>-</span>
                </template>
              </el-table-column>
              <template #empty>
                <el-empty description="暂无黑名单记录" />
              </template>
            </el-table>

            <div class="pagination-wrapper">
              <el-pagination
                v-model:current-page="blacklistPagination.page"
                v-model:page-size="blacklistPagination.page_size"
                :page-sizes="[20, 50, 100]"
                :total="blacklistPagination.total"
                background
                layout="total, sizes, prev, pager, next, jumper"
                @size-change="fetchBlacklist"
                @current-change="fetchBlacklist"
              />
            </div>
          </el-card>
        </div>
      </el-tab-pane>
    </el-tabs>

    <!-- 添加黑名单 -->
    <el-dialog v-model="blacklistDialogVisible" title="添加黑名单" width="500px" destroy-on-close>
      <el-form :model="blacklistForm" label-width="100px">
        <el-form-item label="类型" required>
          <el-select v-model="blacklistForm.type" placeholder="请选择类型" style="width: 200px">
            <el-option label="用户" :value="1" />
            <el-option label="IP" :value="2" />
            <el-option label="设备" :value="3" />
            <el-option label="账号" :value="4" />
          </el-select>
        </el-form-item>
        <el-form-item label="值" required>
          <el-input v-model="blacklistForm.value" placeholder="请输入值" />
        </el-form-item>
        <el-form-item label="原因" required>
          <el-input
            v-model="blacklistForm.reason"
            type="textarea"
            :rows="3"
            placeholder="请输入原因"
            maxlength="200"
            show-word-limit
          />
        </el-form-item>
        <el-form-item label="过期时间">
          <el-date-picker
            v-model="blacklistForm.expire_time"
            type="datetime"
            placeholder="留空表示永久"
            value-format="YYYY-MM-DD HH:mm:ss"
            style="width: 100%"
          />
          <span class="form-tip">留空表示永久</span>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="blacklistDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="blacklistSubmitting" @click="submitBlacklist">提交</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh, Plus, Delete } from '@element-plus/icons-vue'
import api from '@/utils/api'

const activeTab = ref('credit')

// ===== Tab 1: 信用分记录 =====
const creditLoading = ref(false)
const creditLogs = ref([])
const creditPagination = reactive({ page: 1, page_size: 20, total: 0 })

const fetchCreditLogs = async () => {
  creditLoading.value = true
  try {
    const params = {
      page: creditPagination.page,
      page_size: creditPagination.page_size
    }
    const response = await api.get('/admin/credit-logs', { params })
    creditLogs.value = response.data.data?.list || []
    creditPagination.total = response.data.data?.total || 0
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '获取信用分记录失败')
  } finally {
    creditLoading.value = false
  }
}

// ===== Tab 2: 风险预警 =====
const riskLoading = ref(false)
const riskOrders = ref([])
const riskFilters = reactive({ risk_type: '' })
const riskPagination = reactive({ page: 1, page_size: 20, total: 0 })

const fetchRiskOrders = async () => {
  riskLoading.value = true
  try {
    const params = {
      risk_type: riskFilters.risk_type || undefined,
      page: riskPagination.page,
      page_size: riskPagination.page_size
    }
    const response = await api.get('/admin/risk-orders', { params })
    riskOrders.value = response.data.data?.list || []
    riskPagination.total = response.data.data?.total || 0
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '获取风险订单失败')
  } finally {
    riskLoading.value = false
  }
}

const handleRiskSearch = () => {
  riskPagination.page = 1
  fetchRiskOrders()
}

const handleRiskReset = () => {
  riskFilters.risk_type = ''
  riskPagination.page = 1
  fetchRiskOrders()
}

const ORDER_STATUS_TEXT = {
  0: '待支付', 10: '待验号', 15: '验号通过', 16: '验号不符',
  20: '待换绑', 30: '待确认收货', 40: '已完成', 50: '申诉中',
  60: '已退款', 70: '已取消'
}
const ORDER_STATUS_TYPE = {
  0: 'info', 10: 'warning', 15: 'success', 16: 'danger',
  20: 'warning', 30: 'warning', 40: 'success', 50: 'danger',
  60: 'info', 70: 'info'
}
const getOrderStatusText = (status) => ORDER_STATUS_TEXT[status] || String(status ?? '-')
const getOrderStatusType = (status) => ORDER_STATUS_TYPE[status] || 'info'
const isTerminalOrder = (status) => [40, 60, 70].includes(Number(status))

const handleForceCancel = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定强制取消订单 ${row.order_no}？已支付将自动退款。`,
      '强制取消',
      { type: 'warning', confirmButtonText: '确定取消', cancelButtonText: '返回' }
    )
    await api.post(`/admin/orders/${row.id}/force-cancel`)
    ElMessage.success('已强制取消')
    fetchRiskOrders()
  } catch (e) {
    if (e !== 'cancel') {
      ElMessage.error(e.response?.data?.message || e.message || '操作失败')
    }
  }
}

const handleFreezeBuyer = async (row) => {
  const buyerId = row.buyer_id || row.buyer?.id
  if (!buyerId) return
  const name = row.buyer?.nickname || row.buyer?.phone || buyerId
  try {
    await ElMessageBox.confirm(`确定冻结买家「${name}」？冻结后无法下单/登录受限。`, '冻结买家', {
      type: 'warning'
    })
    await api.post(`/admin/users/${buyerId}/status`, { status: 2 })
    ElMessage.success('买家已冻结')
  } catch (e) {
    if (e !== 'cancel') {
      ElMessage.error(e.response?.data?.message || e.message || '操作失败')
    }
  }
}

const handleBlacklistBuyer = async (row) => {
  const buyerId = row.buyer_id || row.buyer?.id
  if (!buyerId) return
  const name = row.buyer?.nickname || row.buyer?.phone || buyerId
  try {
    await ElMessageBox.confirm(
      `确定将买家「${name}」(ID:${buyerId}) 加入黑名单？`,
      '拉黑买家',
      { type: 'warning' }
    )
    await api.post('/admin/blacklist', {
      type: 1,
      value: String(buyerId),
      reason: `风险订单处置：${row.order_no}`
    })
    ElMessage.success('已加入黑名单')
    if (activeTab.value === 'blacklist') fetchBlacklist()
  } catch (e) {
    if (e !== 'cancel') {
      ElMessage.error(e.response?.data?.message || e.message || '操作失败')
    }
  }
}

// ===== Tab 3: 黑名单管理 =====
const blacklistLoading = ref(false)
const blacklist = ref([])
const blacklistFilters = reactive({ type: '', status: '', keyword: '' })
const blacklistPagination = reactive({ page: 1, page_size: 20, total: 0 })

const fetchBlacklist = async () => {
  blacklistLoading.value = true
  try {
    const params = {
      type: blacklistFilters.type || undefined,
      status: blacklistFilters.status === '' ? undefined : blacklistFilters.status,
      keyword: blacklistFilters.keyword || undefined,
      page: blacklistPagination.page,
      page_size: blacklistPagination.page_size
    }
    const response = await api.get('/admin/blacklist', { params })
    blacklist.value = response.data.data?.list || []
    blacklistPagination.total = response.data.data?.total || 0
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '获取黑名单失败')
  } finally {
    blacklistLoading.value = false
  }
}

const handleBlacklistSearch = () => {
  blacklistPagination.page = 1
  fetchBlacklist()
}

const handleBlacklistReset = () => {
  blacklistFilters.type = ''
  blacklistFilters.status = ''
  blacklistFilters.keyword = ''
  blacklistPagination.page = 1
  fetchBlacklist()
}

const getBlacklistTypeText = (type) => {
  const map = { 1: '用户', 2: 'IP', 3: '设备', 4: '账号' }
  return map[type] || '未知'
}

const getBlacklistTypeTag = (type) => {
  const map = { 1: 'info', 2: 'warning', 3: '', 4: 'danger' }
  return map[type] || 'info'
}

const handleRemoveBlacklist = async (row) => {
  try {
    await api.delete(`/admin/blacklist/${row.id}`)
    ElMessage.success('解除成功')
    fetchBlacklist()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '解除失败')
  }
}

const blacklistDialogVisible = ref(false)
const blacklistSubmitting = ref(false)
const blacklistForm = reactive({ type: 1, value: '', reason: '', expire_time: null })

const openBlacklistDialog = () => {
  blacklistForm.type = 1
  blacklistForm.value = ''
  blacklistForm.reason = ''
  blacklistForm.expire_time = null
  blacklistDialogVisible.value = true
}

const submitBlacklist = async () => {
  if (!blacklistForm.value.trim()) {
    ElMessage.warning('请输入值')
    return
  }
  if (!blacklistForm.reason.trim()) {
    ElMessage.warning('请输入原因')
    return
  }
  blacklistSubmitting.value = true
  try {
    await api.post('/admin/blacklist', {
      type: blacklistForm.type,
      value: blacklistForm.value,
      reason: blacklistForm.reason,
      expire_time: blacklistForm.expire_time || null
    })
    ElMessage.success('添加成功')
    blacklistDialogVisible.value = false
    fetchBlacklist()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '添加失败')
  } finally {
    blacklistSubmitting.value = false
  }
}

// ===== 公共方法 =====
const formatTime = (time) => {
  if (!time) return '-'
  return new Date(time).toLocaleString('zh-CN')
}

const formatExpireTime = (time) => {
  if (!time) return '永久'
  return new Date(time).toLocaleString('zh-CN')
}

const handleTabChange = (name) => {
  if (name === 'credit') fetchCreditLogs()
  else if (name === 'risk') fetchRiskOrders()
  else if (name === 'blacklist') fetchBlacklist()
}

onMounted(() => {
  fetchCreditLogs()
})
</script>

<style scoped>
.risk-control-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.page-title {
  margin: 0;
  font-size: 20px;
  font-weight: 600;
  color: #1e293b;
}
.tab-content {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.filter-card :deep(.el-form-item) {
  margin-bottom: 0;
}
.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}
.form-tip {
  margin-left: 12px;
  color: #94a3b8;
  font-size: 12px;
}
.credit-change.positive {
  color: #16a34a;
  font-weight: 600;
}
.credit-change.negative {
  color: #dc2626;
  font-weight: 600;
}
.amount {
  color: #f56c6c;
  font-weight: 600;
}
</style>
