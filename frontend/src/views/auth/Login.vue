<template>
  <div class="auth-page">
    <div class="auth-card">
      <div class="auth-header">
        <h1 class="auth-title">欢迎回来</h1>
        <p class="auth-subtitle">登录账号，开启游戏账号交易之旅</p>
      </div>

      <el-tabs v-model="loginMode" stretch class="login-tabs">
        <el-tab-pane label="密码登录" name="password" />
        <el-tab-pane label="短信登录" name="sms" />
      </el-tabs>

      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        size="large"
        @keyup.enter="handleLogin"
      >
        <el-form-item prop="phone">
          <el-input
            v-model="form.phone"
            placeholder="请输入手机号"
            :prefix-icon="Iphone"
            clearable
            maxlength="11"
          />
        </el-form-item>

        <el-form-item v-if="loginMode === 'password'" prop="password">
          <el-input
            v-model="form.password"
            type="password"
            placeholder="请输入密码"
            :prefix-icon="Lock"
            show-password
          />
        </el-form-item>

        <el-form-item v-else prop="smsCode">
          <div class="sms-row">
            <el-input
              v-model="form.smsCode"
              placeholder="请输入 6 位短信验证码"
              :prefix-icon="Message"
              clearable
              maxlength="6"
              class="sms-input"
            />
            <el-button
              type="primary"
              plain
              :disabled="countdown > 0 || sendingCode"
              :loading="sendingCode"
              class="sms-btn"
              @click="sendSmsCode"
            >
              {{ countdown > 0 ? `${countdown}s 后重发` : '获取验证码' }}
            </el-button>
          </div>
        </el-form-item>

        <div class="auth-options">
          <el-checkbox v-model="remember">记住我</el-checkbox>
          <a class="auth-link" @click="onForgot">忘记密码？</a>
        </div>

        <el-button
          type="primary"
          size="large"
          :loading="loading"
          class="auth-submit"
          @click="handleLogin"
        >
          {{ loading ? '登录中...' : '登 录' }}
        </el-button>

        <div class="auth-footer">
          还没有账号？
          <router-link to="/register" class="auth-link">立即注册</router-link>
        </div>

        <div class="auth-admin-entry">
          <router-link to="/admin/login" class="admin-link">
            <el-icon><Platform /></el-icon>
            <span>管理员入口</span>
            <el-icon><ArrowRight /></el-icon>
          </router-link>
        </div>

        <div v-if="showDemoTips" class="auth-tips">
          <el-alert type="info" :closable="false" show-icon>
            <template #title>
              测试账号（密码均为 demo123456）：<br />
              买家：13600000002<br />
              卖家：13600000001<br />
              管理员：13800000000 / admin123
            </template>
          </el-alert>
        </div>
      </el-form>
    </div>

    <div class="auth-decoration">
      <div class="decoration-circle decoration-circle-1"></div>
      <div class="decoration-circle decoration-circle-2"></div>
      <div class="decoration-circle decoration-circle-3"></div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ElMessage } from 'element-plus'
import { Iphone, Lock, Message, Platform, ArrowRight } from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'

const showDemoTips = import.meta.env.VITE_SHOW_DEMO_TIPS !== 'false'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()

const formRef = ref(null)
const loading = ref(false)
const remember = ref(false)
const loginMode = ref('password')
const sendingCode = ref(false)
const countdown = ref(0)
let timer = null

const form = ref({
  phone: '',
  password: '',
  smsCode: ''
})

const rules = computed(() => ({
  phone: [
    { required: true, message: '请输入手机号', trigger: 'blur' },
    { pattern: /^1[3-9]\d{9}$/, message: '请输入正确的手机号', trigger: 'blur' }
  ],
  password: loginMode.value === 'password'
    ? [
        { required: true, message: '请输入密码', trigger: 'blur' },
        { min: 6, message: '密码长度至少 6 位', trigger: 'blur' }
      ]
    : [],
  smsCode: loginMode.value === 'sms'
    ? [
        { required: true, message: '请输入短信验证码', trigger: 'blur' },
        { pattern: /^\d{6}$/, message: '验证码为 6 位数字', trigger: 'blur' }
      ]
    : []
}))

