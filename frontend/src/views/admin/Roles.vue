<template>
  <div class="roles-page">
    <div class="page-header">
      <h2 class="page-title">角色权限</h2>
    </div>

    <el-card class="filter-card" shadow="never">
      <el-form :inline="true" :model="filters" @submit.prevent="handleSearch">
        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="角色名称/标识"
            clearable
            style="width: 220px"
            @keyup.enter="handleSearch"
          />
        </el-form-item>
        <el-form-item label="状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" value="" />
            <el-option label="启用" :value="1" />
            <el-option label="禁用" :value="0" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="handleSearch">查询</el-button>
          <el-button :icon="Refresh" @click="handleReset">重置</el-button>
          <el-button type="primary" :icon="Plus" @click="openDialog()">新增角色</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card class="table-card" shadow="never">
      <el-table
        v-loading="loading"
        :data="roles"
        stripe
        border
        style="width: 100%"
      >
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column prop="name" label="角色名称" min-width="140" show-overflow-tooltip />
        <el-table-column prop="slug" label="标识" width="160" show-overflow-tooltip />
        <el-table-column prop="description" label="描述" min-width="180" show-overflow-tooltip />
        <el-table-column label="权限数量" width="100" align="center">
          <template #default="{ row }">
            {{ Array.isArray(row.permissions) ? row.permissions.length : 0 }}
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-switch
              v-model="row.status"
              :active-value="1"
              :inactive-value="0"
              :disabled="row.slug === 'super_admin'"
              @change="toggleStatus(row)"
            />
          </template>
        </el-table-column>
        <el-table-column label="创建时间" width="180">
          <template #default="{ row }">
            {{ formatTime(row.create_time) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="160" fixed="right" align="center">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="openDialog(row)">编辑</el-button>
            <el-popconfirm
              title="确定要删除该角色吗？"
              confirm-button-text="确定"
              cancel-button-text="取消"
              @confirm="handleDelete(row)"
            >
              <template #reference>
                <el-button
                  type="danger"
                  link
                  size="small"
                  :disabled="row.slug === 'super_admin'"
                >删除</el-button>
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
          @size-change="fetchRoles"
          @current-change="fetchRoles"
        />
      </div>
    </el-card>

    <el-dialog
      v-model="dialogVisible"
      :title="form.id ? '编辑角色' : '新增角色'"
      width="640px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="90px">
        <el-form-item label="角色名称" prop="name">
          <el-input
            v-model="form.name"
            placeholder="请输入角色名称"
            maxlength="50"
            :disabled="isSuperAdminEdit"
          />
        </el-form-item>
        <el-form-item label="标识" prop="slug">
          <el-input
            v-model="form.slug"
            placeholder="字母、数字、下划线、横线"
            maxlength="50"
            :disabled="isSuperAdminEdit"
          />
        </el-form-item>
        <el-form-item label="描述" prop="description">
          <el-input
            v-model="form.description"
            type="textarea"
            :rows="2"
            placeholder="请输入角色描述"
            maxlength="200"
            show-word-limit
          />
        </el-form-item>
        <el-form-item label="权限" prop="permissions">
          <div class="permission-tree-wrapper">
            <el-tree
              ref="permissionTreeRef"
              :data="permissionTree"
              :props="treeProps"
              show-checkbox
              node-key="key"
              default-expand-all
            />
          </div>
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="form.status" :disabled="isSuperAdminEdit">
            <el-radio :value="1">启用</el-radio>
            <el-radio :value="0">禁用</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="submit">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, nextTick } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh, Plus } from '@element-plus/icons-vue'
import api from '@/utils/api'

const loading = ref(false)
const roles = ref([])

const filters = reactive({
  keyword: '',
  status: ''
})

const pagination = reactive({
  page: 1,
  page_size: 20,
  total: 0
})

const permissionGroups = ref({})
const treeProps = {
  label: 'label',
  children: 'children',
  disabled: 'disabled'
}
const permissionTree = computed(() => {
  const disabled = isSuperAdminEdit.value
  return Object.entries(permissionGroups.value).map(([groupKey, group]) => ({
    key: groupKey,
    label: group.name || groupKey,
    disabled,
    children: Object.entries(group.items || {}).map(([permKey, permLabel]) => ({
      key: permKey,
      label: permLabel,
      disabled
    }))
  }))
})

