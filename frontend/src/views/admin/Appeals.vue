<template>
  <div class="appeals-manage">
    <el-card shadow="never" class="filter-card">
      <el-form :inline="true" :model="filters" class="filter-form">
        <el-form-item label="状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" :value="null" />
            <el-option label="待处理" :value="0" />
            <el-option label="处理中" :value="1" />
            <el-option label="已裁决" :value="2" />
            <el-option label="已撤销" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="裁决结果">
          <el-select v-model="filters.verdict" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" :value="null" />
            <el-option label="全额退款" :value="1" />
            <el-option label="部分退款" :value="2" />
            <el-option label="驳回" :value="3" />
            <el-option label="保证金扣除" :value="4" />
          </el-select>
        </el-form-item>
        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="订单号/申诉原因"
            clearable
            style="width: 220px"
            @keyup.enter="fetchList"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="fetchList">查询</el-button>
          <el-button :icon="Refresh" @click="reset">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card shadow="never" class="table-card">
      <el-table v-loading="loading" :data="list" border stripe>
        <el-table-column prop="id" label="申诉ID" width="80" />
        <el-table-column prop="order_no" label="订单号" width="180" />
        <el-table-column label="申诉人" width="120">
          <template #default="{ row }">
            {{ row.user?.nickname || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="被诉人" width="120">
          <template #default="{ row }">
            {{ row.defendant?.nickname || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="申诉类型" width="120">
          <template #default="{ row }">
            {{ getAppealTypeText(row.appeal_type) }}
          </template>
        </el-table-column>
        <el-table-column label="申诉原因" min-width="200" show-overflow-tooltip>
          <template #default="{ row }">
            {{ row.reason }}
          </template>
        </el-table-column>
        <el-table-column label="订单金额" width="120" align="right">
          <template #default="{ row }">
            <span class="price">¥{{ row.order?.order_amount || row.order?.pay_amount || row.order?.amount || 0 }}</span>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getStatusType(row.status)" size="small">
              {{ getStatusText(row.status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="裁决" width="120">
          <template #default="{ row }">
            <span v-if="row.verdict">{{ getVerdictText(row.verdict) }}</span>
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column label="申诉时间" width="170">
          <template #default="{ row }">
            {{ formatTime(row.create_time) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="160" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" size="small" link @click="openDetail(row)">
              查看详情
            </el-button>
            <el-button
              v-if="row.status === 0 || row.status === 1"
              type="success"
              size="small"
              @click="openHandleDialog(row)"
            >
              仲裁
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <div class="pagination-wrapper">
        <el-pagination
          v-model:current-page="pagination.current_page"
          v-model:page-size="pagination.page_size"
          :page-sizes="[10, 20, 50]"
          :total="pagination.total"
          layout="total, sizes, prev, pager, next, jumper"
          background
          @size-change="fetchList"
          @current-change="fetchList"
        />
      </div>
    </el-card>

    <!-- 申诉详情弹窗 -->
    <el-dialog
      v-model="detailVisible"
      title="申诉详情"
      width="720px"
      destroy-on-close
    >
      <div v-if="current" class="detail-content">
        <el-descriptions :column="2" border>
          <el-descriptions-item label="申诉ID">{{ current.id }}</el-descriptions-item>
          <el-descriptions-item label="订单号">{{ current.order_no }}</el-descriptions-item>
          <el-descriptions-item label="申诉人">
            {{ current.user?.nickname || '-' }}
          </el-descriptions-item>
          <el-descriptions-item label="被诉人">
            {{ current.defendant?.nickname || '-' }}
          </el-descriptions-item>
          <el-descriptions-item label="申诉类型">
            {{ getAppealTypeText(current.appeal_type) }}
          </el-descriptions-item>
          <el-descriptions-item label="订单状态">
            {{ getOrderStatusText(current.order?.status) }}
          </el-descriptions-item>
          <el-descriptions-item label="订单金额" :span="2">
            <span class="price">¥{{ current.order?.order_amount || current.order?.pay_amount || current.order?.amount || 0 }}</span>
          </el-descriptions-item>
          <el-descriptions-item label="申诉原因" :span="2">
            <div class="multi-line">{{ current.reason }}</div>
          </el-descriptions-item>
        </el-descriptions>

        <div class="evidence-section">
          <h4 class="evidence-title">举证材料</h4>
          <div v-if="getEvidence(current).length === 0" class="no-evidence">未提供举证材料</div>
          <el-image
            v-for="(img, idx) in getEvidence(current)"
            :key="idx"
            :src="img"
            :preview-src-list="getEvidence(current)"
            :initial-index="idx"
            :alt="`举证图${idx + 1}`"
            class="evidence-image"
            fit="cover"
            hide-on-click-modal
          />
        </div>

        <template v-if="current.verdict">
          <el-divider content-position="left">仲裁结果</el-divider>
          <el-descriptions :column="2" border>
            <el-descriptions-item label="裁决">
              {{ getVerdictText(current.verdict) }}
            </el-descriptions-item>
            <el-descriptions-item label="退款金额">
              <span v-if="current.verdict_amount" class="price">¥{{ current.verdict_amount }}</span>
              <span v-else>-</span>
            </el-descriptions-item>
            <el-descriptions-item label="裁决人">
              {{ current.handler_name || '-' }}
            </el-descriptions-item>
            <el-descriptions-item label="裁决时间">
              {{ formatTime(current.verdict_time) }}
            </el-descriptions-item>
            <el-descriptions-item label="裁决说明" :span="2">
              <div class="multi-line">{{ formatVerdictDetail(current.verdict_detail) || '无' }}</div>
            </el-descriptions-item>
            <el-descriptions-item v-if="getAppealMeta(current)?.is_compensate_claim" label="包赔信息" :span="2">
              <el-tag type="danger" size="small" effect="plain">找回包赔</el-tag>
              <span v-if="getAppealMeta(current)?.compensate_type" class="ml-2">
                {{ getAppealMeta(current).compensate_type }}天
              </span>
              <span v-if="getAppealMeta(current)?.expected_amount" class="ml-2 price">
                期望金额 ¥{{ getAppealMeta(current).expected_amount }}
              </span>
            </el-descriptions-item>
          </el-descriptions>
        </template>

        <template v-if="!current.verdict && getAppealMeta(current)?.is_compensate_claim">
          <el-divider content-position="left">申请信息</el-divider>
          <el-tag type="danger" size="small">找回包赔申请</el-tag>
          <span v-if="getAppealMeta(current)?.compensate_type" class="ml-2">
            {{ getAppealMeta(current).compensate_type }}天包赔
          </span>
          <span v-if="getAppealMeta(current)?.expected_amount" class="ml-2 price">
            期望 ¥{{ getAppealMeta(current).expected_amount }}
          </span>
        </template>
      </div>
    </el-dialog>

    <!-- 仲裁弹窗 -->
    <el-dialog
      v-model="handleDialogVisible"
      title="申诉仲裁"
      width="560px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form v-if="current" :model="handleForm" label-width="100px">
        <el-form-item label="订单号">
          <span>{{ current.order_no }}</span>
        </el-form-item>
        <el-form-item label="申诉类型">
          {{ getAppealTypeText(current.appeal_type) }}
        </el-form-item>
        <el-form-item label="裁决结果">
          <el-radio-group v-model="handleForm.verdict">
            <el-radio :value="1">{{ isCompensateHandle ? '全额包赔' : '全额退款' }}</el-radio>
            <el-radio :value="2">{{ isCompensateHandle ? '部分包赔' : '部分退款' }}</el-radio>
            <el-radio :value="3">驳回</el-radio>
            <el-radio v-if="!isCompensateHandle" :value="4">保证金扣除</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item v-if="handleForm.verdict === 2" :label="isCompensateHandle ? '包赔金额' : '退款金额'">
          <el-input-number
            v-model="handleForm.verdict_amount"
            :min="0.01"
            :precision="2"
            :step="10"
            :max="current?.order?.order_amount || current?.order?.pay_amount || current?.order?.amount || 999999"
            style="width: 200px"
          />
          <span class="ml-2 text-gray-500">元（订单金额：¥{{ current?.order?.order_amount || current?.order?.pay_amount || current?.order?.amount || 0 }}）</span>
        </el-form-item>
        <el-alert
          v-if="isCompensateHandle"
          type="warning"
          :closable="false"
          show-icon
          class="mb-3"
          title="找回包赔：通过后将向买家发放包赔金（不与普通退款叠加）"
        />
        <el-form-item label="裁决说明">
          <el-input
            v-model="handleForm.detail"
            type="textarea"
            :rows="4"
            placeholder="请输入裁决说明"
            maxlength="500"
            show-word-limit
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="handleDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="submitHandle">提交裁决</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import api from '@/utils/api'
import { parseVerdictMeta, formatVerdictDetail } from '@/utils/appealMeta'

const list = ref([])
const loading = ref(false)
const submitting = ref(false)
const detailVisible = ref(false)
const handleDialogVisible = ref(false)
const current = ref(null)

const filters = reactive({
  status: null,
  verdict: null,
  keyword: ''
})
const pagination = reactive({
  current_page: 1,
  page_size: 20,
  total: 0
})
const handleForm = reactive({
  verdict: 1,
  verdict_amount: 0,
  detail: ''
})

const getStatusText = (v) => ({ 0: '待处理', 1: '处理中', 2: '已裁决', 3: '已撤销' }[v] || '-')
const getStatusType = (v) => ({ 0: 'warning', 1: 'primary', 2: 'success', 3: 'info' }[v] || 'info')
const getVerdictText = (v) => ({ 1: '全额退款', 2: '部分退款', 3: '驳回', 4: '保证金扣除' }[v] || '-')
const getAppealTypeText = (v) =>
  ({ 1: '描述不符', 2: '账号找回', 3: '卖家欺诈', 4: '账号被封', 5: '其他' }[v] || '其他')
const getOrderStatusText = (v) =>
  ({ 0: '待支付', 10: '待验号', 15: '已验号', 20: '待换绑', 30: '待确认', 40: '已完成', 50: '申诉中', 60: '已退款', 70: '已取消' }[v] || '-')

const formatTime = (t) => {
  if (!t) return '-'
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
}

const getEvidence = (row) => {
  if (!row) return []
  const raw = row.evidence
  if (!raw) return []
  if (Array.isArray(raw)) return raw
  try {
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed : []
  } catch (e) {
    return []
  }
}

const getAppealMeta = (row) => parseVerdictMeta(row?.verdict_detail).meta
const isCompensateHandle = computed(() => !!getAppealMeta(current.value)?.is_compensate_claim)

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (filters.status !== null && filters.status !== '') params.status = filters.status
  if (filters.verdict !== null && filters.verdict !== '') params.verdict = filters.verdict
  if (filters.keyword) params.keyword = filters.keyword
  return params
}

const fetchList = async () => {
  loading.value = true
  try {
    const res = await api.get('/admin/appeals', { params: buildParams() })
    const data = res.data.data || {}
    list.value = data.list || data.data || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch appeals error:', e)
    ElMessage.error(e.response?.data?.message || '获取申诉列表失败')
  } finally {
    loading.value = false
  }
}

const reset = () => {
  filters.status = null
  filters.verdict = null
  filters.keyword = ''
  pagination.current_page = 1
  fetchList()
}

const openDetail = async (row) => {
  try {
    const res = await api.get(`/admin/appeals/${row.id}`)
    current.value = res.data.data
  } catch (e) {
    current.value = row
  }
  detailVisible.value = true
}

const openHandleDialog = (row) => {
  current.value = row
  handleForm.verdict = 1
  handleForm.verdict_amount = row.order?.order_amount || row.order?.pay_amount || row.order?.amount || 0
  handleForm.detail = ''
  handleDialogVisible.value = true
}

const submitHandle = async () => {
  if (!current.value) return
  if (!handleForm.verdict) {
    ElMessage.warning('请选择裁决结果')
    return
  }
  if (handleForm.verdict === 2 && (!handleForm.verdict_amount || handleForm.verdict_amount <= 0)) {
    ElMessage.warning('请输入退款金额')
    return
  }
  submitting.value = true
  try {
    const payload = {
      verdict: handleForm.verdict,
      detail: handleForm.detail
    }
    if (handleForm.verdict === 2) {
      payload.verdict_amount = handleForm.verdict_amount
    }
    await api.post(`/admin/appeals/${current.value.id}/handle`, payload)
    ElMessage.success('仲裁完成')
    handleDialogVisible.value = false
    fetchList()
  } catch (e) {
    console.error('Handle appeal error:', e)
    ElMessage.error(e.response?.data?.message || '仲裁失败')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchList()
})
</script>

<style scoped>
.appeals-manage {
  padding: 16px;
}

.filter-card {
  margin-bottom: 16px;
}

.filter-card :deep(.el-card__body) {
  padding-bottom: 0;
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

.detail-content {
  padding: 0 4px;
}

.evidence-section {
  margin-top: 20px;
  padding: 16px;
  background: #f8fafc;
  border-radius: 6px;
}

.evidence-title {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 12px;
}

.evidence-image {
  width: 120px;
  height: 120px;
  border-radius: 4px;
  margin-right: 8px;
  margin-bottom: 8px;
  border: 1px solid #ebeef5;
}

.no-evidence {
  color: #909399;
  font-size: 13px;
  padding: 12px 0;
}

.ml-2 {
  margin-left: 8px;
}

.text-gray-500 {
  color: #909399;
  font-size: 13px;
}
</style>
