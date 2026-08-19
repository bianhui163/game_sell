<template>
  <div class="claim-page">
    <div class="page-header">
      <el-button :icon="ArrowLeft" @click="$router.back()">返回</el-button>
      <h2 class="page-title">找回包赔赔付申请</h2>
    </div>

    <el-alert type="warning" :closable="false" class="mb-4">
      <template #title>
        <strong>包赔服务说明：</strong>
        账号在包赔期内被卖家找回，平台将按包赔方案先行赔付。请如实填写并上传有效举证材料，平台将在24小时内审核。
      </template>
    </el-alert>

    <!-- 订单信息卡 -->
    <el-card shadow="never" class="mb-4" v-if="order">
      <template #header><span class="card-title">订单信息</span></template>
      <el-descriptions :column="3" border>
        <el-descriptions-item label="订单号">{{ order.order_no }}</el-descriptions-item>
        <el-descriptions-item label="游戏">{{ order.account?.game_name }}</el-descriptions-item>
        <el-descriptions-item label="区服">{{ order.account?.server_name }}</el-descriptions-item>
        <el-descriptions-item label="成交金额">¥{{ order.pay_amount }}</el-descriptions-item>
        <el-descriptions-item label="包赔方案">
          <el-tag :type="compensateType === 7 ? 'warning' : 'danger'" size="small">
            {{ compensateType === 7 ? '7天找回包赔' : '15天找回包赔' }}
          </el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="包赔到期">
          <span :class="{ 'expired': isExpired }">{{ compensateDeadline }}</span>
        </el-descriptions-item>
      </el-descriptions>
    </el-card>

    <el-card shadow="never" v-loading="loading">
      <template #header><span class="card-title">赔付申请表</span></template>

      <el-form ref="formRef" :model="form" :rules="rules" label-width="120px" size="default">
        <el-form-item label="找回发现时间" prop="found_time">
          <el-date-picker
            v-model="form.found_time"
            type="datetime"
            placeholder="选择发现账号被找回的时间"
            format="YYYY-MM-DD HH:mm"
            value-format="YYYY-MM-DD HH:mm:00"
            style="width: 300px"
          />
        </el-form-item>

        <el-form-item label="找回情况描述" prop="description">
          <el-input
            v-model="form.description"
            type="textarea"
            :rows="5"
            placeholder="请详细描述发现账号被找回的经过，包括登录失败提示、与卖家沟通情况等（不少于20字）"
            maxlength="500"
            show-word-limit
          />
        </el-form-item>

        <el-form-item label="登录失败截图" prop="login_fail_screenshot">
          <el-upload
            v-model:file-list="loginFailFiles"
            action="#"
            list-type="picture-card"
            :auto-upload="false"
            :limit="5"
            accept="image/*"
            :on-exceed="() => ElMessage.warning('最多上传5张')"
          >
            <el-icon><Plus /></el-icon>
          </el-upload>
          <div class="upload-tip">上传登录失败、密码被改、账号异常等截图（至少1张）</div>
        </el-form-item>

        <el-form-item label="与卖家沟通记录" prop="chat_screenshot">
          <el-upload
            v-model:file-list="chatFiles"
            action="#"
            list-type="picture-card"
            :auto-upload="false"
            :limit="9"
            accept="image/*"
            :on-exceed="() => ElMessage.warning('最多上传9张')"
          >
            <el-icon><Plus /></el-icon>
          </el-upload>
          <div class="upload-tip">上传与卖家的聊天记录截图，证明账号被找回且卖家未配合处理</div>
        </el-form-item>

        <el-form-item label="实名信息截图" prop="id_screenshot">
          <el-upload
            v-model:file-list="idFiles"
            action="#"
            list-type="picture-card"
            :auto-upload="false"
            :limit="3"
            accept="image/*"
            :on-exceed="() => ElMessage.warning('最多上传3张')"
          >
            <el-icon><Plus /></el-icon>
          </el-upload>
          <div class="upload-tip">上传账号实名认证信息截图（如适用）</div>
        </el-form-item>

        <el-form-item label="期望赔付方式" prop="claim_type">
          <el-radio-group v-model="form.claim_type">
            <el-radio :value="1">全额退款</el-radio>
            <el-radio :value="2">部分退款（协商金额）</el-radio>
          </el-radio-group>
        </el-form-item>

        <el-form-item v-if="form.claim_type === 2" label="期望退款金额" prop="claim_amount">
          <el-input-number v-model="form.claim_amount" :min="1" :precision="2" :step="100" style="width: 200px" />
          <span class="form-hint">最高可赔付 ¥{{ maxClaimAmount }}</span>
        </el-form-item>

        <el-form-item label="联系电话" prop="contact_phone">
          <el-input v-model="form.contact_phone" placeholder="请输入联系电话" style="width: 200px" maxlength="11" />
        </el-form-item>

        <el-form-item>
          <el-checkbox v-model="form.agreement">
            我保证所提供信息真实有效，如有虚假愿承担法律责任
          </el-checkbox>
        </el-form-item>

        <el-form-item>
          <el-button
            type="primary"
            size="large"
            :loading="submitting"
            :disabled="!form.agreement || isExpired"
            @click="handleSubmit"
          >
            提交赔付申请
          </el-button>
          <span v-if="isExpired" class="expired-tip">包赔期已过，无法申请赔付</span>
        </el-form-item>
      </el-form>
    </el-card>

    <!-- 赔付流程说明 -->
    <el-card shadow="never" class="mt-4">
      <template #header><span class="card-title">赔付流程</span></template>
      <el-steps direction="vertical" :active="0">
        <el-step title="提交申请" description="填写赔付申请表并上传举证材料" />
        <el-step title="平台审核" description="平台在24小时内审核材料并联系双方核实" />
        <el-step title="先行赔付" description="审核通过后，平台先行垫付赔款到买家账户" />
        <el-step title="追偿卖家" description="平台向卖家追偿，扣除卖家保证金" />
      </el-steps>
    </el-card>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { ArrowLeft, Plus } from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const loading = ref(false)
