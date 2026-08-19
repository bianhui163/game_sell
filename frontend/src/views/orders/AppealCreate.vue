<template>
  <div class="appeal-create-page" v-loading="loading">
    <el-breadcrumb separator=">" class="mb-4">
      <el-breadcrumb-item :to="{ path: '/user-center/orders' }">我的订单</el-breadcrumb-item>
      <el-breadcrumb-item v-if="order" :to="{ path: `/orders/${order.id}` }">订单详情</el-breadcrumb-item>
      <el-breadcrumb-item>发起申诉</el-breadcrumb-item>
    </el-breadcrumb>

    <el-empty v-if="!loading && !order" description="订单信息不存在" />

    <template v-else-if="order">
      <el-row :gutter="24">
        <el-col :xs="24" :md="16">
          <!-- 申诉表单 -->
          <el-card shadow="never" class="section-card">
            <template #header>
              <span class="card-title">发起交易申诉</span>
            </template>
            <el-form
              ref="formRef"
              :model="form"
              :rules="rules"
              label-width="110px"
              label-position="right"
            >
              <el-form-item label="关联订单">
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
                    </div>
                    <el-tag size="small" :type="getStatusType(order.status)">
                      {{ getStatusText(order.status) }}
                    </el-tag>
                  </div>
                </div>
              </el-form-item>

              <el-form-item label="申诉类型" prop="appeal_type">
                <el-radio-group v-model="form.appeal_type">
                  <el-radio
                    v-for="t in appealTypes"
                    :key="t.value"
                    :value="t.value"
                    border
                  >
                    {{ t.label }}
                  </el-radio>
                </el-radio-group>
              </el-form-item>

              <el-form-item label="申诉原因" prop="reason">
                <el-input
                  v-model="form.reason"
                  type="textarea"
                  :rows="5"
                  maxlength="500"
                  show-word-limit
                  placeholder="请详细描述您遇到的问题，包括时间、经过、与卖家沟通情况等，以便平台快速核实处理"
                />
              </el-form-item>

              <el-form-item label="期望处理">
                <el-radio-group v-model="form.expected">
                  <el-radio :value="1" border>全额退款</el-radio>
                  <el-radio :value="2" border>部分退款</el-radio>
                  <el-radio :value="3" border>继续履行订单</el-radio>
                  <el-radio :value="4" border>其他处理方式</el-radio>
                </el-radio-group>
              </el-form-item>

              <el-form-item v-if="form.expected === 2" label="期望退款金额">
                <el-input-number
                  v-model="form.expected_amount"
                  :min="0"
                  :max="Number(order.pay_amount)"
                  :step="10"
                  :precision="2"
                  size="large"
                />
                <span class="ml-2 text-gray-400 text-sm">最高可退 ¥{{ order.pay_amount }}</span>
              </el-form-item>

              <el-form-item label="举证材料">
                <div class="upload-tip mb-2 text-sm text-gray-500">
                  请上传相关截图证据（聊天记录、账号现状、验号报告差异等），最多9张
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

              <el-form-item>
                <el-button
                  type="primary"
                  size="large"
                  :loading="submitting"
                  :disabled="!canSubmit"
                  @click="submitAppeal"
                >
                  {{ submitting ? '提交中...' : '提交申诉申请' }}
                </el-button>
                <el-button size="large" @click="goBack">取消</el-button>
              </el-form-item>
            </el-form>
          </el-card>
        </el-col>

        <el-col :xs="24" :md="8">
          <!-- 申诉须知 -->
          <el-card shadow="never" class="section-card sticky">
            <template #header>
              <span class="card-title">
                <el-icon class="mr-1"><InfoFilled /></el-icon>
                申诉须知
              </span>
            </template>
            <div class="notice-list">
              <div class="notice-item">
                <el-icon class="n-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <span>平台将在收到申诉后 <b>24小时内</b> 介入处理</span>
              </div>
              <div class="notice-item">
                <el-icon class="n-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <span>处理期间请保持电话畅通，专员可能与您联系核实情况</span>
              </div>
              <div class="notice-item">
                <el-icon class="n-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <span>请准备完整的举证材料，越充分越有利于仲裁判断</span>
              </div>
              <div class="notice-item">
                <el-icon class="n-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <span>一般纠纷 <b>3个工作日内</b> 出仲裁结果，复杂纠纷最多7天</span>
              </div>
              <el-divider />
              <div class="contact-box">
                <div class="contact-title">紧急情况请联系客服</div>
                <div class="contact-item">
                  <el-icon color="#f59e0b"><Phone /></el-icon>
                  <span>客服热线：{{ site.phone }}</span>
                </div>
                <div class="contact-item">
                  <el-icon color="#07c160"><ChatDotRound /></el-icon>
                  <span>在线客服：9:00 - 22:00</span>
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
import { Plus, InfoFilled, Phone, ChatDotRound, CircleCheckFilled } from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'
import { useSiteStore } from '@/stores/site'

