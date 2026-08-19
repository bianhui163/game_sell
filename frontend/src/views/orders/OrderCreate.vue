<template>
  <div class="order-create-page" v-loading="loading">
    <!-- 顶部面包屑 -->
    <el-breadcrumb separator=">" class="mb-4">
      <el-breadcrumb-item :to="{ path: '/' }">首页</el-breadcrumb-item>
      <el-breadcrumb-item :to="{ path: '/accounts' }">账号市场</el-breadcrumb-item>
      <el-breadcrumb-item v-if="account" :to="{ path: `/accounts/${account.id}` }">
        {{ account.game_name }}
      </el-breadcrumb-item>
      <el-breadcrumb-item>确认订单</el-breadcrumb-item>
    </el-breadcrumb>

    <el-empty v-if="!loading && !account" description="账号信息不存在" />

    <template v-else-if="account">
      <el-row :gutter="24">
        <!-- 左侧主区域 -->
        <el-col :xs="24" :md="16">
          <!-- 账号信息卡片 -->
          <el-card shadow="never" class="section-card mb-4">
            <template #header>
              <span class="card-title">账号信息</span>
            </template>
            <div class="account-info">
              <el-image
                :src="account.cover_image"
                :alt="account.game_name"
                fit="cover"
                class="account-cover"
              />
              <div class="account-detail">
                <h4 class="account-name">
                  {{ account.game_name }} · {{ account.server_name || '-' }} · {{ account.role_name || '-' }}
                </h4>
                <div class="account-tags mt-2">
                  <el-tag v-if="account.rank" type="warning" size="small" effect="light">
                    <el-icon><Trophy /></el-icon>
                    {{ account.rank }}
                  </el-tag>
                  <el-tag v-if="account.level" type="info" size="small" effect="light" class="ml-2">
                    Lv.{{ account.level }}
                  </el-tag>
                  <el-tag v-if="account.inspect_status === 1" type="success" size="small" effect="light" class="ml-2">
                    <el-icon><CircleCheckFilled /></el-icon>
                    已验号
                  </el-tag>
                </div>
                <el-descriptions :column="1" size="small" class="mt-3">
                  <el-descriptions-item label="卖家信用">
                    <el-rate :model-value="sellerCreditLevel" disabled show-text />
                    <span class="ml-2 text-gray-600">{{ account.seller?.credit_score ?? 0 }} 分</span>
                  </el-descriptions-item>
                  <el-descriptions-item label="累计成交">
                    {{ account.seller?.sales_count ?? 0 }} 单 · 好评率 {{ formatRate(account.seller?.review_rate) }}
                  </el-descriptions-item>
                </el-descriptions>
              </div>
            </div>
          </el-card>

          <!-- 增值服务选择 -->
          <el-card shadow="never" class="section-card mb-4">
            <template #header>
              <div class="card-header-flex">
                <span class="card-title">增值服务</span>
                <span class="text-xs text-gray-400">勾选后费用将计入订单总额</span>
              </div>
            </template>
            <div class="service-list">
              <div class="service-item" @click="toggleService('inspect')">
                <el-checkbox
                  v-model="service.inspect"
                  :disabled="account.inspect_status === 1"
                  @click.stop
                >
                  <div class="service-content">
                    <div class="service-header">
                      <span class="service-name">
                        <el-icon class="s-icon" color="#10b981"><Document /></el-icon>
                        官方验号服务
                      </span>
                      <span class="service-price">¥{{ inspectFee.toFixed(2) }}</span>
                    </div>
                    <div class="service-desc">
                      平台专业验号员登录核验，出具官方验号报告，货不对板全额退款
                      <span v-if="account.inspect_status === 1" class="text-success ml-2">（该账号已验号，默认包含）</span>
                    </div>
                  </div>
                </el-checkbox>
              </div>
              <div class="service-item" @click="toggleCompensate(7)">
                <el-checkbox v-model="service.compensate7" @click.stop @change="onCompensate7Change">
                  <div class="service-content">
                    <div class="service-header">
                      <span class="service-name">
                        <el-icon class="s-icon" color="#f59e0b"><Lock /></el-icon>
                        7天找回包赔
                      </span>
                      <span class="service-price">¥{{ compensate7Fee.toFixed(2) }}</span>
                    </div>
                    <div class="service-desc">
                      购买后7天内账号被卖家/原注册人找回，平台核实后全额赔付（售价 × 3%）
                    </div>
                  </div>
                </el-checkbox>
              </div>
              <div class="service-item" @click="toggleCompensate(15)">
                <el-checkbox v-model="service.compensate15" @click.stop @change="onCompensate15Change">
                  <div class="service-content">
                    <div class="service-header">
                      <span class="service-name">
                        <el-icon class="s-icon" color="#ef4444"><GoldMedal /></el-icon>
                        15天找回包赔
                      </span>
                      <span class="service-price">¥{{ compensate15Fee.toFixed(2) }}</span>
                    </div>
                    <div class="service-desc">
                      购买后15天内账号被卖家/原注册人找回，平台核实后全额赔付（售价 × 5%）
                    </div>
                  </div>
                </el-checkbox>
              </div>
            </div>
          </el-card>

          <!-- 交易保障说明 -->
          <el-card shadow="never" class="section-card mb-4">
            <template #header>
              <span class="card-title">交易保障</span>
            </template>
            <div class="guarantee-list">
              <div class="guarantee-item">
                <el-icon class="g-icon" color="#10b981"><CircleCheckFilled /></el-icon>
                <div class="g-text">
                  <div class="g-title">担保交易</div>
                  <div class="g-desc">资金进入平台托管账户，确认账号无误后再放款给卖家</div>
                </div>
              </div>
              <div class="guarantee-item">
                <el-icon class="g-icon" color="#3b82f6"><CircleCheckFilled /></el-icon>
                <div class="g-text">
                  <div class="g-title">资金安全</div>
                  <div class="g-desc">银行级资金存管，全程流水可查，保障交易资金安全</div>
                </div>
              </div>
              <div class="guarantee-item">
                <el-icon class="g-icon" color="#8b5cf6"><CircleCheckFilled /></el-icon>
                <div class="g-text">
                  <div class="g-title">换绑协助</div>
                  <div class="g-desc">专业客服全程指导手机号、邮箱、实名信息变更</div>
                </div>
              </div>
              <div class="guarantee-item">
                <el-icon class="g-icon" color="#f59e0b"><CircleCheckFilled /></el-icon>
                <div class="g-text">
                  <div class="g-title">售后仲裁</div>
                  <div class="g-desc">交易纠纷平台介入仲裁，7×24小时专业客服响应</div>
                </div>
              </div>
            </div>
          </el-card>

          <!-- 实名认证提示 -->
          <el-card v-if="!isRealNamed" shadow="never" class="section-card mb-4 realname-warn">
            <el-icon class="warn-icon" color="#f59e0b"><Warning /></el-icon>
            <div class="warn-content">
              <div class="warn-title">根据监管要求，下单前需完成实名认证</div>
              <div class="warn-desc">请前往个人中心完成「姓名 + 身份证号 + 人脸核验」实名认证后再下单</div>
            </div>
            <el-button type="primary" size="small" @click="goRealName">去实名</el-button>
          </el-card>
        </el-col>

        <!-- 右侧费用与支付 -->
        <el-col :xs="24" :md="8">
          <!-- 费用明细 -->
          <el-card shadow="never" class="section-card fee-card sticky">
            <template #header>
              <span class="card-title">费用明细</span>
            </template>
            <div class="fee-list">
              <div class="fee-row">
                <span class="fee-label">账号售价</span>
                <span class="fee-value">¥{{ Number(account.price).toFixed(2) }}</span>
              </div>
              <div v-if="service.inspect" class="fee-row">
                <span class="fee-label">官方验号服务费</span>
                <span class="fee-value">¥{{ inspectFee.toFixed(2) }}</span>
              </div>
              <div v-if="service.compensate7" class="fee-row">
                <span class="fee-label">7天包赔服务费</span>
                <span class="fee-value">¥{{ compensate7Fee.toFixed(2) }}</span>
              </div>
              <div v-if="service.compensate15" class="fee-row">
                <span class="fee-label">15天包赔服务费</span>
                <span class="fee-value">¥{{ compensate15Fee.toFixed(2) }}</span>
              </div>
              <div class="fee-row">
                <span class="fee-label">平台服务费</span>
                <span class="fee-value text-gray-400">¥0.00（含在售价中）</span>
              </div>
              <el-divider class="my-3" />
              <div class="fee-row total-row">
                <span class="fee-label">应付总额</span>
                <span class="total-price">¥{{ totalAmount.toFixed(2) }}</span>
              </div>
            </div>
          </el-card>

          <!-- 支付方式 -->
          <el-card shadow="never" class="section-card mt-4 sticky">
            <template #header>
              <span class="card-title">支付方式</span>
            </template>
            <div class="pay-channel-list">
              <div
                v-for="channel in payChannels"
                :key="channel.id"
                :class="['pay-channel-item', { active: payChannel === channel.id }]"
                @click="payChannel = channel.id"
              >
                <el-icon :size="26" :color="channel.color">
                  <component :is="channel.icon" />
                </el-icon>
                <div class="channel-info">
                  <div class="channel-name">{{ channel.name }}</div>
                  <div class="channel-desc">{{ channel.desc }}</div>
                </div>
                <el-radio :model-value="payChannel === channel.id" class="ml-auto" />
              </div>
              <div v-if="payChannel === 3" class="balance-info mt-2">
                <span>可用余额：</span>
                <span class="balance-amount">¥{{ userBalance.toFixed(2) }}</span>
                <el-tooltip v-if="userBalance < totalAmount" content="余额不足，请先充值或选择其他支付方式" placement="top">
                  <el-tag type="danger" size="small" class="ml-2">余额不足</el-tag>
                </el-tooltip>
                <el-button
                  v-if="userBalance < totalAmount"
                  type="primary"
                  size="small"
                  link
                  class="ml-2"
                  @click="goRecharge"
                >
                  去充值
                </el-button>
              </div>
            </div>

            <div class="agreement-check mt-4">
              <el-checkbox v-model="agreed">
                我已阅读并同意
                <a href="/help#agreement" class="link" target="_blank">《用户服务协议》</a>
                与
                <a href="/help#rules" class="link" target="_blank">《交易规则》</a>
              </el-checkbox>
            </div>

            <el-button
              type="primary"
              size="large"
              class="submit-btn mt-4"
              :disabled="submitting || !canSubmit"
              :loading="submitting"
              @click="submitOrder"
            >
              {{ submitting ? '提交中...' : `提交订单  支付 ¥${totalAmount.toFixed(2)}` }}
            </el-button>

            <div class="pay-tips mt-3">
              <el-icon class="tip-icon"><InfoFilled /></el-icon>
              <span>下单后30分钟未支付将自动取消，请尽快完成支付</span>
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
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  Trophy, CircleCheckFilled, Document, Lock, Warning, ChatDotRound,
  Money, Wallet, InfoFilled, GoldMedal
} from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const loading = ref(true)
const submitting = ref(false)
const account = ref(null)
const payChannel = ref(1)
const agreed = ref(false)
const userBalance = ref(0)

