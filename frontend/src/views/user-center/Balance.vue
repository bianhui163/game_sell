<template>
  <div class="balance-page">
    <h2 class="page-title">账户余额</h2>

    <el-row :gutter="20" class="balance-cards">
      <el-col :xs="24" :sm="12" :md="6">
        <div class="balance-card balance-card-primary">
          <div class="card-label">可用余额（元）</div>
          <div class="card-amount">¥{{ balanceInfo.balance || '0.00' }}</div>
          <div class="card-tip">可用于支付订单</div>
        </div>
      </el-col>
      <el-col :xs="24" :sm="12" :md="6">
        <div class="balance-card balance-card-warning">
          <div class="card-label">冻结金额（元）</div>
          <div class="card-amount">¥{{ balanceInfo.frozen_amount || '0.00' }}</div>
          <div class="card-tip">交易中资金</div>
        </div>
      </el-col>
      <el-col :xs="24" :sm="12" :md="6">
        <div class="balance-card balance-card-success">
          <div class="card-label">累计收益（元）</div>
          <div class="card-amount">¥{{ sellerStats.total_income || balanceInfo.total_income || '0.00' }}</div>
          <div class="card-tip">历史卖出收入</div>
        </div>
      </el-col>
      <el-col :xs="24" :sm="12" :md="6">
        <div class="balance-card balance-card-info">
          <div class="card-label">今日收益（元）</div>
          <div class="card-amount">¥{{ sellerStats.today_earnings || '0.00' }}</div>
          <div class="card-tip">今日卖出收入</div>
        </div>
      </el-col>
    </el-row>

    <el-row :gutter="20" class="balance-cards">
      <el-col :xs="24" :sm="12">
        <div class="stat-row">
          <span class="stat-label">待结算金额：</span>
          <span class="stat-value">¥{{ sellerStats.pending_settlement || '0.00' }}</span>
          <span class="stat-desc">交易中的订单收入</span>
        </div>
      </el-col>
      <el-col :xs="24" :sm="12">
        <div class="stat-row">
          <span class="stat-label">累计成交单数：</span>
          <span class="stat-value">{{ sellerStats.total_sold || 0 }} 单</span>
        </div>
      </el-col>
    </el-row>

    <div class="action-bar">
      <el-button type="primary" :icon="Plus" size="large" @click="showRechargeDialog = true">
        充值
      </el-button>
      <el-button :icon="Wallet" size="large" @click="showWithdrawDialog = true">
        提现
      </el-button>
    </div>

    <el-card shadow="never" class="transactions-card">
      <template #header>
        <span class="card-title">交易记录</span>
      </template>

      <div v-loading="loading">
        <el-empty v-if="!loading && transactions.length === 0" description="暂无交易记录" />

        <el-table v-else :data="transactions" stripe>
          <el-table-column label="类型" width="100">
            <template #default="{ row }">
              <el-tag :type="getTypeTag(row.type)" size="small">
                {{ getTypeText(row.type) }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="remark" label="说明" min-width="200" show-overflow-tooltip />
          <el-table-column label="方向" width="80" align="center">
            <template #default="{ row }">
              <el-tag v-if="row.direction === 1" type="success" size="small">收入</el-tag>
              <el-tag v-else type="danger" size="small">支出</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="金额" width="120" align="right">
            <template #default="{ row }">
              <span :class="row.direction === 1 ? 'amount-in' : 'amount-out'">
                {{ row.direction === 1 ? '+' : '-' }}¥{{ row.amount }}
              </span>
            </template>
          </el-table-column>
          <el-table-column label="时间" width="170">
            <template #default="{ row }">
              {{ formatTime(row.create_time) }}
            </template>
          </el-table-column>
        </el-table>
      </div>

      <div v-if="pagination.total > 0" class="pagination-wrapper">
        <el-pagination
          v-model:current-page="pagination.current_page"
          v-model:page-size="pagination.page_size"
          :page-sizes="[10, 20, 50]"
          :total="pagination.total"
          layout="total, sizes, prev, pager, next, jumper"
          background
          @size-change="fetchTransactions"
          @current-change="fetchTransactions"
        />
      </div>
    </el-card>

    <!-- 充值弹窗 -->
    <el-dialog v-model="showRechargeDialog" title="充值" width="480px" :close-on-click-modal="false">
      <el-alert type="info" :closable="false" class="mb-4">
        请选择充值金额或输入自定义金额
      </el-alert>
      <el-form ref="rechargeFormRef" :model="rechargeForm" :rules="rechargeRules" label-width="80px">
        <el-form-item label="快捷金额">
          <el-radio-group v-model="quickAmount" @change="handleQuickAmount">
            <el-radio-button :value="50">50元</el-radio-button>
            <el-radio-button :value="100">100元</el-radio-button>
            <el-radio-button :value="200">200元</el-radio-button>
            <el-radio-button :value="500">500元</el-radio-button>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="充值金额" prop="amount">
          <el-input-number
            v-model="rechargeForm.amount"
            :min="1"
            :precision="2"
            :step="10"
            style="width: 200px"
          />
        </el-form-item>
        <el-form-item label="支付方式" prop="pay_channel">
          <el-radio-group v-model="rechargeForm.pay_channel">
            <el-radio :value="1">微信</el-radio>
            <el-radio :value="2">支付宝</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="showRechargeDialog = false">取消</el-button>
        <el-button type="primary" :loading="rechargeSubmitting" @click="handleRecharge">
          去支付
        </el-button>
      </template>
    </el-dialog>

    <!-- 提现弹窗 -->
    <el-dialog v-model="showWithdrawDialog" title="提现" width="480px" :close-on-click-modal="false">
      <el-alert type="warning" :closable="false" class="mb-4">
        提现申请提交后由管理员审核，最低提现金额 {{ minWithdrawAmount }} 元
        <span v-if="withdrawFee > 0">，手续费 {{ withdrawFee }} 元/笔</span>
      </el-alert>
      <el-form ref="withdrawFormRef" :model="withdrawForm" :rules="withdrawRules" label-width="100px">
        <el-form-item label="提现金额" prop="amount">
          <el-input-number
            v-model="withdrawForm.amount"
            :min="minWithdrawAmount"
            :precision="2"
            :step="100"
            style="width: 200px"
          />
          <span class="ml-2 text-gray-500">元（最低{{ minWithdrawAmount }}元）</span>
        </el-form-item>
        <el-form-item label="提现方式" prop="channel">
          <el-radio-group v-model="withdrawForm.channel">
            <el-radio :value="1">微信</el-radio>
            <el-radio :value="2">支付宝</el-radio>
            <el-radio :value="3">银行卡</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="收款账号" prop="account">
          <el-input v-model="withdrawForm.account" placeholder="请输入收款账号" />
        </el-form-item>
        <el-form-item v-if="withdrawForm.channel === 3" label="开户行" prop="bank_name">
          <el-input v-model="withdrawForm.bank_name" placeholder="请输入开户行" />
        </el-form-item>
        <el-form-item label="支付密码" prop="pay_password">
          <el-input
            v-model="withdrawForm.pay_password"
            type="password"
            placeholder="请输入支付密码"
            show-password
            maxlength="32"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="showWithdrawDialog = false">取消</el-button>
        <el-button type="primary" :loading="withdrawSubmitting" @click="handleWithdraw">
          申请提现
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { ElMessage } from 'element-plus'
import { Plus, Wallet } from '@element-plus/icons-vue'
import api from '@/utils/api'

const balanceInfo = ref({})
const transactions = ref([])
const sellerStats = ref({})
const loading = ref(false)
const showRechargeDialog = ref(false)
const showWithdrawDialog = ref(false)
const rechargeSubmitting = ref(false)
const withdrawSubmitting = ref(false)
const quickAmount = ref('')

const minWithdrawAmount = computed(() => Number(balanceInfo.value.min_withdraw_amount) || 50)
const withdrawFee = computed(() => Number(balanceInfo.value.withdraw_fee) || 0)

const rechargeForm = reactive({ amount: 100, pay_channel: 1 })
const withdrawForm = reactive({
  amount: 100,
  channel: 1,
  account: '',
  bank_name: '',
  pay_password: ''
})

const rechargeRules = {
  amount: [{ required: true, message: '请输入充值金额', trigger: 'blur' }],
  pay_channel: [{ required: true, message: '请选择支付方式', trigger: 'change' }]
}

const withdrawRules = {
  amount: [{ required: true, message: '请输入提现金额', trigger: 'blur' }],
  channel: [{ required: true, message: '请选择提现方式', trigger: 'change' }],
  account: [{ required: true, message: '请输入收款账号', trigger: 'blur' }],
  pay_password: [{ required: true, message: '请输入支付密码', trigger: 'blur' }],
  bank_name: [{
    validator: (rule, value, callback) => {
      if (withdrawForm.channel === 3 && !value) {
        callback(new Error('请输入开户行'))
      } else {
        callback()
      }
    },
    trigger: 'blur'
  }]
}

const pagination = reactive({
  current_page: 1,
  page_size: 10,
  total: 0
})

const getTypeText = (t) => ({
  1: '支付', 2: '退款', 3: '佣金', 4: '结算', 5: '提现', 6: '充值', 7: '包赔'
}[t] || '其他')

const getTypeTag = (t) => ({
  1: 'warning', 2: 'success', 3: 'primary', 4: 'success', 5: 'info', 6: 'success', 7: 'danger'
}[t] || 'info')

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const handleQuickAmount = (val) => {
  rechargeForm.amount = val
}

const fetchBalance = async () => {
  try {
    const res = await api.get('/user-center/balance')
    balanceInfo.value = res.data.data || {}
  } catch (e) {
    console.error('Fetch balance error:', e)
  }
}

const fetchSellerStats = async () => {
  try {
    const res = await api.get('/user-center/seller-stats')
    sellerStats.value = res.data.data || {}
  } catch (e) {
    console.error('Fetch seller stats error:', e)
  }
}

const fetchTransactions = async () => {
  loading.value = true
  try {
    const res = await api.get('/user-center/transactions', {
      params: {
        page: pagination.current_page,
        page_size: pagination.page_size
      }
    })
    const data = res.data.data || {}
    transactions.value = data.list || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch transactions error:', e)
    ElMessage.error(e.response?.data?.message || '获取交易记录失败')
  } finally {
    loading.value = false
  }
}

const handleRecharge = async () => {
  if (!rechargeForm.amount || rechargeForm.amount <= 0) {
    ElMessage.warning('请输入充值金额')
    return
  }
  rechargeSubmitting.value = true
  try {
    const res = await api.post('/user-center/recharge', {
      amount: rechargeForm.amount,
      pay_channel: rechargeForm.pay_channel
    })
    const data = res.data.data || {}
    const payUrl = data.pay_url
    const payOrderNo = data.pay_order_no
    if (payUrl) {
      window.open(payUrl, '_blank')
      ElMessage.success('请在打开的页面完成支付')
    } else {
      ElMessage.info('已创建充值单，请完成支付')
    }
    // 轮询充值结果
    if (payOrderNo) {
      let tries = 0
      const timer = setInterval(async () => {
        tries++
        try {
          const q = await api.get(`/pay/query/${payOrderNo}`)
          if (Number(q.data?.data?.pay_status) === 1) {
            clearInterval(timer)
            showRechargeDialog.value = false
            ElMessage.success('充值成功')
            fetchBalance()
            fetchTransactions()
          }
        } catch (_) { /* ignore */ }
        if (tries >= 40) clearInterval(timer)
      }, 3000)
    }
  } catch (e) {
    ElMessage.error(e.response?.data?.message || '充值失败')
  } finally {
    rechargeSubmitting.value = false
  }
}

const handleWithdraw = async () => {
  if (!withdrawForm.amount || withdrawForm.amount < minWithdrawAmount.value) {
    ElMessage.warning(`最低提现金额 ${minWithdrawAmount.value} 元`)
    return
  }
  if (!withdrawForm.pay_password) {
    ElMessage.warning('请输入支付密码')
    return
  }
  withdrawSubmitting.value = true
  try {
    await api.post('/user-center/withdraws', withdrawForm)
    showWithdrawDialog.value = false
    ElMessage.success('提现申请已提交，请等待审核')
    withdrawForm.account = ''
    withdrawForm.bank_name = ''
    withdrawForm.pay_password = ''
    fetchBalance()
  } catch (e) {
    ElMessage.error(e.response?.data?.message || '提现失败')
  } finally {
    withdrawSubmitting.value = false
  }
}

fetchBalance()
fetchSellerStats()
fetchTransactions()
</script>

<style scoped>
.balance-page {
  padding: 0;
}

.page-title {
  font-size: 20px;
  font-weight: 600;
  color: #303133;
  margin: 0 0 20px;
}

.balance-cards {
  margin-bottom: 20px;
}

.balance-card {
  padding: 24px;
  border-radius: 8px;
  color: #fff;
  margin-bottom: 16px;
  position: relative;
  overflow: hidden;
}

.balance-card-primary {
  background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
}

.balance-card-warning {
  background: linear-gradient(135deg, #f59e0b 0%, #f97316 100%);
}

.balance-card-success {
  background: linear-gradient(135deg, #10b981 0%, #14b8a6 100%);
}

.balance-card-info {
  background: linear-gradient(135deg, #3b82f6 0%, #06b6d4 100%);
}

.card-label {
  font-size: 13px;
  opacity: 0.9;
  margin-bottom: 8px;
}

.card-amount {
  font-size: 32px;
  font-weight: 700;
  line-height: 1.2;
  margin-bottom: 4px;
}

.card-tip {
  font-size: 12px;
  opacity: 0.8;
}

.action-bar {
  display: flex;
  gap: 12px;
  margin-bottom: 20px;
}

.stat-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 16px;
  background: #f8fafc;
  border-radius: 6px;
  font-size: 14px;
}

.stat-label {
  color: #64748b;
}

.stat-value {
  color: #1e293b;
  font-weight: 600;
}

.stat-desc {
  color: #94a3b8;
  font-size: 12px;
  margin-left: auto;
}

.transactions-card {
  margin: 0;
}

.card-title {
  font-size: 15px;
  font-weight: 600;
}

.amount-in {
  color: #67c23a;
  font-weight: 600;
}

.amount-out {
  color: #f56c6c;
  font-weight: 600;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

.mb-4 {
  margin-bottom: 16px;
}

.ml-2 {
  margin-left: 8px;
}

.text-gray-500 {
  color: #909399;
  font-size: 13px;
}
</style>
