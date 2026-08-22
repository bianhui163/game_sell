<template>
  <div class="profile-page">
    <h2 class="page-title">个人资料</h2>

    <el-row :gutter="24">
      <!-- 左侧：头像卡片 -->
      <el-col :span="8">
        <el-card shadow="never" class="avatar-card">
          <div class="avatar-section">
            <el-avatar :size="100" :src="user?.avatar" class="user-avatar">
              {{ (user?.nickname || user?.phone || 'U')[0] }}
            </el-avatar>
            <h3 class="user-name">{{ user?.nickname || '未设置昵称' }}</h3>
            <p class="user-phone">{{ user?.phone || '' }}</p>
            <el-divider />
            <div class="user-stats">
              <div class="stat-item">
                <div class="stat-value">{{ user?.credit_score || 100 }}</div>
                <div class="stat-label">信用分</div>
              </div>
              <div class="stat-divider" />
              <div class="stat-item">
                <el-tag :type="roleTagType" size="small">{{ roleText }}</el-tag>
                <div class="stat-label">身份</div>
              </div>
            </div>
          </div>
        </el-card>
      </el-col>

      <!-- 右侧：资料表单 -->
      <el-col :span="16">
        <el-card shadow="never">
          <template #header>
            <span class="card-title">基础信息</span>
          </template>
          <el-form ref="formRef" :model="form" :rules="rules" label-width="100px" label-position="right">
            <el-form-item label="头像">
              <ImageUpload v-model="form.avatar" tip="上传头像" />
            </el-form-item>
            <el-form-item label="昵称" prop="nickname">
              <el-input v-model="form.nickname" placeholder="请输入昵称" maxlength="20" show-word-limit />
            </el-form-item>
            <el-form-item label="手机号">
              <el-input :value="user?.phone" disabled />
            </el-form-item>
            <el-form-item label="实名认证">
              <div v-if="user?.is_real_name" class="cert-status">
                <el-icon class="cert-icon"><CircleCheckFilled /></el-icon>
                <span class="cert-text">已认证（真实姓名：{{ user?.real_name }}）</span>
              </div>
              <el-button v-else type="primary" link @click="showRealNameDialog = true">
                去认证
              </el-button>
            </el-form-item>
            <el-form-item label="支付密码">
              <el-button type="primary" link @click="showPayPasswordDialog = true">
                {{ user?.has_pay_password ? '修改支付密码' : '设置支付密码' }}
              </el-button>
            </el-form-item>
            <el-form-item>
              <el-button type="primary" :loading="loading" @click="handleUpdate">保存修改</el-button>
              <el-button @click="reset">重置</el-button>
            </el-form-item>
          </el-form>
        </el-card>
      </el-col>
    </el-row>

    <!-- 实名认证弹窗 -->
    <el-dialog v-model="showRealNameDialog" title="实名认证" width="520px" :close-on-click-modal="false">
      <el-steps :active="realNameStep" finish-status="success" align-center class="mb-4">
        <el-step title="填写信息" />
        <el-step title="人脸核验" />
        <el-step title="认证完成" />
      </el-steps>

      <!-- 步骤1：填写信息 -->
      <div v-if="realNameStep === 0">
        <el-alert type="info" :closable="false" class="mb-4">
          认证信息将严格保密，仅用于合规审核。一个身份证只能绑定一个账号。
        </el-alert>
        <el-form ref="realNameFormRef" :model="realNameForm" :rules="realNameRules" label-width="100px">
          <el-form-item label="真实姓名" prop="real_name">
            <el-input v-model="realNameForm.real_name" placeholder="请输入真实姓名" maxlength="20" />
          </el-form-item>
          <el-form-item label="身份证号" prop="id_card">
            <el-input v-model="realNameForm.id_card" placeholder="请输入18位身份证号" maxlength="18" />
          </el-form-item>
        </el-form>
        <div class="real-name-tips">
          <p>* 未满18周岁的用户将限制高价值账号交易</p>
          <p>* 实名信息一旦绑定不可修改，请如实填写</p>
        </div>
      </div>

      <!-- 步骤2：人脸核验 -->
      <div v-if="realNameStep === 1" class="face-verify-section">
        <el-result
          icon="info"
          title="人脸核验"
          :sub-title="faceVerifyMode === 'live' ? '请打开核验页完成活体检测，完成后点击「提交认证」' : '开发模式可直接提交完成实名'"
        >
          <template #extra>
            <div class="face-verify-box">
              <el-icon :size="64" class="face-icon"><User /></el-icon>
              <p v-if="faceVerifyMode === 'live'" class="face-tip">
                请在新窗口完成人脸识别；若已关闭窗口，可
                <el-button type="primary" link @click="openFaceVerify">重新打开核验页</el-button>
              </p>
              <p v-else class="face-tip">点击下方按钮提交即可完成认证</p>
              <p v-if="facePollHint" class="face-poll-hint">{{ facePollHint }}</p>
            </div>
          </template>
        </el-result>
      </div>

      <!-- 步骤3：认证完成 -->
      <div v-if="realNameStep === 2">
        <el-result icon="success" title="实名认证成功" sub-title="您已完成实名认证">
          <template #extra>
            <p style="color: #909399; font-size: 13px;">姓名：{{ maskedRealName }} | 身份证：{{ maskedIdCard }}</p>
          </template>
        </el-result>
      </div>

      <template #footer>
        <el-button @click="closeRealNameDialog">取消</el-button>
        <el-button v-if="realNameStep === 0" type="primary" @click="goToFaceVerify">下一步</el-button>
        <el-button v-if="realNameStep === 1" type="primary" :loading="realNameSubmitting" @click="handleRealName">
          {{ faceVerifyMode === 'live' ? '提交认证' : '完成认证' }}
        </el-button>
        <el-button v-if="realNameStep === 2" type="primary" @click="closeRealNameDialog">完成</el-button>
      </template>
    </el-dialog>

    <!-- 支付密码弹窗 -->
    <el-dialog
      v-model="showPayPasswordDialog"
      :title="user?.has_pay_password ? '修改支付密码' : '设置支付密码'"
      width="480px"
      :close-on-click-modal="false"
    >
      <el-form ref="payPasswordFormRef" :model="payPasswordForm" :rules="payPasswordRules" label-width="110px">
        <template v-if="user?.has_pay_password">
          <el-form-item label="验证方式">
            <el-radio-group v-model="payPasswordVerifyMode">
              <el-radio value="old">原支付密码</el-radio>
              <el-radio value="sms">短信验证码</el-radio>
            </el-radio-group>
          </el-form-item>
          <el-form-item
            v-if="payPasswordVerifyMode === 'old'"
            label="原支付密码"
            prop="old_pay_password"
          >
            <el-input
              v-model="payPasswordForm.old_pay_password"
              type="password"
              placeholder="请输入原支付密码"
              show-password
              maxlength="32"
            />
          </el-form-item>
          <el-form-item v-else label="短信验证码" prop="sms_code">
            <div class="sms-row">
              <el-input
                v-model="payPasswordForm.sms_code"
                placeholder="请输入验证码"
                maxlength="6"
              />
              <el-button
                :disabled="smsCountdown > 0"
                :loading="smsSending"
                @click="sendPayPasswordSms"
              >
                {{ smsCountdown > 0 ? `${smsCountdown}s` : '获取验证码' }}
              </el-button>
            </div>
          </el-form-item>
        </template>
        <el-form-item label="支付密码" prop="pay_password">
          <el-input
            v-model="payPasswordForm.pay_password"
            type="password"
            placeholder="请输入6位以上支付密码"
            show-password
            maxlength="32"
          />
        </el-form-item>
        <el-form-item label="确认密码" prop="pay_password2">
          <el-input
            v-model="payPasswordForm.pay_password2"
            type="password"
            placeholder="请再次输入支付密码"
            show-password
            maxlength="32"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="showPayPasswordDialog = false">取消</el-button>
        <el-button type="primary" :loading="payPasswordSubmitting" @click="handlePayPassword">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue'