const service = reactive({
  inspect: false,
  compensate7: false,
  compensate15: false
})

const inspectFee = 9.90
const payChannels = [
  { id: 1, name: '微信支付', desc: '推荐使用，扫码即付', color: '#07c160', icon: ChatDotRound },
  { id: 2, name: '支付宝', desc: '支持花呗分期', color: '#1677ff', icon: Money },
  { id: 3, name: '平台余额', desc: '余额支付免手续费', color: '#f56c6c', icon: Wallet }
]

const isAuthenticated = computed(() => authStore.isAuthenticated)
const isRealNamed = computed(() => authStore.user?.is_real_name === 1 || authStore.user?.is_real_name === true)

const compensate7Fee = computed(() => Number(account.value?.price || 0) * 0.03)
const compensate15Fee = computed(() => Number(account.value?.price || 0) * 0.05)

const totalAmount = computed(() => {
  let total = Number(account.value?.price || 0)
  if (service.inspect) total += inspectFee
  if (service.compensate7) total += compensate7Fee.value
  if (service.compensate15) total += compensate15Fee.value
  return Math.round(total * 100) / 100
})

const sellerCreditLevel = computed(() => {
  const score = account.value?.seller?.credit_score ?? 0
  if (score >= 95) return 5
  if (score >= 85) return 4
  if (score >= 75) return 3
  if (score >= 65) return 2
  if (score >= 60) return 1
  return 0
})

