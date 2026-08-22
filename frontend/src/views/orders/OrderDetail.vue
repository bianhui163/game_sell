<template>
  <div class="order-detail-page" v-loading="loading">
    <el-empty v-if="!loading && !order" description="订单不存在" />

    <template v-else-if="order">
      <!-- 顶部面包屑 -->
      <el-breadcrumb separator=">" class="mb-4">
        <el-breadcrumb-item :to="{ path: '/user-center/orders' }">我的订单</el-breadcrumb-item>
        <el-breadcrumb-item>订单详情</el-breadcrumb-item>
      </el-breadcrumb>

      <!-- 订单状态 -->
      <el-card shadow="never" class="status-card">
        <div class="status-header">
          <h2 class="status-title">订单详情</h2>
          <el-tag :type="getStatusType(order.status)" size="large" effect="dark">
            {{ getStatusText(order.status) }}
          </el-tag>
        </div>

        <div class="order-no">订单号：{{ order.order_no }}</div>

        <el-steps
          :active="getStepIndex(order.status)"
          finish-status="success"
          align-center
          class="status-steps"
        >
          <el-step title="下单" />
          <el-step title="支付" />
          <el-step title="验号" />
          <el-step title="换绑" />
          <el-step title="完成" />
        </el-steps>
      </el-card>

      <el-row :gutter="20" class="mt-4">
        <el-col :xs="24" :md="16">
          <!-- 账号信息 -->
          <el-card shadow="never" class="mb-4">
            <template #header>
              <span class="card-title">账号信息</span>
            </template>
            <div class="account-info">
              <el-image
                :src="order.account?.cover_image"
                :alt="order.account?.game_name"
                fit="cover"
                class="account-cover"
              />
              <div class="account-detail">
                <h4 class="account-name">
                  {{ order.account?.game_name }} - {{ order.account?.role_name }}
                </h4>
                <el-descriptions :column="1" size="small" class="mt-2">
                  <el-descriptions-item label="游戏">
                    {{ order.account?.game_name }}
                  </el-descriptions-item>
                  <el-descriptions-item label="区服">
                    {{ order.account?.server_name }}
                  </el-descriptions-item>
                  <el-descriptions-item v-if="order.account?.rank" label="段位">
                    {{ order.account?.rank }}
                  </el-descriptions-item>
                  <el-descriptions-item v-if="order.account?.level" label="等级">
                    Lv.{{ order.account?.level }}
                  </el-descriptions-item>
                </el-descriptions>
              </div>
            </div>
          </el-card>

          <!-- 验号报告 -->
          <el-card v-if="order.inspect_report || order.inspect_status === 1" shadow="never" class="mb-4">
            <template #header>
              <span class="card-title">官方验号报告</span>
              <el-tag v-if="order.inspect_status === 1" type="success" size="small" effect="dark" class="ml-2">
                已验号
              </el-tag>
              <el-tag v-else-if="order.inspect_status === 2" type="danger" size="small" effect="dark" class="ml-2">
                验号不符
              </el-tag>
            </template>
            <el-result
              :icon="order.inspect_status === 1 ? 'success' : 'warning'"
              :title="order.inspect_status === 1 ? '验号通过' : '验号发现差异'"
              :sub-title="order.inspect_status === 1 ? '该账号已通过平台人工核验，信息真实有效' : '验号发现账号信息与描述存在差异，请联系客服或申请退款'"
            >
              <template #extra>
                <el-button type="primary" @click="viewInspectReport">
                  查看详细验号报告
                </el-button>
                <el-button v-if="order.inspect_status === 1" type="success" link @click="copyInspectNo">
                  复制验号编号
                </el-button>
              </template>
            </el-result>
            <el-descriptions v-if="order.inspect_report" :column="2" size="small" border class="mt-4">
              <el-descriptions-item label="验号编号">
                {{ order.inspect_report.inspect_no || order.order_no }}
              </el-descriptions-item>
              <el-descriptions-item label="验号时间">
                {{ formatTime(order.inspect_report.inspect_time) }}
              </el-descriptions-item>
              <el-descriptions-item label="验号员">
                {{ order.inspect_report.inspector || '平台官方验号员' }}
              </el-descriptions-item>
              <el-descriptions-item label="验号结果">
                <el-tag :type="order.inspect_report.result === 1 ? 'success' : 'warning'" size="small">
                  {{ order.inspect_report.result === 1 ? '一致通过' : '存在差异' }}
                </el-tag>
              </el-descriptions-item>
            </el-descriptions>
          </el-card>

          <!-- 换绑进度 -->
          <el-card v-if="order.status >= 20 && order.status < 50" shadow="never" class="mb-4">
            <template #header>
              <div class="card-header-flex">
                <span class="card-title">换绑进度</span>
                <el-tag size="small" :type="getBindingStatusType(bindingStep)">
                  {{ getBindingStatusText(bindingStep) }}
                </el-tag>
              </div>
            </template>
            <el-steps
              :active="bindingStep"
              finish-status="success"
              align-center
              class="binding-steps"
            >
              <el-step title="准备换绑" description="客服已介入，准备材料">
                <template #icon>
                  <el-icon :size="22"><Document /></el-icon>
                </template>
              </el-step>
              <el-step title="卖家配合" description="卖家提交换绑材料">
                <template #icon>
                  <el-icon :size="22"><User /></el-icon>
                </template>
              </el-step>
              <el-step title="买家配合" description="买家提供新绑定信息">
                <template #icon>
                  <el-icon :size="22"><Avatar /></el-icon>
                </template>
              </el-step>
              <el-step title="换绑进行中" description="三方验证变更信息">
                <template #icon>
                  <el-icon :size="22"><Refresh /></el-icon>
                </template>
              </el-step>
              <el-step title="换绑完成" description="所有绑定信息已变更">
                <template #icon>
                  <el-icon :size="22"><CircleCheckFilled /></el-icon>
                </template>
              </el-step>
            </el-steps>
            <el-alert
              v-if="bindingTip"
              type="info"
              :closable="false"
              show-icon
              class="mt-4"
              :title="bindingTip.title"
              :description="bindingTip.desc"
            />
            <div v-if="bindingLogs.length > 0" class="binding-logs mt-4">
              <div class="logs-title">换绑操作记录</div>
              <el-timeline>
                <el-timeline-item
                  v-for="(log, idx) in bindingLogs"
                  :key="idx"
                  :timestamp="formatTime(log.time)"
                  :type="log.status === 'success' ? 'success' : log.status === 'warning' ? 'warning' : 'primary'"
                  placement="top"
                >
                  <div class="log-content">
                    <b>{{ log.operator || '系统' }}：</b>{{ log.action }}
                    <span v-if="log.remark" class="log-remark">（{{ log.remark }}）</span>
                  </div>
                </el-timeline-item>
              </el-timeline>
            </div>
          </el-card>

          <!-- 交易双方 -->
          <el-card shadow="never">
            <template #header>
              <span class="card-title">交易双方</span>
            </template>
            <el-row :gutter="24">
              <el-col :span="12">
                <div class="party-label">买家</div>
                <div class="party-info">
                  <el-avatar :size="40" :src="order.buyer?.avatar">
                    {{ (order.buyer?.nickname || 'B')[0] }}
                  </el-avatar>
                  <span class="party-name">
                    {{ order.buyer?.nickname || order.buyer?.phone || '-' }}
                  </span>
                </div>
              </el-col>
              <el-col :span="12">
                <div class="party-label">卖家</div>
                <div class="party-info">
                  <el-avatar :size="40" :src="order.seller?.avatar">
                    {{ (order.seller?.nickname || 'S')[0] }}
                  </el-avatar>
                  <span class="party-name">
                    {{ order.seller?.nickname || order.seller?.phone || '-' }}
                  </span>
                </div>
              </el-col>
            </el-row>
          </el-card>
        </el-col>

        <el-col :xs="24" :md="8">
          <!-- 交易信息 -->
          <el-card shadow="never" class="mb-4">
            <template #header>
              <span class="card-title">交易信息</span>
            </template>
            <div class="fee-list">
              <div class="fee-row">
                <span>账号售价</span>
                <span>¥{{ order.order_amount }}</span>
              </div>
              <div v-if="order.inspect_fee > 0" class="fee-row">
                <span>验号服务费</span>
                <span>¥{{ order.inspect_fee }}</span>
              </div>
              <div v-if="order.compensate_fee > 0" class="fee-row">
                <span>包赔服务费</span>
                <span>¥{{ order.compensate_fee }}</span>
              </div>
              <el-divider class="my-2" />
              <div class="fee-row fee-total">
                <span>实付金额</span>
                <span class="price">¥{{ order.pay_amount }}</span>
              </div>
            </div>
          </el-card>

          <!-- 操作按钮 -->
          <el-card shadow="never">
            <template #header>
              <span class="card-title">操作</span>
            </template>
            <div class="action-buttons">
              <el-button
                v-if="order.status === 0"
                type="primary"
                size="large"
                class="w-full mb-2"
                @click="handlePay"
              >
                立即支付 ¥{{ order.pay_amount }}
              </el-button>

              <el-button
                v-if="order.status === 0"
                size="large"
                class="w-full mb-2"
                @click="handleCancel"
              >
                取消订单
              </el-button>

              <el-alert
                v-if="isSeller && order.status === 10"
                type="info"
                :closable="false"
                show-icon
                class="mb-2"
                title="待验号"
                description="平台验号员正在核验账号，请保持联系畅通，按客服指引配合提供信息。"
              />

              <el-button
                v-if="isSeller && order.status === 20"
                type="warning"
                size="large"
                class="w-full mb-2"
                @click="handleBindTransfer"
              >
                配合换绑
              </el-button>

              <el-button
                v-if="canRevealCredentials"
                type="success"
                size="large"
                class="w-full mb-2"
                :loading="credentialsLoading"
                @click="handleRevealCredentials"
              >
                查看账号密码
              </el-button>

              <el-button
                v-if="order.status === 30"
                type="success"
                size="large"
                class="w-full mb-2"
                @click="handleConfirm"
              >
                确认收货
              </el-button>

              <el-button
                v-if="[30, 40].includes(order.status)"
                size="large"
                class="w-full mb-2"
                @click="handleAppeal"
              >
                申请申诉
              </el-button>

              <el-button
                v-if="canClaimCompensate"
                type="danger"
                size="large"
                class="w-full mb-2"
                @click="handleCompensate"
              >
                申请包赔
              </el-button>

              <el-button
                v-if="[10, 16, 20].includes(order.status)"
                type="danger"
                size="large"
                class="w-full mb-2"
                @click="handleRefund"
              >
                申请退款
              </el-button>

              <!-- 卖家处理退款 -->
              <el-button
                v-if="currentUserId === order.seller_id && order.refund_status === 0"
                type="success"
                size="large"
                class="w-full mb-2"
                @click="handleApproveRefund"
              >
                同意退款
              </el-button>
              <el-button
                v-if="currentUserId === order.seller_id && order.refund_status === 0"
                type="danger"
                size="large"
                class="w-full mb-2"
                @click="handleRejectRefund"
              >
                拒绝退款
              </el-button>

              <el-button
                v-if="order.status === 40"
                type="warning"
                size="large"
                class="w-full mb-2"
                @click="handleReview"
              >
                去评价
              </el-button>

              <el-button
                size="large"
                class="w-full"
                @click="goToCustomerService"
              >
                联系客服
              </el-button>
            </div>
          </el-card>
        </el-col>
      </el-row>
    </template>

    <!-- 支付弹窗 -->
    <el-dialog
      v-model="showPayModal"
      title="选择支付方式"
      width="480px"
      :close-on-click-modal="false"
    >
      <div v-if="!pendingPayInfo" class="pay-channel-list">
        <div class="pay-channel-item" @click="payWithChannel(1)">
          <el-icon :size="24" color="#07c160"><ChatDotRound /></el-icon>
          <span class="channel-name">微信支付</span>
          <el-icon class="ml-auto"><ArrowRight /></el-icon>
        </div>
        <div class="pay-channel-item" @click="payWithChannel(2)">
          <el-icon :size="24" color="#1677ff"><Money /></el-icon>
          <span class="channel-name">支付宝</span>
          <el-icon class="ml-auto"><ArrowRight /></el-icon>
        </div>
        <div class="pay-channel-item" @click="payWithChannel(3)">
          <el-icon :size="24" color="#f56c6c"><Wallet /></el-icon>
          <span class="channel-name">余额支付</span>
          <el-icon class="ml-auto"><ArrowRight /></el-icon>
        </div>
      </div>
      <div v-else class="pending-pay">
        <p>请完成支付后点击「我已支付」</p>
        <p v-if="pendingPayInfo.pay_order_no" class="pay-no">支付单号：{{ pendingPayInfo.pay_order_no }}</p>
        <div class="pending-actions">
          <el-button v-if="pendingPayInfo.pay_url" type="primary" @click="openPayUrl">打开支付页</el-button>
          <el-button type="success" :loading="pollingPay" @click="pollPayStatus">我已支付</el-button>
          <el-button @click="resetPayDialog">重新选择</el-button>
        </div>
      </div>
    </el-dialog>

    <!-- 验号报告弹窗 -->
    <el-dialog v-model="inspectDialogVisible" title="详细验号报告" width="600px">
      <div v-loading="inspectLoading">
        <el-descriptions v-if="inspectReportData" :column="1" border size="small">
          <el-descriptions-item label="验号编号">
            {{ inspectReportData.inspect_no || order?.order_no }}
          </el-descriptions-item>
          <el-descriptions-item label="验号时间">
            {{ formatTime(inspectReportData.inspect_time) }}
          </el-descriptions-item>
          <el-descriptions-item label="验号员">
            {{ inspectReportData.inspector || '平台官方验号员' }}
          </el-descriptions-item>
          <el-descriptions-item label="验号结果">
            <el-tag :type="inspectReportData.result === 1 ? 'success' : 'warning'" size="small">
              {{ inspectReportData.result === 1 ? '一致通过' : '存在差异' }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item v-if="inspectReportData.skin_count !== undefined" label="皮肤数量">
            {{ inspectReportData.skin_count }}
          </el-descriptions-item>
          <el-descriptions-item v-if="inspectReportData.hero_count !== undefined" label="英雄数量">
            {{ inspectReportData.hero_count }}
          </el-descriptions-item>
          <el-descriptions-item v-if="inspectReportData.rank" label="段位">
            {{ inspectReportData.rank }}
          </el-descriptions-item>
          <el-descriptions-item v-if="inspectReportData.level" label="等级">
            {{ inspectReportData.level }}
          </el-descriptions-item>
          <el-descriptions-item v-if="inspectReportData.detail" label="验号详情">
            {{ inspectReportData.detail }}
          </el-descriptions-item>
          <el-descriptions-item v-if="inspectReportData.difference" label="差异说明">
            {{ inspectReportData.difference }}
          </el-descriptions-item>
        </el-descriptions>
        <el-empty v-else description="暂无验号报告数据" />
      </div>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  ChatDotRound, Money, Wallet, ArrowRight, Document, User, Avatar,
  Refresh, CircleCheckFilled
} from '@element-plus/icons-vue'
import api from '@/utils/api'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const currentUserId = computed(() => authStore.user?.id)
const order = ref(null)
const isSeller = computed(() => currentUserId.value && order.value && currentUserId.value === order.value.seller_id)
const isBuyer = computed(() => currentUserId.value && order.value && currentUserId.value === order.value.buyer_id)
const canClaimCompensate = computed(() => {
  if (!order.value || !isBuyer.value) return false
  const fee = Number(order.value.compensate_fee || 0)
  return fee > 0 && [40, 50].includes(order.value.status)
})

