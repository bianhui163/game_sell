<template>
  <div class="reviews-page">
    <h2 class="page-title">评价管理</h2>

    <!-- 筛选区 -->
    <el-card shadow="never" class="filter-card">
      <el-form :inline="true" :model="filters" class="filter-form">
        <el-form-item label="评分">
          <el-select v-model="filters.score_filter" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" :value="null" />
            <el-option label="好评" value="good" />
            <el-option label="中评" value="mid" />
            <el-option label="差评" value="bad" />
          </el-select>
        </el-form-item>
        <el-form-item label="状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" :value="null" />
            <el-option label="正常" :value="1" />
            <el-option label="已删除" :value="0" />
          </el-select>
        </el-form-item>
        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="订单号/评价内容"
            clearable
            style="width: 220px"
            @keyup.enter="handleSearch"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="handleSearch">搜索</el-button>
          <el-button :icon="Refresh" @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <!-- 评价表格 -->
    <el-card shadow="never" class="table-card">
      <el-table v-loading="loading" :data="list" border stripe style="width: 100%">
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column prop="order_no" label="订单号" min-width="180" show-overflow-tooltip />
        <el-table-column label="评价人" min-width="120">
          <template #default="{ row }">
            {{ row.reviewer?.nickname || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="被评价人" min-width="120">
          <template #default="{ row }">
            {{ row.reviewee?.nickname || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="评分" width="150">
          <template #default="{ row }">
            <el-rate :model-value="row.score || 0" disabled show-score text-color="#ff9900" />
          </template>
        </el-table-column>
        <el-table-column prop="content" label="评价内容" min-width="200" show-overflow-tooltip />
        <el-table-column label="图片" width="120">
          <template #default="{ row }">
            <div v-if="parseImages(row.images).length" class="image-cell">
              <el-image
                v-for="(img, idx) in parseImages(row.images)"
                :key="idx"
                :src="img"
                :preview-src-list="parseImages(row.images)"
                :initial-index="idx"
                class="review-thumb"
                fit="cover"
                hide-on-click-modal
                preview-teleported
              />
            </div>
            <span v-else class="text-muted">-</span>
          </template>
        </el-table-column>
        <el-table-column label="卖家回复" min-width="180" show-overflow-tooltip>
          <template #default="{ row }">
            <span v-if="row.reply">{{ row.reply }}</span>
            <span v-else class="text-muted">-</span>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getStatusType(row.status)" size="small">
              {{ getStatusText(row.status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="180" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" size="small" link @click="openDetail(row)">详情</el-button>
            <el-button type="success" size="small" link @click="openReplyDialog(row)">回复</el-button>
            <el-button type="danger" size="small" link :icon="Delete" @click="handleDelete(row)">删除</el-button>
          </template>
        </el-table-column>
        <template #empty>
          <div class="empty-text">暂无评价数据</div>
        </template>
      </el-table>

      <div class="pagination-wrapper">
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
    </el-card>

    <!-- 回复弹窗 -->
    <el-dialog
      v-model="replyDialogVisible"
      title="卖家回复"
      width="560px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form v-if="current" :model="replyForm" label-width="80px">
        <el-form-item label="订单号">
          <span>{{ current.order_no }}</span>
        </el-form-item>
        <el-form-item label="评价内容">
          <div class="multi-line">{{ current.content || '无' }}</div>
        </el-form-item>
        <el-form-item label="回复内容">
          <el-input
            v-model="replyForm.reply"
            type="textarea"
            :rows="5"
            placeholder="请输入回复内容"
            maxlength="500"
            show-word-limit
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="replyDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="submitReply">提交回复</el-button>
      </template>
    </el-dialog>

    <!-- 详情抽屉 -->
    <el-drawer
      v-model="detailVisible"
      title="评价详情"
      size="600px"
      direction="rtl"
      :destroy-on-close="true"
    >
      <div v-if="current" class="detail-content">
        <el-descriptions :column="2" border size="small">
          <el-descriptions-item label="评价ID">{{ current.id }}</el-descriptions-item>
          <el-descriptions-item label="订单号">{{ current.order_no }}</el-descriptions-item>
          <el-descriptions-item label="评价人">
            {{ current.reviewer?.nickname || '-' }}
          </el-descriptions-item>
          <el-descriptions-item label="被评价人">
            {{ current.reviewee?.nickname || '-' }}
          </el-descriptions-item>
          <el-descriptions-item label="账号" :span="2">
            {{ current.account?.game_name || '-' }}{{ current.account?.role_name ? ' / ' + current.account.role_name : '' }}
          </el-descriptions-item>
          <el-descriptions-item label="评分" :span="2">
            <el-rate :model-value="current.score || 0" disabled show-score text-color="#ff9900" />
          </el-descriptions-item>
          <el-descriptions-item label="状态">
            <el-tag :type="getStatusType(current.status)" size="small">
              {{ getStatusText(current.status) }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="回复时间">
            {{ formatTime(current.reply_time) }}
          </el-descriptions-item>
          <el-descriptions-item label="追加时间" :span="2">
            {{ formatTime(current.append_time) }}
          </el-descriptions-item>
        </el-descriptions>

        <!-- 分项评分 -->
        <div v-if="parsedItemScore" class="detail-section">
          <h4 class="section-title">分项评分</h4>
          <ul class="item-score-list">
            <li v-for="(value, key) in parsedItemScore" :key="key" class="item-score-row">
              <span class="item-score-label">{{ key }}</span>
              <el-rate :model-value="Number(value) || 0" disabled size="small" />
              <span class="item-score-value">{{ value }}</span>
            </li>
          </ul>
        </div>

        <!-- 评价内容 -->
        <div class="detail-section">
          <h4 class="section-title">评价内容</h4>
          <div class="multi-line">{{ current.content || '无' }}</div>
        </div>

        <!-- 评价图片 -->
        <div class="detail-section">
          <h4 class="section-title">评价图片</h4>
          <div v-if="parseImages(current.images).length" class="image-list">
            <el-image
              v-for="(img, idx) in parseImages(current.images)"
              :key="idx"
              :src="img"
              :preview-src-list="parseImages(current.images)"
              :initial-index="idx"
              class="detail-image"
              fit="cover"
              hide-on-click-modal
              preview-teleported
            />
          </div>
          <div v-else class="text-muted">无图片</div>
        </div>

        <!-- 卖家回复 -->
        <div class="detail-section">
          <h4 class="section-title">卖家回复</h4>
          <div v-if="current.reply" class="multi-line">{{ current.reply }}</div>
          <div v-else class="text-muted">暂无回复</div>
        </div>

        <!-- 追加内容 -->
        <div class="detail-section">
          <h4 class="section-title">追加内容</h4>
          <div v-if="current.append_content" class="multi-line">{{ current.append_content }}</div>
          <div v-else class="text-muted">无追加内容</div>
        </div>
      </div>
    </el-drawer>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh, Delete } from '@element-plus/icons-vue'
import api from '@/utils/api'

const list = ref([])
const loading = ref(false)
const submitting = ref(false)
const detailVisible = ref(false)
const replyDialogVisible = ref(false)
const current = ref(null)

const filters = reactive({
  score_filter: null,
  status: null,
  keyword: ''
})

const pagination = reactive({
  current_page: 1,
  page_size: 20,
  total: 0
})

const replyForm = reactive({
  reply: ''
})

const getStatusText = (v) => (v === 1 ? '正常' : v === 0 ? '已删除' : '-')
const getStatusType = (v) => (v === 1 ? 'success' : v === 0 ? 'info' : 'info')

const formatTime = (t) => {
  if (!t) return '-'
  return new Date(t).toLocaleString('zh-CN')
}

const parseImages = (raw) => {
  if (!raw) return []
  if (Array.isArray(raw)) return raw
  try {
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed : []
  } catch (e) {
    return []
  }
}

const parsedItemScore = computed(() => {
  if (!current.value?.item_score) return null
  const raw = current.value.item_score
  let parsed = raw
  if (typeof raw === 'string') {
    try {
      parsed = JSON.parse(raw)
    } catch (e) {
      return null
    }
  }
  return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : null
})

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (filters.score_filter !== null && filters.score_filter !== '') params.score_filter = filters.score_filter
  if (filters.status !== null && filters.status !== '') params.status = filters.status
  if (filters.keyword) params.keyword = filters.keyword
  return params
}

const fetchList = async () => {
  loading.value = true
  try {
    const res = await api.get('/admin/reviews', { params: buildParams() })
    const data = res.data?.data || {}
    list.value = data.list || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch reviews error:', e)
    ElMessage.error(e.response?.data?.message || '获取评价列表失败')
    list.value = []
    pagination.total = 0
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.current_page = 1
  fetchList()
}

const handleReset = () => {
  filters.score_filter = null
  filters.status = null
  filters.keyword = ''
  pagination.current_page = 1
  fetchList()
}

const handlePageChange = (page) => {
  pagination.current_page = page
  fetchList()
}

const handleSizeChange = (size) => {
  pagination.page_size = size
  pagination.current_page = 1
  fetchList()
}

const openDetail = (row) => {
  current.value = row
  detailVisible.value = true
}

const openReplyDialog = (row) => {
  current.value = row
  replyForm.reply = row.reply || ''
  replyDialogVisible.value = true
}

const submitReply = async () => {
  if (!current.value) return
  if (!replyForm.reply || !replyForm.reply.trim()) {
    ElMessage.warning('请输入回复内容')
    return
  }
  submitting.value = true
  try {
    await api.post(`/admin/reviews/${current.value.id}/reply`, { reply: replyForm.reply })
    ElMessage.success('回复成功')
    replyDialogVisible.value = false
    fetchList()
  } catch (e) {
    console.error('Reply review error:', e)
    ElMessage.error(e.response?.data?.message || '回复失败')
  } finally {
    submitting.value = false
  }
}

const handleDelete = (row) => {
  ElMessageBox.confirm(`确定要删除该评价吗？（ID: ${row.id}）`, '删除评价', {
    type: 'warning',
    confirmButtonText: '确定',
    cancelButtonText: '取消'
  }).then(async () => {
    try {
      await api.delete(`/admin/reviews/${row.id}`)
      ElMessage.success('删除成功')
      fetchList()
    } catch (e) {
      console.error('Delete review error:', e)
      ElMessage.error(e.response?.data?.message || '删除失败')
    }
  }).catch(() => {})
}

onMounted(() => {
  fetchList()
})
</script>

<style scoped>
.reviews-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.page-title {
  font-size: 20px;
  font-weight: 600;
  color: #303133;
  margin: 0;
}

.filter-card :deep(.el-form-item) {
  margin-bottom: 0;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

.text-muted {
  color: #909399;
  font-size: 13px;
}

.empty-text {
  padding: 24px 0;
  text-align: center;
  color: #909399;
}

.multi-line {
  white-space: pre-wrap;
  word-break: break-all;
  line-height: 1.6;
}

.image-cell {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

.review-thumb {
  width: 40px;
  height: 40px;
  border-radius: 4px;
  border: 1px solid #ebeef5;
}

.detail-content {
  padding: 0 4px;
}

.detail-section {
  margin-top: 20px;
}

.section-title {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 12px;
}

.image-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.detail-image {
  width: 120px;
  height: 120px;
  border-radius: 4px;
  border: 1px solid #ebeef5;
}

.item-score-list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.item-score-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 6px 0;
}

.item-score-label {
  min-width: 100px;
  color: #606266;
  font-size: 13px;
}

.item-score-value {
  color: #ff9900;
  font-size: 13px;
}
</style>