import { useRoute } from 'vue-router'
import { ElMessage } from 'element-plus'
import { CircleCheckFilled, User } from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'
import ImageUpload from '@/components/ImageUpload.vue'

const authStore = useAuthStore()
const route = useRoute()
const user = computed(() => authStore.user)

const formRef = ref(null)
const form = reactive({
  nickname: '',
  avatar: ''
})

const realNameFormRef = ref(null)
const realNameForm = reactive({
  real_name: '',
  id_card: ''
})

const payPasswordFormRef = ref(null)
const payPasswordForm = reactive({
  pay_password: '',
  pay_password2: '',
  old_pay_password: '',
  sms_code: ''
})
const payPasswordVerifyMode = ref('old')
const smsSending = ref(false)
const smsCountdown = ref(0)
let smsTimer = null

const loading = ref(false)
const realNameSubmitting = ref(false)
const payPasswordSubmitting = ref(false)
const showRealNameDialog = ref(false)
const showPayPasswordDialog = ref(false)
const realNameStep = ref(0)
const faceBizToken = ref('')
const faceVerifyMode = ref('mock')
const faceVerifyUrl = ref('')
const facePollHint = ref('')
let facePollTimer = null

const rules = {
  nickname: [{ required: true, message: '请输入昵称', trigger: 'blur' }]
}