const isAdmin = computed(() => Number(authStore.user?.role) === 3)
const canRevealCredentials = computed(() => {
  if (!order.value || Number(order.value.pay_status) !== 1) return false
  const status = Number(order.value.status)
  if (isAdmin.value) {
    return [10, 15, 16, 20, 30, 40, 50].includes(status)
  }
  if (isBuyer.value) {
    return [20, 30, 40].includes(status)
  }
  return false
})
const credentialsLoading = ref(false)

const handleRevealCredentials = async () => {
  try {
    await ElMessageBox.confirm(
      '账号密码仅用于本订单交割，请勿泄露。查看行为将被审计记录。',
      '查看账号密码',
      { type: 'warning', confirmButtonText: '确认查看', cancelButtonText: '取消' }
    )
  } catch {
    return
  }
  credentialsLoading.value = true
  try {
    const res = await api.get(`/orders/${route.params.id}/credentials`)
    const data = res.data?.data || {}
    await ElMessageBox.alert(
      `游戏：${data.game_name || '-'}\n区服：${data.server_name || '-'}\n角色：${data.role_name || '-'}\n密码：${data.password || '-'}`,
      '账号凭证',
      { confirmButtonText: '已抄录' }
    )
  } catch (e) {
    ElMessage.error(e.response?.data?.message || '获取凭证失败')
  } finally {
    credentialsLoading.value = false
  }
}

