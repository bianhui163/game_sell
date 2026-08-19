<template>
  <div class="menus-page">
    <div class="page-header">
      <h2 class="page-title">菜单管理</h2>
      <el-button type="primary" :icon="Plus" @click="openCreateDialog(0)">新增顶级菜单</el-button>
    </div>

    <el-card shadow="never">
      <div class="tip-bar">
        <el-alert type="info" :closable="false" show-icon>
          <template #title>
            菜单调整后，对应角色需重新登录或刷新页面生效；新增菜单需在 <code>src/views/admin/</code> 下创建对应 Vue 组件文件。
          </template>
        </el-alert>
      </div>

      <el-table
        v-loading="loading"
        :data="tree"
        row-key="id"
        border
        default-expand-all
        :tree-props="{ children: 'children' }"
      >
        <el-table-column prop="title" label="菜单名称" min-width="180" />
        <el-table-column prop="path" label="路由路径" width="150">
          <template #default="{ row }">
            <span>{{ row.path || '-' }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="component" label="组件" width="150">
          <template #default="{ row }">
            <span>{{ row.component || '（目录）' }}</span>
          </template>
        </el-table-column>
        <el-table-column label="图标" width="120" align="center">
          <template #default="{ row }">
            <el-icon v-if="row.icon" :size="18">
              <component :is="getIcon(row.icon)" />
            </el-icon>
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column prop="permission" label="权限标识" width="160">
          <template #default="{ row }">
            <el-tag v-if="row.permission" size="small" type="info">{{ row.permission }}</el-tag>
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column prop="sort" label="排序" width="80" align="center" />
        <el-table-column label="状态" width="160" align="center">
          <template #default="{ row }">
            <el-tag :type="row.status === 1 ? 'success' : 'danger'" size="small">
              {{ row.status === 1 ? '启用' : '禁用' }}
            </el-tag>
            <el-tag v-if="row.visible === 0" size="small" type="warning" class="ml-1">隐藏</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="220" fixed="right" align="center">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="openCreateDialog(row.id)">新增子级</el-button>
            <el-button type="primary" link size="small" @click="openEditDialog(row)">编辑</el-button>
            <el-popconfirm
              :title="`确定要删除【${row.title}】吗？`"
              @confirm="handleDelete(row)"
            >
              <template #reference>
                <el-button type="danger" link size="small">删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <!-- 新增/编辑弹窗 -->
    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑菜单' : '新增菜单'"
      width="600px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="100px">
        <el-form-item label="父级菜单" prop="parent_id">
          <el-cascader
            v-model="form.parent_id"
            :options="parentOptions"
            :props="cascaderProps"
            placeholder="顶级菜单"
            clearable
            style="width: 100%"
          />
        </el-form-item>
        <el-form-item label="菜单名称" prop="title">
          <el-input v-model="form.title" placeholder="如：工作台" maxlength="50" />
        </el-form-item>
        <el-form-item label="路由路径" prop="path">
          <el-input v-model="form.path" placeholder="如：dashboard（相对/admin）" maxlength="100" />
        </el-form-item>
        <el-form-item label="组件路径" prop="component">
          <el-input v-model="form.component" placeholder="如：Dashboard（相对src/views/admin/，目录型留空）" maxlength="100" />
        </el-form-item>
        <el-form-item label="图标" prop="icon">
          <el-select v-model="form.icon" placeholder="选择图标" filterable clearable style="width: 100%">
            <el-option
              v-for="name in iconNames"
              :key="name"
              :label="name"
              :value="name"
            >
              <span style="display: flex; align-items: center; gap: 8px;">
                <el-icon><component :is="getIcon(name)" /></el-icon>
                <span>{{ name }}</span>
              </span>
            </el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="权限标识" prop="permission">
          <el-input v-model="form.permission" placeholder="如：dashboard.view（留空表示不校验权限）" maxlength="50" />
        </el-form-item>
        <el-form-item label="排序" prop="sort">
          <el-input-number v-model="form.sort" :min="0" :max="9999" style="width: 200px" />
          <span class="ml-2 text-gray-400 text-xs">数值越小越靠前</span>
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio :label="1">启用</el-radio>
            <el-radio :label="0">禁用</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="是否显示">
          <el-radio-group v-model="form.visible">
            <el-radio :label="1">显示</el-radio>
            <el-radio :label="0">隐藏</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitLoading" @click="submitForm">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Plus } from '@element-plus/icons-vue'
import {
  Platform, Odometer, User, Box, Document, List, ChatLineRound,
  Money, Grid, Picture, Setting, UserFilled, Key,
  Connection, Star, WarnTriangleFilled, Service, Tools, Menu
} from '@element-plus/icons-vue'
import api from '@/utils/api'

// 图标映射表
const iconMap = {
  Platform, Odometer, User, Box, Document, List, ChatLineRound,
  Money, Grid, Picture, Setting, UserFilled, Key,
  Connection, Star, WarnTriangleFilled, Service, Tools, Menu
}
const iconNames = Object.keys(iconMap)
function getIcon(name) {
  return iconMap[name] || null
}

const loading = ref(false)
const tree = ref([])
const dialogVisible = ref(false)
const submitLoading = ref(false)
const isEdit = ref(false)
const editingId = ref(null)
const formRef = ref(null)

const form = reactive({
  parent_id: 0,
  title: '',
  path: '',
  component: '',
  icon: '',
  permission: '',
  sort: 0,
  status: 1,
  visible: 1
})

const rules = {
  title: [{ required: true, message: '请输入菜单名称', trigger: 'blur' }],
  path: [{ required: true, message: '请输入路由路径', trigger: 'blur' }]
}

// 父级菜单选项（用于级联选择）
const parentOptions = computed(() => {
  // 将树转为级联选择器格式
  const buildOptions = (nodes) => {
    return nodes.map(node => {
      const opt = { value: node.id, label: node.title }
      if (node.children && node.children.length) {
        opt.children = buildOptions(node.children)
      }
      return opt
    })
  }
  return buildOptions(tree.value)
})

const cascaderProps = {
  checkStrictly: true,
  emitPath: false,
  value: 'value',
  label: 'label',
  children: 'children'
}

async function fetchTree() {
  loading.value = true
  try {
    const response = await api.get('/admin/menus')
    tree.value = response.data.data || []
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '加载菜单失败')
    tree.value = []
  } finally {
    loading.value = false
  }
}

