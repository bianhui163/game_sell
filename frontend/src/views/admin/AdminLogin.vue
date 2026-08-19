<template>
  <div class="admin-login-page">
    <div class="admin-login-card">
      <div class="login-header">
        <div class="logo-box">
          <el-icon :size="32" color="#fff"><Platform /></el-icon>
        </div>
        <h1 class="login-title">管理后台</h1>
        <p class="login-subtitle">Game Account Trading Platform · Admin Portal</p>
      </div>

      <el-alert
        v-if="errorMsg"
        :title="errorMsg"
        type="error"
        show-icon
        :closable="false"
        class="login-alert"
      />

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
            placeholder="管理员账号 / 手机号"
            :prefix-icon="Iphone"
            clearable
            maxlength="11"
            autocomplete="username"
          />
        </el-form-item>

        <el-form-item prop="password">
          <el-input
            v-model="form.password"
            type="password"
            placeholder="登录密码"
            :prefix-icon="Lock"
            show-password
            autocomplete="current-password"
          />
        </el-form-item>

        <el-form-item prop="captcha" v-if="showCaptcha">
          <el-input
            v-model="form.captcha"
            placeholder="验证码"
            :prefix-icon="Picture"
            maxlength="4"
            style="flex: 1; margin-right: 10px"
          />
          <div class="captcha-box" @click="refreshCaptcha">
            <span class="captcha-text">{{ captchaText }}</span>
          </div>
        </el-form-item>

        <el-button
          type="primary"
          size="large"
          :loading="loading"
          class="login-submit"
          @click="handleLogin"
        >
          {{ loading ? '验证中...' : '登 录' }}
        </el-button>
      </el-form>

      <div class="login-footer">
        <el-checkbox v-model="remember">记住我</el-checkbox>
        <a class="footer-link" @click="goToUserLogin">
          <el-icon><Back /></el-icon>
          <span>前往用户登录</span>
        </a>
      </div>

      <div class="login-tips">
        <div class="tip-title">登录须知</div>
        <ul>
          <li>本入口仅供平台管理员使用，普通用户请前往前台登录</li>
          <li>连续 5 次登录失败将锁定账号 15 分钟</li>
          <li>所有登录行为将被记录，请遵守平台安全规范</li>
        </ul>
      </div>

      <div v-if="showDemoTips" class="login-test">
        <el-alert type="warning" :closable="false" show-icon>
          <template #title>
            测试管理员：13800000000 / 密码：admin123
          </template>
        </el-alert>
      </div>
    </div>

    <div class="admin-login-decoration">
      <div class="decoration-grid"></div>
      <div class="decoration-glow decoration-glow-1"></div>
      <div class="decoration-glow decoration-glow-2"></div>
    </div>

    <div class="copyright">
      © {{ new Date().getFullYear() }} 游戏账号交易平台 · 管理后台
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ElMessage } from 'element-plus'
import { Iphone, Lock, Picture, Platform, Back } from '@element-plus/icons-vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/utils/api'

const showDemoTips = import.meta.env.VITE_SHOW_DEMO_TIPS !== 'false'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()

const formRef = ref(null)
const loading = ref(false)
const errorMsg = ref('')
const remember = ref(true)
const showCaptcha = ref(false)
const captchaText = ref('')
const failedAttempts = ref(0)

// 从 localStorage 恢复记住的账号
const rememberedPhone = localStorage.getItem('admin_remembered_phone') || ''
const form = reactive({
  phone: rememberedPhone,
  password: '',
  captcha: ''
})

const rules = {
  phone: [
    { required: true, message: '请输入管理员账号', trigger: 'blur' },
    { pattern: /^1[3-9]\d{9}$/, message: '请输入正确的手机号', trigger: 'blur' }
  ],
  password: [
    { required: true, message: '请输入登录密码', trigger: 'blur' },
    { min: 6, message: '密码长度至少 6 位', trigger: 'blur' }
  ],
  captcha: [
    { required: true, message: '请输入验证码', trigger: 'blur' },
    { len: 4, message: '验证码为 4 位', trigger: 'blur' }
  ]
}

// 生成 4 位随机验证码
const generateCaptcha = () => {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'
  let result = ''
  for (let i = 0; i < 4; i++) {
    result += chars.charAt(Math.floor(Math.random() * chars.length))
  }
  return result
}

const refreshCaptcha = () => {
  captchaText.value = generateCaptcha()
  form.captcha = ''
}

const goToUserLogin = () => {
  router.push('/login')
}