const canSubmit = computed(() => {
  if (!agreed.value) return false
  if (!isRealNamed.value) return false
  if (payChannel.value === 3 && userBalance.value < totalAmount.value) return false
  return true
})

const formatRate = (rate) => {
  if (rate === null || rate === undefined || rate === '') return '100%'
  return `${Number(rate)}%`
}

const toggleService = (key) => {
  if (key === 'inspect' && account.value?.inspect_status === 1) return
  service[key] = !service[key]
}

const toggleCompensate = (days) => {
  if (days === 7) {
    service.compensate7 = !service.compensate7
    if (service.compensate7) service.compensate15 = false
  } else if (days === 15) {
    service.compensate15 = !service.compensate15
    if (service.compensate15) service.compensate7 = false
  }
}

const onCompensate7Change = (val) => {
  if (val) service.compensate15 = false
}
const onCompensate15Change = (val) => {
  if (val) service.compensate7 = false
}

const fetchAccount = async () => {
  try {
    const id = route.query.account_id
    if (!id) {
      account.value = null
      return
    }
    const response = await api.get(`/accounts/${id}`)
    account.value = response.data.data

    // 初始化服务勾选状态
    if (route.query.inspect === '1' || account.value?.inspect_status === 1) {
      service.inspect = true
    }
    if (route.query.compensate === '7') service.compensate7 = true
    if (route.query.compensate === '15') service.compensate15 = true
  } catch (error) {
    console.error('Fetch account error:', error)
    account.value = null
  } finally {
    loading.value = false
  }
}

