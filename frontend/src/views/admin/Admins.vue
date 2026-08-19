<template>
  <div class="admins-page">
    <div class="page-header">
      <h2 class="page-title">管理员管理</h2>
    </div>

    <el-card class="filter-card" shadow="never">
      <el-form :inline="true" :model="filters" @submit.prevent="handleSearch">
        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="手机号/昵称"
            clearable
            style="width: 220px"
            @keyup.enter="handleSearch"
          />
        </el-form-item>
        <el-form-item label="角色">
          <el-select v-model="filters.admin_role_id" placeholder="全部" clearable style="width: 160px">
            <el-option label="全部" value="" />
            <el-option
              v-for="role in roles"
              :key="role.id"
              :label="role.name"
              :value="role.id"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" value="" />
            <el-option label="正常" :value="1" />
            <el-option label="冻结" :value="2" />
            <el-option label="封禁" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="handleSearch">查询</el-button>
          <el-button :icon="Refresh" @click="handleReset">重置</el-button>
          <el-button type="success" :icon="Plus" @click="openDialog()">新增管理员</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card class="table-card" shadow="never">
      <el-table
        v-loading="loading"
        :data="admins"
        stripe
        border
        style="width: 100%"
      >
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column label="手机号" width="150">
          <template #default="{ row }">
            {{ maskPhone(row.phone) }}
          </template>
        </el-table-column>
        <el-table-column prop="nickname" label="昵称" min-width="120" show-overflow-tooltip />
        <el-table-column label="角色" min-width="120" show-overflow-tooltip>
          <template #default="{ row }">
            {{ row.adminRole?.name || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getStatusTagType(row.status)">{{ getStatusText(row.status) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="最后登录时间" width="180">
          <template #default="{ row }">
            {{ formatTime(row.last_login_time) }}
          </template>
        </el-table-column>
        <el-table-column label="创建时间" width="180">
          <template #default="{ row }">
            {{ formatTime(row.create_time) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="260" fixed="right" align="center">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="openDialog(row)">编辑</el-button>
            <el-button type="warning" link size="small" @click="openResetDialog(row)">重置密码</el-button>
            <el-popconfirm
              title="确定删除该管理员吗？删除后将降级为普通用户。"
              confirm-button-text="确定"
              cancel-button-text="取消"
              @confirm="handleDelete(row)"
            >
              <template #reference>
                <el-button type="danger" link size="small">删除</el-button>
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
          @size-change="fetchAdmins"
          @current-change="fetchAdmins"
        />
      </div>
    </el-card>

    <el-dialog
      v-model="dialogVisible"
      :title="form.id ? '编辑管理员' : '新增管理员'"
      width="520px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="100px">
        <el-form-item label="手机号" prop="phone">
          <el-input
            v-model="form.phone"
            placeholder="请输入手机号"
            maxlength="11"
            :disabled="!!form.id"
          />
        </el-form-item>
        <el-form-item v-if="!form.id" label="密码" prop="password">
          <el-input
            v-model="form.password"
            type="password"
            placeholder="请输入密码"
            show-password
          />
        </el-form-item>
        <el-form-item label="昵称" prop="nickname">
          <el-input v-model="form.nickname" placeholder="请输入昵称" maxlength="50" show-word-limit />
        </el-form-item>
        <el-form-item label="角色" prop="admin_role_id">
          <el-select v-model="form.admin_role_id" placeholder="请选择角色" style="width: 100%">
            <el-option
              v-for="role in roles"
              :key="role.id"
              :label="role.name"
              :value="role.id"
            />
          </el-select>
        </el-form-item>
        <el-form-item v-if="form.id" label="状态" prop="status">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">正常</el-radio>
            <el-radio :value="2">冻结</el-radio>
            <el-radio :value="3">封禁</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="submit">确定</el-button>
      </template>
    </el-dialog>

    <el-dialog
      v-model="resetDialogVisible"
      title="重置密码"
      width="460px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form ref="resetFormRef" :model="resetForm" :rules="resetRules" label-width="100px">
        <el-form-item label="管理员">
          <span>{{ selectedAdmin?.nickname || selectedAdmin?.phone || '-' }}</span>
        </el-form-item>
        <el-form-item label="新密码" prop="password">
          <el-input
            v-model="resetForm.password"
            type="password"
            placeholder="请输入新密码"
            show-password
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="resetDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="resetSubmitting" @click="submitReset">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh, Plus } from '@element-plus/icons-vue'
import api from '@/utils/api'

const loading = ref(false)
const admins = ref([])
const roles = ref([])

const filters = reactive({
  keyword: '',
  admin_role_id: '',
  status: ''
})

const pagination = reactive({
  page: 1,
  page_size: 20,
  total: 0
})

const buildParams = () => {
  const params = {
    page: pagination.page,
    page_size: pagination.page_size
  }
  if (filters.keyword) params.keyword = filters.keyword
  if (filters.admin_role_id !== '' && filters.admin_role_id !== null) {
    params.admin_role_id = filters.admin_role_id
  }
  if (filters.status !== '' && filters.status !== null) {
    params.status = filters.status
  }
  return params
}

const fetchAdmins = async () => {
  loading.value = true
  try {
    const response = await api.get('/admin/admins', { params: buildParams() })
    const data = response.data.data || {}
    admins.value = data.list || []
    pagination.total = data.total || 0
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '获取管理员列表失败')
  } finally {
    loading.value = false
  }
}

const fetchRoles = async () => {
  try {
    const response = await api.get('/admin/roles/active')
    roles.value = response.data.data || []
  } catch (error) {
    console.error('Fetch roles error:', error)
  }
}

const handleSearch = () => {
  pagination.page = 1
  fetchAdmins()
}

const handleReset = () => {
  filters.keyword = ''
  filters.admin_role_id = ''
  filters.status = ''
  pagination.page = 1
  fetchAdmins()
}

const getStatusText = (status) => {
  const map = { 1: '正常', 2: '冻结', 3: '封禁' }
  return map[status] || '未知'
}
const getStatusTagType = (status) => {
  const map = { 1: 'success', 2: 'warning', 3: 'danger' }
  return map[status] || 'info'
}
const formatTime = (time) => {
  if (!time) return '-'
  return new Date(time).toLocaleString('zh-CN')
}
const maskPhone = (phone) => {
  if (!phone || phone.length < 7) return phone || '-'
  return `${phone.slice(0, 3)}****${phone.slice(-4)}`
}

const dialogVisible = ref(false)
const submitting = ref(false)
const formRef = ref(null)
const form = reactive({
  id: null,
  phone: '',
  password: '',
  nickname: '',
  admin_role_id: null,
  status: 1
})

const rules = {
  phone: [{ required: true, message: '请输入手机号', trigger: 'blur' }],
  password: [{ required: true, message: '请输入密码', trigger: 'blur' }],
  nickname: [{ required: true, message: '请输入昵称', trigger: 'blur' }],
  admin_role_id: [{ required: true, message: '请选择角色', trigger: 'change' }]
}

const openDialog = (row) => {
  if (row) {
    Object.assign(form, {
      id: row.id,
      phone: row.phone || '',
      password: '',
      nickname: row.nickname || '',
      admin_role_id: row.adminRole?.id || row.admin_role_id || null,
      status: row.status || 1
    })
  } else {
    Object.assign(form, {
      id: null,
      phone: '',
      password: '',
      nickname: '',
      admin_role_id: null,
      status: 1
    })
  }
  dialogVisible.value = true
}

const submit = async () => {
  if (!formRef.value) return
  await formRef.value.validate(async (valid) => {
    if (!valid) return
    submitting.value = true
    try {
      if (form.id) {
        await api.put(`/admin/admins/${form.id}`, {
          nickname: form.nickname,
          admin_role_id: form.admin_role_id,
          status: form.status
        })
        ElMessage.success('更新成功')
      } else {
        await api.post('/admin/admins', {
          phone: form.phone,
          password: form.password,
          nickname: form.nickname,
          admin_role_id: form.admin_role_id
        })
        ElMessage.success('创建成功')
      }
      dialogVisible.value = false
      fetchAdmins()
    } catch (error) {
      ElMessage.error(error.response?.data?.message || '操作失败')
    } finally {
      submitting.value = false
    }
  })
}

const resetDialogVisible = ref(false)
const resetSubmitting = ref(false)
const resetFormRef = ref(null)
const selectedAdmin = ref(null)
const resetForm = reactive({
  password: ''
})

const resetRules = {
  password: [{ required: true, message: '请输入新密码', trigger: 'blur' }]
}

const openResetDialog = (row) => {
  selectedAdmin.value = row
  resetForm.password = ''
  resetDialogVisible.value = true
}

const submitReset = async () => {
  if (!resetFormRef.value || !selectedAdmin.value) return
  await resetFormRef.value.validate(async (valid) => {
    if (!valid) return
    resetSubmitting.value = true
    try {
      await api.post(`/admin/admins/${selectedAdmin.value.id}/reset-password`, {
        password: resetForm.password
      })
      ElMessage.success('重置密码成功')
      resetDialogVisible.value = false
    } catch (error) {
      ElMessage.error(error.response?.data?.message || '重置密码失败')
    } finally {
      resetSubmitting.value = false
    }
  })
}

const handleDelete = async (row) => {
  try {
    await api.delete(`/admin/admins/${row.id}`)
    ElMessage.success('删除成功')
    fetchAdmins()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '删除失败')
  }
}

onMounted(() => {
  fetchRoles()
  fetchAdmins()
})
</script>

<style scoped>
.admins-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.page-header {
  display: flex;
  align-items: center;
}
.page-title {
  margin: 0;
  font-size: 20px;
  font-weight: 600;
  color: #1e293b;
}
.filter-card :deep(.el-form-item) {
  margin-bottom: 0;
}
.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}
</style>
