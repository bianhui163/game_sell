<template>
  <div class="games-manage">
    <el-card shadow="never" class="filter-card">
      <el-form :inline="true" :model="filters" class="filter-form">
        <el-form-item label="状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" :value="null" />
            <el-option label="启用" :value="1" />
            <el-option label="禁用" :value="0" />
          </el-select>
        </el-form-item>
        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="游戏名称"
            clearable
            style="width: 200px"
            @keyup.enter="fetchList"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="fetchList">查询</el-button>
          <el-button :icon="Refresh" @click="reset">重置</el-button>
          <el-button type="primary" :icon="Plus" @click="openDialog()">新增游戏</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card shadow="never" class="table-card">
      <el-table v-loading="loading" :data="list" border stripe>
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column label="图标" width="80">
          <template #default="{ row }">
            <el-image
              v-if="row.icon"
              :src="row.icon"
              :alt="row.name"
              style="width: 40px; height: 40px; border-radius: 6px"
              fit="cover"
            />
            <div v-else class="no-icon">{{ row.name?.[0] || '?' }}</div>
          </template>
        </el-table-column>
        <el-table-column prop="name" label="游戏名称" min-width="120" />
        <el-table-column label="父级" width="120">
          <template #default="{ row }">
            {{ row.parent?.name || (row.parent_id === 0 ? '顶级' : '-') }}
          </template>
        </el-table-column>
        <el-table-column label="排序" width="100" align="center" prop="sort" />
        <el-table-column label="佣金率" width="120" align="center">
          <template #default="{ row }">
            <span v-if="row.commission_rate">{{ (row.commission_rate * 100).toFixed(2) }}%</span>
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-switch
              v-model="row.status"
              :active-value="1"
              :inactive-value="0"
              @change="toggleStatus(row)"
            />
          </template>
        </el-table-column>
        <el-table-column label="更新时间" width="170">
          <template #default="{ row }">
            {{ formatTime(row.update_time || row.create_time) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="160" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" size="small" link @click="openDialog(row)">编辑</el-button>
            <el-popconfirm
              title="确定要删除该游戏吗？"
              @confirm="handleDelete(row)"
            >
              <template #reference>
                <el-button type="danger" size="small" link>删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>

      <div class="pagination-wrapper">
        <el-pagination
          v-model:current-page="pagination.current_page"
          v-model:page-size="pagination.page_size"
          :page-sizes="[10, 20, 50]"
          :total="pagination.total"
          layout="total, sizes, prev, pager, next, jumper"
          background
          @size-change="fetchList"
          @current-change="fetchList"
        />
      </div>
    </el-card>

    <!-- 新增/编辑弹窗 -->
    <el-dialog
      v-model="dialogVisible"
      :title="form.id ? '编辑游戏' : '新增游戏'"
      width="560px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="100px">
        <el-form-item label="游戏名称" prop="name">
          <el-input v-model="form.name" placeholder="请输入游戏名称" maxlength="50" show-word-limit />
        </el-form-item>
        <el-form-item label="父级游戏">
          <el-select v-model="form.parent_id" placeholder="顶级游戏" clearable style="width: 100%">
            <el-option
              v-for="g in topLevelGames"
              :key="g.id"
              :label="g.name"
              :value="g.id"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="图标URL">
          <el-input v-model="form.icon" placeholder="请输入图标URL" />
        </el-form-item>
        <el-form-item label="排序">
          <el-input-number v-model="form.sort" :min="0" :max="999" style="width: 200px" />
          <span class="ml-2 text-gray-500">数字越小越靠前</span>
        </el-form-item>
        <el-form-item label="佣金率">
          <el-input-number
            v-model="form.commission_rate"
            :min="0"
            :max="1"
            :step="0.01"
            :precision="2"
            style="width: 200px"
          />
          <span class="ml-2 text-gray-500">0~1 之间（如 0.05 表示 5%）</span>
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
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
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh, Plus } from '@element-plus/icons-vue'
import api from '@/utils/api'

const list = ref([])
const allGames = ref([])
const loading = ref(false)
const submitting = ref(false)
const dialogVisible = ref(false)
const formRef = ref(null)
const form = reactive({
  id: null,
  name: '',
  parent_id: null,
  icon: '',
  sort: 0,
  commission_rate: 0,
  status: 1
})
const filters = reactive({
  status: null,
  keyword: ''
})
const pagination = reactive({
  current_page: 1,
  page_size: 20,
  total: 0
})

const rules = {
  name: [{ required: true, message: '请输入游戏名称', trigger: 'blur' }]
}

const topLevelGames = computed(() => {
  return allGames.value.filter((g) => g.parent_id === 0 && g.id !== form.id)
})

const formatTime = (t) => {
  if (!t) return '-'
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
}

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (filters.status !== null && filters.status !== '') params.status = filters.status
  if (filters.keyword) params.keyword = filters.keyword
  return params
}