const fetchBalance = async () => {
  if (!isAuthenticated.value) return
  try {
    const response = await api.get('/finance/balance')
    userBalance.value = Number(response.data.data?.balance || 0)
  } catch (error) {
    console.error('Fetch balance error:', error)
  }
}

const goRealName = () => {
  router.push('/user-center/profile')
}

const goRecharge = () => {
  router.push('/user-center/balance')
}

const submitOrder = async () => {
  if (!agreed.value) {
    ElMessage.warning('请先勾选并同意用户服务协议与交易规则')
    return
  }
  if (!isRealNamed.value) {
    ElMessage.warning('请先完成实名认证再下单')
    return
  }
  if (payChannel.value === 3 && userBalance.value < totalAmount.value) {
    ElMessage.warning('余额不足，请先充值或选择其他支付方式')
    return
  }

  try {
    await ElMessageBox.confirm(
      `确认提交订单？应付金额：¥${totalAmount.value.toFixed(2)}`,
      '提交订单确认',
      {
        confirmButtonText: '确认提交',
        cancelButtonText: '取消',
        type: 'info'
      }
    )
  } catch {
    return
  }

  submitting.value = true
  try {
    let compensateDays = 0
    if (service.compensate7) compensateDays = 7
    if (service.compensate15) compensateDays = 15

    const payload = {
      account_id: account.value.id,
      pay_channel: payChannel.value,
      inspect_fee: service.inspect ? inspectFee : 0,
      compensate_fee: service.compensate7 ? compensate7Fee.value : (service.compensate15 ? compensate15Fee.value : 0),
      compensate_type: service.compensate7 ? 7 : (service.compensate15 ? 15 : 0)
    }

    const response = await api.post('/orders', payload)
    const orderId = response.data.data?.id || response.data.data?.order_id

    ElMessage.success('订单创建成功')

    if (payChannel.value === 3) {
      // 余额支付直接跳转订单详情
      router.replace(`/orders/${orderId}`)
    } else {
      // 第三方支付，跳订单详情（页面内有支付弹窗）
      router.replace(`/orders/${orderId}`)
    }
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '订单创建失败，请重试')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  if (!isAuthenticated.value) {
    ElMessage.warning('请先登录')
    router.replace('/login?redirect=' + encodeURIComponent(route.fullPath))
    return
  }
  fetchAccount()
  fetchBalance()
})
</script>