const loading = ref(true)
const showPayModal = ref(false)
const pendingPayInfo = ref(null)
const pollingPay = ref(false)
let payPollTimer = null
const inspectDialogVisible = ref(false)
const inspectLoading = ref(false)
const inspectReportData = ref(null)

const statusMap = {
  0: '待支付',
  10: '待验号',
  15: '验号通过',
  16: '验号不符',
  20: '待换绑',
  30: '待收货',
  40: '已完成',
  50: '申诉中',
  60: '已退款',
  70: '已取消'
}

const statusTypeMap = {
  0: 'warning',
  10: 'primary',
  15: 'success',
  16: 'danger',
  20: 'warning',
  30: 'primary',
  40: 'success',
  50: 'danger',
  60: 'info',
  70: 'info'
}

const getStatusText = (status) => statusMap[status] || '未知'
const getStatusType = (status) => statusTypeMap[status] || 'info'

const getStepIndex = (status) => {
  if (status >= 40) return 4
  if (status >= 30) return 3
  if (status >= 20) return 2
  if (status >= 10) return 1
  if (status >= 0) return 0
  return 0
}

const fetchOrder = async () => {
  try {
    const response = await api.get(`/orders/${route.params.id}`)
    order.value = response.data.data
  } catch (error) {
    console.error('Fetch order error:', error)
    order.value = null
  } finally {
    loading.value = false
  }
}

