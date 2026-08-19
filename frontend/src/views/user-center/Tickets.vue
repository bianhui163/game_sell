<template>
  <div class="tickets-page">
    <!-- 顶部操作栏 -->
    <div class="page-header">
      <h3 class="page-title">客服工单中心</h3>
      <el-button type="primary" :icon="Plus" size="large" @click="showCreate = true">
        提交新工单
      </el-button>
    </div>

    <!-- 筛选Tab -->
    <el-tabs v-model="activeTab" class="status-tabs">
      <el-tab-pane label="全部工单" name="all" />
      <el-tab-pane label="待处理" name="pending" />
      <el-tab-pane label="处理中" name="processing" />
      <el-tab-pane label="已解决" name="resolved" />
      <el-tab-pane label="已关闭" name="closed" />
    </el-tabs>

    <!-- 搜索 -->
    <div class="search-bar">
      <el-input
        v-model="keyword"
        placeholder="搜索工单号、标题、内容"
        clearable
        :prefix-icon="Search"
        size="large"
        style="max-width: 400px"
        @keyup.enter="fetchList"
      />
      <el-button type="primary" :icon="Search" size="large" class="ml-3" @click="fetchList">
        搜索
      </el-button>
    </div>

    <!-- 工单列表 -->
    <div v-loading="loading" class="ticket-list mt-4">
      <el-empty v-if="!loading && list.length === 0" description="暂无工单记录" />

      <el-card
        v-for="item in list"
        :key="item.id"
        shadow="never"
        class="ticket-card"
        @click="openDetail(item)"
      >
        <div class="ticket-header">
          <div class="ticket-title-row">
            <el-tag size="small" :type="getTypeTag(item.type)">
              {{ getTypeText(item.type) }}
            </el-tag>
            <span class="ticket-title">{{ item.title }}</span>
          </div>
          <el-tag :type="getStatusTag(item.status)" effect="dark" size="small">
            {{ getStatusText(item.status) }}
          </el-tag>
        </div>

        <div class="ticket-content-preview">
          {{ item.content?.length > 80 ? item.content.slice(0, 80) + '...' : (item.content || '无内容') }}
        </div>

        <div class="ticket-meta">
          <span class="meta-item">
            <el-icon><Tickets /></el-icon>
            工单编号：{{ item.ticket_no || item.id }}
          </span>
          <span class="meta-item">
            <el-icon><Clock /></el-icon>
            创建时间：{{ formatTime(item.create_time) }}
          </span>
          <span v-if="item.last_reply_time" class="meta-item">
            <el-icon><ChatLineSquare /></el-icon>
            最新回复：{{ formatTime(item.last_reply_time) }}
          </span>
          <span v-if="item.unread_count > 0" class="meta-item unread">
            <el-badge :value="item.unread_count" class="badge" />
            未读消息
          </span>
        </div>
      </el-card>
    </div>

    <!-- 分页 -->
    <div v-if="total > pageSize" class="pagination mt-4">
      <el-pagination
        v-model:current-page="page"
        v-model:page-size="pageSize"
        :total="total"
        layout="total, prev, pager, next, jumper"
        background
        @size-change="fetchList"
        @current-change="fetchList"
      />
    </div>

    <!-- 新建工单弹窗 -->
    <el-dialog
      v-model="showCreate"
      title="提交客服工单"
      width="640px"
      :close-on-click-modal="false"
    >
      <el-form
        ref="createFormRef"
        :model="createForm"
        :rules="createRules"
        label-width="90px"
      >
        <el-form-item label="工单类型" prop="type">
          <el-select v-model="createForm.type" placeholder="请选择工单类型" style="width: 100%">
            <el-option label="账号交易问题" :value="1" />
            <el-option label="支付充值问题" :value="2" />
            <el-option label="换绑协助问题" :value="3" />
            <el-option label="申诉仲裁问题" :value="4" />
            <el-option label="实名认证问题" :value="5" />
            <el-option label="投诉建议反馈" :value="9" />
          </el-select>
        </el-form-item>

        <el-form-item label="关联订单" prop="order_no">
          <el-input
            v-model="createForm.order_no"
            placeholder="选填，如有相关订单请填写订单号便于快速处理"
          />
        </el-form-item>

        <el-form-item label="问题标题" prop="title">
          <el-input
            v-model="createForm.title"
            maxlength="100"
            placeholder="请简要概括您遇到的问题"
            show-word-limit
          />
        </el-form-item>

        <el-form-item label="详细描述" prop="content">
          <el-input
            v-model="createForm.content"
            type="textarea"
            :rows="5"
            maxlength="1000"
            placeholder="请详细描述您遇到的问题，包括时间、经过、期望处理方式等，越详细处理越快"
            show-word-limit
          />
        </el-form-item>

        <el-form-item label="上传附件">
          <el-upload
            v-model:file-list="createFileList"
            :action="uploadUrl"
            :headers="uploadHeaders"
            name="file"
            list-type="picture-card"
            :limit="6"
            :on-success="onUploadSuccess"
            :on-remove="onUploadRemove"
            :before-upload="beforeUpload"
            accept="image/*"
          >
            <el-icon><Plus /></el-icon>
          </el-upload>
          <div class="tip-text mt-1 text-xs text-gray-400">支持上传图片格式附件，最多6张，单张不超过5MB</div>
        </el-form-item>

        <el-form-item label="联系方式">
          <el-input
            v-model="createForm.contact"
            placeholder="选填，手机号或微信，便于紧急联系"
          />
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="showCreate = false">取消</el-button>
        <el-button type="primary" :loading="creating" @click="submitCreate">
          {{ creating ? '提交中...' : '提交工单' }}
        </el-button>
      </template>
    </el-dialog>

    <!-- 工单详情弹窗 -->
    <el-dialog
      v-model="showDetail"
      :title="`工单详情 - ${currentTicket?.ticket_no || currentTicket?.id || ''}`"
      width="720px"
      top="5vh"
    >
      <div v-if="currentTicket" class="ticket-detail" v-loading="detailLoading">
        <div class="detail-header">
          <div>
            <el-tag :type="getTypeTag(currentTicket.type)" size="small" class="mr-2">
              {{ getTypeText(currentTicket.type) }}
            </el-tag>
            <el-tag :type="getStatusTag(currentTicket.status)" effect="dark" size="small">
              {{ getStatusText(currentTicket.status) }}
            </el-tag>
          </div>
          <div class="text-sm text-gray-400">
            创建：{{ formatTime(currentTicket.create_time) }}
          </div>
        </div>
        <h4 class="detail-title mt-3">{{ currentTicket.title }}</h4>
        <div class="detail-content">{{ currentTicket.content }}</div>
        <div v-if="currentTicket.images?.length > 0" class="detail-images mt-3">
          <el-image
            v-for="(img, idx) in currentTicket.images"
            :key="idx"
            :src="img"
            :preview-src-list="currentTicket.images"
            :initial-index="idx"
            fit="cover"
            class="detail-img"
          />
        </div>

        <el-divider content-position="left">回复记录</el-divider>

        <div class="reply-list">
          <el-empty v-if="replies.length === 0" description="暂无回复" :image-size="60" />

          <div
            v-for="(reply, idx) in replies"
            :key="idx"
            :class="['reply-item', { mine: reply.is_mine || reply.sender_type === 'user' }]"
          >
            <el-avatar :size="36" :src="reply.is_mine ? null : ''">
              {{ reply.is_mine ? '我' : '客' }}
            </el-avatar>
            <div class="reply-body">
              <div class="reply-meta">
                <span class="reply-name">{{ reply.is_mine ? '我' : (reply.sender_name || '官方客服') }}</span>
                <span class="reply-time">{{ formatTime(reply.create_time) }}</span>
              </div>
              <div class="reply-content">{{ reply.content }}</div>
              <div v-if="reply.images?.length > 0" class="reply-images">
                <el-image
                  v-for="(img, i) in reply.images"
                  :key="i"
                  :src="img"
                  :preview-src-list="reply.images"
                  :initial-index="i"
                  fit="cover"
                  class="reply-img"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- 回复输入框 -->
        <div v-if="canReply" class="reply-input-area mt-4">
          <el-input
            v-model="replyContent"
            type="textarea"
            :rows="3"
            placeholder="请输入回复内容..."
            maxlength="500"
            show-word-limit
          />
          <div class="reply-actions mt-2">
            <el-upload
              v-model:file-list="replyFileList"
              :action="uploadUrl"
              :headers="uploadHeaders"
              name="file"
              list-type="picture-card"
              :limit="4"
              :on-success="onReplyUploadSuccess"
              :on-remove="onReplyUploadRemove"
              :before-upload="beforeUpload"
              accept="image/*"
              size="small"
            >
              <el-icon><Plus /></el-icon>
            </el-upload>
            <el-button
              type="primary"
              :icon="Promotion"
              :loading="replying"
              :disabled="!replyContent.trim() && replyImages.length === 0"
              class="send-btn"
              @click="sendReply"
            >
              {{ replying ? '发送中...' : '发送回复' }}
            </el-button>
          </div>
        </div>
        <div v-else class="closed-tip mt-3 text-center text-gray-400 text-sm">
          该工单已解决或已关闭，无法继续回复
        </div>
      </div>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { ElMessage } from 'element-plus'