const submitting = ref(false)
const formRef = ref(null)
const order = ref(null)

const loginFailFiles = ref([])
const chatFiles = ref([])
const idFiles = ref([])

const compensateType = computed(() => {
  // 优先使用订单存储的 compensate_type；无包赔时默认 7（仅用于展示）
  if (order.value?.compensate_type === 15) return 15
  if (order.value?.compensate_type === 7) return 7
  // 兼容旧订单：无类型字段时按费用占比推断
  const fee = Number(order.value?.compensate_fee || 0)
  const amount = Number(order.value?.order_amount || 0)
  if (fee > 0 && amount > 0) {
    const ratio = fee / amount
    return Math.abs(ratio - 0.05) < Math.abs(ratio - 0.03) ? 15 : 7
  }
  return 7
})

const compensateDeadline = computed(() => {
  if (!order.value?.complete_time) return '-'
  const d = new Date(order.value.complete_time)
  const days = compensateType.value === 15 ? 15 : 7
  d.setDate(d.getDate() + days)
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
})

const isExpired = computed(() => {
  if (!order.value?.complete_time) return false
  const d = new Date(order.value.complete_time)
  const days = compensateType.value === 15 ? 15 : 7
  d.setDate(d.getDate() + days)
  return Date.now() > d.getTime()
})

const maxClaimAmount = computed(() => {
  return order.value?.pay_amount || '0.00'
})

const form = reactive({
  found_time: '',
  description: '',
  claim_type: 1,
  claim_amount: 0,
  contact_phone: '',
  agreement: false
})

const rules = {
  found_time: [{ required: true, message: '请选择找回发现时间', trigger: 'change' }],
  description: [
    { required: true, message: '请描述找回情况', trigger: 'blur' },
    { min: 20, message: '描述不少于20字', trigger: 'blur' }
  ],
  claim_type: [{ required: true, message: '请选择赔付方式', trigger: 'change' }],
  contact_phone: [
    { required: true, message: '请输入联系电话', trigger: 'blur' },
    { pattern: /^1[3-9]\d{9}$/, message: '手机号格式不正确', trigger: 'blur' }
  ]
}

const uploadFiles = async (fileList) => {
  const urls = []
  for (const file of fileList) {
    if (file.url) { urls.push(file.url); continue }
    const formData = new FormData()
    formData.append('file', file.raw)
    const res = await api.post('/upload', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    if (res.data?.data?.url) urls.push(res.data.data.url)
  }
  return urls
}

const handleSubmit = async () => {
  if (!formRef.value) return
  try {
    await formRef.value.validate()
  } catch { return }

  if (loginFailFiles.value.length === 0) {
    ElMessage.warning('请至少上传1张登录失败截图')
    return
  }

  submitting.value = true
  try {
    const loginFailUrls = await uploadFiles(loginFailFiles.value)
    const chatUrls = await uploadFiles(chatFiles.value)
    const idUrls = await uploadFiles(idFiles.value)

    await api.post('/appeal', {
      order_id: route.params.id,
      appeal_type: 2,
      reason: form.description,
      expected: form.claim_type === 1 ? 1 : 2,
      expected_amount: form.claim_type === 2 ? form.claim_amount : null,
      found_time: form.found_time,
      contact_phone: form.contact_phone,
      evidence: [...loginFailUrls, ...chatUrls, ...idUrls],
      is_compensate_claim: true,
      compensate_type: compensateType.value
    })

    ElMessage.success('赔付申请已提交，平台将在24小时内审核')
    router.push('/user-center/appeals')
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '提交失败')
  } finally {
    submitting.value = false
  }
}

const fetchOrder = async () => {
  loading.value = true
  try {
    const res = await api.get(`/orders/${route.params.id}`)
    order.value = res.data.data
    // 联系电话取当前登录用户（买家）的手机号
    form.contact_phone = authStore.user?.phone || ''
  } catch (err) {
    ElMessage.error('获取订单信息失败')
    router.back()
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchOrder()
})
</script>

<style scoped>
.claim-page {
  max-width: 800px;
  margin: 0 auto;
  padding: 0 0 24px;
}

.page-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
}

.page-title {
  font-size: 20px;
  font-weight: 600;
  color: #303133;
  margin: 0;
}

.card-title {
  font-weight: 600;
  font-size: 15px;
}

.mb-4 { margin-bottom: 16px; }
.mt-4 { margin-top: 16px; }

.upload-tip {
  font-size: 12px;
  color: #9ca3af;
  margin-top: 4px;
}

.form-hint {
  margin-left: 12px;
  font-size: 13px;
  color: #9ca3af;
}

.expired {
  color: #ef4444;
  font-weight: 600;
}

.expired-tip {
  margin-left: 12px;
  font-size: 13px;
  color: #ef4444;
}

:deep(.el-upload--picture-card) {
  width: 100px;
  height: 100px;
}

:deep(.el-upload-list--picture-card .el-upload-list__item) {
  width: 100px;
  height: 100px;
}
</style>
