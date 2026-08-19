<template>
  <div class="review-create-page" v-loading="loading">
    <el-breadcrumb separator=">" class="mb-4">
      <el-breadcrumb-item :to="{ path: '/user-center/orders' }">我的订单</el-breadcrumb-item>
      <el-breadcrumb-item v-if="order" :to="{ path: `/orders/${order.id}` }">订单详情</el-breadcrumb-item>
      <el-breadcrumb-item>评价订单</el-breadcrumb-item>
    </el-breadcrumb>

    <el-empty v-if="!loading && !order" description="订单信息不存在" />

    <template v-else-if="order">
      <el-row :gutter="24">
        <el-col :xs="24" :md="16">
          <!-- 交易快照 -->
          <el-card shadow="never" class="section-card mb-4">
            <template #header>
              <span class="card-title">交易订单</span>
            </template>
            <div class="order-snapshot">
              <el-image
                :src="order.account?.cover_image"
                fit="cover"
                class="snapshot-cover"
              />
              <div class="snapshot-info">
                <div class="snapshot-name">
                  {{ order.account?.game_name }} · {{ order.account?.server_name }} · {{ order.account?.role_name }}
                </div>
                <div class="snapshot-meta">
                  订单号：{{ order.order_no }} · 实付：<span class="text-red">¥{{ order.pay_amount }}</span>
                  · 完成时间：{{ formatTime(order.complete_time || order.update_time) }}
                </div>
                <div class="seller-info">
                  <el-avatar :size="24" :src="order.seller?.avatar">
                    {{ (order.seller?.nickname || 'S')[0] }}
                  </el-avatar>
                  <span class="seller-name">
                    卖家：{{ order.seller?.nickname || order.seller?.phone || '-' }}
                  </span>
                  <el-tag size="small" type="warning" effect="light" class="ml-2">
                    信用 {{ order.seller?.credit_score ?? 0 }} 分
                  </el-tag>
                </div>
              </div>
            </div>
          </el-card>

          <!-- 评价表单 -->
          <el-card shadow="never" class="section-card">
            <template #header>
              <div class="card-header-flex">
                <span class="card-title">交易评价</span>
                <span class="text-sm text-gray-400">请客观评价本次交易服务，您的评价将帮助其他买家</span>
              </div>
            </template>

            <!-- 综合评分 -->
            <div class="score-section mb-6">
              <div class="score-title">综合评分</div>
              <el-rate
                v-model="form.score"
                size="large"
                show-score
                :score-template="scoreText"
                :colors="colors"
                :void-color="'#e5e7eb'"
              />
            </div>

            <el-divider />

            <!-- 分项评分 -->
            <div class="sub-scores">
              <div v-for="item in scoreItems" :key="item.key" class="sub-score-item">
                <span class="sub-label">{{ item.label }}</span>
                <el-rate
                  v-model="form.item_scores[item.key]"
                  size="default"
                  :colors="colors"
                  :void-color="'#e5e7eb'"
                />
                <span class="sub-score-text">{{ getSubScoreText(form.item_scores[item.key]) }}</span>
              </div>
            </div>

            <el-divider />

            <!-- 文字评价 -->
            <el-form label-width="110px" label-position="right">
              <el-form-item label="评价内容">
                <el-input
                  v-model="form.content"
                  type="textarea"
                  :rows="5"
                  maxlength="200"
                  show-word-limit
                  placeholder="分享您的真实交易体验，帮助其他买家做出正确选择（选填，最多200字）"
                />
              </el-form-item>

              <el-form-item label="晒图评价">
                <div class="upload-tip mb-2 text-sm text-gray-500">
                  上传账号使用截图、交易过程截图等（选填，最多9张）
                </div>
                <el-upload
                  v-model:file-list="fileList"
                  :action="uploadUrl"
                  :headers="uploadHeaders"
                  name="file"
                  list-type="picture-card"
                  :limit="9"
                  :on-success="onUploadSuccess"
                  :on-remove="onUploadRemove"
                  :before-upload="beforeUpload"
                  accept="image/*"
                >
                  <el-icon><Plus /></el-icon>
                </el-upload>
              </el-form-item>

              <el-form-item label="匿名评价">
                <el-switch v-model="form.anonymous" />
                <span class="ml-3 text-sm text-gray-500">开启后卖家和其他用户将看不到您的昵称与头像</span>
              </el-form-item>

              <el-form-item>
                <el-button
                  type="primary"
                  size="large"
                  :loading="submitting"
                  @click="submitReview"
                >
                  {{ submitting ? '提交中...' : '提交评价' }}
                </el-button>
                <el-button size="large" @click="goBack">稍后再说</el-button>
              </el-form-item>
            </el-form>
          </el-card>
        </el-col>

        <el-col :xs="24" :md="8">
          <!-- 评价说明 -->
          <el-card shadow="never" class="section-card sticky">
            <template #header>
              <span class="card-title">
                <el-icon class="mr-1"><InfoFilled /></el-icon>
                评价说明
              </span>
            </template>
            <div class="notice-list">
              <div class="notice-item">
                <el-icon class="n-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <span>每笔订单仅可评价一次，请客观公正评分</span>
              </div>
              <div class="notice-item">
                <el-icon class="n-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <span>评价后 <b>30天内</b> 可追加一次追评</span>
              </div>
              <div class="notice-item">
                <el-icon class="n-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <span>好评可提升卖家信用分，差评将影响卖家展示权重</span>
              </div>
              <div class="notice-item">
                <el-icon class="n-icon" color="#f59e0b"><Warning /></el-icon>
                <span>禁止恶意评价、刷评，违者将扣除信用分</span>
              </div>
              <div class="notice-item">
                <el-icon class="n-icon" color="#f59e0b"><Warning /></el-icon>
                <span>涉及辱骂、色情、暴力等违规评价将被删除</span>
              </div>
              <el-divider />
              <div class="summary-box">
                <div class="summary-title">本次评价概览</div>
                <div class="summary-row">
                  <span>综合评分</span>
                  <el-rate :model-value="form.score" disabled size="small" />
                  <b class="ml-2 text-red">{{ form.score }} 星</b>
                </div>
                <div class="summary-row">
                  <span>文字评价</span>
                  <b>{{ form.content?.length || 0 }} / 200 字</b>
                </div>
                <div class="summary-row">
                  <span>晒图数量</span>
                  <b>{{ form.images.length }} 张</b>
                </div>
              </div>
            </div>
          </el-card>
        </el-col>
      </el-row>
    </template>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { Plus, InfoFilled, CircleCheckFilled, Warning } from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const loading = ref(true)