import {
  Plus, Search, Tickets, Clock, ChatLineSquare, Promotion
} from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'

const authStore = useAuthStore()

const loading = ref(false)
const detailLoading = ref(false)
const creating = ref(false)
const replying = ref(false)

const activeTab = ref('all')
const keyword = ref('')
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)
const list = ref([])

const showCreate = ref(false)
const createFormRef = ref(null)
const createFileList = ref([])
const createForm = reactive({
  type: null,
  order_no: '',
  title: '',
  content: '',
  images: [],
  contact: ''
})
const createRules = {
  type: [{ required: true, message: '请选择工单类型', trigger: 'change' }],
  title: [{ required: true, message: '请填写问题标题', trigger: 'blur' }],
  content: [
    { required: true, message: '请详细描述问题', trigger: 'blur' },
    { min: 20, message: '至少20个字，越详细越好', trigger: 'blur' }
  ]
}

const showDetail = ref(false)
const currentTicket = ref(null)
const replies = ref([])
const replyContent = ref('')
const replyFileList = ref([])
const replyImages = ref([])

const typeMap = {
  1: '账号交易', 2: '支付充值', 3: '换绑协助',
  4: '申诉仲裁', 5: '实名认证', 9: '投诉建议'
}
const typeTagMap = {
  1: 'primary', 2: 'success', 3: 'warning',
  4: 'danger', 5: 'info', 9: ''
}
const statusMap = {
  0: '待处理', 1: '处理中', 2: '已解决', 3: '已关闭'
}
const statusTagMap = {
  0: 'warning', 1: 'primary', 2: 'success', 3: 'info'
}
const getTypeText = (t) => typeMap[t] || '其他'
const getTypeTag = (t) => typeTagMap[t] || ''
const getStatusText = (s) => statusMap[s] || '未知'
const getStatusTag = (s) => statusTagMap[s] || 'info'

