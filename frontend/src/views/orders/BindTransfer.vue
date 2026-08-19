<template>
  <div class="bind-page">
    <div class="page-header">
      <el-button :icon="ArrowLeft" @click="$router.back()">返回</el-button>
      <h2 class="page-title">配合换绑</h2>
    </div>

    <!-- 换绑进度 -->
    <el-card shadow="never" class="mb-4" v-if="order">
      <template #header><span class="card-title">换绑进度</span></template>
      <el-steps :active="currentStep" finish-status="success" align-center>
        <el-step title="发起换绑" :description="formatTime(order.inspect_time)" />
        <el-step title="卖家配合" :description="bindInfo.seller_confirmed ? '已配合' : '待配合'" />
        <el-step title="买家配合" :description="bindInfo.buyer_confirmed ? '已配合' : '待配合'" />
        <el-step title="平台审核" description="平台确认换绑完成" />
        <el-step title="换绑完成" :description="order.bind_time ? formatTime(order.bind_time) : ''" />
      </el-steps>

      <el-alert
        v-if="order.status === 20 && !bindInfo.seller_confirmed"
        type="warning"
        :closable="false"
        class="mt-4"
      >
        <template #title>
          <strong>请尽快配合换绑操作！</strong>
          请在24小时内提交换绑所需信息，逾期系统将自动退款给买家并扣除您的信用分。
        </template>
      </el-alert>
    </el-card>

    <!-- 订单信息 -->
    <el-card shadow="never" class="mb-4" v-if="order">
      <template #header><span class="card-title">订单信息</span></template>
      <el-descriptions :column="3" border>
        <el-descriptions-item label="订单号">{{ order.order_no }}</el-descriptions-item>
        <el-descriptions-item label="游戏">{{ order.account?.game_name }}</el-descriptions-item>
        <el-descriptions-item label="区服">{{ order.account?.server_name }}</el-descriptions-item>
        <el-descriptions-item label="买家">{{ order.buyer?.nickname || '-' }}</el-descriptions-item>
        <el-descriptions-item label="成交金额">¥{{ order.pay_amount }}</el-descriptions-item>
        <el-descriptions-item label="下单时间">{{ formatTime(order.create_time) }}</el-descriptions-item>
      </el-descriptions>
    </el-card>

    <!-- 卖家配合换绑表单 -->
    <el-card shadow="never" v-loading="loading">
      <template #header><span class="card-title">换绑信息提交</span></template>

      <div v-if="bindInfo.seller_confirmed" class="confirmed-box">
        <el-result icon="success" title="您已提交换绑信息" sub-title="请等待买家配合完成换绑">
          <template #extra>
            <el-button type="primary" @click="$router.push(`/orders/${route.params.id}`)">查看订单详情</el-button>
          </template>
        </el-result>
      </div>

      <el-form v-else ref="formRef" :model="form" :rules="rules" label-width="140px" size="default">
        <el-form-item label="当前绑定手机号" prop="current_phone">
          <el-input v-model="form.current_phone" placeholder="请输入账号当前绑定的手机号" style="width: 240px" />
        </el-form-item>

        <el-form-item label="当前绑定邮箱" prop="current_email">
          <el-input v-model="form.current_email" placeholder="请输入账号当前绑定的邮箱（如有）" style="width: 240px" />
        </el-form-item>

        <el-form-item label="换绑方式" prop="bind_method">
          <el-radio-group v-model="form.bind_method">
            <el-radio :value="1">手机号换绑</el-radio>
            <el-radio :value="2">邮箱换绑</el-radio>
            <el-radio :value="3">官方客服换绑</el-radio>
          </el-radio-group>
        </el-form-item>

        <el-form-item label="换绑所需材料说明" prop="bind_guide">
          <el-input
            v-model="form.bind_guide"
            type="textarea"
            :rows="4"
            placeholder="请详细说明买家需要准备的材料和操作步骤，例如：1.准备新手机号 2.登录游戏官网 3.进入账号设置 4.点击更换绑定..."
            maxlength="500"
            show-word-limit
          />
        </el-form-item>

        <el-form-item label="换绑验证码/密码" prop="verify_code">
          <el-input v-model="form.verify_code" placeholder="如需验证码或密码请填写" style="width: 240px" />
          <span class="form-hint">用于买家完成换绑操作</span>
        </el-form-item>

        <el-form-item label="注意事项" prop="notice">
          <el-input
            v-model="form.notice"
            type="textarea"
            :rows="3"
            placeholder="需要买家注意的事项（选填）"
            maxlength="200"
            show-word-limit
          />
        </el-form-item>

        <el-form-item>
          <el-button type="primary" size="large" :loading="submitting" @click="handleSubmit">
            提交换绑信息
          </el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <!-- 换绑操作日志 -->
    <el-card shadow="never" class="mt-4" v-if="logs.length > 0">
      <template #header><span class="card-title">换绑操作日志</span></template>
      <el-timeline>
        <el-timeline-item
          v-for="log in logs"
          :key="log.id"
          :timestamp="formatTime(log.create_time)"
          :type="log.type || 'primary'"
        >
          {{ log.content }}
        </el-timeline-item>
      </el-timeline>
    </el-card>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import { ArrowLeft } from '@element-plus/icons-vue'