function openCreateDialog(parentId) {
  isEdit.value = false
  editingId.value = null
  Object.assign(form, {
    parent_id: parentId || 0,
    title: '',
    path: '',
    component: '',
    icon: '',
    permission: '',
    sort: 0,
    status: 1,
    visible: 1
  })
  dialogVisible.value = true
}

function openEditDialog(row) {
  isEdit.value = true
  editingId.value = row.id
  Object.assign(form, {
    parent_id: row.parent_id || 0,
    title: row.title,
    path: row.path,
    component: row.component || '',
    icon: row.icon || '',
    permission: row.permission || '',
    sort: row.sort,
    status: row.status,
    visible: row.visible
  })
  dialogVisible.value = true
}

async function submitForm() {
  if (!formRef.value) return
  try {
    await formRef.value.validate()
  } catch {
    return
  }

  submitLoading.value = true
  try {
    const payload = { ...form }
    // 级联选择器返回 null 时表示顶级
    if (!payload.parent_id) {
      payload.parent_id = 0
    }

    if (isEdit.value) {
      await api.put(`/admin/menus/${editingId.value}`, payload)
      ElMessage.success('菜单已更新')
    } else {
      await api.post('/admin/menus', payload)
      ElMessage.success('菜单已创建')
    }
    dialogVisible.value = false
    fetchTree()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '操作失败')
  } finally {
    submitLoading.value = false
  }
}

async function handleDelete(row) {
  try {
    await api.delete(`/admin/menus/${row.id}`)
    ElMessage.success('菜单已删除')
    fetchTree()
  } catch (error) {
    ElMessage.error(error.response?.data?.message || '删除失败')
  }
}

onMounted(() => {
  fetchTree()
})
</script>

<style scoped>
.menus-page {
  padding: 0;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.page-title {
  font-size: 20px;
  font-weight: 600;
  color: #1e293b;
  margin: 0;
}

.tip-bar {
  margin-bottom: 16px;
}

.tip-bar code {
  background: #f1f5f9;
  padding: 1px 6px;
  border-radius: 3px;
  font-size: 12px;
  color: #db2777;
}

.ml-1 {
  margin-left: 4px;
}

.ml-2 {
  margin-left: 8px;
}

.text-gray-400 {
  color: #94a3b8;
}

.text-xs {
  font-size: 12px;
}
</style>