const canReply = computed(() => {
  const s = currentTicket.value?.status
  return s === 0 || s === 1
})

const uploadUrl = computed(() => {
  return (import.meta.env.VITE_API_BASE_URL || '/api/v1') + '/upload'
})
const uploadHeaders = computed(() => ({
  Authorization: authStore.token ? `Bearer ${authStore.token}` : ''
}))

const formatTime = (t) => {
  if (!t) return '-'
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  return d.toLocaleString('zh-CN', { hour12: false })
}

const beforeUpload = (file) => {
  const isImage = file.type.startsWith('image/')
  const isLt5M = file.size / 1024 / 1024 < 5
  if (!isImage) { ElMessage.error('只能上传图片'); return false }
  if (!isLt5M) { ElMessage.error('图片不能超过 5MB'); return false }
  return true
}

const pushImageFromResp = (arr, resp, uploadFile) => {
  if (resp.code === 200 || resp.data?.url) {
    const url = resp.data?.url || resp.url || resp.data
    arr.push(url)
    uploadFile.url = url
  } else {
    ElMessage.error(resp.message || '上传失败')
  }
}

const onUploadSuccess = (r, f) => pushImageFromResp(createForm.images, r, f)
const onUploadRemove = (f) => {
  const i = createForm.images.indexOf(f.url)
  if (i >= 0) createForm.images.splice(i, 1)
}
const onReplyUploadSuccess = (r, f) => pushImageFromResp(replyImages, r, f)
const onReplyUploadRemove = (f) => {
  const i = replyImages.indexOf(f.url)
  if (i >= 0) replyImages.splice(i, 1)
}

const fetchList = async () => {
  loading.value = true
  try {
    const params = {
      page: page.value,
      page_size: pageSize.value,
      status: activeTab.value === 'all' ? '' : activeTab.value,
      keyword: keyword.value
    }
    const response = await api.get('/tickets', { params })
    list.value = response.data.data?.list || response.data.data || []
    total.value = response.data.data?.total || list.value.length
  } catch (e) {
    console.error(e)
    list.value = []
  } finally {
    loading.value = false
  }
}

const submitCreate = async () => {
  if (!createFormRef.value) return
  try {
    await createFormRef.value.validate()
  } catch {
    ElMessage.warning('请完善工单信息')
    return
  }
  creating.value = true
  try {
    await api.post('/tickets', {
      ...createForm
    })
    ElMessage.success('工单提交成功，客服将尽快处理')
    showCreate.value = false
    Object.assign(createForm, { type: null, order_no: '', title: '', content: '', images: [], contact: '' })
    createFileList.value = []
    fetchList()
  } catch (e) {
    ElMessage.error(e.response?.data?.message || '提交失败')
  } finally {
    creating.value = false
  }
}

