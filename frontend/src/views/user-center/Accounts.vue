<template>
  <div class="accounts-page">
    <div class="page-header">
      <h2 class="page-title">我的账号</h2>
      <el-button type="primary" :icon="Plus" @click="goPublish">发布新账号</el-button>
    </div>

    <div v-loading="loading">
      <el-empty v-if="!loading && accounts.length === 0" description="暂无账号">
        <el-button type="primary" @click="goPublish">立即发布</el-button>
      </el-empty>

      <div v-else class="account-list">
        <el-card v-for="account in accounts" :key="account.id" shadow="hover" class="account-card">
          <div class="card-body">
            <el-image
              :src="account.cover_image"
              :alt="account.game_name"
              class="account-image"
              fit="cover"
            />
            <div class="card-content">
              <div class="card-header">
                <h4 class="account-title">{{ account.game_name }} - {{ account.role_name }}</h4>
                <el-tag :type="getStatusTagType(account.sale_status)" size="default">
                  {{ getStatusText(account.sale_status) }}
                </el-tag>
              </div>
              <div class="card-meta">
                <span>区服：{{ account.server_name }}</span>
                <span>段位：{{ account.rank || '未设置' }}</span>
                <span class="price">¥{{ account.price }}</span>
              </div>
              <div class="card-stats">
                <span>浏览：{{ account.view_count || 0 }}</span>
                <span>发布：{{ formatTime(account.create_time) }}</span>
              </div>
              <div class="card-actions">
                <el-button size="small" @click="editAccount(account)">编辑</el-button>
                <el-button
                  size="small"
                  type="primary"
                  plain
                  :disabled="account.sale_status === 4 || account.sale_status === 5"
                  @click="openPriceDialog(account)"
                >
                  改价
                </el-button>
                <el-button
                  size="small"
                  :type="getToggleType(account.sale_status)"
                  :disabled="!canToggleStatus(account.sale_status)"
                  @click="toggleStatus(account)"
                >
                  {{ getToggleText(account.sale_status) }}
                </el-button>
                <el-button
                  size="small"
                  type="danger"
                  :disabled="account.sale_status === 5"
                  @click="deleteAccount(account)"
                >
                  删除
                </el-button>
              </div>
            </div>
          </div>
        </el-card>
      </div>
    </div>

    <div v-if="pagination.total > 0" class="pagination-wrapper">
      <el-pagination
        v-model:current-page="pagination.current_page"
        v-model:page-size="pagination.page_size"
        :page-sizes="[10, 20, 50]"
        :total="pagination.total"
        layout="total, sizes, prev, pager, next, jumper"
        background
        @size-change="fetchAccounts"
        @current-change="fetchAccounts"
      />
    </div>

    <!-- 快速改价弹窗 -->
    <el-dialog v-model="priceDialogVisible" title="快速改价" width="420px" :close-on-click-modal="false">
      <el-form label-width="80px">
        <el-form-item label="当前价格">
          <span class="current-price">¥{{ priceForm.oldPrice }}</span>
        </el-form-item>
        <el-form-item label="新价格">
          <el-input-number
            v-model="priceForm.newPrice"
            :min="1"
            :precision="2"
            :step="50"
            style="width: 200px"
          />
        </el-form-item>
        <el-form-item label="原价">
          <el-input-number
            v-model="priceForm.originalPrice"
            :min="0"
            :precision="2"
            :step="100"
            style="width: 200px"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="priceDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="priceSubmitting" @click="handlePriceChange">确认改价</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus } from '@element-plus/icons-vue'
import { useRouter } from 'vue-router'
import api from '@/utils/api'

const router = useRouter()
const accounts = ref([])
const loading = ref(false)

const pagination = reactive({
  current_page: 1,
  page_size: 10,
  total: 0
})

// 改价
const priceDialogVisible = ref(false)
const priceSubmitting = ref(false)
const priceForm = reactive({
  id: null,
  oldPrice: 0,
  newPrice: 0,
  originalPrice: 0
})

const getStatusText = (s) => ({
  1: '审核中', 2: '已上架', 3: '已下架', 4: '交易中', 5: '已出售', 6: '审核驳回'
}[s] || '未知')

