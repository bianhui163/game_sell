<template>
  <div class="withdraw-records-page">
    <h2 class="page-title">提现记录</h2>

    <el-card shadow="never" class="records-card">
      <div v-loading="loading">
        <el-empty v-if="!loading && records.length === 0" description="暂无提现记录" />

        <el-table v-else :data="records" stripe>
          <el-table-column prop="id" label="提现ID" width="80" />
          <el-table-column label="提现金额" width="120" align="right">
            <template #default="{ row }">
              <span class="amount">¥{{ row.amount }}</span>
            </template>
          </el-table-column>
          <el-table-column label="提现方式" width="100">
            <template #default="{ row }">
              {{ getChannelText(row.channel) }}
            </template>
          </el-table-column>
          <el-table-column prop="account" label="收款账号" min-width="160" show-overflow-tooltip />
          <el-table-column prop="bank_name" label="开户行" min-width="120" show-overflow-tooltip />
          <el-table-column label="状态" width="100" align="center">
            <template #default="{ row }">
              <el-tag :type="getStatusType(row.status)" size="small">
                {{ getStatusText(row.status) }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="remark" label="备注" min-width="120" show-overflow-tooltip />
          <el-table-column label="申请时间" width="170">
            <template #default="{ row }">
              {{ formatTime(row.create_time) }}
            </template>
          </el-table-column>
          <el-table-column label="处理时间" width="170">
            <template #default="{ row }">
              {{ formatTime(row.handle_time) }}
            </template>
          </el-table-column>
        </el-table>
      </div>

      <div v-if="pagination.total > 0" class="pagination-wrapper">
        <el-pagination
          v-model:current-page="pagination.current_page"
          v-model:page-size="pagination.page_size"
          :page-sizes="[10, 20, 50]"
          :total="pagination.total"
          layout="total, sizes, prev, pager, next, jumper"
          background
          @size-change="fetchRecords"
          @current-change="fetchRecords"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { ElMessage } from 'element-plus'
import api from '@/utils/api'

const records = ref([])
const loading = ref(false)

const pagination = reactive({
  current_page: 1,
  page_size: 10,
  total: 0
})

const getChannelText = (channel) => {
  const map = { 1: '微信', 2: '支付宝', 3: '银行卡' }
  return map[channel] || '未知'
}

const getStatusText = (status) => {
  const map = { 0: '待审核', 1: '已通过待打款', 2: '已驳回', 3: '已到账' }
  return map[status] || '未知'
}

const getStatusType = (status) => {
  const map = { 0: 'warning', 1: 'primary', 2: 'danger', 3: 'success' }
  return map[status] || 'info'
}

const formatTime = (t) => {
  if (!t) return '-'
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const fetchRecords = async () => {
  loading.value = true
  try {
    const res = await api.get('/user-center/withdraws', {
      params: {
        page: pagination.current_page,
        page_size: pagination.page_size
      }
    })
    const data = res.data.data || {}
    records.value = data.list || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch withdraw records error:', e)
    ElMessage.error(e.response?.data?.message || '获取提现记录失败')
  } finally {
    loading.value = false
  }
}

fetchRecords()
</script>

<style scoped>
.withdraw-records-page {
  padding: 0;
}

.page-title {
  font-size: 20px;
  font-weight: 600;
  color: #303133;
  margin: 0 0 20px;
}

.records-card {
  margin: 0;
}

.amount {
  color: #f56c6c;
  font-weight: 600;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}
</style>
