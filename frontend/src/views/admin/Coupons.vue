<template>
  <div class="coupons-manage">
    <el-card shadow="never" class="filter-card">
      <el-form :inline="true" :model="filters" class="filter-form">
        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="优惠券名称"
            clearable
            style="width: 200px"
            @keyup.enter="fetchList"
          />
        </el-form-item>
        <el-form-item label="类型">
          <el-select v-model="filters.type" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" :value="null" />
            <el-option label="满减" :value="1" />
            <el-option label="折扣" :value="2" />
            <el-option label="现金" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="状态">
          <el-select v-model="filters.status" placeholder="全部" clearable style="width: 120px">
            <el-option label="全部" :value="null" />
            <el-option label="启用" :value="1" />
            <el-option label="禁用" :value="0" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="handleSearch">查询</el-button>
          <el-button :icon="Refresh" @click="reset">重置</el-button>
          <el-button type="primary" :icon="Plus" @click="openDialog()">新增优惠券</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card shadow="never" class="table-card">
      <el-table v-loading="loading" :data="list" border stripe style="width: 100%">
        <el-table-column prop="id" label="ID" width="70" />
        <el-table-column prop="name" label="优惠券名称" min-width="160" show-overflow-tooltip />

        <el-table-column label="类型" width="100">
          <template #default="{ row }">
            <el-tag :type="getTypeTag(row.type)" effect="light" size="small">
              {{ getTypeText(row.type) }}
            </el-tag>
          </template>
        </el-table-column>

        <el-table-column label="面值" width="110" align="right">
          <template #default="{ row }">
            <span class="value-text">{{ formatValue(row) }}</span>
          </template>
        </el-table-column>

        <el-table-column label="最低消费" width="110" align="right">
          <template #default="{ row }">
            <span>¥{{ row.min_amount ?? '0.00' }}</span>
          </template>
        </el-table-column>

        <el-table-column label="适用范围" min-width="140">
          <template #default="{ row }">
            <el-tag v-if="row.scope === 2" type="warning" effect="plain" size="small">
              {{ row.game_name || row.game?.name || '指定游戏' }}
            </el-tag>
            <span v-else class="text-gray-500">全部游戏</span>
          </template>
        </el-table-column>

        <el-table-column label="已领/总量" width="160">
          <template #default="{ row }">
            <el-progress
              :percentage="getReceivedPercent(row)"
              :format="() => `${row.received || 0}/${row.total || 0}`"
              :status="getReceivedPercent(row) >= 100 ? 'success' : ''"
            />
          </template>
        </el-table-column>

        <el-table-column label="有效期" min-width="320">
          <template #default="{ row }">
            <div class="time-range">
              <div>{{ row.start_time || '-' }}</div>
              <div class="time-sep">至</div>
              <div>{{ row.end_time || '-' }}</div>
            </div>
          </template>
        </el-table-column>

        <el-table-column label="状态" width="90">
          <template #default="{ row }">
            <el-switch
              v-model="row.status"
              :active-value="1"
              :inactive-value="0"
              @change="toggleStatus(row)"
            />
          </template>
        </el-table-column>

        <el-table-column label="操作" width="130" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" :icon="Edit" link size="small" @click="openDialog(row)">编辑</el-button>
            <el-popconfirm
              title="确定要删除该优惠券吗？"
              @confirm="handleDelete(row)"
            >
              <template #reference>
                <el-button type="danger" :icon="Delete" link size="small">删除</el-button>
              </template>
            </el-popconfirm>
          </template>
        </el-table-column>

        <template #empty>
          <div class="empty-text">暂无优惠券数据</div>
        </template>
      </el-table>

      <div v-if="pagination.total > 0" class="pagination-wrapper">
        <el-pagination
          v-model:current-page="pagination.current_page"
          v-model:page-size="pagination.page_size"
          :page-sizes="[10, 20, 50, 100]"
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
      :title="form.id ? '编辑优惠券' : '新增优惠券'"
      width="640px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="100px">
        <el-form-item label="名称" prop="name">
          <el-input v-model="form.name" placeholder="请输入优惠券名称" maxlength="50" show-word-limit />
        </el-form-item>
        <el-form-item label="类型" prop="type">
          <el-select v-model="form.type" placeholder="请选择类型" style="width: 100%">
            <el-option label="满减" :value="1" />
            <el-option label="折扣" :value="2" />
            <el-option label="现金" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item label="面值" prop="value">
          <el-input-number v-model="form.value" :min="0" :precision="2" style="width: 200px" />
          <span class="ml-2 text-gray-500">{{ form.type === 2 ? '折（如 8.5 表示 85 折）' : '元' }}</span>
        </el-form-item>
        <el-form-item label="最低消费" prop="min_amount">
          <el-input-number v-model="form.min_amount" :min="0" :precision="2" style="width: 200px" />
          <span class="ml-2 text-gray-500">元</span>
        </el-form-item>
        <el-form-item label="适用范围" prop="scope">
          <el-select v-model="form.scope" placeholder="请选择适用范围" style="width: 100%">
            <el-option label="全部游戏" :value="1" />
            <el-option label="指定游戏" :value="2" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="form.scope === 2" label="指定游戏" prop="game_id">
          <el-select
            v-model="form.game_id"
            placeholder="请选择游戏"
            filterable
            :loading="gameLoading"
            style="width: 100%"
          >
            <el-option
              v-for="game in games"
              :key="game.id"
              :label="game.name"
              :value="game.id"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="发放总量" prop="total">
          <el-input-number v-model="form.total" :min="1" :precision="0" style="width: 200px" />
          <span class="ml-2 text-gray-500">张</span>
        </el-form-item>
        <el-form-item label="开始时间" prop="start_time">
          <el-date-picker
            v-model="form.start_time"
            type="datetime"
            placeholder="请选择开始时间"
            value-format="YYYY-MM-DD HH:mm:ss"
            style="width: 100%"
          />
        </el-form-item>
        <el-form-item label="结束时间" prop="end_time">
          <el-date-picker
            v-model="form.end_time"
            type="datetime"
            placeholder="请选择结束时间"
            value-format="YYYY-MM-DD HH:mm:ss"
            style="width: 100%"
          />
        </el-form-item>
        <el-form-item label="状态">
          <el-switch v-model="form.status" :active-value="1" :inactive-value="0" active-text="启用" inactive-text="禁用" />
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
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Plus, Search, Refresh, Edit, Delete } from '@element-plus/icons-vue'
import api from '@/utils/api'

