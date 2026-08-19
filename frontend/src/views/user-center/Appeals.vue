<template>
  <div class="appeals-page">
    <h2 class="page-title">我的申诉</h2>

    <el-card shadow="never" class="mb-4">
      <el-form :inline="true" :model="filters">
        <el-form-item label="状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 120px" @change="handleSearch">
            <el-option label="全部" value="" />
            <el-option label="待处理" :value="0" />
            <el-option label="处理中" :value="1" />
            <el-option label="已裁决" :value="2" />
            <el-option label="已撤销" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleSearch">查询</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <div v-loading="loading">
      <el-empty v-if="!loading && appeals.length === 0" description="暂无申诉记录" />

      <div v-else class="appeal-list">
        <el-card v-for="item in appeals" :key="item.id" shadow="never" class="appeal-item">
          <div class="appeal-header">
            <div class="appeal-meta">
              <span class="appeal-no">申诉编号：{{ item.id }}</span>
              <el-tag size="small" :type="getStatusType(item.status)">{{ getStatusText(item.status) }}</el-tag>
              <el-tag size="small" type="info" effect="plain">{{ getAppealTypeText(item.appeal_type) }}</el-tag>
            </div>
            <span class="appeal-time">{{ formatTime(item.create_time) }}</span>
          </div>

          <div class="appeal-body">
            <div class="appeal-row">
              <span class="label">订单号：</span>
              <span>{{ item.order_no }}</span>
            </div>
            <div class="appeal-row">
              <span class="label">申诉原因：</span>
              <span class="reason-text">{{ item.reason }}</span>
            </div>
            <div v-if="item.evidence && item.evidence.length" class="appeal-row">
              <span class="label">举证材料：</span>
              <div class="evidence-images">
                <el-image
                  v-for="(img, idx) in item.evidence"
                  :key="idx"
                  :src="img"
                  :preview-src-list="item.evidence"
                  :initial-index="idx"
                  fit="cover"
                  class="evidence-img"
                  preview-teleported
                />
              </div>
            </div>
          </div>

          <!-- 裁决结果 -->
          <div v-if="item.status === 2" class="verdict-box">
            <div class="verdict-header">
              <el-icon color="#f56c6c"><WarningFilled /></el-icon>
              <span class="verdict-title">仲裁裁决</span>
              <el-tag size="small" :type="getVerdictType(item.verdict)">{{ getVerdictText(item.verdict) }}</el-tag>
              <span v-if="item.verdict_amount > 0" class="verdict-amount">¥{{ item.verdict_amount }}</span>
            </div>
            <p class="verdict-detail">{{ formatVerdictDetail(item.verdict_detail) || '暂无裁决说明' }}</p>
            <div v-if="parseVerdictMeta(item.verdict_detail).meta?.is_compensate_claim" class="compensate-meta">
              <el-tag size="small" type="danger" effect="plain">找回包赔</el-tag>
              <span v-if="parseVerdictMeta(item.verdict_detail).meta?.compensate_type">
                {{ parseVerdictMeta(item.verdict_detail).meta.compensate_type }}天
              </span>
            </div>
            <span class="verdict-time">裁决时间：{{ formatTime(item.verdict_time) }}</span>
          </div>

          <!-- 操作 -->
          <div class="appeal-actions">
            <el-button
              v-if="item.status === 0 || item.status === 1"
              type="primary"
              link
              size="small"
              @click="openEvidenceDialog(item)"
            >
              补充举证
            </el-button>
            <el-button
              v-if="item.status === 0 || item.status === 1"
              type="danger"
              link
              size="small"
              @click="handleCancel(item)"
            >
              撤销申诉
            </el-button>
            <el-button type="info" link size="small" @click="viewOrder(item.order_id)">
              查看订单
            </el-button>
          </div>
        </el-card>
      </div>

      <div v-if="pagination.total > 0" class="pagination-wrapper">
        <el-pagination
          v-model:current-page="pagination.current_page"
          v-model:page-size="pagination.page_size"
          :total="pagination.total"
          layout="total, prev, pager, next"
          background
          @current-change="fetchAppeals"
        />
      </div>
    </div>

    <!-- 补充举证弹窗 -->
    <el-dialog v-model="evidenceDialogVisible" title="补充举证材料" width="520px" :close-on-click-modal="false">
      <el-alert type="info" :closable="false" class="mb-4">
        请上传补充的举证截图（最多9张），帮助平台更好地了解您的问题
      </el-alert>
      <el-upload
        v-model:file-list="evidenceFileList"
        action="#"
        list-type="picture-card"
        :auto-upload="false"
        :limit="9"
        :on-exceed="() => ElMessage.warning('最多上传9张图片')"
        accept="image/*"
      >
        <el-icon><Plus /></el-icon>
      </el-upload>
      <template #footer>
        <el-button @click="evidenceDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="evidenceSubmitting" @click="handleEvidence">提交举证</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { WarningFilled, Plus } from '@element-plus/icons-vue'
import api from '@/utils/api'
import { parseVerdictMeta, formatVerdictDetail } from '@/utils/appealMeta'

const router = useRouter()
const loading = ref(false)
const appeals = ref([])