const realNameRules = {
  real_name: [
    { required: true, message: '请输入真实姓名', trigger: 'blur' },
    { pattern: /^[\u4e00-\u9fa5a-zA-Z·]{2,20}$/, message: '姓名格式不正确（中文或英文2-20字符）', trigger: 'blur' }
  ],
  id_card: [
    { required: true, message: '请输入身份证号', trigger: 'blur' },
    { pattern: /^\d{17}[\dXx]$/, message: '身份证号格式不正确', trigger: 'blur' }
  ]
}

const maskedRealName = computed(() => {
  const name = realNameForm.real_name
  if (!name) return ''
  if (name.length <= 1) return name
  return name[0] + '*'.repeat(name.length - 1)
})

const maskedIdCard = computed(() => {
  const card = realNameForm.id_card
  if (!card || card.length < 8) return card
  return card.substring(0, 4) + '**********' + card.substring(card.length - 4)
})

const payPasswordRules = {
  pay_password: [
    { required: true, message: '请输入支付密码', trigger: 'blur' },
    { min: 6, message: '支付密码至少6位', trigger: 'blur' }
  ],
  pay_password2: [
    { required: true, message: '请确认支付密码', trigger: 'blur' },
    {
      validator: (rule, value, callback) => {
        if (value !== payPasswordForm.pay_password) {
          callback(new Error('两次输入的密码不一致'))
        } else {
          callback()
        }
      },
      trigger: 'blur'
    }
  ]
}

const roleText = computed(() => {
  const role = user.value?.role || 1
  const roles = ['', '买家', '卖家', '管理员']
  return roles[role] || '买家'
})

const roleTagType = computed(() => {
  const role = user.value?.role || 1
  return ['', 'primary', 'success', 'danger'][role] || 'info'
})

const previewAvatar = () => {
  if (!form.avatar) {
    ElMessage.warning('请先输入头像URL')
    return
  }
  // 简单提示
  ElMessage.info('头像已设置，保存后生效')
}

const handleUpdate = async () => {
  if (!formRef.value) return
  try {
    await formRef.value.validate()
  } catch (e) {
    return
  }
  loading.value = true
  try {
    const result = await authStore.updateProfile({
      nickname: form.nickname,
      avatar: form.avatar
    })
    if (result.success) {
      ElMessage.success('更新成功')
    } else {
      ElMessage.error(result.message || '更新失败')
    }
  } finally {
    loading.value = false
  }
}

const reset = () => {
  form.nickname = user.value?.nickname || ''
  form.avatar = user.value?.avatar || ''
}

const stopFacePoll = () => {
  if (facePollTimer) {
    clearInterval(facePollTimer)
    facePollTimer = null
  }
}

