<template>
  <div class="face-verify-page">
    <el-card shadow="never" class="face-card">
      <el-result
        :icon="passed ? 'success' : 'info'"
        :title="passed ? '人脸核验已完成' : '人脸核验'"
        :sub-title="passed ? '请返回个人资料页提交实名认证' : '请在新窗口完成活体检测，完成后返回本页'"
      >
        <template #extra>
          <div v-if="!passed && verifyUrl" class="actions">
            <el-button type="primary" @click="openVerify">打开核验页</el-button>
            <el-button :loading="checking" @click="checkStatus">我已完成核验</el-button>
          </div>
          <div v-else-if="passed" class="actions">
            <el-button type="primary" @click="goProfile">返回个人资料</el-button>
          </div>
          <p v-if="errorMsg" class="error-text">{{ errorMsg }}</p>
        </template>
      </el-result>
    </el-card>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import api from '@/utils/api'

const route = useRoute()
const router = useRouter()

const bizToken = ref('')
const verifyUrl = ref('')
const passed = ref(false)
const checking = ref(false)
const errorMsg = ref('')

const openVerify = () => {
  if (!verifyUrl.value) {
    ElMessage.warning('核验链接无效，请从个人资料重新发起')
    return
  }
  window.open(verifyUrl.value, '_blank', 'noopener,noreferrer')
}

const checkStatus = async () => {
  if (!bizToken.value) return
  checking.value = true
  errorMsg.value = ''
  try {
    const res = await api.get('/user/real-name/status', { params: { biz_token: bizToken.value } })
    const data = res.data?.data || {}
    if (data.passed) {
      passed.value = true
      ElMessage.success('核验已通过，请返回提交实名')
    } else {
      errorMsg.value = '尚未检测到核验通过结果，请确认已完成活体检测'
    }
  } catch (e) {
    errorMsg.value = e.response?.data?.message || '查询失败'
  } finally {
    checking.value = false
  }
}

const goProfile = () => {
  router.push({
    path: '/user-center/profile',
    query: { face_biz_token: bizToken.value }
  })
}

onMounted(async () => {
  bizToken.value = (route.query.bizToken || route.query.biz_token || '').toString()
  if (!bizToken.value) {
    errorMsg.value = '缺少核验参数，请从个人资料重新发起实名'
    return
  }
  try {
    const res = await api.get('/user/real-name/status', { params: { biz_token: bizToken.value } })
    const data = res.data?.data || {}
    verifyUrl.value = data.verify_url || ''
    passed.value = !!data.passed
  } catch (e) {
    errorMsg.value = e.response?.data?.message || '加载核验信息失败'
  }
})
</script>

<style scoped>
.face-verify-page {
  min-height: 60vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
}
.face-card {
  width: 100%;
  max-width: 520px;
}
.actions {
  display: flex;
  gap: 12px;
  justify-content: center;
  flex-wrap: wrap;
}
.error-text {
  margin-top: 12px;
  color: #f56c6c;
  font-size: 13px;
}
</style>