const list = ref([])
const loading = ref(false)
const submitting = ref(false)
const dialogVisible = ref(false)
const formRef = ref(null)

const games = ref([])
const gameLoading = ref(false)

const form = reactive({
  id: null,
  name: '',
  type: 1,
  value: 0,
  min_amount: 0,
  scope: 1,
  game_id: null,
  total: 100,
  start_time: '',
  end_time: '',
  status: 1
})
const filters = reactive({
  keyword: '',
  type: null,
  status: null
})
const pagination = reactive({
  current_page: 1,
  page_size: 20,
  total: 0
})

const rules = {
  name: [{ required: true, message: '请输入优惠券名称', trigger: 'blur' }],
  type: [{ required: true, message: '请选择类型', trigger: 'change' }],
  value: [{ required: true, message: '请输入面值', trigger: 'blur' }],
  total: [{ required: true, message: '请输入发放总量', trigger: 'blur' }],
  start_time: [{ required: true, message: '请选择开始时间', trigger: 'change' }],
  end_time: [{ required: true, message: '请选择结束时间', trigger: 'change' }],
  game_id: [{ required: true, message: '请选择游戏', trigger: 'change' }]
}

const getTypeText = (type) => ({ 1: '满减', 2: '折扣', 3: '现金' }[type] || '未知')
const getTypeTag = (type) => ({ 1: 'warning', 2: 'success', 3: 'primary' }[type] || 'info')

const formatValue = (row) => {
  if (row.type === 2) {
    return `${row.value}折`
  }
  return `¥${row.value}`
}

