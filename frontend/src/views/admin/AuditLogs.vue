<template>
  <div class="audit-logs-manage">
    <el-card shadow="never" class="filter-card">
      <el-form :inline="true" :model="filters" class="filter-form">
        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="操作人/模块/操作类型"
            clearable
            style="width: 220px"
            @keyup.enter="fetchList"
          />
        </el-form-item>
        <el-form-item label="模块">
          <el-select v-model="filters.module" placeholder="全部" clearable style="width: 140px">
            <el-option label="用户" value="user" />
            <el-option label="账号" value="account" />
            <el-option label="订单" value="order" />
            <el-option label="申诉" value="appeal" />
            <el-option label="财务" value="finance" />
            <el-option label="配置" value="config" />
            <el-option label="公告" value="announcement" />
            <el-option label="敏感词" value="sensitive_word" />
          </el-select>
        </el-form-item>
        <el-form-item label="操作类型">
          <el-select v-model="filters.action" placeholder="全部" clearable style="width: 140px">
            <el-option label="创建" value="create" />
            <el-option label="更新" value="update" />
            <el-option label="删除" value="delete" />
            <el-option label="审核" value="audit" />
            <el-option label="通过" value="approve" />
            <el-option label="拒绝" value="reject" />
            <el-option label="处理" value="handle" />
          </el-select>
        </el-form-item>
        <el-form-item label="时间">
          <el-date-picker
            v-model="filters.dateRange"
            type="datetimerange"
            range-separator="至"
            start-placeholder="开始时间"
            end-placeholder="结束时间"
            value-format="YYYY-MM-DD HH:mm:ss"
            style="width: 360px"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="fetchList">查询</el-button>
          <el-button :icon="Refresh" @click="reset">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card shadow="never">
      <el-table :data="list" v-loading="loading" border style="width: 100%">
        <el-table-column type="expand">
          <template #default="{ row }">
            <div class="detail-wrapper">
              <div class="detail-label">操作详情：</div>
              <pre class="detail-json">{{ formatDetail(row.detail) }}</pre>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column prop="username" label="操作人" min-width="120" show-overflow-tooltip />
        <el-table-column label="模块" width="110">
          <template #default="{ row }">
            <el-tag :type="moduleTagType(row.module)" size="small">{{ row.module }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="action" label="操作类型" width="120">
          <template #default="{ row }">
            <el-tag :type="actionTagType(row.action)" size="small" effect="plain">{{ row.action }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="target_type" label="对象类型" width="110">
          <template #default="{ row }">
            {{ row.target_type || '-' }}
          </template>
        </el-table-column>
        <el-table-column prop="target_id" label="对象ID" width="90">
          <template #default="{ row }">
            {{ row.target_id || '-' }}
          </template>
        </el-table-column>
        <el-table-column prop="ip" label="IP地址" width="140" />
        <el-table-column prop="create_time" label="操作时间" width="180" />
      </el-table>

      <div v-if="pagination.total > 0" class="pagination-wrapper">
        <el-pagination
          v-model:current-page="pagination.current_page"
          v-model:page-size="pagination.page_size"
          :page-sizes="[20, 50, 100]"
          :total="pagination.total"
          layout="total, sizes, prev, pager, next, jumper"
          background
          @size-change="fetchList"
          @current-change="fetchList"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import api from '@/utils/api'

const list = ref([])
const loading = ref(false)
const filters = reactive({
  keyword: '',
  module: '',
  action: '',
  dateRange: null
})
const pagination = reactive({
  current_page: 1,
  page_size: 20,
  total: 0
})

const moduleTagType = (m) =>
  ({
    user: '',
    account: 'success',
    order: 'warning',
    appeal: 'danger',
    finance: 'info',
    config: 'info',
    announcement: 'success',
    sensitive_word: 'warning'
  }[m] || 'info')

const actionTagType = (a) =>
  ({
    create: 'success',
    update: '',
    delete: 'danger',
    audit: 'warning',
    approve: 'success',
    reject: 'danger',
    handle: 'warning'
  }[a] || 'info')

const formatDetail = (detail) => {
  if (!detail) return '无'
  try {
    const obj = typeof detail === 'string' ? JSON.parse(detail) : detail
    return JSON.stringify(obj, null, 2)
  } catch (e) {
    return detail
  }
}

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (filters.keyword) params.keyword = filters.keyword
  if (filters.module) params.module = filters.module
  if (filters.action) params.action = filters.action
  if (filters.dateRange && filters.dateRange.length === 2) {
    params.start_time = filters.dateRange[0]
    params.end_time = filters.dateRange[1]
  }
  return params
}

const fetchList = async () => {
  loading.value = true
  try {
    const res = await api.get('/admin/audit-logs', { params: buildParams() })
    const data = res.data.data || {}
    list.value = data.list || data.data || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch audit logs error:', e)
    ElMessage.error(e.response?.data?.message || '获取操作日志列表失败')
  } finally {
    loading.value = false
  }
}

const reset = () => {
  filters.keyword = ''
  filters.module = ''
  filters.action = ''
  filters.dateRange = null
  pagination.current_page = 1
  fetchList()
}

onMounted(() => {
  fetchList()
})
</script>

<style scoped>
.audit-logs-manage {
  padding: 16px;
}

.filter-card {
  margin-bottom: 16px;
}

.filter-card :deep(.el-card__body) {
  padding-bottom: 0;
}

.detail-wrapper {
  padding: 12px 24px;
  background: #f5f7fa;
}

.detail-label {
  font-size: 13px;
  color: #606266;
  margin-bottom: 8px;
}

.detail-json {
  margin: 0;
  padding: 12px;
  background: #fff;
  border-radius: 4px;
  font-size: 12px;
  color: #303133;
  white-space: pre-wrap;
  word-break: break-all;
  max-height: 320px;
  overflow-y: auto;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}
</style>