const fetchList = async () => {
  loading.value = true
  try {
    const res = await api.get('/admin/games', { params: buildParams() })
    const data = res.data.data || {}
    list.value = data.list || data.data || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch games error:', e)
    ElMessage.error(e.response?.data?.message || '获取游戏列表失败')
  } finally {
    loading.value = false
  }
}

const fetchAllGames = async () => {
  try {
    const res = await api.get('/games')
    const data = res.data.data || []
    const flat = []
    data.forEach(g => {
      flat.push(g)
      if (g.children && g.children.length) {
        g.children.forEach(c => flat.push(c))
      }
    })
    allGames.value = flat
  } catch (e) {
    console.error('Fetch all games error:', e)
  }
}

const reset = () => {
  filters.status = null
  filters.keyword = ''
  pagination.current_page = 1
  fetchList()
}

const openDialog = (row) => {
  if (row) {
    Object.assign(form, {
      id: row.id,
      name: row.name,
      parent_id: row.parent_id || null,
      icon: row.icon || '',
      sort: row.sort || 0,
      commission_rate: parseFloat(row.commission_rate) || 0,
      status: row.status
    })
  } else {
    Object.assign(form, {
      id: null,
      name: '',
      parent_id: null,
      icon: '',
      sort: 0,
      commission_rate: 0,
      status: 1
    })
  }
  dialogVisible.value = true
}

const submit = async () => {
  if (!formRef.value) return
  try {
    await formRef.value.validate()
  } catch (e) {
    return
  }
  submitting.value = true
  try {
    const payload = {
      name: form.name,
      parent_id: form.parent_id || 0,
      icon: form.icon,
      sort: form.sort,
      commission_rate: form.commission_rate,
      status: form.status
    }
    if (form.id) {
      await api.put(`/admin/games/${form.id}`, payload)
      ElMessage.success('更新成功')
    } else {
      await api.post('/admin/games', payload)
      ElMessage.success('创建成功')
    }
    dialogVisible.value = false
    fetchList()
    fetchAllGames()
  } catch (e) {
    console.error('Submit game error:', e)
    ElMessage.error(e.response?.data?.message || '操作失败')
  } finally {
    submitting.value = false
  }
}

const toggleStatus = async (row) => {
  try {
    await api.put(`/admin/games/${row.id}`, { status: row.status })
    ElMessage.success('状态已更新')
  } catch (e) {
    row.status = row.status ? 0 : 1
    ElMessage.error(e.response?.data?.message || '状态更新失败')
  }
}

const handleDelete = async (row) => {
  try {
    await api.delete(`/admin/games/${row.id}`)
    ElMessage.success('删除成功')
    fetchList()
    fetchAllGames()
  } catch (e) {
    console.error('Delete game error:', e)
    ElMessage.error(e.response?.data?.message || '删除失败')
  }
}

onMounted(() => {
  fetchList()
  fetchAllGames()
})
</script>

<style scoped>
.games-manage {
  padding: 16px;
}

.filter-card {
  margin-bottom: 16px;
}

.filter-card :deep(.el-card__body) {
  padding-bottom: 0;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

.no-icon {
  width: 40px;
  height: 40px;
  border-radius: 6px;
  background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  font-size: 16px;
}

.ml-2 {
  margin-left: 8px;
}

.text-gray-500 {
  color: #909399;
  font-size: 13px;
}
</style>