const pollFaceStatus = async () => {
  if (!faceBizToken.value || faceVerifyMode.value !== 'live') return
  try {
    const res = await api.get('/user/real-name/status', { params: { biz_token: faceBizToken.value } })
    if (res.data?.data?.passed) {
      facePollHint.value = '检测到核验已通过，请点击「提交认证」'
      stopFacePoll()
    }
  } catch (_) {
    // 轮询失败静默
  }
}

const startFacePoll = () => {
  stopFacePoll()
  if (faceVerifyMode.value !== 'live') return
  facePollTimer = setInterval(pollFaceStatus, 5000)
}

const openFaceVerify = () => {
  if (!faceVerifyUrl.value) {
    ElMessage.warning('核验链接无效，请返回上一步重新发起')
    return
  }
  window.open(faceVerifyUrl.value, '_blank', 'noopener,noreferrer')
}

const goToFaceVerify = async () => {
  if (!realNameFormRef.value) return
  try {
    await realNameFormRef.value.validate()
  } catch (e) {
    return
  }
  realNameSubmitting.value = true
  try {
    const res = await api.post('/user/real-name/start', {
      real_name: realNameForm.real_name,
      id_card: realNameForm.id_card
    })
    faceBizToken.value = res.data?.data?.biz_token || ''
    faceVerifyMode.value = res.data?.data?.mode || 'mock'
    faceVerifyUrl.value = res.data?.data?.verify_url || ''
    realNameStep.value = 1
    facePollHint.value = ''
    if (res.data?.data?.need_face === false) {
      ElMessage.info(res.data?.data?.message || '开发模式可直接完成核验')
    } else if (faceVerifyMode.value === 'live') {
      openFaceVerify()
      startFacePoll()
      ElMessage.info('请在新窗口完成人脸识别')
    }
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '发起核验失败')
  } finally {
    realNameSubmitting.value = false
  }
}

const closeRealNameDialog = () => {
  showRealNameDialog.value = false
  realNameStep.value = 0
  realNameForm.real_name = ''
  realNameForm.id_card = ''
  faceBizToken.value = ''
  faceVerifyMode.value = 'mock'
  faceVerifyUrl.value = ''
  facePollHint.value = ''
  stopFacePoll()
}

const handleRealName = async () => {
  if (!faceBizToken.value) {
    ElMessage.error('请先完成实名发起核验')
    return
  }
  realNameSubmitting.value = true
  try {
    await api.post('/user/real-name', { biz_token: faceBizToken.value })
    await authStore.fetchUser()
    ElMessage.success('实名认证成功')
    realNameStep.value = 2
    stopFacePoll()
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '认证失败')
    realNameStep.value = 0
  } finally {
    realNameSubmitting.value = false
  }
}

const sendPayPasswordSms = async () => {
  const phone = user.value?.phone
  if (!phone) {
    ElMessage.warning('未绑定手机号，无法短信验证')
    return
  }
  smsSending.value = true
  try {
    await api.post('/sms/send', { phone, scene: 'pay_password' })
    ElMessage.success('验证码已发送')
    smsCountdown.value = 60
    if (smsTimer) clearInterval(smsTimer)
    smsTimer = setInterval(() => {
      smsCountdown.value -= 1
      if (smsCountdown.value <= 0) {
        clearInterval(smsTimer)
        smsTimer = null
      }
    }, 1000)
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '发送失败')
  } finally {
    smsSending.value = false
  }
}

