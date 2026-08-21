<template>
  <div class="users-page">
    <el-card class="filter-card" shadow="never">
      <el-form :inline="true" :model="filters" @submit.prevent="fetchUsers">
        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="手机号/昵称/真实姓名"
            clearable
            style="width: 220px"
            @keyup.enter="fetchUsers"
          />
        </el-form-item>
        <el-form-item label="角色">
          <el-select v-model="filters.role" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" value="" />
            <el-option label="买家" :value="1" />
            <el-option label="卖家" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item label="实名认证">
          <el-select v-model="filters.is_real_name" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" value="" />
            <el-option label="已认证" :value="1" />
            <el-option label="未认证" :value="0" />
          </el-select>
        </el-form-item>
        <el-form-item label="账号状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" value="" />
            <el-option label="正常" :value="1" />
            <el-option label="冻结" :value="2" />
            <el-option label="封禁" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="注册时间">
          <el-date-picker
            v-model="dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="YYYY-MM-DD"
            style="width: 260px"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="handleSearch">查询</el-button>
          <el-button :icon="Refresh" @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card class="table-card" shadow="never">
      <el-table
        v-loading="loading"
        :data="users"
        stripe
        border
        style="width: 100%"
      >
        <el-table-column prop="id" label="用户ID" width="80" />
        <el-table-column label="手机号" width="150">
          <template #default="{ row }">
            {{ maskPhone(row.phone) }}
          </template>
        </el-table-column>
        <el-table-column prop="nickname" label="昵称" min-width="120" show-overflow-tooltip />
        <el-table-column prop="real_name" label="真实姓名" min-width="120" show-overflow-tooltip />
        <el-table-column label="身份证号" width="200">
          <template #default="{ row }">
            {{ maskIdCard(row.id_card) }}
          </template>
        </el-table-column>
        <el-table-column label="角色" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getRoleTagType(row.role)">{{ getRoleText(row.role) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="实名状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="row.is_real_name ? 'success' : 'info'">
              {{ row.is_real_name ? '已认证' : '未认证' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="信用分" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getCreditTagType(row.credit_score)">{{ row.credit_score }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getStatusTagType(row.status)">{{ getStatusText(row.status) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="注册时间" width="180">
          <template #default="{ row }">
            {{ formatTime(row.create_time) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="320" fixed="right" align="center">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="showUserDetail(row)">详情</el-button>
            <el-button type="warning" link size="small" @click="openCreditDialog(row)">调整信用分</el-button>
            <el-button type="info" link size="small" @click="openRoleDialog(row)">调整角色</el-button>
            <el-button type="success" link size="small" @click="openResetPasswordDialog(row)">重置密码</el-button>
            <el-popconfirm
              :title="getStatusConfirmText(row)"
              confirm-button-text="确定"
              cancel-button-text="取消"
              @confirm="handleStatusChange(row)"
            >
              <template #reference>
                <el-button type="danger" link size="small">
                  {{ getStatusActionText(row.status) }}
                </el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>

      <div class="pagination-wrapper">
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.page_size"
          :page-sizes="[20, 50, 100]"
          :total="pagination.total"
          background
          layout="total, sizes, prev, pager, next, jumper"
          @size-change="fetchUsers"
          @current-change="fetchUsers"
        />
      </div>
    </el-card>

    <el-dialog v-model="showDetailDialog" title="用户详情" width="820px" destroy-on-close>
      <el-tabs v-model="detailTab" v-loading="detailLoading">
        <el-tab-pane label="基本信息" name="basic">
          <div v-if="selectedUser" class="detail-grid">
            <div class="detail-item">
              <span class="detail-label">用户ID</span>
              <span class="detail-value">{{ selectedUser.id }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">手机号</span>
              <span class="detail-value">{{ selectedUser.phone || '-' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">昵称</span>
              <span class="detail-value">{{ selectedUser.nickname || '-' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">真实姓名</span>
              <span class="detail-value">{{ selectedUser.real_name || '-' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">身份证号</span>
              <span class="detail-value">{{ selectedUser.id_card || '-' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">邮箱</span>
              <span class="detail-value">{{ selectedUser.email || '-' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">角色</span>
              <span class="detail-value">
                <el-tag :type="getRoleTagType(selectedUser.role)">{{ getRoleText(selectedUser.role) }}</el-tag>
              </span>
            </div>
            <div class="detail-item">
              <span class="detail-label">实名状态</span>
              <span class="detail-value">{{ selectedUser.is_real_name ? '已认证' : '未认证' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">信用分</span>
              <span class="detail-value">
                <el-tag :type="getCreditTagType(selectedUser.credit_score)">{{ selectedUser.credit_score }}</el-tag>
              </span>
            </div>
            <div class="detail-item">
              <span class="detail-label">余额</span>
              <span class="detail-value">¥{{ selectedUser.balance ?? 0 }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">冻结金额</span>
              <span class="detail-value">¥{{ selectedUser.frozen_amount ?? 0 }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">状态</span>
              <span class="detail-value">
                <el-tag :type="getStatusTagType(selectedUser.status)">{{ getStatusText(selectedUser.status) }}</el-tag>
              </span>
            </div>
            <div class="detail-item">
              <span class="detail-label">注册时间</span>
              <span class="detail-value">{{ formatTime(selectedUser.create_time) }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">最后登录时间</span>
              <span class="detail-value">{{ formatTime(selectedUser.last_login_time) }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">最后登录IP</span>
              <span class="detail-value">{{ selectedUser.last_login_ip || '-' }}</span>
            </div>
          </div>
        </el-tab-pane>
        <el-tab-pane label="交易记录" name="orders">
          <el-empty description="交易记录功能开发中" />
        </el-tab-pane>
        <el-tab-pane label="信用分流水" name="credit">
          <el-table v-loading="creditLoading" :data="creditHistory" stripe>
            <el-table-column label="调整时间" width="180">
              <template #default="{ row }">{{ formatTime(row.create_time) }}</template>
            </el-table-column>
            <el-table-column label="调整值" width="120" align="center">
              <template #default="{ row }">
                <span :class="['credit-change', row.change_value >= 0 ? 'positive' : 'negative']">
                  {{ row.change_value >= 0 ? '+' : '' }}{{ row.change_value }}
                </span>
              </template>
            </el-table-column>
            <el-table-column prop="remark" label="原因" min-width="200" show-overflow-tooltip />
            <el-table-column prop="operator" label="操作人" width="120" />
            <el-table-column label="变更后信用分" width="120" align="center">
              <template #default="{ row }">
                <el-tag :type="getCreditTagType(row.after_score)">{{ row.after_score }}</el-tag>
              </template>
            </el-table-column>
            <template #empty>
              <el-empty description="暂无信用分流水" />
            </template>
          </el-table>
        </el-tab-pane>
      </el-tabs>
    </el-dialog>

    <el-dialog v-model="creditDialogVisible" title="调整信用分" width="500px" destroy-on-close>
      <el-form :model="creditForm" label-width="100px">
        <el-form-item label="用户">
          <span>{{ selectedUser?.nickname || selectedUser?.phone || '-' }}</span>
        </el-form-item>
        <el-form-item label="当前信用分">
          <el-tag :type="getCreditTagType(selectedUser?.credit_score)">{{ selectedUser?.credit_score ?? '-' }}</el-tag>
        </el-form-item>
        <el-form-item label="调整值">
          <el-input-number v-model="creditForm.change_value" :min="-1000" :max="1000" :step="1" />
          <span class="form-tip">正数加分，负数减分</span>
        </el-form-item>
        <el-form-item label="调整原因" required>
          <el-input
            v-model="creditForm.reason"
            type="textarea"
            :rows="3"
            placeholder="请输入调整原因"
            maxlength="200"
            show-word-limit
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="creditDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="creditSubmitting" @click="submitCredit">提交</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="roleDialogVisible" title="调整角色" width="500px" destroy-on-close>
      <el-form :model="roleForm" label-width="100px">
        <el-form-item label="用户">
          <span>{{ selectedUser?.nickname || selectedUser?.phone || '-' }}</span>
        </el-form-item>
        <el-form-item label="当前角色">
          <el-tag :type="getRoleTagType(selectedUser?.role)">{{ getRoleText(selectedUser?.role) }}</el-tag>
        </el-form-item>
        <el-form-item label="新角色">
          <el-select v-model="roleForm.role" placeholder="请选择角色" style="width: 200px">
            <el-option label="买家" :value="1" />
            <el-option label="卖家" :value="2" />
          </el-select>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="roleDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="roleSubmitting" @click="submitRole">提交</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="resetPwdDialogVisible" title="重置密码" width="500px" destroy-on-close>
      <el-form :model="resetPwdForm" label-width="100px">
        <el-form-item label="用户">
          <span>{{ selectedUser?.nickname || selectedUser?.phone || '-' }}</span>
        </el-form-item>
        <el-form-item label="新密码" required>
          <el-input
            v-model="resetPwdForm.password"
            type="password"
            placeholder="请输入新密码（至少6位）"
            show-password
            maxlength="32"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="resetPwdDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="resetPwdSubmitting" @click="submitResetPassword">提交</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import api from '@/utils/api'

const loading = ref(false)
const users = ref([])

const filters = reactive({
  keyword: '',
  role: '',
  is_real_name: '',
  status: ''
})
const dateRange = ref([])

const pagination = reactive({
  page: 1,
  page_size: 20,
  total: 0
})

const fetchUsers = async () => {
  loading.value = true
  try {
    const params = {
      ...filters,
      start_date: dateRange.value?.[0] || undefined,
      end_date: dateRange.value?.[1] || undefined,
      page: pagination.page,
      page_size: pagination.page_size
    }
    Object.keys(params).forEach(key => {
      if (params[key] === '' || params[key] === null || params[key] === undefined) {
        delete params[key]
      }
    })
    const response = await api.get('/admin/users', { params })
    users.value = response.data.data?.list || []
    pagination.total = response.data.data?.total || 0
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '获取用户列表失败')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.page = 1
  fetchUsers()
}

const handleReset = () => {
  filters.keyword = ''
  filters.role = ''
  filters.is_real_name = ''
  filters.status = ''
  dateRange.value = []
  pagination.page = 1
  fetchUsers()
}

const getRoleText = (role) => {
  const map = { 1: '买家', 2: '卖家' }
  return map[role] || '未知'
}
const getRoleTagType = (role) => {
  const map = { 1: '', 2: 'success' }
  return map[role] || 'info'
}
const getStatusText = (status) => {
  const map = { 1: '正常', 2: '冻结', 3: '封禁' }
  return map[status] || '未知'
}
const getStatusTagType = (status) => {
  const map = { 1: 'success', 2: 'warning', 3: 'danger' }
  return map[status] || 'info'
}
const getCreditTagType = (score) => {
  const map = { 5: 'success', 4: 'primary', 3: 'info', 2: 'warning', 1: 'danger' }
  return map[score] || 'info'
}
const getStatusActionText = (status) => {
  if (status === 1) return '封禁'
  if (status === 2) return '解冻'
  if (status === 3) return '解封'
  return '操作'
}
const getStatusConfirmText = (user) => {
  const name = user.nickname || user.phone || ''
  if (user.status === 1) return `确定封禁用户 ${name} 吗?封禁后用户将无法登录。`
  if (user.status === 2) return `确定解冻用户 ${name} 吗?`
  if (user.status === 3) return `确定解封用户 ${name} 吗?`
  return '确定操作吗?'
}
const formatTime = (time) => {
  if (!time) return '-'
  return new Date(time).toLocaleString('zh-CN')
}
const maskPhone = (phone) => {
  if (!phone || phone.length < 7) return phone || '-'
  return `${phone.slice(0, 3)}****${phone.slice(-4)}`
}
const maskIdCard = (id) => {
  if (!id || id.length < 10) return id || '-'
  return `${id.slice(0, 6)}********${id.slice(-4)}`
}

const showDetailDialog = ref(false)
const detailLoading = ref(false)
const detailTab = ref('basic')
const selectedUser = ref(null)

const creditLoading = ref(false)
const creditHistory = ref([])

const showUserDetail = async (user) => {
  selectedUser.value = user
  showDetailDialog.value = true
  detailTab.value = 'basic'
  creditHistory.value = []
}

watch(detailTab, async (val) => {
  if (val === 'credit' && selectedUser.value) {
    await fetchCreditHistory(selectedUser.value.id)
  }
})

const fetchCreditHistory = async (id) => {
  creditLoading.value = true
  try {
    const response = await api.get(`/admin/users/${id}/credit`)
    creditHistory.value = response.data.data?.recent_logs || []
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '获取信用分流水失败')
    creditHistory.value = []
  } finally {
    creditLoading.value = false
  }
}

const handleStatusChange = async (user) => {
  let targetStatus
  if (user.status === 1) targetStatus = 3
  else if (user.status === 2) targetStatus = 1
  else if (user.status === 3) targetStatus = 1
  else targetStatus = 1
  try {
    await api.post(`/admin/users/${user.id}/status`, { status: targetStatus })
    ElMessage.success('操作成功')
    fetchUsers()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '操作失败')
  }
}

const creditDialogVisible = ref(false)
const creditSubmitting = ref(false)
const creditForm = reactive({
  change_value: 0,
  reason: ''
})
const openCreditDialog = (user) => {
  selectedUser.value = user
  creditForm.change_value = 0
  creditForm.reason = ''
  creditDialogVisible.value = true
}
const submitCredit = async () => {
  if (!selectedUser.value) return
  if (!creditForm.reason.trim()) {
    ElMessage.warning('请输入调整原因')
    return
  }
  if (creditForm.change_value === 0) {
    ElMessage.warning('调整值不能为 0')
    return
  }
  creditSubmitting.value = true
  try {
    await api.post(`/admin/users/${selectedUser.value.id}/credit`, {
      change_value: creditForm.change_value,
      reason: creditForm.reason
    })
    ElMessage.success('调整成功')
    creditDialogVisible.value = false
    fetchUsers()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '调整失败')
  } finally {
    creditSubmitting.value = false
  }
}

const roleDialogVisible = ref(false)
const roleSubmitting = ref(false)
const roleForm = reactive({ role: 1 })
const openRoleDialog = (user) => {
  selectedUser.value = user
  roleForm.role = user.role
  roleDialogVisible.value = true
}
const submitRole = async () => {
  if (!selectedUser.value) return
  roleSubmitting.value = true
  try {
    await api.post(`/admin/users/${selectedUser.value.id}/role`, { role: roleForm.role })
    ElMessage.success('调整成功')
    roleDialogVisible.value = false
    fetchUsers()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '调整失败')
  } finally {
    roleSubmitting.value = false
  }
}

const resetPwdDialogVisible = ref(false)
const resetPwdSubmitting = ref(false)
const resetPwdForm = reactive({ password: '' })
const openResetPasswordDialog = (user) => {
  selectedUser.value = user
  resetPwdForm.password = ''
  resetPwdDialogVisible.value = true
}
const submitResetPassword = async () => {
  if (!selectedUser.value) return
  if (!resetPwdForm.password || resetPwdForm.password.length < 6) {
    ElMessage.warning('密码至少6位')
    return
  }
  resetPwdSubmitting.value = true
  try {
    await api.post(`/admin/users/${selectedUser.value.id}/reset-password`, {
      password: resetPwdForm.password
    })
    ElMessage.success('密码重置成功')
    resetPwdDialogVisible.value = false
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '重置失败')
  } finally {
    resetPwdSubmitting.value = false
  }
}

onMounted(() => {
  fetchUsers()
})
</script>

<style scoped>
.users-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.filter-card :deep(.el-form-item) {
  margin-bottom: 0;
}
.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}
.detail-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px 24px;
}
.detail-item {
  display: flex;
  align-items: center;
  min-height: 32px;
  padding: 8px 12px;
  background: #f8fafc;
  border-radius: 4px;
}
.detail-label {
  width: 96px;
  color: #64748b;
  font-size: 13px;
  flex-shrink: 0;
}
.detail-value {
  color: #1e293b;
  font-size: 14px;
}
.form-tip {
  margin-left: 12px;
  color: #94a3b8;
  font-size: 12px;
}
.credit-change.positive {
  color: #16a34a;
  font-weight: 600;
}
.credit-change.negative {
  color: #dc2626;
  font-weight: 600;
}
</style>
