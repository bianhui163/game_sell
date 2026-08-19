<template>
  <div class="tickets-page">
    <h2 class="page-title">客服工单</h2>

    <el-card shadow="never" class="filter-card">
      <el-form :inline="true" :model="filters">
        <el-form-item label="状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" :value="null" />
            <el-option label="待处理" :value="0" />
            <el-option label="处理中" :value="1" />
            <el-option label="已关闭" :value="2" />
            <el-option label="已解决" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="类型">
          <el-select v-model="filters.type" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" :value="null" />
            <el-option label="咨询" :value="1" />
            <el-option label="投诉" :value="2" />
            <el-option label="建议" :value="3" />
            <el-option label="故障" :value="4" />
            <el-option label="其他" :value="5" />
          </el-select>
        </el-form-item>
        <el-form-item label="优先级">
          <el-select v-model="filters.priority" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" :value="null" />
            <el-option label="低" :value="1" />
            <el-option label="中" :value="2" />
            <el-option label="高" :value="3" />
            <el-option label="紧急" :value="4" />
          </el-select>
        </el-form-item>
        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="工单号/标题"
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
        <el-table-column prop="ticket_no" label="工单号" width="180" />
        <el-table-column label="用户" width="120">
          <template #default="{ row }">
            {{ row.user?.nickname || '-' }}
          </template>
        </el-table-column>
        <el-table-column prop="title" label="标题" min-width="200" show-overflow-tooltip />
        <el-table-column label="类型" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getTypeTag(row.type)" size="small">
              {{ getTypeText(row.type) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="优先级" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getPriorityTag(row.priority)" size="small">
              {{ getPriorityText(row.priority) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getStatusTag(row.status)" size="small">
              {{ getStatusText(row.status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="创建时间" width="170">
          <template #default="{ row }">
            {{ formatTime(row.create_time) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="140" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" size="small" link @click="openDetail(row)">详情</el-button>
            <el-button
              v-if="row.status === 0 || row.status === 1"
              type="danger"
              size="small"
              link
              @click="closeTicket(row)"
            >
              关闭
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

    <!-- 工单详情弹窗 -->
    <el-dialog
      v-model="detailVisible"
      title="工单详情"
      width="700px"
      destroy-on-close
    >
      <div v-if="current" class="detail-content">
        <el-descriptions :column="2" border>
          <el-descriptions-item label="工单号">{{ current.ticket_no }}</el-descriptions-item>
          <el-descriptions-item label="标题">{{ current.title }}</el-descriptions-item>
          <el-descriptions-item label="类型">
            <el-tag :type="getTypeTag(current.type)" size="small">
              {{ getTypeText(current.type) }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="优先级">
            <el-tag :type="getPriorityTag(current.priority)" size="small">
              {{ getPriorityText(current.priority) }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="状态">
            <el-tag :type="getStatusTag(current.status)" size="small">
              {{ getStatusText(current.status) }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="用户">
            {{ current.user?.nickname || '-' }}
          </el-descriptions-item>
          <el-descriptions-item label="创建时间" :span="2">
            {{ formatTime(current.create_time) }}
          </el-descriptions-item>
        </el-descriptions>

        <el-card shadow="never" class="content-card">
          <template #header>工单内容</template>
          <div class="multi-line">{{ current.content }}</div>
        </el-card>

        <h4 class="section-title">回复记录</h4>
        <el-timeline v-if="current.replies && current.replies.length">
          <el-timeline-item
            v-for="reply in current.replies"
            :key="reply.id"
            :timestamp="formatTime(reply.create_time)"
            placement="top"
          >
            <div class="reply-item">
              <div class="reply-header">
                <span class="reply-user">{{ reply.user?.nickname || '用户' }}</span>
                <el-tag v-if="reply.is_admin" type="warning" size="small">客服</el-tag>
              </div>
              <div class="reply-content multi-line">{{ reply.content }}</div>
            </div>
          </el-timeline-item>
        </el-timeline>
        <div v-else class="empty-text">暂无回复</div>

        <div class="reply-section">
          <div class="reply-toolbar">
            <el-select
              v-model="templateId"
              placeholder="快捷话术"
              clearable
              style="width: 220px"
              @change="applyTemplate"
            >
              <el-option
                v-for="t in templates"
                :key="t.id"
                :label="t.title"
                :value="t.id"
              />
            </el-select>
          </div>
          <el-input
            v-model="replyContent"
            type="textarea"
            :rows="4"
            placeholder="请输入回复内容"
            maxlength="500"
            show-word-limit
          />
          <div class="reply-actions">
            <el-button :disabled="current.status === 2" @click="closeTicket(current)">
              关闭工单
            </el-button>
            <el-button type="primary" :loading="replying" @click="submitReply">回复</el-button>
          </div>
        </div>
      </div>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import api from '@/utils/api'

const list = ref([])
const loading = ref(false)
const replying = ref(false)
const detailVisible = ref(false)
const current = ref(null)
const templates = ref([])
const templateId = ref(null)
const replyContent = ref('')

const filters = reactive({
  status: null,
  type: null,
  priority: null,
  keyword: ''
})
const pagination = reactive({
  current_page: 1,
  page_size: 20,
  total: 0
})

const getTypeText = (v) => ({ 1: '咨询', 2: '投诉', 3: '建议', 4: '故障', 5: '其他' }[v] || '-')
const getTypeTag = (v) => ({ 1: 'info', 2: 'danger', 3: 'success', 4: 'warning', 5: 'info' }[v] || 'info')
const getPriorityText = (v) => ({ 1: '低', 2: '中', 3: '高', 4: '紧急' }[v] || '-')
const getPriorityTag = (v) => ({ 1: 'info', 2: '', 3: 'warning', 4: 'danger' }[v] || '')
const getStatusText = (v) => ({ 0: '待处理', 1: '处理中', 2: '已关闭', 3: '已解决' }[v] || '-')
const getStatusTag = (v) => ({ 0: 'danger', 1: 'warning', 2: 'info', 3: 'success' }[v] || 'info')

const formatTime = (t) => {
  if (!t) return '-'
  return new Date(t).toLocaleString('zh-CN')
}

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (filters.status !== null && filters.status !== '') params.status = filters.status
  if (filters.type !== null && filters.type !== '') params.type = filters.type
  if (filters.priority !== null && filters.priority !== '') params.priority = filters.priority
  if (filters.keyword) params.keyword = filters.keyword
  return params
}

const fetchList = async () => {
  loading.value = true
  try {
    const res = await api.get('/admin/tickets', { params: buildParams() })
    const data = res.data.data || {}
    list.value = data.list || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch tickets error:', e)
    ElMessage.error(e.response?.data?.message || '获取工单列表失败')
  } finally {
    loading.value = false
  }
}

const fetchTemplates = async () => {
  try {
    const res = await api.get('/admin/ticket-templates')
    const data = res.data.data
    templates.value = Array.isArray(data) ? data : (Array.isArray(res.data) ? res.data : [])
  } catch (e) {
    console.error('Fetch templates error:', e)
    templates.value = []
  }
}

const reset = () => {
  filters.status = null
  filters.type = null
  filters.priority = null
  filters.keyword = ''
  pagination.current_page = 1
  fetchList()
}

const refreshDetail = async () => {
  if (!current.value) return
  try {
    const res = await api.get(`/admin/tickets/${current.value.id}`)
    current.value = res.data.data
  } catch (e) {
    // keep current data on refresh failure
  }
}

const openDetail = async (row) => {
  replyContent.value = ''
  templateId.value = null
  try {
    const res = await api.get(`/admin/tickets/${row.id}`)
    current.value = res.data.data
  } catch (e) {
    current.value = row
  }
  detailVisible.value = true
}

const applyTemplate = (val) => {
  if (val === null || val === undefined || val === '') return
  const t = templates.value.find((item) => item.id === val)
  if (t) {
    replyContent.value = t.content
  }
}

const submitReply = async () => {
  if (!current.value) return
  if (!replyContent.value.trim()) {
    ElMessage.warning('请输入回复内容')
    return
  }
  replying.value = true
  try {
    await api.post(`/admin/tickets/${current.value.id}/reply`, { content: replyContent.value })
    ElMessage.success('回复成功')
    replyContent.value = ''
    templateId.value = null
    await refreshDetail()
    fetchList()
  } catch (e) {
    console.error('Reply ticket error:', e)
    ElMessage.error(e.response?.data?.message || '回复失败')
  } finally {
    replying.value = false
  }
}

const closeTicket = (row) => {
  if (!row) return
  ElMessageBox.prompt('请输入关闭备注', '关闭工单', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    inputType: 'textarea',
    inputPlaceholder: '请输入关闭备注（可选）'
  })
    .then(async ({ value }) => {
      try {
        await api.post(`/admin/tickets/${row.id}/close`, { remark: value || '' })
        ElMessage.success('工单已关闭')
        if (current.value && current.value.id === row.id) {
          await refreshDetail()
        }
        fetchList()
      } catch (e) {
        console.error('Close ticket error:', e)
        ElMessage.error(e.response?.data?.message || '关闭工单失败')
      }
    })
    .catch(() => {})
}

onMounted(() => {
  fetchList()
  fetchTemplates()
})
</script>

<style scoped>
.tickets-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 16px;
}

.page-title {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: #303133;
}

.filter-card :deep(.el-form-item) {
  margin-bottom: 0;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

.detail-content {
  padding: 0 4px;
}

.content-card {
  margin-top: 16px;
}

.section-title {
  margin: 20px 0 12px;
  font-size: 14px;
  font-weight: 600;
  color: #303133;
}

.multi-line {
  white-space: pre-wrap;
  word-break: break-all;
  line-height: 1.6;
}

.reply-item {
  padding: 4px 0;
}

.reply-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 6px;
}

.reply-user {
  font-weight: 600;
  font-size: 13px;
  color: #303133;
}

.reply-content {
  font-size: 13px;
  color: #606266;
}

.empty-text {
  color: #909399;
  font-size: 13px;
  padding: 12px 0;
  text-align: center;
}

.reply-section {
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid #ebeef5;
}

.reply-toolbar {
  margin-bottom: 8px;
}

.reply-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 12px;
}
</style>