const filters = reactive({ status: '' })
const pagination = reactive({ current_page: 1, page_size: 10, total: 0 })

// 补充举证
const evidenceDialogVisible = ref(false)
const evidenceSubmitting = ref(false)
const evidenceFileList = ref([])
const currentAppealId = ref(null)

const appealTypeMap = {
  1: '账号与描述不符', 2: '账号被找回', 3: '卖家欺诈', 4: '换绑失败', 5: '其他问题'
}
const statusMap = {
  0: { text: '待处理', type: 'warning' },
  1: { text: '处理中', type: 'primary' },
  2: { text: '已裁决', type: 'success' },
  3: { text: '已撤销', type: 'info' }
}
const verdictMap = {
  1: { text: '全额退款', type: 'danger' },
  2: { text: '部分退款', type: 'warning' },
  3: { text: '驳回申诉', type: 'info' },
  4: { text: '保证金扣除', type: 'danger' }
}

const getAppealTypeText = (t) => appealTypeMap[t] || '未知'
const getStatusText = (s) => statusMap[s]?.text || '未知'
const getStatusType = (s) => statusMap[s]?.type || 'info'
const getVerdictText = (v) => verdictMap[v]?.text || '-'
const getVerdictType = (v) => verdictMap[v]?.type || 'info'

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const handleSearch = () => {
  pagination.current_page = 1
  fetchAppeals()
}

const fetchAppeals = async () => {
  loading.value = true
  try {
    const res = await api.get('/appeal', {
      params: { status: filters.status, page: pagination.current_page, page_size: pagination.page_size }
    })
    const data = res.data.data || {}
    appeals.value = data.list || []
    pagination.total = data.total || 0
  } catch (err) {
    console.error('Fetch appeals error:', err)
    ElMessage.error(err.response?.data?.message || '获取申诉列表失败')
  } finally {
    loading.value = false
  }
}

const viewOrder = (orderId) => {
  router.push(`/orders/${orderId}`)
}

const openEvidenceDialog = (item) => {
  currentAppealId.value = item.id
  evidenceFileList.value = []
  evidenceDialogVisible.value = true
}

const handleEvidence = async () => {
  if (evidenceFileList.value.length === 0) {
    ElMessage.warning('请至少上传一张举证图片')
    return
  }
  evidenceSubmitting.value = true
  try {
    const images = []
    for (const file of evidenceFileList.value) {
      if (file.url) {
        images.push(file.url)
        continue
      }
      const formData = new FormData()
      formData.append('file', file.raw)
      const res = await api.post('/upload', formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
      })
      if (res.data?.data?.url) images.push(res.data.data.url)
    }
    await api.post(`/appeal/${currentAppealId.value}/evidence`, { evidence: images })
    ElMessage.success('举证材料已提交')
    evidenceDialogVisible.value = false
    fetchAppeals()
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '提交失败')
  } finally {
    evidenceSubmitting.value = false
  }
}

const handleCancel = async (item) => {
  try {
    await ElMessageBox.confirm('确认撤销该申诉？撤销后不可恢复。', '提示', {
      type: 'warning',
      confirmButtonText: '确认撤销',
      cancelButtonText: '取消'
    })
  } catch { return }
  try {
    await api.delete(`/appeal/${item.id}`)
    ElMessage.success('申诉已撤销')
    fetchAppeals()
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '撤销失败')
  }
}

fetchAppeals()
</script>

<style scoped>
.appeals-page { padding: 0; }

.page-title {
  font-size: 20px; font-weight: 600; color: #303133;
  margin: 0 0 20px;
}

.appeal-list { display: flex; flex-direction: column; gap: 12px; }

.appeal-item { border-radius: 8px; }

.appeal-header {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 12px;
}

.appeal-meta { display: flex; align-items: center; gap: 8px; }

.appeal-no { font-size: 13px; color: #6b7280; }

.appeal-time { font-size: 12px; color: #9ca3af; }

.appeal-body { font-size: 14px; }

.appeal-row {
  margin-bottom: 8px; font-size: 13px; color: #4b5563; line-height: 1.6;
}

.label { color: #9ca3af; margin-right: 4px; }

.reason-text { color: #374151; }

.evidence-images { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 6px; }

.evidence-img { width: 70px; height: 70px; border-radius: 6px; cursor: pointer; }

.verdict-box {
  background: #fef0f0; border: 1px solid #fde2e2; border-radius: 8px;
  padding: 12px 16px; margin-top: 12px;
}

.verdict-header { display: flex; align-items: center; gap: 6px; margin-bottom: 6px; }

.verdict-title { font-weight: 600; font-size: 14px; color: #f56c6c; }

.verdict-amount { font-size: 14px; font-weight: 700; color: #f56c6c; margin-left: 8px; }

.verdict-detail { margin: 0 0 6px; font-size: 13px; color: #4b5563; line-height: 1.6; }
.compensate-meta { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; font-size: 12px; color: #6b7280; }

.verdict-time { font-size: 12px; color: #9ca3af; }

.appeal-actions { margin-top: 12px; text-align: right; }

.pagination-wrapper { display: flex; justify-content: flex-end; margin-top: 20px; }

.mb-4 { margin-bottom: 16px; }
</style>
