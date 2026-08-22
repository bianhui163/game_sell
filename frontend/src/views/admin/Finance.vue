<template>
  <div class="finance-page">
    <!-- 统计卡片 -->
    <el-row :gutter="20" class="stats-row">
      <el-col :xs="24" :sm="12" :md="6">
        <el-card shadow="hover" class="stat-card stat-card--green">
          <div class="stat-card__inner">
            <div class="stat-card__info">
              <div class="stat-card__label">平台总收入</div>
              <el-statistic
                :value="stats.platform_income || 0"
                :precision="2"
                prefix="¥"
              />
            </div>
            <el-icon class="stat-card__icon" :size="48"><Money /></el-icon>
          </div>
        </el-card>
      </el-col>

      <el-col :xs="24" :sm="12" :md="6">
        <el-card shadow="hover" class="stat-card stat-card--orange">
          <div class="stat-card__inner">
            <div class="stat-card__info">
              <div class="stat-card__label">待结算金额</div>
              <el-statistic
                :value="stats.pending_settlement || 0"
                :precision="2"
                prefix="¥"
              />
            </div>
            <el-icon class="stat-card__icon" :size="48"><Clock /></el-icon>
          </div>
        </el-card>
      </el-col>

      <el-col :xs="24" :sm="12" :md="6">
        <el-card shadow="hover" class="stat-card stat-card--blue">
          <div class="stat-card__inner">
            <div class="stat-card__info">
              <div class="stat-card__label">已提现总额</div>
              <el-statistic
                :value="stats.total_withdraw || 0"
                :precision="2"
                prefix="¥"
              />
            </div>
            <el-icon class="stat-card__icon" :size="48"><Lock /></el-icon>
          </div>
        </el-card>
      </el-col>

      <el-col :xs="24" :sm="12" :md="6">
        <el-card shadow="hover" class="stat-card stat-card--purple">
          <div class="stat-card__inner">
            <div class="stat-card__info">
              <div class="stat-card__label">待审核提现</div>
              <el-statistic
                :value="stats.pending_withdraw || 0"
                :precision="2"
                prefix="¥"
              />
            </div>
            <el-icon class="stat-card__icon" :size="48"><DataLine /></el-icon>
          </div>
        </el-card>
      </el-col>
    </el-row>

    <!-- Tabs -->
    <el-card shadow="never" class="tabs-card">
      <el-tabs v-model="activeTab" @tab-change="handleTabChange">
        <!-- Tab 1: 交易流水 -->
        <el-tab-pane label="交易流水" name="transactions">
          <!-- 筛选区 -->
          <el-form :inline="true" :model="txnFilters" class="filter-form">
            <el-form-item label="交易类型">
              <el-select
                v-model="txnFilters.type"
                placeholder="全部"
                clearable
                style="width: 140px"
                @change="handleTxnSearch"
              >
                <el-option label="全部" value="" />
                <el-option label="支付" :value="1" />
                <el-option label="退款" :value="2" />
                <el-option label="佣金" :value="3" />
                <el-option label="结算" :value="4" />
                <el-option label="提现" :value="5" />
                <el-option label="充值" :value="6" />
                <el-option label="包赔" :value="7" />
              </el-select>
            </el-form-item>

            <el-form-item label="方向">
              <el-select
                v-model="txnFilters.direction"
                placeholder="全部"
                clearable
                style="width: 120px"
                @change="handleTxnSearch"
              >
                <el-option label="全部" value="" />
                <el-option label="收入" :value="1" />
                <el-option label="支出" :value="2" />
              </el-select>
            </el-form-item>

            <el-form-item label="用户ID">
              <el-input
                v-model="txnFilters.user_id"
                placeholder="请输入用户ID"
                clearable
                style="width: 160px"
                @keyup.enter="handleTxnSearch"
                @clear="handleTxnSearch"
              />
            </el-form-item>

            <el-form-item label="关键词">
              <el-input
                v-model="txnFilters.keyword"
                placeholder="订单号/流水号"
                clearable
                style="width: 200px"
                @keyup.enter="handleTxnSearch"
                @clear="handleTxnSearch"
              />
            </el-form-item>

            <el-form-item label="时间范围">
              <el-date-picker
                v-model="txnDateRange"
                type="datetimerange"
                range-separator="至"
                start-placeholder="开始时间"
                end-placeholder="结束时间"
                value-format="YYYY-MM-DD HH:mm:ss"
                style="width: 360px"
                @change="handleDateRangeChange"
              />
            </el-form-item>

            <el-form-item>
              <el-button type="primary" :icon="Search" @click="handleTxnSearch">查询</el-button>
              <el-button :icon="Refresh" @click="handleTxnReset">重置</el-button>
            </el-form-item>
          </el-form>

          <!-- 流水表格 -->
          <el-table
            v-loading="txnLoading"
            :data="txnList"
            border
            stripe
            style="width: 100%"
            :header-cell-style="{ background: '#fafafa', color: '#374151' }"
          >
            <el-table-column prop="id" label="流水ID" width="100" />
            <el-table-column prop="order_no" label="关联订单号" width="180" show-overflow-tooltip />
            <el-table-column label="用户昵称" width="140">
              <template #default="{ row }">
                {{ row.user?.nickname || '-' }}
              </template>
            </el-table-column>
            <el-table-column label="交易类型" width="100">
              <template #default="{ row }">
                <el-tag :type="getTxnTypeTagType(row.type)" effect="light">
                  {{ getTxnTypeName(row.type) }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column label="交易方向" width="100">
              <template #default="{ row }">
                <el-tag :type="row.direction === 1 ? 'success' : 'danger'" effect="dark">
                  {{ row.direction === 1 ? '收入' : '支出' }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column label="金额" width="160" align="right">
              <template #default="{ row }">
                <span :class="row.direction === 1 ? 'amount-in' : 'amount-out'">
                  {{ row.direction === 1 ? '+' : '-' }}¥{{ Number(row.amount || 0).toFixed(2) }}
                </span>
              </template>
            </el-table-column>
            <el-table-column label="手续费" width="100" align="right">
              <template #default="{ row }">
                ¥{{ Number(row.fee || 0).toFixed(2) }}
              </template>
            </el-table-column>
            <el-table-column prop="channel" label="支付渠道" width="120">
              <template #default="{ row }">
                {{ getChannelName(row.channel) }}
              </template>
            </el-table-column>
            <el-table-column label="交易前余额" width="130" align="right">
              <template #default="{ row }">
                ¥{{ Number(row.balance_before || 0).toFixed(2) }}
              </template>
            </el-table-column>
            <el-table-column label="交易后余额" width="130" align="right">
              <template #default="{ row }">
                ¥{{ Number(row.balance_after || 0).toFixed(2) }}
              </template>
            </el-table-column>
            <el-table-column prop="create_time" label="交易时间" width="180" />
          </el-table>

          <div class="pagination-wrapper">
            <el-pagination
              v-model:current-page="txnPagination.page"
              v-model:page-size="txnPagination.page_size"
              :total="txnPagination.total"
              :page-sizes="[10, 20, 50, 100]"
              layout="total, sizes, prev, pager, next, jumper"
              background
              @size-change="fetchTransactions"
              @current-change="fetchTransactions"
            />
          </div>
        </el-tab-pane>

        <!-- Tab 2: 提现审核 -->
        <el-tab-pane label="提现审核" name="withdraws">
          <!-- 筛选区 -->
          <el-form :inline="true" :model="withdrawFilters" class="filter-form">
            <el-form-item label="状态">
              <el-select
                v-model="withdrawFilters.status"
                placeholder="全部"
                clearable
                style="width: 140px"
                @change="handleWithdrawSearch"
              >
                <el-option label="全部" value="" />
                <el-option label="待审核" :value="0" />
                <el-option label="已通过待打款" :value="1" />
                <el-option label="已驳回" :value="2" />
                <el-option label="已到账" :value="3" />
              </el-select>
            </el-form-item>

            <el-form-item label="用户ID">
              <el-input
                v-model="withdrawFilters.user_id"
                placeholder="请输入用户ID"
                clearable
                style="width: 160px"
                @keyup.enter="handleWithdrawSearch"
                @clear="handleWithdrawSearch"
              />
            </el-form-item>

            <el-form-item>
              <el-button type="primary" :icon="Search" @click="handleWithdrawSearch">查询</el-button>
              <el-button :icon="Refresh" @click="handleWithdrawReset">重置</el-button>
            </el-form-item>
          </el-form>

          <!-- 提现表格 -->
          <el-table
            v-loading="withdrawLoading"
            :data="withdrawList"
            border
            stripe
            style="width: 100%"
            :header-cell-style="{ background: '#fafafa', color: '#374151' }"
          >
            <el-table-column prop="id" label="提现ID" width="100" />
            <el-table-column label="用户" width="160">
              <template #default="{ row }">
                {{ row.user?.nickname || '-' }}
              </template>
            </el-table-column>
            <el-table-column label="提现金额" width="130" align="right">
              <template #default="{ row }">
                ¥{{ Number(row.amount || 0).toFixed(2) }}
              </template>
            </el-table-column>
            <el-table-column label="手续费" width="100" align="right">
              <template #default="{ row }">
                ¥{{ Number(row.fee || 0).toFixed(2) }}
              </template>
            </el-table-column>
            <el-table-column label="实际到账" width="130" align="right">
              <template #default="{ row }">
                <span class="amount-in">¥{{ Number(row.actual_amount || 0).toFixed(2) }}</span>
              </template>
            </el-table-column>
            <el-table-column label="渠道" width="100">
              <template #default="{ row }">
                {{ getWithdrawChannelName(row.channel) }}
              </template>
            </el-table-column>
            <el-table-column label="银行卡后四位" width="120" align="center">
              <template #default="{ row }">
                <span v-if="row.channel === 3">{{ row.bank_card_last4 || '-' }}</span>
                <span v-else>-</span>
              </template>
            </el-table-column>
            <el-table-column prop="create_time" label="申请时间" width="180" />
            <el-table-column label="状态" width="120" align="center">
              <template #default="{ row }">
                <el-tag :type="getWithdrawStatusType(row.status)">
                  {{ getWithdrawStatusName(row.status) }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column label="打款说明" min-width="160" show-overflow-tooltip>
              <template #default="{ row }">
                {{ row.payout_message || row.review_remark || '-' }}
              </template>
            </el-table-column>
            <el-table-column label="操作" width="260" align="center" fixed="right">
              <template #default="{ row }">
                <template v-if="row.status === 0">
                  <el-popconfirm
                    title="确定通过该提现申请？"
                    confirm-button-text="通过"
                    cancel-button-text="取消"
                    @confirm="handleApprove(row, true)"
                  >
                    <template #reference>
                      <el-button type="success" size="small" :icon="Check">通过</el-button>
                    </template>
                  </el-popconfirm>
                  <el-popconfirm
                    title="确定驳回该提现申请？"
                    confirm-button-text="驳回"
                    cancel-button-text="取消"
                    @confirm="handleApprove(row, false)"
                  >
                    <template #reference>
                      <el-button type="danger" size="small" :icon="Close">驳回</el-button>
                    </template>
                  </el-popconfirm>
                </template>
                <template v-else-if="row.status === 1">
                  <el-popconfirm
                    title="确认已线下打款并标记到账？"
                    confirm-button-text="确认到账"
                    cancel-button-text="取消"
                    @confirm="handleMarkPaid(row)"
                  >
                    <template #reference>
                      <el-button type="primary" size="small">确认到账</el-button>
                    </template>
                  </el-popconfirm>
                  <el-button type="warning" size="small" @click="handleRetryPayout(row)">重试打款</el-button>
                </template>
                <span v-else class="text-gray-400">-</span>
              </template>
            </el-table-column>
          </el-table>

          <div class="pagination-wrapper">
            <el-pagination
              v-model:current-page="withdrawPagination.page"
              v-model:page-size="withdrawPagination.page_size"
              :total="withdrawPagination.total"
              :page-sizes="[10, 20, 50, 100]"
              layout="total, sizes, prev, pager, next, jumper"
              background
              @size-change="fetchWithdraws"
              @current-change="fetchWithdraws"
            />
          </div>
        </el-tab-pane>
      </el-tabs>
    </el-card>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh, Check, Close } from '@element-plus/icons-vue'
import api from '@/utils/api'

const activeTab = ref('transactions')

// 统计数据
const stats = ref({
  platform_income: 0,
  pending_settlement: 0,
  total_withdraw: 0,
  pending_withdraw: 0,
  month_commission: 0,
  total_transaction: 0
})

// 流水筛选
const txnFilters = reactive({
  type: '',
  direction: '',
  user_id: '',
  keyword: '',
  start_time: '',
  end_time: ''
})
const txnDateRange = ref([])

// 流水列表
const txnList = ref([])
const txnLoading = ref(false)
const txnPagination = reactive({
  page: 1,
  page_size: 20,
  total: 0
})

// 提现筛选
const withdrawFilters = reactive({
  status: '',
  user_id: ''
})

// 提现列表
const withdrawList = ref([])
const withdrawLoading = ref(false)
const withdrawPagination = reactive({
  page: 1,
  page_size: 20,
  total: 0
})

// 交易类型映射
const txnTypeMap = {
  1: { name: '支付', type: 'primary' },
  2: { name: '退款', type: 'warning' },
  3: { name: '佣金', type: 'success' },
  4: { name: '结算', type: 'info' },
  5: { name: '提现', type: 'danger' },
  6: { name: '充值', type: 'success' },
  7: { name: '包赔', type: 'warning' }
}

const getTxnTypeName = (type) => txnTypeMap[type]?.name || '其他'
const getTxnTypeTagType = (type) => txnTypeMap[type]?.type || 'info'

// 支付渠道
const channelMap = {
  1: '微信',
  2: '支付宝',
  3: '银行卡',
  4: '余额'
}
const getChannelName = (channel) => channelMap[channel] || '-'

// 提现渠道
const withdrawChannelMap = {
  1: '微信',
  2: '支付宝',
  3: '银行卡'
}
const getWithdrawChannelName = (channel) => withdrawChannelMap[channel] || '-'

// 提现状态
const withdrawStatusMap = {
  0: { name: '待审核', type: 'warning' },
  1: { name: '已通过待打款', type: 'primary' },
  2: { name: '已驳回', type: 'danger' },
  3: { name: '已到账', type: 'success' }
}
const getWithdrawStatusName = (status) => withdrawStatusMap[status]?.name || '未知'
const getWithdrawStatusType = (status) => withdrawStatusMap[status]?.type || 'info'

// 获取统计数据
const fetchStats = async () => {
  try {
    const response = await api.get('/admin/finance/stats')
    if (response.data?.data) {
      stats.value = response.data.data
    }
  } catch (error) {
    console.error('Fetch finance stats error:', error)
  }
}

// 获取交易流水
const fetchTransactions = async () => {
  txnLoading.value = true
  try {
    const params = {
      page: txnPagination.page,
      page_size: txnPagination.page_size
    }
    if (txnFilters.type !== '' && txnFilters.type !== null) params.type = txnFilters.type
    if (txnFilters.direction !== '' && txnFilters.direction !== null) params.direction = txnFilters.direction
    if (txnFilters.user_id) params.user_id = txnFilters.user_id
    if (txnFilters.keyword) params.keyword = txnFilters.keyword
    if (txnFilters.start_time) params.start_time = txnFilters.start_time
    if (txnFilters.end_time) params.end_time = txnFilters.end_time

    const response = await api.get('/admin/transactions', { params })
    txnList.value = response.data?.data?.list || []
    txnPagination.total = response.data?.data?.total || 0
  } catch (error) {
    console.error('Fetch transactions error:', error)
    ElMessage.error('获取交易流水失败')
  } finally {
    txnLoading.value = false
  }
}

// 获取提现列表
const fetchWithdraws = async () => {
  withdrawLoading.value = true
  try {
    const params = {
      page: withdrawPagination.page,
      page_size: withdrawPagination.page_size
    }
    if (withdrawFilters.status !== '' && withdrawFilters.status !== null) params.status = withdrawFilters.status
    if (withdrawFilters.user_id) params.user_id = withdrawFilters.user_id

    const response = await api.get('/admin/withdraws', { params })
    withdrawList.value = response.data?.data?.list || []
    withdrawPagination.total = response.data?.data?.total || 0
  } catch (error) {
    console.error('Fetch withdraws error:', error)
    ElMessage.error('获取提现列表失败')
  } finally {
    withdrawLoading.value = false
  }
}

// 流水搜索
const handleTxnSearch = () => {
  txnPagination.page = 1
  fetchTransactions()
}

// 流水重置
const handleTxnReset = () => {
  txnFilters.type = ''
  txnFilters.direction = ''
  txnFilters.user_id = ''
  txnFilters.keyword = ''
  txnFilters.start_time = ''
  txnFilters.end_time = ''
  txnDateRange.value = []
  txnPagination.page = 1
  fetchTransactions()
}

// 时间范围变化
const handleDateRangeChange = (val) => {
  if (val && val.length === 2) {
    txnFilters.start_time = val[0]
    txnFilters.end_time = val[1]
  } else {
    txnFilters.start_time = ''
    txnFilters.end_time = ''
  }
}

// 提现搜索
const handleWithdrawSearch = () => {
  withdrawPagination.page = 1
  fetchWithdraws()
}

// 提现重置
const handleWithdrawReset = () => {
  withdrawFilters.status = ''
  withdrawFilters.user_id = ''
  withdrawPagination.page = 1
  fetchWithdraws()
}

// Tab 切换
const handleTabChange = (name) => {
  if (name === 'withdraws' && withdrawList.value.length === 0) {
    fetchWithdraws()
  }
}

// 提现审核
const handleApprove = async (row, approved) => {
  try {
    await api.post(`/admin/withdraws/${row.id}/approve`, {
      approved,
      remark: approved ? '审核通过' : '审核驳回'
    })
    ElMessage.success(approved ? '已通过提现申请' : '已驳回提现申请')
    fetchWithdraws()
  } catch (error) {
    console.error('Approve withdraw error:', error)
    ElMessage.error(error.response?.data?.message || '操作失败')
  }
}

const handleMarkPaid = async (row) => {
  try {
    await api.post(`/admin/withdraws/${row.id}/mark-paid`, { remark: '人工确认到账' })
    ElMessage.success('已标记到账')
    fetchWithdraws()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '操作失败')
  }
}

const handleRetryPayout = async (row) => {
  try {
    const res = await api.post(`/admin/withdraws/${row.id}/retry-payout`)
    ElMessage.success(res.data?.message || '打款已发起')
    fetchWithdraws()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '打款失败')
  }
}