import api from '@/utils/api'

const route = useRoute()
const router = useRouter()

const loading = ref(false)
const submitting = ref(false)
const formRef = ref(null)
const order = ref(null)
const bindInfo = ref({})
const logs = ref([])

const currentStep = computed(() => {
  // 换绑已完成（订单进入待确认或已完成）
  if (order.value?.bind_time || (order.value?.status >= 30 && order.value?.status < 50)) return 4
  // 平台审核中（bind_status=1 且卖家已提交）
  if (bindInfo.value.seller_confirmed && order.value?.bind_status === 1) return 3
  if (bindInfo.value.buyer_confirmed) return 2
  if (bindInfo.value.seller_confirmed) return 1
  return 0
})

const form = reactive({
  current_phone: '',
  current_email: '',
  bind_method: 1,
  bind_guide: '',
  verify_code: '',
  notice: ''
})

const rules = {
  current_phone: [{ required: true, message: '请输入当前绑定手机号', trigger: 'blur' }],
  bind_method: [{ required: true, message: '请选择换绑方式', trigger: 'change' }],
  bind_guide: [
    { required: true, message: '请填写换绑所需材料说明', trigger: 'blur' },
    { min: 10, message: '说明不少于10字', trigger: 'blur' }
  ]
}

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const fetchOrder = async () => {
  loading.value = true
  try {
    const res = await api.get(`/orders/${route.params.id}`)
    order.value = res.data.data
    // 从订单关联的 bind_transfer 提取换绑信息
    const bt = order.value.bind_transfer
    bindInfo.value = bt ? {
      seller_confirmed: !!bt.seller_confirmed,
      buyer_confirmed: !!bt.buyer_confirmed,
      bind_method: bt.bind_method,
      create_time: bt.create_time
    } : { seller_confirmed: false, buyer_confirmed: false }

    // 构造操作日志（基于订单时间线）
    const builtLogs = []
    if (order.value.inspect_time) {
      builtLogs.push({ id: 1, create_time: order.value.inspect_time, type: 'success', content: '验号通过，订单进入换绑流程' })
    }
    if (bt && bt.seller_confirmed) {
      builtLogs.push({ id: 2, create_time: bt.create_time, type: 'primary', content: '卖家已提交换绑材料' })
    }
    if (order.value.bind_time) {
      builtLogs.push({ id: 3, create_time: order.value.bind_time, type: 'success', content: '换绑完成，等待买家确认收货' })
    }
    logs.value = builtLogs

    // 预填当前绑定信息
    if (order.value.account) {
      form.current_phone = order.value.account.bind_phone || ''
      form.current_email = order.value.account.bind_email || ''
    }
  } catch (err) {
    ElMessage.error('获取订单信息失败')
    router.back()
  } finally {
    loading.value = false
  }
}

const handleSubmit = async () => {
  if (!formRef.value) return
  try {
    await formRef.value.validate()
  } catch { return }

  submitting.value = true
  try {
    await api.post(`/orders/${route.params.id}/bind-transfer`, {
      current_phone: form.current_phone,
      current_email: form.current_email,
      bind_method: form.bind_method,
      bind_guide: form.bind_guide,
      verify_code: form.verify_code,
      notice: form.notice
    })
    ElMessage.success('换绑信息已提交，等待买家配合')
    fetchOrder()
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '提交失败')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchOrder()
})
</script>

<style scoped>
.bind-page {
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

.card-title { font-weight: 600; font-size: 15px; }

.mb-4 { margin-bottom: 16px; }
.mt-4 { margin-top: 16px; }

.form-hint {
  margin-left: 12px;
  font-size: 13px;
  color: #9ca3af;
}

.confirmed-box {
  padding: 20px 0;
}
</style>