const handlePayPassword = async () => {
  if (!payPasswordFormRef.value) return
  try {
    await payPasswordFormRef.value.validate()
  } catch (e) {
    return
  }
  if (user.value?.has_pay_password) {
    if (payPasswordVerifyMode.value === 'old' && !payPasswordForm.old_pay_password) {
      ElMessage.warning('请输入原支付密码')
      return
    }
    if (payPasswordVerifyMode.value === 'sms' && !payPasswordForm.sms_code) {
      ElMessage.warning('请输入短信验证码')
      return
    }
  }
  payPasswordSubmitting.value = true
  try {
    const payload = { pay_password: payPasswordForm.pay_password }
    if (user.value?.has_pay_password) {
      if (payPasswordVerifyMode.value === 'old') {
        payload.old_pay_password = payPasswordForm.old_pay_password
      } else {
        payload.sms_code = payPasswordForm.sms_code
      }
    }
    await api.post('/user/pay-password', payload)
    ElMessage.success(user.value?.has_pay_password ? '支付密码修改成功' : '支付密码设置成功')
    if (authStore.user) {
      authStore.user = { ...authStore.user, has_pay_password: true }
    }
    showPayPasswordDialog.value = false
    payPasswordForm.pay_password = ''
    payPasswordForm.pay_password2 = ''
    payPasswordForm.old_pay_password = ''
    payPasswordForm.sms_code = ''
    payPasswordVerifyMode.value = 'old'
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '设置失败')
  } finally {
    payPasswordSubmitting.value = false
  }
}

const initForm = () => {
  form.nickname = user.value?.nickname || ''
  form.avatar = user.value?.avatar || ''
}

const resumeFaceVerifyFromQuery = async () => {
  const token = (route.query.face_biz_token || '').toString()
  if (!token || user.value?.is_real_name) return
  faceBizToken.value = token
  faceVerifyMode.value = 'live'
  showRealNameDialog.value = true
  realNameStep.value = 1
  try {
    const res = await api.get('/user/real-name/status', { params: { biz_token: token } })
    const data = res.data?.data || {}
    faceVerifyUrl.value = data.verify_url || ''
    if (data.passed) {
      facePollHint.value = '核验已通过，请点击「提交认证」'
    } else {
      startFacePoll()
    }
  } catch (_) {
    // ignore
  }
}

onMounted(() => {
  resumeFaceVerifyFromQuery()
})

onBeforeUnmount(() => {
  stopFacePoll()
  if (smsTimer) clearInterval(smsTimer)
})

initForm()
</script>

<style scoped>
.profile-page {
  padding: 0;
}

.page-title {
  font-size: 20px;
  font-weight: 600;
  color: #303133;
  margin: 0 0 20px;
}

.avatar-card {
  height: 100%;
}

.avatar-section {
  text-align: center;
  padding: 16px 0;
}

.user-avatar {
  background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
  color: #fff;
  font-size: 36px;
  font-weight: 600;
}

.user-name {
  font-size: 18px;
  font-weight: 600;
  color: #303133;
  margin: 12px 0 4px;
}

.user-phone {
  font-size: 13px;
  color: #909399;
  margin: 0;
}

.user-stats {
  display: flex;
  align-items: center;
  justify-content: space-around;
  padding: 8px 0;
}

.stat-item {
  flex: 1;
  text-align: center;
}

.stat-value {
  font-size: 22px;
  font-weight: 700;
  color: #6366f1;
  line-height: 1.2;
}

.stat-label {
  font-size: 12px;
  color: #909399;
  margin-top: 4px;
}

.stat-divider {
  width: 1px;
  height: 36px;
  background: #ebeef5;
}

.card-title {
  font-size: 15px;
  font-weight: 600;
}

.cert-status {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #67c23a;
  font-size: 14px;
}

.cert-icon {
  font-size: 18px;
}

.cert-text {
  color: #67c23a;
}

.mb-4 {
  margin-bottom: 16px;
}

.real-name-tips {
  padding: 12px 16px;
  background: #f5f7fa;
  border-radius: 4px;
}

.sms-row {
  display: flex;
  gap: 8px;
  width: 100%;
}

.sms-row .el-input {
  flex: 1;
}

.real-name-tips p {
  margin: 4px 0;
  font-size: 12px;
  color: #909399;
  line-height: 1.6;
}

.face-verify-section {
  text-align: center;
  padding: 20px 0;
}

.face-verify-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 16px;
  padding: 30px;
  border: 2px dashed #dcdfe6;
  border-radius: 8px;
  background: #fafafa;
}

.face-icon {
  color: #6366f1;
}

.face-tip {
  font-size: 14px;
  color: #909399;
  margin: 0;
}

.face-poll-hint {
  font-size: 13px;
  color: #67c23a;
  margin: 8px 0 0;
}
</style>
