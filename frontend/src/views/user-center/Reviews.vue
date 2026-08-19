<template>
  <div class="reviews-page">
    <h2 class="page-title">我的评价</h2>

    <el-tabs v-model="activeTab" @tab-change="handleTabChange">
      <el-tab-pane label="我发出的评价" name="sent" />
      <el-tab-pane label="我收到的评价" name="received" />
    </el-tabs>

    <div v-loading="loading">
      <el-empty v-if="!loading && reviews.length === 0" description="暂无评价记录" />

      <div v-else class="review-list">
        <el-card v-for="item in reviews" :key="item.id" shadow="never" class="review-item">
          <div class="review-header">
            <div class="review-meta">
              <span class="review-order">订单号：{{ item.order_no }}</span>
              <el-tag size="small" :type="item.score >= 4 ? 'success' : item.score >= 3 ? 'warning' : 'danger'">
                {{ item.score }}星
              </el-tag>
            </div>
            <span class="review-time">{{ formatTime(item.create_time) }}</span>
          </div>

          <div class="review-body">
            <div class="review-account">
              <span class="label">{{ activeTab === 'sent' ? '卖家' : '买家' }}：</span>
              <span>{{ activeTab === 'sent' ? item.seller_name : item.buyer_name }}</span>
              <span class="game-tag">{{ item.game_name }} · {{ item.server_name }}</span>
            </div>

            <div class="score-detail">
              <el-rate :model-value="item.score" disabled size="small" />
              <span v-if="item.item_score" class="item-scores">
                描述{{ itemScore(item, 'desc') }} · 服务{{ itemScore(item, 'service') }} · 换绑{{ itemScore(item, 'bind') }} · 响应{{ itemScore(item, 'response') }}
              </span>
            </div>

            <p v-if="item.content" class="review-content">{{ item.content }}</p>

            <div v-if="item.images && item.images.length" class="review-images">
              <el-image
                v-for="(img, idx) in item.images"
                :key="idx"
                :src="img"
                :preview-src-list="item.images"
                :initial-index="idx"
                fit="cover"
                class="review-img"
                preview-teleported
              />
            </div>
          </div>

          <!-- 卖家回复 -->
          <div v-if="item.reply" class="review-reply">
            <span class="reply-label">卖家回复：</span>
            <span>{{ item.reply }}</span>
            <span class="reply-time">{{ formatTime(item.reply_time) }}</span>
          </div>

          <!-- 追评 -->
          <div v-if="item.append_content" class="review-append">
            <span class="append-label">追评（{{ formatTime(item.append_time) }}）：</span>
            <span>{{ item.append_content }}</span>
          </div>

          <!-- 操作按钮 -->
          <div class="review-actions">
            <!-- 买家：追评（评价后30天内） -->
            <el-button
              v-if="activeTab === 'sent' && !item.append_content && canAppend(item)"
              type="primary"
              link
              size="small"
              @click="openAppendDialog(item)"
            >
              追加评价
            </el-button>

            <!-- 卖家：回复评价 -->
            <el-button
              v-if="activeTab === 'received' && !item.reply"
              type="primary"
              link
              size="small"
              @click="openReplyDialog(item)"
            >
              回复评价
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
          @current-change="fetchReviews"
        />
      </div>
    </div>

    <!-- 追评弹窗 -->
    <el-dialog v-model="appendDialogVisible" title="追加评价" width="500px" :close-on-click-modal="false">
      <el-alert type="info" :closable="false" class="mb-4">
        追评将在原评价下方展示，每笔订单仅可追评一次
      </el-alert>
      <el-form ref="appendFormRef" :model="appendForm" :rules="appendRules" label-width="80px">
        <el-form-item label="追评内容" prop="content">
          <el-input
            v-model="appendForm.content"
            type="textarea"
            :rows="4"
            placeholder="请输入追评内容（最多200字）"
            maxlength="200"
            show-word-limit
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="appendDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="appendSubmitting" @click="handleAppend">提交追评</el-button>
      </template>
    </el-dialog>

    <!-- 回复弹窗 -->
    <el-dialog v-model="replyDialogVisible" title="回复评价" width="500px" :close-on-click-modal="false">
      <el-form ref="replyFormRef" :model="replyForm" :rules="replyRules" label-width="80px">
        <el-form-item label="回复内容" prop="content">
          <el-input
            v-model="replyForm.content"
            type="textarea"
            :rows="4"
            placeholder="请输入回复内容（最多200字）"
            maxlength="200"
            show-word-limit
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="replyDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="replySubmitting" @click="handleReply">提交回复</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { ElMessage } from 'element-plus'
import api from '@/utils/api'

const activeTab = ref('sent')
const loading = ref(false)
const reviews = ref([])

const pagination = reactive({
  current_page: 1,
  page_size: 10,
  total: 0
})