const fetchRoles = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.page,
      page_size: pagination.page_size
    }
    if (filters.keyword) params.keyword = filters.keyword
    if (filters.status !== '' && filters.status !== null) {
      params.status = filters.status
    }
    const response = await api.get('/admin/roles', { params })
    const data = response.data.data || {}
    roles.value = data.list || []
    pagination.total = data.total || 0
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '获取角色列表失败')
  } finally {
    loading.value = false
  }
}

const fetchPermissions = async () => {
  try {
    const response = await api.get('/admin/permissions')
    permissionGroups.value = response.data.data || {}
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '获取权限定义失败')
  }
}

const handleSearch = () => {
  pagination.page = 1
  fetchRoles()
}

const handleReset = () => {
  filters.keyword = ''
  filters.status = ''
  pagination.page = 1
  fetchRoles()
}

const formatTime = (time) => {
  if (!time) return '-'
  return new Date(time).toLocaleString('zh-CN')
}

const toggleStatus = async (row) => {
  try {
    await api.put(`/admin/roles/${row.id}`, {
      name: row.name,
      slug: row.slug,
      description: row.description,
      permissions: row.permissions || [],
      status: row.status
    })
    ElMessage.success('状态更新成功')
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '状态更新失败')
    row.status = row.status === 1 ? 0 : 1
  }
}

const handleDelete = async (row) => {
  try {
    await api.delete(`/admin/roles/${row.id}`)
    ElMessage.success('删除成功')
    fetchRoles()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '删除失败')
  }
}

const dialogVisible = ref(false)
const submitting = ref(false)
const formRef = ref(null)
const permissionTreeRef = ref(null)
const editingRole = ref(null)

const form = reactive({
  id: null,
  name: '',
  slug: '',
  description: '',
  permissions: [],
  status: 1
})

const rules = {
  name: [{ required: true, message: '请输入角色名称', trigger: 'blur' }],
  slug: [
    { required: true, message: '请输入角色标识', trigger: 'blur' },
    { pattern: /^[a-zA-Z0-9_-]+$/, message: '只能包含字母、数字、下划线和横线', trigger: 'blur' }
  ]
}

const isSuperAdminEdit = computed(() => {
  return !!editingRole.value && editingRole.value.slug === 'super_admin'
})

const openDialog = async (row) => {
  if (row) {
    editingRole.value = row
    Object.assign(form, {
      id: row.id,
      name: row.name || '',
      slug: row.slug || '',
      description: row.description || '',
      permissions: Array.isArray(row.permissions) ? [...row.permissions] : [],
      status: row.status ?? 1
    })
  } else {
    editingRole.value = null
    Object.assign(form, {
      id: null,
      name: '',
      slug: '',
      description: '',
      permissions: [],
      status: 1
    })
  }
  dialogVisible.value = true
  await nextTick()
  if (permissionTreeRef.value) {
    permissionTreeRef.value.setCheckedKeys(form.permissions)
  }
}

const submit = async () => {
  if (!formRef.value) return
  await formRef.value.validate(async (valid) => {
    if (!valid) return
    const checkedKeys = permissionTreeRef.value
      ? permissionTreeRef.value.getCheckedKeys(true)
      : []
    submitting.value = true
    try {
      const payload = {
        name: form.name,
        slug: form.slug,
        description: form.description,
        permissions: checkedKeys,
        status: form.status
      }
      if (form.id) {
        await api.put(`/admin/roles/${form.id}`, payload)
        ElMessage.success('更新成功')
      } else {
        await api.post('/admin/roles', payload)
        ElMessage.success('创建成功')
      }
      dialogVisible.value = false
      fetchRoles()
    } catch (error) {
      ElMessage.error(error.response?.data?.message || '操作失败')
    } finally {
      submitting.value = false
    }
  })
}

onMounted(() => {
  fetchRoles()
  fetchPermissions()
})
</script>

<style scoped>
.roles-page {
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
.permission-tree-wrapper {
  width: 100%;
  max-height: 280px;
  overflow-y: auto;
  border: 1px solid #e4e7ed;
  border-radius: 4px;
  padding: 8px 12px;
}
</style>