const handlePay = () => {
  pendingPayInfo.value = null
  showPayModal.value = true
}

const resetPayDialog = () => {
  stopPayPoll()
  pendingPayInfo.value = null
}

const openPayUrl = () => {
  if (pendingPayInfo.value?.pay_url) {
    window.open(pendingPayInfo.value.pay_url, '_blank')
  }
}

const stopPayPoll = () => {
  if (payPollTimer) {
    clearInterval(payPollTimer)
    payPollTimer = null
  }
}

const pollPayStatus = async () => {
  const orderNo = order.value?.order_no
  if (!orderNo) return
  pollingPay.value = true
  try {
    const res = await api.get(`/pay/query/${orderNo}`)
    const data = res.data?.data || {}
    if (Number(data.pay_status) === 1) {
      ElMessage.success('支付成功')
      showPayModal.value = false
      pendingPayInfo.value = null
      stopPayPoll()
      fetchOrder()
      return
    }
    ElMessage.info('尚未检测到支付结果，请完成支付后重试')
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '查询失败')
  } finally {
    pollingPay.value = false
  }
}

const startPayPoll = () => {
  stopPayPoll()
  payPollTimer = setInterval(() => {
    pollPayStatus()
  }, 3000)
}

const payWithChannel = async (channel) => {
  try {
    let payPassword
    if (channel === 3) {
      try {
        const { value } = await ElMessageBox.prompt('请输入支付密码', '余额支付', {
          confirmButtonText: '确认支付',
          cancelButtonText: '取消',
          inputType: 'password',
          inputPlaceholder: '支付密码',
          inputValidator: (v) => (!!v && String(v).length >= 6) || '请输入至少6位支付密码'
        })
        payPassword = value
      } catch {
        return
      }
    }

    const payload = { pay_channel: channel }
    if (payPassword) payload.pay_password = payPassword

    const response = await api.post(`/orders/${route.params.id}/pay`, payload)
    const data = response.data?.data || {}

    if (channel === 3 || Number(data.pay_status) === 1) {
      ElMessage.success('支付成功')
      showPayModal.value = false
      pendingPayInfo.value = null
      fetchOrder()
      return
    }

    pendingPayInfo.value = data
    if (data.pay_url) {
      window.open(data.pay_url, '_blank')
    } else if (data.qr_code) {
      ElMessage.info('请使用返回的二维码完成支付')
    }
    startPayPoll()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '支付失败')
  }
}