const getReceivedPercent = (row) => {
  if (!row.total || row.total === 0) return 0
  const p = Math.round(((row.received || 0) / row.total) * 100)
  return Math.min(p, 100)
}

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (filters.keyword) params.keyword = filters.keyword
  if (filters.type !== null && filters.type !== '') params.type = filters.type
  if (filters.status !== null && filters.status !== '') params.status = filters.status
  return params
}

const fetchList = async () => {
  loading.value = true
  try {
    const res = await api.get('/admin/coupons', { params: buildParams() })
    const data = res.data.data || {}
    list.value = data.data || data.list || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch coupons error:', e)
    ElMessage.error(e.response?.data?.message || '获取优惠券列表失败')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.current_page = 1
  fetchList()
}

const reset = () => {
  filters.keyword = ''
  filters.type = null
  filters.status = null
  pagination.current_page = 1
  fetchList()
}

const fetchGames = async () => {
  gameLoading.value = true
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
    games.value = flat
  } catch (e) {
    console.error('Fetch games error:', e)
    ElMessage.error(e.response?.data?.message || '获取游戏列表失败')
  } finally {
    gameLoading.value = false
  }
}

const openDialog = (row) => {
  if (row) {
    Object.assign(form, {
      id: row.id,
      name: row.name,
      type: row.type,
      value: Number(row.value),
      min_amount: Number(row.min_amount),
      scope: row.scope,
      game_id: row.game_id,
      total: row.total,
      start_time: row.start_time,
      end_time: row.end_time,
      status: row.status
    })
    if (row.scope === 2 && games.value.length === 0) {
      fetchGames()
    }
  } else {
    Object.assign(form, {
      id: null,
      name: '',
      type: 1,
      value: 0,
      min_amount: 0,
      scope: 1,
      game_id: null,
      total: 100,
      start_time: '',
      end_time: '',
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
  if (form.scope === 2 && !form.game_id) {
    ElMessage.error('请选择指定游戏')
    return
  }
  submitting.value = true
  try {
    const payload = {
      name: form.name,
      type: form.type,
      value: form.value,
      min_amount: form.min_amount,
      scope: form.scope,
      total: form.total,
      start_time: form.start_time,
      end_time: form.end_time,
      status: form.status
    }
    if (form.scope === 2) {
      payload.game_id = form.game_id
    }
    if (form.id) {
      await api.put(`/admin/coupons/${form.id}`, payload)
      ElMessage.success('更新成功')
    } else {
      await api.post('/admin/coupons', payload)
      ElMessage.success('创建成功')
    }
    dialogVisible.value = false
    fetchList()
  } catch (e) {
    console.error('Submit coupon error:', e)
    ElMessage.error(e.response?.data?.message || '操作失败')
  } finally {
    submitting.value = false
  }
}

const toggleStatus = async (row) => {
  try {
    await api.put(`/admin/coupons/${row.id}`, { status: row.status })
    ElMessage.success('状态已更新')
  } catch (e) {
    row.status = row.status ? 0 : 1
    ElMessage.error(e.response?.data?.message || '状态更新失败')
  }
}

const handleDelete = async (row) => {
  try {
    await api.delete(`/admin/coupons/${row.id}`)
    ElMessage.success('删除成功')
    fetchList()
  } catch (e) {
    console.error('Delete coupon error:', e)
    ElMessage.error(e.response?.data?.message || '删除失败')
  }
}

onMounted(() => {
  fetchList()
})
</script>

<style scoped>
.coupons-manage {
  padding: 16px;
}

.filter-card {
  margin-bottom: 16px;
}

.filter-card :deep(.el-card__body) {
  padding-bottom: 0;
}

.table-card {
  margin-bottom: 16px;
}

.value-text {
  font-weight: 600;
  color: #f56c6c;
}

.text-gray-500 {
  color: #909399;
  font-size: 13px;
}

.ml-2 {
  margin-left: 8px;
}

.time-range {
  font-size: 12px;
  color: #606266;
  line-height: 1.6;
}

.time-sep {
  color: #909399;
}

.empty-text {
  padding: 40px 0;
  color: #909399;
  text-align: center;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}
</style>