const submitting = ref(false)
const order = ref(null)
const fileList = ref([])

const colors = ['#f56c6c', '#e6a23c', '#f5d00e', '#07c160', '#67c23a']

const scoreItems = [
  { key: 'description', label: '商品描述' },
  { key: 'service', label: '卖家服务' },
  { key: 'binding', label: '换绑配合' },
  { key: 'response', label: '响应速度' },
  { key: 'overall', label: '整体满意' }
]

const form = reactive({
  score: 5,
  item_scores: {
    description: 5,
    service: 5,
    binding: 5,
    response: 5,
    overall: 5
  },
  content: '',
  images: [],
  anonymous: false
})

const scoreText = computed(() => {
  const s = form.score
  if (s <= 1) return '非常差'
  if (s <= 2) return '较差'
  if (s <= 3) return '一般'
  if (s <= 4) return '满意'
  return '非常满意'
})

const getSubScoreText = (s) => {
  if (!s) return '请评分'
  if (s <= 1) return '非常差'
  if (s <= 2) return '较差'
  if (s <= 3) return '一般'
  if (s <= 4) return '满意'
  return '非常满意'
}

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
  if (!isImage) {
    ElMessage.error('只能上传图片文件')
    return false
  }
  if (!isLt5M) {
    ElMessage.error('单张图片不能超过 5MB')
    return false
  }
  return true
}