const handleCancel = async () => {
  try {
    await ElMessageBox.confirm('确定要取消该订单吗？', '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
  } catch {
    return
  }
  try {
    await api.post(`/orders/${route.params.id}/cancel`)
    ElMessage.success('订单已取消')
    fetchOrder()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '取消失败')
  }
}

const handleConfirm = async () => {
  try {
    await ElMessageBox.confirm(
      '确认收货后资金将打给卖家，请确保已验证账号无误。确定要确认收货吗？',
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }
    )
  } catch {
    return
  }
  try {
    await api.post(`/orders/${route.params.id}/confirm`)
    ElMessage.success('已确认收货')
    fetchOrder()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '确认失败')
  }
}

const handleAppeal = () => {
  router.push(`/orders/${route.params.id}/appeal`)
}

const handleBindTransfer = () => {
  router.push(`/orders/${route.params.id}/bind-transfer`)
}

const handleCompensate = () => {
  router.push(`/orders/${route.params.id}/compensate`)
}

const handleRefund = async () => {
  try {
    const { value: reason } = await ElMessageBox.prompt('请输入退款原因', '申请退款', {
      confirmButtonText: '提交',
      cancelButtonText: '取消',
      inputType: 'textarea',
      inputPlaceholder: '请详细描述退款原因（不少于10字）',
      inputValidator: (val) => (val && val.length >= 10) || '退款原因不少于10字'
    })
    await api.post(`/orders/${route.params.id}/refund-request`, { reason })
    ElMessage.success('退款申请已提交，等待卖家处理')
    fetchOrder()
  } catch (error) {
    if (error !== 'cancel' && error?.toString() !== 'cancel') {
      ElMessage.error(error.response?.data?.message || '提交失败')
    }
  }
}

