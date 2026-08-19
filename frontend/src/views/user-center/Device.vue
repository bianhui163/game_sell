<template>
  <div class="device-page">
    <h2 class="page-title">设备登录安全</h2>

    <!-- 在线设备列表 -->
    <el-card shadow="never" class="section-card">
      <template #header>
        <div class="section-header">
          <span class="section-title">在线设备</span>
          <el-button text size="small" @click="fetchDevices">刷新</el-button>
        </div>
      </template>
      <el-table v-loading="deviceLoading" :data="devices" stripe>
        <el-table-column label="设备名称" prop="device_name" min-width="140" />
        <el-table-column label="IP地址" prop="ip" min-width="130" />
        <el-table-column label="最后登录时间" min-width="160">
          <template #default="{ row }">{{ formatTime(row.last_login_time) }}</template>
        </el-table-column>
        <el-table-column label="状态" width="110">
          <template #default="{ row }">
            <el-tag v-if="row.is_current" type="success" size="small">当前设备</el-tag>
            <el-tag v-else type="info" size="small">在线</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="120" fixed="right">
          <template #default="{ row }">
            <el-button
              v-if="!row.is_current"
              type="danger"
              link
              size="small"
              @click="handleForceLogout(row)"
            >
              强制下线
            </el-button>
            <span v-else class="text-placeholder">-</span>
          </template>
        </el-table-column>
        <template #empty>
          <el-empty description="暂无在线设备" />
        </template>
      </el-table>
    </el-card>

    <!-- 登录历史记录 -->
    <el-card shadow="never" class="section-card">
      <template #header>
        <div class="section-header">
          <span class="section-title">登录历史</span>
          <el-button text size="small" @click="fetchLoginLogs">刷新</el-button>
        </div>
      </template>
      <el-table v-loading="logLoading" :data="loginLogs" stripe>
        <el-table-column label="登录时间" min-width="160">
          <template #default="{ row }">{{ formatTime(row.login_time) }}</template>
        </el-table-column>
        <el-table-column label="IP" prop="ip" min-width="130" />
        <el-table-column label="设备" prop="device" min-width="140" />
        <el-table-column label="地理位置" prop="location" min-width="140" />
        <el-table-column label="状态" width="100">
          <template #default="{ row }">
            <el-tag v-if="row.status === 1 || row.status === 'success'" type="success" size="small">成功</el-tag>
            <el-tag v-else type="danger" size="small">失败</el-tag>
          </template>
        </el-table-column>
        <template #empty>
          <el-empty description="暂无登录记录" />
        </template>
      </el-table>
    </el-card>

    <!-- 安全设置 -->
    <el-card shadow="never" class="section-card">
      <template #header>
        <div class="section-header">
          <span class="section-title">安全设置</span>
        </div>
      </template>
      <div v-loading="settingsLoading" class="settings-list">
        <div class="setting-item">
          <div class="setting-info">
            <div class="setting-name">登录设备锁</div>
            <div class="setting-desc">开启后，新设备登录需进行安全验证</div>
          </div>
          <el-switch
            v-model="settings.device_lock"
            @change="(val) => saveSettings('device_lock', val)"
          />
        </div>
        <div class="setting-item">
          <div class="setting-info">
            <div class="setting-name">异地登录短信提醒</div>
            <div class="setting-desc">检测到异地登录时，发送短信提醒</div>
          </div>
          <el-switch
            v-model="settings.remote_login_alert"
            @change="(val) => saveSettings('remote_login_alert', val)"
          />
        </div>
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import api from '@/utils/api'

const deviceLoading = ref(false)
const logLoading = ref(false)
const settingsLoading = ref(false)

const devices = ref([])
const loginLogs = ref([])

const settings = reactive({
  device_lock: false,
  remote_login_alert: false
})

const formatTime = (t) => {
  if (!t) return '-'
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const fetchDevices = async () => {
  deviceLoading.value = true
  try {
    const res = await api.get('/user-center/devices')
    const data = res.data.data || {}
    devices.value = data.list || data || []
  } catch (err) {
    console.error('Fetch devices error:', err)
    devices.value = []
  } finally {
    deviceLoading.value = false
  }
}

const fetchLoginLogs = async () => {
  logLoading.value = true
  try {
    const res = await api.get('/user-center/login-logs')
    const data = res.data.data || {}
    loginLogs.value = data.list || data || []
  } catch (err) {
    console.error('Fetch login logs error:', err)
    loginLogs.value = []
  } finally {
    logLoading.value = false
  }
}

const fetchSettings = async () => {
  settingsLoading.value = true
  try {
    const res = await api.get('/user-center/security-settings')
    const data = res.data.data || {}
    settings.device_lock = !!data.device_lock
    settings.remote_login_alert = !!data.remote_login_alert
  } catch (err) {
    console.error('Fetch security settings error:', err)
  } finally {
    settingsLoading.value = false
  }
}

const handleForceLogout = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确认将设备「${row.device_name || row.ip}」强制下线？`,
      '提示',
      { type: 'warning', confirmButtonText: '确认下线', cancelButtonText: '取消' }
    )
  } catch { return }
  try {
    await api.delete(`/user-center/devices/${row.id}`)
    ElMessage.success('已强制下线')
    fetchDevices()
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '操作失败')
  }
}

const saveSettings = async (key, val) => {
  try {
    await api.put('/user-center/security-settings', { [key]: val ? 1 : 0 })
    ElMessage.success('设置已更新')
  } catch (err) {
    settings[key] = !val
    ElMessage.error(err.response?.data?.message || '设置更新失败')
  }
}

fetchDevices()
fetchLoginLogs()
fetchSettings()
</script>

<style scoped>
.device-page { padding: 0; }

.page-title {
  font-size: 20px; font-weight: 600; color: #303133;
  margin: 0 0 20px;
}

.section-card {
  margin-bottom: 16px;
  border-radius: 8px;
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.section-title {
  font-size: 15px;
  font-weight: 600;
  color: #303133;
}

.settings-list {
  display: flex;
  flex-direction: column;
}

.setting-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 0;
  border-bottom: 1px solid #f0f0f0;
}

.setting-item:last-child {
  border-bottom: none;
}

.setting-name {
  font-size: 14px;
  font-weight: 500;
  color: #303133;
  margin-bottom: 4px;
}

.setting-desc {
  font-size: 12px;
  color: #9ca3af;
}

.text-placeholder {
  font-size: 12px;
  color: #c0c4cc;
}
</style>