const onUploadSuccess = (resp, uploadFile) => {
  if (resp.code === 200 || resp.data?.url) {
    const url = resp.data?.url || resp.url || resp.data
    form.images.push(url)
    uploadFile.url = url
  } else {
    ElMessage.error(resp.message || '上传失败')
  }
}

const onUploadRemove = (uploadFile) => {
  const url = uploadFile.url
  const idx = form.images.indexOf(url)
  if (idx >= 0) form.images.splice(idx, 1)
}

const fetchOrder = async () => {
  try {
    const id = route.params.id || route.query.order_id
    if (!id) {
      order.value = null
      return
    }
    const response = await api.get(`/orders/${id}`)
    order.value = response.data.data
  } catch (error) {
    console.error('Fetch order error:', error)
    order.value = null
  } finally {
    loading.value = false
  }
}

const goBack = () => {
  if (order.value) router.push(`/orders/${order.value.id}`)
  else router.push('/user-center/orders')
}

const submitReview = async () => {
  submitting.value = true
  try {
    const payload = {
      order_id: order.value.id,
      score: form.score,
      item_score: form.item_scores,
      content: form.content,
      images: form.images
    }
    await api.post('/reviews', payload)
    ElMessage.success('评价提交成功，感谢您的反馈')
    setTimeout(() => {
      router.push(`/orders/${order.value.id}`)
    }, 1200)
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '提交失败，请重试')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  if (!authStore.isAuthenticated) {
    ElMessage.warning('请先登录')
    router.replace('/login')
    return
  }
  fetchOrder()
})
</script>

<style scoped>
.review-create-page {
  max-width: 1200px;
  margin: 0 auto;
  padding: 24px 16px 80px;
}

.section-card {
  border-radius: 8px;
}

.mb-4 {
  margin-bottom: 16px;
}

.mb-6 {
  margin-bottom: 24px;
}

.mb-2 {
  margin-bottom: 8px;
}

.ml-2 {
  margin-left: 8px;
}

.ml-3 {
  margin-left: 12px;
}

.mr-1 {
  margin-right: 4px;
}

.card-title {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
  display: inline-flex;
  align-items: center;
}

.card-header-flex {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.text-red {
  color: #ef4444;
  font-weight: 600;
}

.text-gray-400 {
  color: #9ca3af;
}

.text-gray-500 {
  color: #6b7280;
}

.text-sm {
  font-size: 12px;
}

.sticky {
  position: sticky;
  top: 24px;
}

/* 订单快照 */
.order-snapshot {
  display: flex;
  gap: 14px;
}

.snapshot-cover {
  width: 80px;
  height: 80px;
  border-radius: 6px;
  flex-shrink: 0;
}

.snapshot-info {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 6px;
  justify-content: center;
}

.snapshot-name {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
}

.snapshot-meta {
  font-size: 12px;
  color: #6b7280;
}

.seller-info {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
}

.seller-name {
  color: #4b5563;
}

/* 评分区域 */
.score-section {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 12px 0;
}

.score-title {
  font-size: 14px;
  color: #6b7280;
  margin-bottom: 10px;
}

.sub-scores {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.sub-score-item {
  display: flex;
  align-items: center;
  gap: 12px;
}

.sub-label {
  width: 110px;
  text-align: right;
  font-size: 14px;
  color: #606266;
}

.sub-score-text {
  font-size: 12px;
  color: #9ca3af;
}

.upload-tip {
  line-height: 1.6;
}

/* 评价说明 */
.notice-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  font-size: 13px;
  color: #4b5563;
  line-height: 1.6;
}

.notice-item {
  display: flex;
  align-items: flex-start;
  gap: 8px;
}

.n-icon {
  flex-shrink: 0;
  margin-top: 2px;
  font-size: 16px;
}

.summary-box {
  padding: 14px;
  background: #f9fafb;
  border-radius: 8px;
}

.summary-title {
  font-size: 13px;
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 12px;
}

.summary-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 6px 0;
  font-size: 13px;
  color: #6b7280;
}
</style>