const getStatusTagType = (s) => ({
  1: 'warning', 2: 'success', 3: 'info', 4: 'warning', 5: 'info', 6: 'danger'
}[s] || 'info')

// 仅已上架(2)、已下架(3)可切换；交易锁定中(4)、已出售(5)等状态禁止上下架
const canToggleStatus = (s) => s === 2 || s === 3

const getToggleText = (s) => {
  if (s === 2) return '下架'
  if (s === 3) return '上架'
  return getStatusText(s)
}

const getToggleType = (s) => {
  if (s === 2) return 'warning'
  if (s === 3) return 'success'
  return 'info'
}

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}

const fetchAccounts = async () => {
  loading.value = true
  try {
    const res = await api.get('/accounts/my', {
      params: {
        page: pagination.current_page,
        page_size: pagination.page_size
      }
    })
    const data = res.data.data || {}
    accounts.value = data.list || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch accounts error:', e)
    ElMessage.error(e.response?.data?.message || '获取账号失败')
  } finally {
    loading.value = false
  }
}

const goPublish = () => {
  router.push('/publish')
}

const editAccount = (account) => {
  router.push(`/publish?id=${account.id}`)
}

const toggleStatus = async (account) => {
  const action = account.sale_status === 2 ? 'off-shelf' : 'on-shelf'
  try {
    await api.post(`/accounts/${account.id}/${action}`)
    ElMessage.success(account.sale_status === 2 ? '已下架' : '已上架')
    fetchAccounts()
  } catch (e) {
    ElMessage.error(e.response?.data?.message || '操作失败')
  }
}

const deleteAccount = async (account) => {
  try {
    await ElMessageBox.confirm('确定要删除该账号吗？此操作不可恢复', '提示', {
      type: 'warning'
    })
    // 当前后端没有提供删除账号的接口，使用更新状态代替
    ElMessage.warning('请联系客服删除账号')
  } catch (e) {
    // 取消
  }
}

const openPriceDialog = (account) => {
  priceForm.id = account.id
  priceForm.oldPrice = account.price
  priceForm.newPrice = account.price
  priceForm.originalPrice = account.original_price || 0
  priceDialogVisible.value = true
}

const handlePriceChange = async () => {
  if (priceForm.newPrice < 1) {
    ElMessage.warning('价格不能低于1元')
    return
  }
  priceSubmitting.value = true
  try {
    await api.put(`/accounts/${priceForm.id}`, {
      price: priceForm.newPrice,
      original_price: priceForm.originalPrice
    })
    ElMessage.success('改价成功')
    priceDialogVisible.value = false
    fetchAccounts()
  } catch (e) {
    ElMessage.error(e.response?.data?.message || '改价失败')
  } finally {
    priceSubmitting.value = false
  }
}

onMounted(() => {
  fetchAccounts()
})
</script>

<style scoped>
.accounts-page {
  padding: 0;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.page-title {
  font-size: 20px;
  font-weight: 600;
  color: #303133;
  margin: 0;
}

.account-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.account-card {
  transition: transform 0.2s, box-shadow 0.2s;
}

.account-card:hover {
  transform: translateY(-1px);
}

.card-body {
  display: flex;
  gap: 16px;
}

.account-image {
  width: 120px;
  height: 120px;
  border-radius: 6px;
  flex-shrink: 0;
  background: #f5f7fa;
}

.card-content {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}

.account-title {
  font-size: 16px;
  font-weight: 600;
  color: #303133;
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.card-meta {
  display: flex;
  gap: 16px;
  color: #606266;
  font-size: 13px;
  margin-bottom: 8px;
  flex-wrap: wrap;
  align-items: center;
}

.price {
  color: #f56c6c;
  font-weight: 700;
  font-size: 16px;
}

.card-stats {
  display: flex;
  gap: 16px;
  color: #909399;
  font-size: 12px;
  margin-bottom: 12px;
}

.card-actions {
  display: flex;
  gap: 8px;
  margin-top: auto;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 20px;
}

.current-price {
  font-size: 18px;
  font-weight: 700;
  color: #f56c6c;
}
</style>