const handleApproveRefund = async () => {
  try {
    await ElMessageBox.confirm('同意退款后，订单金额将原路退回买家，且不可撤销。确认同意？', '同意退款', {
      confirmButtonText: '确认同意',
      cancelButtonText: '取消',
      type: 'warning'
    })
    await api.post(`/orders/${route.params.id}/refund-approve`)
    ElMessage.success('已同意退款')
    fetchOrder()
  } catch (error) {
    if (error !== 'cancel' && error?.toString() !== 'cancel') {
      ElMessage.error(error.response?.data?.message || '操作失败')
    }
  }
}

const handleRejectRefund = async () => {
  try {
    const { value: reason } = await ElMessageBox.prompt('请输入拒绝退款的原因', '拒绝退款', {
      confirmButtonText: '提交',
      cancelButtonText: '取消',
      inputType: 'textarea',
      inputPlaceholder: '请说明拒绝退款的原因',
      inputValidator: (val) => (val && val.length >= 5) || '原因不少于5字'
    })
    await api.post(`/orders/${route.params.id}/refund-reject`, { reason })
    ElMessage.success('已拒绝退款，买家可发起申诉')
    fetchOrder()
  } catch (error) {
    if (error !== 'cancel' && error?.toString() !== 'cancel') {
      ElMessage.error(error.response?.data?.message || '操作失败')
    }
  }
}

const handleReview = () => {
  router.push(`/orders/${route.params.id}/review`)
}

const goToCustomerService = () => {
  router.push('/user-center/tickets')
}

const viewInspectReport = async () => {
  inspectDialogVisible.value = true
  inspectLoading.value = true
  try {
    const res = await api.get(`/inspect/report/${route.params.id}`)
    inspectReportData.value = res.data.data || null
  } catch (e) {
    console.error('Fetch inspect report error:', e)
    inspectReportData.value = order.value?.inspect_report || null
  } finally {
    inspectLoading.value = false
  }
}

const copyInspectNo = async () => {
  const no = order.value?.inspect_report?.inspect_no || order.value?.order_no
  if (no) {
    try {
      await navigator.clipboard.writeText(no)
      ElMessage.success('验号编号已复制')
    } catch {
      ElMessage.info(`验号编号：${no}`)
    }
  }
}

const formatTime = (t) => {
  if (!t) return '-'
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  return d.toLocaleString('zh-CN', { hour12: false })
}

// 换绑进度
const bindingStep = computed(() => {
  const status = order.value?.status
  const bindStatus = order.value?.bind_status
  const hasBindTransfer = !!order.value?.bind_transfer
  // el-steps active: 0准备 1卖家配合 2买家配合 3进行中 4完成(=5标记全部完成)
  if (status >= 30 || bindStatus === 2) return 5
  if (bindStatus === 1 && hasBindTransfer) return 3
  if (bindStatus === 1) return 1
  // bindStatus === 0，待换绑
  return 0
})

const bindingStatusMap = {
  0: { text: '准备换绑', type: 'primary' },
  1: { text: '卖家配合中', type: 'warning' },
  2: { text: '卖家配合中', type: 'warning' },
  3: { text: '换绑进行中', type: 'primary' },
  4: { text: '换绑进行中', type: 'primary' },
  5: { text: '换绑完成', type: 'success' }
}
const getBindingStatusText = (s) => bindingStatusMap[s]?.text || '进行中'
const getBindingStatusType = (s) => bindingStatusMap[s]?.type || 'primary'