const startCountdown = () => {
  countdown.value = 60
  timer = setInterval(() => {
    countdown.value--
    if (countdown.value <= 0) {
      clearInterval(timer)
      timer = null
    }
  }, 1000)
}

const sendSmsCode = async () => {
  if (!/^1[3-9]\d{9}$/.test(form.value.phone)) {
    ElMessage.warning('请先输入正确的手机号')
    return
  }
  sendingCode.value = true
  try {
    const res = await api.post('/sms/send', { phone: form.value.phone, scene: 'login' })
    const debugCode = res.data?.data?.code
    ElMessage.success(debugCode ? `验证码已发送（调试：${debugCode}）` : '验证码已发送')
    startCountdown()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '验证码发送失败')
  } finally {
    sendingCode.value = false
  }
}

const handleLogin = async () => {
  if (!formRef.value) return
  try {
    await formRef.value.validate()
  } catch {
    return
  }
  loading.value = true
  const result = loginMode.value === 'sms'
    ? await authStore.loginBySms(form.value.phone, form.value.smsCode)
    : await authStore.login(form.value.phone, form.value.password)
  loading.value = false
  if (result.success) {
    ElMessage.success('登录成功')
    const redirect = route.query.redirect || '/'
    router.push(redirect)
  } else {
    ElMessage.error(result.message || '登录失败')
  }
}

const onForgot = () => {
  ElMessage.info('请联系管理员重置密码')
}

onUnmounted(() => {
  if (timer) clearInterval(timer)
})
</script>

<style scoped>
.auth-page {
  min-height: calc(100vh - 64px);
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  position: relative;
  overflow: hidden;
  padding: 24px;
}

.auth-card {
  background: #fff;
  border-radius: 12px;
  padding: 36px;
  width: 100%;
  max-width: 440px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
  position: relative;
  z-index: 2;
}

.auth-header {
  text-align: center;
  margin-bottom: 12px;
}

.auth-title {
  font-size: 26px;
  font-weight: 700;
  color: #1f2937;
  margin: 0 0 8px;
}

.auth-subtitle {
  font-size: 14px;
  color: #6b7280;
  margin: 0;
}

.login-tabs {
  margin-bottom: 8px;
}

.auth-options {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.auth-link {
  color: #409eff;
  cursor: pointer;
  text-decoration: none;
}

.auth-link:hover {
  text-decoration: underline;
}

.sms-row {
  display: flex;
  gap: 10px;
  width: 100%;
}

.sms-input {
  flex: 1;
}

.sms-btn {
  flex-shrink: 0;
  width: 130px;
}

.auth-submit {
  width: 100%;
  height: 44px;
  font-size: 15px;
  font-weight: 500;
  letter-spacing: 4px;
}

.auth-footer {
  text-align: center;
  margin-top: 20px;
  font-size: 13px;
  color: #6b7280;
}

.auth-admin-entry {
  margin-top: 16px;
  text-align: center;
}

.admin-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: #6b7280;
  text-decoration: none;
  font-size: 13px;
}

.auth-tips {
  margin-top: 16px;
}

.auth-decoration {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.decoration-circle {
  position: absolute;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.12);
}

.decoration-circle-1 {
  width: 280px;
  height: 280px;
  top: -100px;
  right: -80px;
}

.decoration-circle-2 {
  width: 180px;
  height: 180px;
  bottom: -60px;
  left: -40px;
  background: rgba(255, 255, 255, 0.08);
}

.decoration-circle-3 {
  width: 100px;
  height: 100px;
  top: 40%;
  right: 18%;
  background: rgba(255, 255, 255, 0.06);
}

:deep(.el-input__wrapper) {
  padding: 4px 12px;
  border-radius: 8px;
}
</style>