onMounted(() => {
  fetchStats()
  fetchTransactions()
})
</script>

<style scoped>
.finance-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.stats-row {
  margin-bottom: 0;
}

.stat-card {
  border-radius: 8px;
}

.stat-card :deep(.el-card__body) {
  padding: 20px;
}

.stat-card__inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.stat-card__info {
  flex: 1;
  min-width: 0;
}

.stat-card__label {
  font-size: 14px;
  color: #6b7280;
  margin-bottom: 8px;
}

.stat-card__icon {
  flex-shrink: 0;
  opacity: 0.85;
}

.stat-card--green .stat-card__icon { color: #10b981; }
.stat-card--orange .stat-card__icon { color: #f59e0b; }
.stat-card--blue .stat-card__icon { color: #3b82f6; }
.stat-card--purple .stat-card__icon { color: #8b5cf6; }

.tabs-card {
  border-radius: 8px;
}

.tabs-card :deep(.el-card__body) {
  padding: 16px 20px 20px;
}

.filter-form {
  margin-bottom: 16px;
  padding: 16px;
  background: #fafafa;
  border-radius: 6px;
}

.filter-form .el-form-item {
  margin-bottom: 0;
}

.amount-in {
  color: #10b981;
  font-weight: 600;
}

.amount-out {
  color: #ef4444;
  font-weight: 600;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

.text-gray-400 {
  color: #9ca3af;
}
</style>
