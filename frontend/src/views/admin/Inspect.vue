<template>
  <div class="inspect-manage">
    <el-tabs v-model="activeTab" class="inspect-tabs">
      <!-- 待验号订单 -->
      <el-tab-pane label="待验号订单" name="pending">
        <el-card shadow="never" class="filter-card">
          <el-form :inline="true" :model="pendingFilters" class="filter-form">
            <el-form-item label="订单号">
              <el-input
                v-model="pendingFilters.keyword"
                placeholder="订单号/账号名"
                clearable
                style="width: 220px"
                @keyup.enter="fetchPending"
              />
            </el-form-item>
            <el-form-item label="游戏">
              <el-select v-model="pendingFilters.game_id" placeholder="全部游戏" clearable style="width: 160px">
                <el-option label="全部" :value="null" />
                <el-option
                  v-for="g in games"
                  :key="g.id"
                  :label="g.name"
                  :value="g.id"
                />
              </el-select>
            </el-form-item>
            <el-form-item>
              <el-button type="primary" :icon="Search" @click="fetchPending">查询</el-button>
              <el-button :icon="Refresh" @click="resetPending">重置</el-button>
            </el-form-item>
          </el-form>
        </el-card>

        <el-card shadow="never" class="table-card">
          <el-table v-loading="pendingLoading" :data="pendingList" border stripe>
            <el-table-column prop="id" label="订单ID" width="80" />
            <el-table-column prop="order_no" label="订单号" width="180" />
            <el-table-column label="账号" min-width="160">
              <template #default="{ row }">
                {{ [row.account?.game_name || row.game_name, row.account?.role_name].filter(Boolean).join(' / ') || row.account_title || '-' }}
              </template>
            </el-table-column>
            <el-table-column label="游戏" width="120">
              <template #default="{ row }">
                {{ row.account?.game_name || row.game_name || '-' }}
              </template>
            </el-table-column>
            <el-table-column label="买家" width="120">
              <template #default="{ row }">
                {{ row.buyer?.nickname || '-' }}
              </template>
            </el-table-column>
            <el-table-column label="价格" width="100" align="right">
              <template #default="{ row }">
                <span class="price">¥{{ row.order_amount || row.pay_amount || row.amount || 0 }}</span>
              </template>
            </el-table-column>
            <el-table-column label="待验号时间" width="170">
              <template #default="{ row }">
                {{ formatTime(row.pay_time || row.create_time) }}
              </template>
            </el-table-column>
            <el-table-column label="操作" width="160" fixed="right">
              <template #default="{ row }">
                <el-button type="primary" size="small" @click="openReportDialog(row)">
                  生成报告
                </el-button>
              </template>
            </el-table-column>
          </el-table>

          <div class="pagination-wrapper">
            <el-pagination
              v-model:current-page="pendingPagination.current_page"
              v-model:page-size="pendingPagination.page_size"
              :page-sizes="[10, 20, 50]"
              :total="pendingPagination.total"
              layout="total, sizes, prev, pager, next, jumper"
              background
              @size-change="fetchPending"
              @current-change="fetchPending"
            />
          </div>
        </el-card>
      </el-tab-pane>

      <!-- 验号报告 -->
      <el-tab-pane label="验号报告" name="reports">
        <el-card shadow="never" class="filter-card">
          <el-form :inline="true" :model="reportFilters" class="filter-form">
            <el-form-item label="验号结论">
              <el-select v-model="reportFilters.conclusion" placeholder="全部" clearable style="width: 140px">
                <el-option label="全部" :value="null" />
                <el-option label="通过" :value="1" />
                <el-option label="不通过" :value="2" />
                <el-option label="存疑" :value="3" />
              </el-select>
            </el-form-item>
            <el-form-item label="关键词">
              <el-input
                v-model="reportFilters.keyword"
                placeholder="订单号/账号名"
                clearable
                style="width: 220px"
                @keyup.enter="fetchReports"
              />
            </el-form-item>
            <el-form-item>
              <el-button type="primary" :icon="Search" @click="fetchReports">查询</el-button>
              <el-button :icon="Refresh" @click="resetReports">重置</el-button>
            </el-form-item>
          </el-form>
        </el-card>

        <el-card shadow="never" class="table-card">
          <el-table v-loading="reportLoading" :data="reportList" border stripe>
            <el-table-column prop="id" label="报告ID" width="80" />
            <el-table-column label="订单号" width="180">
              <template #default="{ row }">
                {{ row.order?.order_no || row.order_no || '-' }}
              </template>
            </el-table-column>
            <el-table-column label="账号" min-width="160">
              <template #default="{ row }">
                {{ [row.account?.game_name, row.account?.role_name].filter(Boolean).join(' / ') || row.account_title || '-' }}
              </template>
            </el-table-column>
            <el-table-column label="验号员" width="120">
              <template #default="{ row }">
                {{ row.inspector?.nickname || row.inspector_name || '-' }}
              </template>
            </el-table-column>
            <el-table-column label="结论" width="100" align="center">
              <template #default="{ row }">
                <el-tag :type="getConclusionType(row.inspect_result ?? row.conclusion)" size="small">
                  {{ getConclusionText(row.inspect_result ?? row.conclusion) }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column label="健康分" width="100" align="center">
              <template #default="{ row }">
                {{ row.inspect_details?.score ?? row.score ?? '-' }}
              </template>
            </el-table-column>
            <el-table-column label="风险项" width="100" align="center">
              <template #default="{ row }">
                {{ row.inspect_details?.risk_items_count ?? row.risk_items_count ?? 0 }}
              </template>
            </el-table-column>
            <el-table-column label="验号时间" width="170">
              <template #default="{ row }">
                {{ formatTime(row.create_time) }}
              </template>
            </el-table-column>
            <el-table-column label="操作" width="120" fixed="right">
              <template #default="{ row }">
                <el-button type="primary" size="small" link @click="viewReport(row)">
                  查看详情
                </el-button>
              </template>
            </el-table-column>
          </el-table>

          <div class="pagination-wrapper">
            <el-pagination
              v-model:current-page="reportPagination.current_page"
              v-model:page-size="reportPagination.page_size"
              :page-sizes="[10, 20, 50]"
              :total="reportPagination.total"
              layout="total, sizes, prev, pager, next, jumper"
              background
              @size-change="fetchReports"
              @current-change="fetchReports"
            />
          </div>
        </el-card>
      </el-tab-pane>
    </el-tabs>

    <!-- 生成验号报告弹窗 -->
    <el-dialog
      v-model="reportDialogVisible"
      title="生成验号报告"
      width="640px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form v-if="currentOrder" :model="reportForm" label-width="100px">
        <el-descriptions :column="1" border size="default" class="mb-4">
          <el-descriptions-item label="订单号">{{ currentOrder.order_no }}</el-descriptions-item>
          <el-descriptions-item label="账号">
            {{ [currentOrder.account?.game_name, currentOrder.account?.role_name].filter(Boolean).join(' / ') || currentOrder.account_title || '-' }}
          </el-descriptions-item>
          <el-descriptions-item label="买家">
            {{ currentOrder.buyer?.nickname || '-' }}
          </el-descriptions-item>
          <el-descriptions-item label="金额">¥{{ currentOrder.order_amount || currentOrder.pay_amount || currentOrder.amount || 0 }}</el-descriptions-item>
        </el-descriptions>

        <el-form-item label="验号结论">
          <el-radio-group v-model="reportForm.conclusion">
            <el-radio :value="1">通过</el-radio>
            <el-radio :value="2">不通过</el-radio>
            <el-radio :value="3">存疑</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="健康分">
          <el-input-number
            v-model="reportForm.score"
            :min="0"
            :max="100"
            :step="5"
            style="width: 160px"
          />
        </el-form-item>
        <el-form-item label="风险项数">
          <el-input-number
            v-model="reportForm.risk_items_count"
            :min="0"
            :max="50"
            style="width: 160px"
          />
        </el-form-item>
        <el-form-item label="验号说明">
          <el-input
            v-model="reportForm.remark"
            type="textarea"
            :rows="4"
            placeholder="请输入验号过程、问题说明等"
            maxlength="500"
            show-word-limit
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="reportDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="reportSubmitting" @click="submitReport">提交报告</el-button>
      </template>
    </el-dialog>

    <!-- 查看报告详情 -->
    <el-drawer
      v-model="detailVisible"
      title="验号报告详情"
      :width="560"
      destroy-on-close
    >
      <div v-if="currentReport" class="report-detail">
        <el-descriptions :column="1" border>
          <el-descriptions-item label="报告ID">{{ currentReport.id }}</el-descriptions-item>
          <el-descriptions-item label="订单号">{{ currentReport.order?.order_no || currentReport.order_no }}</el-descriptions-item>
          <el-descriptions-item label="账号">
            {{ [currentReport.account?.game_name, currentReport.account?.role_name].filter(Boolean).join(' / ') || currentReport.account_title || '-' }}
          </el-descriptions-item>
          <el-descriptions-item label="验号员">
            {{ currentReport.inspector?.nickname || currentReport.inspector_name || '-' }}
          </el-descriptions-item>
          <el-descriptions-item label="验号结论">
            <el-tag :type="getConclusionType(currentReport.inspect_result ?? currentReport.conclusion)" size="small">
              {{ getConclusionText(currentReport.inspect_result ?? currentReport.conclusion) }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="健康分">
            <el-progress :percentage="(currentReport.inspect_details?.score ?? currentReport.score) || 0" :stroke-width="14" />
          </el-descriptions-item>
          <el-descriptions-item label="风险项数">
            {{ (currentReport.inspect_details?.risk_items_count ?? currentReport.risk_items_count) || 0 }}
          </el-descriptions-item>
          <el-descriptions-item label="验号时间">
            {{ formatTime(currentReport.create_time) }}
          </el-descriptions-item>
          <el-descriptions-item label="备注">
            <div class="multi-line">{{ currentReport.summary || currentReport.remark || '无' }}</div>
          </el-descriptions-item>
        </el-descriptions>
      </div>
    </el-drawer>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import api from '@/utils/api'

const activeTab = ref('pending')

const games = ref([])
const pendingList = ref([])
const reportList = ref([])

const pendingLoading = ref(false)
const reportLoading = ref(false)
const reportSubmitting = ref(false)

const reportDialogVisible = ref(false)
const detailVisible = ref(false)
const currentOrder = ref(null)
const currentReport = ref(null)

const pendingFilters = reactive({
  keyword: '',
  game_id: null
})
const reportFilters = reactive({
  conclusion: null,
  keyword: ''
})
const pendingPagination = reactive({
  current_page: 1,
  page_size: 10,
  total: 0
})
const reportPagination = reactive({
  current_page: 1,
  page_size: 10,
  total: 0
})
const reportForm = reactive({
  conclusion: 1,
  score: 90,
  risk_items_count: 0,
  remark: ''
})

const getConclusionText = (v) => ({ 1: '通过', 2: '不通过', 3: '存疑' }[v] || '-')
const getConclusionType = (v) => ({ 1: 'success', 2: 'danger', 3: 'warning' }[v] || 'info')

const formatTime = (t) => {
  if (!t) return '-'
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
}

const fetchGames = async () => {
  try {
    const res = await api.get('/games')
    const data = res.data.data || []
    const flat = []
    data.forEach(g => {
      flat.push(g)
      if (g.children && g.children.length) {
        g.children.forEach(c => flat.push(c))
      }
    })
    games.value = flat
  } catch (e) {
    console.error('Fetch games error:', e)
  }
}

const fetchPending = async () => {
  pendingLoading.value = true
  try {
    const res = await api.get('/admin/inspect/pending', {
      params: {
        page: pendingPagination.current_page,
        page_size: pendingPagination.page_size,
        keyword: pendingFilters.keyword || undefined,
        game_id: pendingFilters.game_id || undefined
      }
    })
    const data = res.data.data || {}
    pendingList.value = data.list || []
    pendingPagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch pending error:', e)
    ElMessage.error(e.response?.data?.message || '获取待验号订单失败')
  } finally {
    pendingLoading.value = false
  }
}

const fetchReports = async () => {
  reportLoading.value = true
  try {
    const res = await api.get('/admin/inspect/reports', {
      params: {
        page: reportPagination.current_page,
        page_size: reportPagination.page_size,
        conclusion: reportFilters.conclusion ?? undefined,
        inspect_result: reportFilters.conclusion ?? undefined,
        keyword: reportFilters.keyword || undefined
      }
    })
    const data = res.data.data || {}
    reportList.value = data.list || []
    reportPagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch reports error:', e)
    ElMessage.error(e.response?.data?.message || '获取验号报告失败')
  } finally {
    reportLoading.value = false
  }
}

const resetPending = () => {
  pendingFilters.keyword = ''
  pendingFilters.game_id = null
  pendingPagination.current_page = 1
  fetchPending()
}

const resetReports = () => {
  reportFilters.conclusion = null
  reportFilters.keyword = ''
  reportPagination.current_page = 1
  fetchReports()
}

const openReportDialog = (row) => {
  currentOrder.value = row
  reportForm.conclusion = 1
  reportForm.score = 90
  reportForm.risk_items_count = 0
  reportForm.remark = ''
  reportDialogVisible.value = true
}

const submitReport = async () => {
  if (!currentOrder.value) return
  reportSubmitting.value = true
  try {
    await api.post(`/admin/orders/${currentOrder.value.id}/inspect`, {
      inspect_result: reportForm.conclusion,
      summary: reportForm.remark || '',
      inspect_details: {
        score: reportForm.score,
        risk_items_count: reportForm.risk_items_count
      }
    })
    ElMessage.success('验号报告提交成功')
    reportDialogVisible.value = false
    fetchPending()
  } catch (e) {
    console.error('Submit report error:', e)
    ElMessage.error(e.response?.data?.message || '提交失败')
  } finally {
    reportSubmitting.value = false
  }
}

const viewReport = (row) => {
  currentReport.value = row
  detailVisible.value = true
}

onMounted(() => {
  fetchGames()
  fetchPending()
})
</script>

<style scoped>
.inspect-manage {
  padding: 16px;
}

.inspect-tabs {
  background: #fff;
  border-radius: 8px;
  padding: 16px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
}

.filter-card {
  margin-bottom: 16px;
}

.filter-card :deep(.el-card__body) {
  padding-bottom: 0;
}

.table-card {
  margin-top: 0;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

.price {
  color: #f56c6c;
  font-weight: 600;
}

.multi-line {
  white-space: pre-wrap;
  word-break: break-all;
  line-height: 1.6;
}

.mb-4 {
  margin-bottom: 16px;
}

.report-detail {
  padding: 0 4px;
}
</style>