const handleLogin = async () => {
  if (!formRef.value) return
  errorMsg.value = ''
  try {
    await formRef.value.validate()
  } catch {
    return
  }

  // 验证码校验（仅在显示时校验）
  if (showCaptcha.value && form.captcha.toUpperCase() !== captchaText.value) {
    ElMessage.error('验证码错误')
    refreshCaptcha()
    return
  }

  loading.value = true
  const result = await authStore.login(form.phone, form.password)
  loading.value = false

  if (!result.success) {
    failedAttempts.value++
    errorMsg.value = result.message || '登录失败'
    if (failedAttempts.value >= 2) {
      showCaptcha.value = true
      refreshCaptcha()
    }
    return
  }

  // 校验角色：必须是管理员
  if (!authStore.isAdmin) {
    errorMsg.value = '该账号不是管理员，无权访问管理后台'
    authStore.logout()
    if (!showCaptcha.value) {
      showCaptcha.value = true
      refreshCaptcha()
    }
    return
  }

  // 记录记住的账号
  if (remember.value) {
    localStorage.setItem('admin_remembered_phone', form.phone)
  } else {
    localStorage.removeItem('admin_remembered_phone')
  }

  ElMessage.success('欢迎回来，' + (authStore.user?.nickname || '管理员'))

  const redirect = route.query.redirect || '/admin/dashboard'
  router.push(redirect)
}

onMounted(() => {
  // 如果已登录且是管理员，直接跳到工作台
  if (authStore.isAuthenticated && authStore.isAdmin) {
    router.replace('/admin/dashboard')
  }
})
</script>

<style scoped>
.admin-login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
  position: relative;
  overflow: hidden;
  padding: 24px;
}

.admin-login-card {
  background: rgba(255, 255, 255, 0.98);
  backdrop-filter: blur(10px);
  border-radius: 12px;
  padding: 40px 36px 32px;
  width: 100%;
  max-width: 440px;
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.4);
  position: relative;
  z-index: 2;
}

.login-header {
  text-align: center;
  margin-bottom: 28px;
}

.logo-box {
  width: 64px;
  height: 64px;
  margin: 0 auto 16px;
  border-radius: 14px;
  background: linear-gradient(135deg, #1e293b 0%, #475569 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.3);
}

.login-title {
  font-size: 24px;
  font-weight: 700;
  color: #0f172a;
  margin: 0 0 6px;
  letter-spacing: 2px;
}

.login-subtitle {
  font-size: 12px;
  color: #64748b;
  margin: 0;
  letter-spacing: 0.5px;
  font-family: 'Courier New', monospace;
}

.login-alert {
  margin-bottom: 18px;
}

.login-submit {
  width: 100%;
  height: 44px;
  font-size: 15px;
  font-weight: 500;
  letter-spacing: 4px;
  background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
  border: none;
}

.login-submit:hover {
  background: linear-gradient(135deg, #334155 0%, #475569 100%);
}

.login-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 16px;
  font-size: 13px;
}

.footer-link {
  color: #64748b;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  transition: color 0.2s;
}

.footer-link:hover {
  color: #1e293b;
}

.captcha-box {
  width: 110px;
  height: 40px;
  border-radius: 6px;
  background: linear-gradient(135deg, #1e293b 0%, #475569 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  user-select: none;
  flex-shrink: 0;
  transition: transform 0.2s;
}

.captcha-box:hover {
  transform: scale(1.03);
}

.captcha-text {
  color: #fff;
  font-size: 20px;
  font-weight: 700;
  letter-spacing: 4px;
  font-family: 'Courier New', monospace;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
  font-style: italic;
}

.login-tips {
  margin-top: 24px;
  padding: 14px 16px;
  background: #f1f5f9;
  border-left: 3px solid #1e293b;
  border-radius: 4px;
}

.tip-title {
  font-size: 12px;
  font-weight: 600;
  color: #334155;
  margin-bottom: 6px;
}

.login-tips ul {
  margin: 0;
  padding-left: 18px;
  font-size: 12px;
  color: #64748b;
  line-height: 1.8;
}

.login-tips li {
  list-style: disc;
}

.login-test {
  margin-top: 12px;
}

.admin-login-decoration {
  position: absolute;
  inset: 0;
  pointer-events: none;
  z-index: 1;
}

.decoration-grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
  background-size: 40px 40px;
  opacity: 0.6;
}

.decoration-glow {
  position: absolute;
  border-radius: 50%;
  filter: blur(80px);
  opacity: 0.4;
}

.decoration-glow-1 {
  width: 400px;
  height: 400px;
  background: #3b82f6;
  top: -150px;
  right: -120px;
}

.decoration-glow-2 {
  width: 320px;
  height: 320px;
  background: #8b5cf6;
  bottom: -100px;
  left: -100px;
}

.copyright {
  position: absolute;
  bottom: 20px;
  left: 0;
  right: 0;
  text-align: center;
  color: rgba(255, 255, 255, 0.5);
  font-size: 12px;
  z-index: 2;
}

:deep(.el-input__wrapper) {
  padding: 4px 12px;
  border-radius: 8px;
}

:deep(.el-input--large .el-input__wrapper) {
  padding: 4px 12px;
}
</style>