// 追评
const appendDialogVisible = ref(false)
const appendSubmitting = ref(false)
const appendFormRef = ref(null)
const appendForm = reactive({ content: '' })
const currentReviewId = ref(null)
const appendRules = {
  content: [
    { required: true, message: '请输入追评内容', trigger: 'blur' },
    { min: 5, message: '追评内容至少5个字', trigger: 'blur' }
  ]
}

// 回复
const replyDialogVisible = ref(false)
const replySubmitting = ref(false)
const replyFormRef = ref(null)
const replyForm = reactive({ content: '' })
const replyRules = {
  content: [
    { required: true, message: '请输入回复内容', trigger: 'blur' },
    { min: 5, message: '回复内容至少5个字', trigger: 'blur' }
  ]
}

const itemScore = (item, key) => {
  if (!item.item_score) return '-'
  const map = { desc: 'desc', service: 'service', bind: 'bind', response: 'response' }
  return item.item_score[map[key]] || '-'
}

const canAppend = (item) => {
  if (!item.create_time) return false
  const created = new Date(item.create_time)
  const diff = Date.now() - created.getTime()
  return diff <= 30 * 24 * 60 * 60 * 1000
}

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const handleTabChange = () => {
  pagination.current_page = 1
  fetchReviews()
}

const fetchReviews = async () => {
  loading.value = true
  try {
    const url = activeTab.value === 'sent' ? '/reviews/me' : '/reviews/seller'
    const res = await api.get(url, {
      params: { page: pagination.current_page, page_size: pagination.page_size }
    })
    const data = res.data.data || {}
    reviews.value = data.list || []
    pagination.total = data.total || 0
  } catch (err) {
    console.error('Fetch reviews error:', err)
    ElMessage.error(err.response?.data?.message || '获取评价列表失败')
  } finally {
    loading.value = false
  }
}

const openAppendDialog = (item) => {
  currentReviewId.value = item.id
  appendForm.content = ''
  appendDialogVisible.value = true
}

const handleAppend = async () => {
  if (!appendFormRef.value) return
  try {
    await appendFormRef.value.validate()
  } catch { return }
  appendSubmitting.value = true
  try {
    await api.post(`/reviews/${currentReviewId.value}/append`, { append_content: appendForm.content })
    ElMessage.success('追评成功')
    appendDialogVisible.value = false
    fetchReviews()
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '追评失败')
  } finally {
    appendSubmitting.value = false
  }
}

const openReplyDialog = (item) => {
  currentReviewId.value = item.id
  replyForm.content = ''
  replyDialogVisible.value = true
}

const handleReply = async () => {
  if (!replyFormRef.value) return
  try {
    await replyFormRef.value.validate()
  } catch { return }
  replySubmitting.value = true
  try {
    await api.post(`/reviews/${currentReviewId.value}/reply`, { reply: replyForm.content })
    ElMessage.success('回复成功')
    replyDialogVisible.value = false
    fetchReviews()
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '回复失败')
  } finally {
    replySubmitting.value = false
  }
}

fetchReviews()
</script>

<style scoped>
.reviews-page { padding: 0; }

.page-title {
  font-size: 20px; font-weight: 600; color: #303133;
  margin: 0 0 20px;
}

.review-list { display: flex; flex-direction: column; gap: 12px; }

.review-item { border-radius: 8px; }

.review-header {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 12px;
}

.review-meta { display: flex; align-items: center; gap: 8px; }

.review-order { font-size: 13px; color: #6b7280; }

.review-time { font-size: 12px; color: #9ca3af; }

.review-body { font-size: 14px; }

.review-account {
  display: flex; align-items: center; gap: 6px;
  margin-bottom: 8px; font-size: 13px; color: #4b5563;
}

.game-tag {
  background: #f3f4f6; padding: 2px 8px; border-radius: 4px;
  font-size: 12px; color: #6b7280;
}

.score-detail {
  display: flex; align-items: center; gap: 12px;
  margin-bottom: 8px;
}

.item-scores { font-size: 12px; color: #6b7280; }

.review-content {
  margin: 0 0 8px; line-height: 1.7; color: #374151;
}

.review-images { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }

.review-img {
  width: 80px; height: 80px; border-radius: 6px; cursor: pointer;
}

.review-reply, .review-append {
  background: #f9fafb; border-radius: 6px; padding: 10px 14px;
  margin-top: 10px; font-size: 13px; color: #4b5563; line-height: 1.6;
}

.reply-label, .append-label { font-weight: 600; color: #374151; }

.reply-time { margin-left: 8px; font-size: 12px; color: #9ca3af; }

.review-actions { margin-top: 10px; text-align: right; }

.pagination-wrapper {
  display: flex; justify-content: flex-end; margin-top: 20px;
}

.mb-4 { margin-bottom: 16px; }
</style>
