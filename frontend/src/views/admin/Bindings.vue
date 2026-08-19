<template>
  <div class="bindings-page">
    <h2 class="page-title">换绑进度管理</h2>

    <el-tabs v-model="activeTab" @tab-change="handleTabChange">
      <el-tab-pane label="全部" name="all" />
      <el-tab-pane label="待换绑" :name="0" />
      <el-tab-pane label="换绑中" :name="1" />
      <el-tab-pane label="已完成" :name="2" />
      <el-tab-pane label="换绑失败" :name="3" />
    </el-tabs>

    <el-card shadow="never" class="filter-card">
      <el-form :inline="true" :model="filters">
        <el-form-item label="订单号">
          <el-input
            v-model="filters.keyword"
            placeholder="请输入订单号搜索"
            clearable
            style="width: 240px"
            @keyup.enter="handleSearch"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="handleSearch">搜索</el-button>
          <el-button :icon="Refresh" @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card shadow="never" class="table-card">
      <el-table v-loading="loading" :data="list" border stripe style="width: 100%">
        <el-table-column prop="order_no" label="订单号" min-width="200" show-overflow-tooltip />

        <el-table-column label="买家" min-width="120">
          <template #default="{ row }">
            {{ row.buyer?.nickname || row.buyer?.phone || '-' }}
          </template>
        </el-table-column>

        <el-table-column label="卖家" min-width="120">
          <template #default="{ row }">
            {{ row.seller?.nickname || row.seller?.phone || '-' }}
          </template>
        </el-table-column>

        <el-table-column label="账号" min-width="180">
          <template #default="{ row }">
            <span>{{ [row.account?.game_name, row.account?.role_name].filter(Boolean).join(' / ') || '-' }}</span>
          </template>
        </el-table-column>

        <el-table-column label="换绑状态" width="110" align="center">
          <template #default="{ row }">
            <el-tag :type="getBindStatusType(row.bind_status)" size="small">
              {{ getBindStatusText(row.bind_status) }}
            </el-tag>
          </template>
        </el-table-column>

        <el-table-column label="创建时间" min-width="170">
          <template #default="{ row }">
            {{ formatTime(row.create_time) }}
          </template>
        </el-table-column>

        <el-table-column label="操作" width="180" fixed="right">
          <template #default="{ row }">
            <template v-if="row.bind_status === 0 || row.bind_status === 1">
              <el-popconfirm
                title="确定将该订单标记为换绑完成吗？"
                @confirm="handleMarkComplete(row)"
              >
                <template #reference>
                  <el-button type="success" size="small" link>标记完成</el-button>
                </template>
              </el-popconfirm>
              <el-button type="danger" size="small" link @click="openFailDialog(row)">标记失败</el-button>
            </template>
            <span v-else>-</span>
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
          @size-change="handleSizeChange"
          @current-change="handlePageChange"
        />
      </div>
    </el-card>

    <!-- 标记失败弹窗 -->
    <el-dialog
      v-model="failDialogVisible"
      title="标记换绑失败"
      width="500px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form v-if="current" label-width="80px">
        <el-form-item label="订单号">
          <span>{{ current.order_no }}</span>
        </el-form-item>
        <el-form-item label="失败原因">
          <el-input
            v-model="failForm.remark"
            type="textarea"
            :rows="4"
            placeholder="请输入换绑失败原因"
            maxlength="200"
            show-word-limit
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="failDialogVisible = false">取消</el-button>
        <el-button type="danger" :loading="submitting" @click="submitFail">确认标记失败</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import api from '@/utils/api'

const list = ref([])
const loading = ref(false)
const submitting = ref(false)
const failDialogVisible = ref(false)
const current = ref(null)

const activeTab = ref('all')
const filters = reactive({
  keyword: ''
})
const pagination = reactive({
  current_page: 1,
  page_size: 20,
  total: 0
})
const failForm = reactive({
  remark: ''
})

const getBindStatusType = (v) => ({ 0: 'info', 1: 'warning', 2: 'success', 3: 'danger' }[v] || 'info')
const getBindStatusText = (v) => ({ 0: '待换绑', 1: '换绑中', 2: '已完成', 3: '换绑失败' }[v] || '未知')

const formatTime = (time) => {
  if (!time) return '-'
  return new Date(time).toLocaleString('zh-CN')
}

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (activeTab.value !== 'all') params.bind_status = activeTab.value
  if (filters.keyword) params.keyword = filters.keyword
  return params
}

const fetchList = async () => {
  loading.value = true
  try {
    const res = await api.get('/admin/bindings', { params: buildParams() })
    const data = res.data?.data || {}
    list.value = data.list || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch bindings error:', e)
    ElMessage.error(e.response?.data?.message || '获取换绑列表失败')
    list.value = []
    pagination.total = 0
  } finally {
    loading.value = false
  }
}

const handleTabChange = () => {
  pagination.current_page = 1
  fetchList()
}

const handleSearch = () => {
  pagination.current_page = 1
  fetchList()
}

const handleReset = () => {
  filters.keyword = ''
  pagination.current_page = 1
  fetchList()
}

const handlePageChange = (page) => {
  pagination.current_page = page
  fetchList()
}

const handleSizeChange = (size) => {
  pagination.page_size = size
  pagination.current_page = 1
  fetchList()
}

const handleMarkComplete = async (row) => {
  try {
    await api.post(`/admin/bindings/${row.id}/status`, { bind_status: 2 })
    ElMessage.success('已标记为换绑完成')
    fetchList()
  } catch (e) {
    console.error('Mark complete error:', e)
    ElMessage.error(e.response?.data?.message || '标记完成失败')
  }
}

const openFailDialog = (row) => {
  current.value = row
  failForm.remark = ''
  failDialogVisible.value = true
}

const submitFail = async () => {
  if (!current.value) return
  if (!failForm.remark.trim()) {
    ElMessage.warning('请输入换绑失败原因')
    return
  }
  submitting.value = true
  try {
    await api.post(`/admin/bindings/${current.value.id}/status`, {
      bind_status: 3,
      remark: failForm.remark.trim()
    })
    ElMessage.success('已标记为换绑失败')
    failDialogVisible.value = false
    fetchList()
  } catch (e) {
    console.error('Mark fail error:', e)
    ElMessage.error(e.response?.data?.message || '标记失败操作失败')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchList()
})
</script>

<style scoped>
.bindings-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.page-title {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: #303133;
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