const openDetail = async (ticket) => {
  currentTicket.value = ticket
  showDetail.value = true
  replyContent.value = ''
  replyImages.value = []
  replyFileList.value = []
  detailLoading.value = true
  try {
    const resp = await api.get(`/tickets/${ticket.id}`)
    currentTicket.value = resp.data.data?.ticket || resp.data.data
    replies.value = resp.data.data?.replies || resp.data.data?.reply_list || []
  } catch (e) {
    console.error(e)
  } finally {
    detailLoading.value = false
  }
}

const sendReply = async () => {
  if (!replyContent.value.trim() && replyImages.value.length === 0) return
  replying.value = true
  try {
    await api.post(`/tickets/${currentTicket.value.id}/reply`, {
      content: replyContent.value,
      images: replyImages.value
    })
    ElMessage.success('回复成功')
    replyContent.value = ''
    replyImages.value = []
    replyFileList.value = []
    openDetail(currentTicket.value)
  } catch (e) {
    ElMessage.error(e.response?.data?.message || '发送失败')
  } finally {
    replying.value = false
  }
}

watch(activeTab, () => {
  page.value = 1
  fetchList()
})

onMounted(fetchList)
</script>

<style scoped>
.tickets-page {
  padding: 0;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.page-title {
  font-size: 18px;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}

.status-tabs :deep(.el-tabs__header) {
  margin-bottom: 16px;
}

.search-bar {
  display: flex;
  align-items: center;
}

.ml-3 {
  margin-left: 12px;
}

.mt-1 {
  margin-top: 4px;
}

.mt-2 {
  margin-top: 8px;
}

.mt-3 {
  margin-top: 12px;
}

.mt-4 {
  margin-top: 16px;
}

.mr-2 {
  margin-right: 8px;
}

.text-sm {
  font-size: 12px;
}

.text-xs {
  font-size: 12px;
}

.text-center {
  text-align: center;
}

.text-gray-400 {
  color: #9ca3af;
}

.text-gray-500 {
  color: #6b7280;
}

.badge {
  margin-right: 6px;
}

/* 工单卡片 */
.ticket-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.ticket-card {
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s;
}

.ticket-card:hover {
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
  border-color: #c7d2fe;
}

.ticket-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 10px;
}

.ticket-title-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.ticket-title {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
}

.ticket-content-preview {
  font-size: 13px;
  color: #6b7280;
  line-height: 1.6;
  margin-bottom: 10px;
}

.ticket-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 20px;
  font-size: 12px;
  color: #9ca3af;
}

.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.meta-item.unread {
  color: #ef4444;
  font-weight: 500;
}

.pagination {
  display: flex;
  justify-content: center;
}

/* 工单详情 */
.ticket-detail {
  max-height: 70vh;
  overflow-y: auto;
}

.detail-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.detail-title {
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}

.detail-content {
  font-size: 14px;
  color: #374151;
  line-height: 1.7;
  padding: 12px;
  background: #f9fafb;
  border-radius: 6px;
  margin-top: 8px;
}

.detail-images {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.detail-img {
  width: 90px;
  height: 90px;
  border-radius: 4px;
  cursor: zoom-in;
}

/* 回复列表 */
.reply-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-top: 8px;
}

.reply-item {
  display: flex;
  gap: 10px;
}

.reply-item.mine {
  flex-direction: row-reverse;
}

.reply-body {
  flex: 1;
  max-width: 75%;
}

.reply-meta {
  display: flex;
  gap: 12px;
  font-size: 12px;
  color: #9ca3af;
  margin-bottom: 4px;
}

.reply-item.mine .reply-meta {
  justify-content: flex-end;
}

.reply-name {
  color: #4b5563;
  font-weight: 500;
}

.reply-content {
  padding: 10px 14px;
  border-radius: 8px;
  background: #f3f4f6;
  font-size: 13px;
  line-height: 1.6;
  color: #374151;
}

.reply-item.mine .reply-content {
  background: #ecfdf5;
  color: #065f46;
}

.reply-images {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 6px;
}

.reply-img {
  width: 70px;
  height: 70px;
  border-radius: 4px;
}

/* 回复输入 */
.reply-actions {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 12px;
}

.send-btn {
  min-width: 120px;
  height: 40px;
}

.tip-text {
  line-height: 1.5;
}
</style>