// 换绑操作记录：基于订单时间字段与 bindTransfer 构造
const bindingLogs = computed(() => {
  const logs = []
  const o = order.value
  if (!o) return logs
  if (o.inspect_time) {
    logs.push({ time: o.inspect_time, operator: '验号员', action: '验号通过，订单进入换绑流程', status: 'success' })
  }
  if (o.bind_transfer) {
    logs.push({ time: o.bind_transfer.create_time, operator: '卖家', action: '卖家已提交换绑材料' + (o.bind_transfer.bind_method ? `（方式：${bindMethodText(o.bind_transfer.bind_method)}）` : ''), status: 'primary' })
  }
  if (o.bind_time) {
    logs.push({ time: o.bind_time, operator: '系统', action: '换绑完成，等待买家确认收货', status: 'success' })
  }
  if (o.complete_time) {
    logs.push({ time: o.complete_time, operator: '买家', action: '买家已确认收货，交易完成', status: 'success' })
  }
  return logs
})

const bindMethodText = (m) => ({ 1: '手机号', 2: '邮箱', 3: '官方客服' }[m] || '未知')

const bindingTip = computed(() => {
  const s = bindingStep.value
  const tips = {
    1: {
      title: '请耐心等待',
      desc: '平台客服正在处理您的换绑申请，预计10分钟内介入，请保持电话畅通。'
    },
    2: {
      title: '等待卖家配合',
      desc: '客服已联系卖家提交换绑材料，卖家通常会在2小时内响应，请耐心等待。'
    },
    3: {
      title: '需要您的配合',
      desc: '请您提供未绑定过该游戏的新手机号、邮箱，客服会在工单中发送具体操作指引。'
    },
    4: {
      title: '换绑进行中',
      desc: '正在完成三方信息核验与变更，请耐心等待，期间请勿登录账号或修改密码。'
    },
    5: null
  }
  return tips[s] || null
})

onMounted(() => {
  fetchOrder()
})

onUnmounted(() => {
  stopPayPoll()
})
</script>

<style scoped>
.order-detail-page {
  max-width: 1200px;
  margin: 0 auto;
  padding: 24px 16px;
}

.status-card,
.mb-4 {
  border-radius: 8px;
}

.status-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.status-title {
  font-size: 18px;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}

.order-no {
  color: #6b7280;
  font-size: 13px;
  margin-bottom: 16px;
}

.status-steps {
  padding: 16px 0 0;
}

.card-title {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
}

.account-info {
  display: flex;
  gap: 16px;
}

.account-cover {
  width: 140px;
  height: 140px;
  border-radius: 6px;
  flex-shrink: 0;
}

.account-detail {
  flex: 1;
  min-width: 0;
}

.account-name {
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}

.party-label {
  font-size: 13px;
  color: #9ca3af;
  margin-bottom: 8px;
}

.party-info {
  display: flex;
  align-items: center;
  gap: 10px;
}

.party-name {
  font-size: 14px;
  font-weight: 500;
  color: #1f2937;
}

.fee-list {
  font-size: 14px;
  color: #374151;
}

.fee-row {
  display: flex;
  justify-content: space-between;
  padding: 6px 0;
}

.fee-total {
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
}

.price {
  color: #ef4444;
  font-size: 18px;
}

.action-buttons {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.pay-channel-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.pending-pay {
  text-align: center;
  padding: 8px 0;
}

.pending-pay .pay-no {
  font-size: 12px;
  color: #909399;
  margin: 8px 0 16px;
}

.pending-actions {
  display: flex;
  justify-content: center;
  gap: 8px;
  flex-wrap: wrap;
}

.pay-channel-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 16px;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.pay-channel-item:hover {
  border-color: #409eff;
  background: #f0f9ff;
}

.channel-name {
  font-size: 15px;
  font-weight: 500;
  color: #1f2937;
}

.w-full {
  width: 100%;
}

.ml-2 {
  margin-left: 8px;
}

.mt-4 {
  margin-top: 16px;
}

.card-header-flex {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.binding-steps {
  padding: 12px 0 8px;
}

.binding-logs {
  border-top: 1px dashed #e5e7eb;
  padding-top: 16px;
}

.logs-title {
  font-size: 13px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 12px;
}

.log-content {
  font-size: 13px;
  color: #374151;
  line-height: 1.6;
}

.log-remark {
  color: #6b7280;
  font-size: 12px;
}
</style>