<style scoped>
.order-create-page {
  max-width: 1280px;
  margin: 0 auto;
  padding: 24px 16px 80px;
}

.section-card {
  border-radius: 8px;
}

.mb-4 {
  margin-bottom: 16px;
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

.ml-2 {
  margin-left: 8px;
}

.card-title {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
}

.card-header-flex {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.text-gray-400 {
  color: #9ca3af;
}

.text-gray-600 {
  color: #4b5563;
}

.text-success {
  color: #10b981;
}

.text-xs {
  font-size: 12px;
}

.sticky {
  position: sticky;
  top: 24px;
}

/* 账号信息 */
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

.account-tags {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 4px;
}

/* 服务列表 */
.service-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.service-item {
  padding: 14px 16px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.service-item:hover {
  border-color: #409eff;
  background: #f0f9ff;
}

.service-content {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding-left: 4px;
}

.service-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.service-name {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.s-icon {
  font-size: 16px;
}

.service-price {
  font-size: 14px;
  font-weight: 600;
  color: #ef4444;
}

.service-desc {
  font-size: 12px;
  color: #6b7280;
  line-height: 1.5;
  padding-left: 22px;
}

/* 交易保障 */
.guarantee-list {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}

.guarantee-item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 10px;
}

.g-icon {
  font-size: 18px;
  flex-shrink: 0;
  margin-top: 1px;
}

.g-text {
  flex: 1;
  min-width: 0;
}

.g-title {
  font-size: 13px;
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 2px;
}

.g-desc {
  font-size: 12px;
  color: #6b7280;
  line-height: 1.4;
}

/* 实名提示 */
.realname-warn {
  background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
  border: 1px solid #fcd34d;
  display: flex;
  align-items: center;
  gap: 14px;
}

.realname-warn :deep(.el-card__body) {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px 20px;
}

.warn-icon {
  font-size: 32px;
  flex-shrink: 0;
}

.warn-content {
  flex: 1;
}

.warn-title {
  font-size: 14px;
  font-weight: 600;
  color: #92400e;
  margin-bottom: 4px;
}

.warn-desc {
  font-size: 12px;
  color: #b45309;
}

/* 费用明细 */
.fee-list {
  font-size: 14px;
  color: #374151;
}

.fee-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 5px 0;
}

.fee-label {
  color: #4b5563;
}

.fee-value {
  color: #1f2937;
  font-weight: 500;
}

.total-row {
  padding: 8px 0 0;
}

.total-price {
  color: #ef4444;
  font-size: 22px;
  font-weight: 700;
}

/* 支付方式 */
.pay-channel-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.pay-channel-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.pay-channel-item:hover {
  border-color: #c7d2fe;
}

.pay-channel-item.active {
  border-color: #409eff;
  background: #f0f9ff;
}

.channel-info {
  flex: 1;
  min-width: 0;
}

.channel-name {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.channel-desc {
  font-size: 12px;
  color: #9ca3af;
  margin-top: 2px;
}

.ml-auto {
  margin-left: auto;
}

.balance-info {
  background: #f9fafb;
  padding: 10px 14px;
  border-radius: 6px;
  font-size: 13px;
  color: #4b5563;
}

.balance-amount {
  color: #ef4444;
  font-weight: 600;
}

/* 协议 */
.agreement-check {
  font-size: 12px;
  color: #6b7280;
}

.link {
  color: #409eff;
}

.link:hover {
  text-decoration: underline;
}

/* 提交按钮 */
.submit-btn {
  width: 100%;
  height: 48px;
  font-size: 16px;
  font-weight: 600;
}

/* 支付提示 */
.pay-tips {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: #6b7280;
}

.tip-icon {
  color: #f59e0b;
  flex-shrink: 0;
}
</style>