const site = useSiteStore()
site.fetchConfig()

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const loading = ref(true)
const submitting = ref(false)
const order = ref(null)
const formRef = ref(null)
const fileList = ref([])

const appealTypes = [
  { value: 1, label: '账号与描述不符' },
  { value: 2, label: '账号被找回' },
  { value: 3, label: '卖家欺诈' },
  { value: 4, label: '换绑失败' },
  { value: 5, label: '其他问题' }
]

const statusMap = {
  0: '待支付', 10: '待验号', 15: '验号通过', 16: '验号不符',
  20: '待换绑', 30: '待收货', 40: '已完成', 50: '申诉中',
  60: '已退款', 70: '已取消'
}
const statusTypeMap = {
  0: 'warning', 10: 'primary', 15: 'success', 16: 'danger',
  20: 'warning', 30: 'primary', 40: 'success', 50: 'danger',
  60: 'info', 70: 'info'
}
const getStatusText = (s) => statusMap[s] || '未知'
const getStatusType = (s) => statusTypeMap[s] || 'info'

const uploadUrl = computed(() => {
  // baseURL 已带 /api/v1，上传不重复加前缀
  return (import.meta.env.VITE_API_BASE_URL || '/api/v1') + '/upload'
})
const uploadHeaders = computed(() => ({
  Authorization: authStore.token ? `Bearer ${authStore.token}` : ''
}))

const form = reactive({
  appeal_type: null,
  reason: '',
  expected: 1,
  expected_amount: 0,
  evidence: []
})

const rules = {
  appeal_type: [{ required: true, message: '请选择申诉类型', trigger: 'change' }],
  reason: [
    { required: true, message: '请填写申诉原因', trigger: 'blur' },
    { min: 20, message: '申诉原因至少20字', trigger: 'blur' }
  ]
}

const canSubmit = computed(() => {
  return form.appeal_type && form.reason?.length >= 20
})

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
    form.evidence.push(url)
    uploadFile.url = url
  } else {
    ElMessage.error(resp.message || '上传失败')
  }
}

const onUploadRemove = (uploadFile) => {
  const url = uploadFile.url
  const idx = form.evidence.indexOf(url)
  if (idx >= 0) form.evidence.splice(idx, 1)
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

const submitAppeal = async () => {
  if (!formRef.value) return
  try {
    await formRef.value.validate()
  } catch {
    ElMessage.warning('请完善申诉信息后再提交')
    return
  }

  submitting.value = true
  try {
    const payload = {
      order_id: order.value.id,
      appeal_type: form.appeal_type,
      reason: form.reason,
      expected: form.expected,
      expected_amount: form.expected === 2 ? form.expected_amount : 0,
      evidence: form.evidence
    }
    await api.post('/appeals', payload)
    ElMessage.success('申诉提交成功，平台将尽快处理')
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
.appeal-create-page {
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

.mb-2 {
  margin-bottom: 8px;
}

.ml-2 {
  margin-left: 8px;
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

.text-red {
  color: #ef4444;
  font-weight: 600;
}

.text-gray-400 {
  color: #9ca3af;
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
  padding: 12px 14px;
  background: #f9fafb;
  border-radius: 8px;
  width: 100%;
}

.snapshot-cover {
  width: 72px;
  height: 72px;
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
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.snapshot-meta {
  font-size: 12px;
  color: #6b7280;
}

/* 上传提示 */
.upload-tip {
  line-height: 1.6;
}

/* 申诉须知 */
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

.contact-box {
  padding-top: 4px;
}

.contact-title {
  font-size: 13px;
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 10px;
}

.contact-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: #4b5563;
  padding: 4px 0;
}
</style>
