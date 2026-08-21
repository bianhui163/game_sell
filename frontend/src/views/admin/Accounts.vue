<template>
  <div class="accounts-manage">
    <!-- 顶部筛选区 -->
    <el-card class="filter-card" shadow="never">
      <el-form :inline="true" :model="filters" class="filter-form">
        <el-form-item label="审核状态">
          <el-select v-model="filters.audit_status" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" value="" />
            <el-option label="待审核" :value="0" />
            <el-option label="已通过" :value="1" />
            <el-option label="已驳回" :value="2" />
          </el-select>
        </el-form-item>

        <el-form-item label="销售状态">
          <el-select v-model="filters.sale_status" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" value="" />
            <el-option label="在售" :value="2" />
            <el-option label="已下架" :value="3" />
            <el-option label="已出售" :value="5" />
          </el-select>
        </el-form-item>

        <el-form-item label="游戏分类">
          <el-select v-model="filters.game_id" placeholder="全部游戏" clearable style="width: 160px">
            <el-option label="全部" value="" />
            <el-option
              v-for="game in games"
              :key="game.id"
              :label="game.name"
              :value="game.id"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="账号名/卖家"
            clearable
            style="width: 200px"
            @keyup.enter="handleSearch"
          />
        </el-form-item>

        <el-form-item>
          <el-button type="primary" :icon="Search" @click="handleSearch">查询</el-button>
          <el-button :icon="Refresh" @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <!-- 账号列表 -->
    <el-card class="table-card" shadow="never">
      <el-table
        v-loading="loading"
        :data="accounts"
        border
        stripe
        style="width: 100%"
      >
        <el-table-column prop="id" label="账号ID" width="80" />

        <el-table-column label="封面" width="100">
          <template #default="{ row }">
            <el-image
              v-if="getCover(row)"
              :src="getCover(row)"
              :alt="row.game_name"
              style="width: 60px; height: 40px; border-radius: 4px"
              fit="cover"
              :preview-src-list="getImages(row)"
              :initial-index="0"
              hide-on-click-modal
            />
            <span v-else class="no-image">暂无图片</span>
          </template>
        </el-table-column>

        <el-table-column prop="game_name" label="游戏名称" min-width="120" />
        <el-table-column prop="server_name" label="区服" min-width="100" />
        <el-table-column prop="role_name" label="角色名" min-width="100" />

        <el-table-column label="卖家昵称" min-width="120">
          <template #default="{ row }">
            {{ row.seller?.nickname || row.seller_nickname || '-' }}
          </template>
        </el-table-column>

        <el-table-column label="价格" width="100" align="right">
          <template #default="{ row }">
            <span class="price">¥{{ row.price }}</span>
          </template>
        </el-table-column>

        <el-table-column label="原始价格" width="100" align="right">
          <template #default="{ row }">
            <span class="price-original" v-if="row.original_price">¥{{ row.original_price }}</span>
            <span v-else>-</span>
          </template>
        </el-table-column>

        <el-table-column label="审核状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getAuditTagType(row.audit_status)" size="small">
              {{ getAuditText(row.audit_status) }}
            </el-tag>
          </template>
        </el-table-column>

        <el-table-column label="销售状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="getSaleTagType(row.sale_status)" size="small">
              {{ getSaleText(row.sale_status) }}
            </el-tag>
          </template>
        </el-table-column>

        <el-table-column prop="view_count" label="浏览数" width="80" align="center" />
        <el-table-column prop="sale_count" label="销量" width="80" align="center" />

        <el-table-column label="创建时间" width="170">
          <template #default="{ row }">
            {{ formatTime(row.create_time) }}
          </template>
        </el-table-column>

        <el-table-column label="操作" width="280" fixed="right">
          <template #default="{ row }">
            <el-button
              v-if="row.audit_status === 0"
              type="success"
              size="small"
              @click="openAuditDialog(row, 1)"
            >
              通过
            </el-button>
            <el-button
              v-if="row.audit_status === 0"
              type="danger"
              size="small"
              @click="openAuditDialog(row, 2)"
            >
              驳回
            </el-button>
            <el-button
              v-if="row.sale_status === 2"
              type="warning"
              size="small"
              @click="openViolationDialog(row)"
            >
              违规下架
            </el-button>
            <el-button
              type="primary"
              size="small"
              link
              @click="toggleRecommend(row)"
            >
              {{ row.is_top ? '取消推荐' : '设为推荐' }}
            </el-button>
            <el-button
              type="primary"
              size="small"
              link
              @click="openAuditDialog(row, null)"
            >
              查看详情
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <!-- 分页 -->
      <div class="pagination-wrapper">
        <el-pagination
          v-model:current-page="pagination.current_page"
          v-model:page-size="pagination.page_size"
          :page-sizes="[10, 20, 50, 100]"
          :total="pagination.total"
          layout="total, sizes, prev, pager, next, jumper"
          background
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </el-card>

    <!-- 审核弹窗 -->
    <el-dialog
      v-model="auditDialogVisible"
      title="账号审核"
      width="800px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <div v-if="currentAccount" class="audit-dialog-content">
        <el-row :gutter="20">
          <!-- 左侧：图片轮播 -->
          <el-col :span="10">
            <el-carousel
              v-if="getImages(currentAccount).length > 0"
              :interval="4000"
              type="card"
              height="240px"
            >
              <el-carousel-item v-for="(img, idx) in getImages(currentAccount)" :key="idx">
                <el-image
                  :src="img"
                  :alt="`账号图片${idx + 1}`"
                  style="width: 100%; height: 100%"
                  fit="cover"
                />
              </el-carousel-item>
            </el-carousel>
            <div v-else class="no-carousel">暂无图片</div>
          </el-col>

          <!-- 右侧：账号详细信息 -->
          <el-col :span="14">
            <el-descriptions :column="1" border size="default">
              <el-descriptions-item label="游戏名称">
                {{ currentAccount.game_name || '-' }}
              </el-descriptions-item>
              <el-descriptions-item label="区服">
                {{ currentAccount.server_name || '-' }}
              </el-descriptions-item>
              <el-descriptions-item label="段位">
                {{ currentAccount.rank || '-' }}
              </el-descriptions-item>
              <el-descriptions-item label="等级">
                {{ currentAccount.level || '-' }}
              </el-descriptions-item>
              <el-descriptions-item label="价格">
                ¥{{ currentAccount.price || 0 }}
              </el-descriptions-item>
              <el-descriptions-item label="账号描述">
                <div class="multi-line">{{ currentAccount.description || '暂无描述' }}</div>
              </el-descriptions-item>
              <el-descriptions-item label="绑定信息">
                <div class="multi-line">{{ currentAccount.bind_info || '-' }}</div>
              </el-descriptions-item>
              <el-descriptions-item label="换绑说明">
                <div class="multi-line">{{ currentAccount.change_bind_note || '-' }}</div>
              </el-descriptions-item>
            </el-descriptions>
          </el-col>
        </el-row>

        <!-- 审核结果 -->
        <el-divider content-position="left">审核结果</el-divider>
        <el-form label-width="80px">
          <el-form-item label="审核结果">
            <el-radio-group v-model="auditForm.status">
              <el-radio :value="1">通过</el-radio>
              <el-radio :value="2">驳回</el-radio>
            </el-radio-group>
          </el-form-item>
          <el-form-item label="审核备注">
            <el-input
              v-model="auditForm.remark"
              type="textarea"
              :rows="3"
              placeholder="请输入审核备注（可选）"
              maxlength="200"
              show-word-limit
            />
          </el-form-item>
        </el-form>
      </div>

      <template #footer>
        <el-button @click="auditDialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="submitAudit">
          提交审核
        </el-button>
      </template>
    </el-dialog>

    <!-- 违规下架弹窗 -->
    <el-dialog
      v-model="violationDialogVisible"
      title="违规下架"
      width="500px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form label-width="80px">
        <el-form-item label="账号ID">
          <span>{{ currentAccount?.id }}</span>
        </el-form-item>
        <el-form-item label="游戏名称">
          <span>{{ currentAccount?.game_name }}</span>
        </el-form-item>
        <el-form-item label="下架原因" required>
          <el-input
            v-model="violationForm.reason"
            type="textarea"
            :rows="3"
            placeholder="请输入违规下架原因"
            maxlength="500"
            show-word-limit
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="violationDialogVisible = false">取消</el-button>
        <el-button type="danger" :loading="violationSubmitting" @click="submitViolation">
          确认下架
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh } from '@element-plus/icons-vue'
import api from '@/utils/api'

const accounts = ref([])
const games = ref([])
const loading = ref(false)
const submitting = ref(false)

const auditDialogVisible = ref(false)
const currentAccount = ref(null)
const auditForm = reactive({
  status: 1,
  remark: ''
})

const filters = reactive({
  audit_status: '',
  sale_status: '',
  game_id: '',
  keyword: ''
})

const pagination = reactive({
  current_page: 1,
  page_size: 20,
  total: 0
})

// 解析图片字段(JSON 字符串)
const parseImages = (row) => {
  if (!row) return []
  const raw = row.images || row.image_list
  if (!raw) return []
  if (Array.isArray(raw)) return raw
  try {
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed : []
  } catch (e) {
    return []
  }
}

const getImages = (row) => parseImages(row)

const getCover = (row) => {
  const images = getImages(row)
  return images.length > 0 ? images[0] : row.cover_image || ''
}

// 审核状态: 0=待审, 1=通过, 2=驳回
const getAuditText = (status) => {
  const map = { 0: '待审核', 1: '已通过', 2: '已驳回' }
  return map[status] || '未知'
}

const getAuditTagType = (status) => {
  const map = { 0: 'warning', 1: 'success', 2: 'danger' }
  return map[status] || 'info'
}

// 销售状态: 2=在售, 3=下架, 5=已售
const getSaleText = (status) => {
  const map = { 1: '审核中', 2: '在售', 3: '已下架', 4: '已锁定', 5: '已出售', 6: '审核驳回', 7: '违规下架' }
  return map[status] || '未知'
}

const getSaleTagType = (status) => {
  const map = { 2: 'success', 3: 'info', 5: 'info', 6: 'warning', 7: 'danger' }
  return map[status] || 'info'
}

const formatTime = (time) => {
  if (!time) return '-'
  const d = new Date(time)
  if (isNaN(d.getTime())) return time
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
}

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (filters.audit_status !== '' && filters.audit_status !== null) {
    params.audit_status = filters.audit_status
  }
  if (filters.sale_status !== '' && filters.sale_status !== null) {
    params.sale_status = filters.sale_status
  }
  if (filters.game_id) {
    params.game_id = filters.game_id
  }
  if (filters.keyword) {
    params.keyword = filters.keyword
  }
  return params
}

const fetchGames = async () => {
  try {
    const response = await api.get('/games')
    const data = response.data.data || []
    const flat = []
    data.forEach(g => {
      flat.push(g)
      if (g.children && g.children.length) {
        g.children.forEach(c => flat.push(c))
      }
    })
    games.value = flat
  } catch (error) {
    console.error('Fetch games error:', error)
  }
}

const fetchAccounts = async () => {
  loading.value = true
  try {
    const response = await api.get('/admin/accounts', { params: buildParams() })
    const data = response.data.data || {}
    accounts.value = data.list || []
    pagination.current_page = data.page || pagination.current_page
    pagination.page_size = data.page_size || pagination.page_size
    pagination.total = data.total || 0
  } catch (error) {
    console.error('Fetch accounts error:', error)
    ElMessage.error(error.response?.data?.message || '获取账号列表失败')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.current_page = 1
  fetchAccounts()
}

const handleReset = () => {
  filters.audit_status = ''
  filters.sale_status = ''
  filters.game_id = ''
  filters.keyword = ''
  pagination.current_page = 1
  fetchAccounts()
}

const handleSizeChange = (size) => {
  pagination.page_size = size
  pagination.current_page = 1
  fetchAccounts()
}

const handleCurrentChange = (page) => {
  pagination.current_page = page
  fetchAccounts()
}

const openAuditDialog = (row, status) => {
  currentAccount.value = row
  auditForm.status = status !== null ? status : 1
  auditForm.remark = ''
  auditDialogVisible.value = true
}

const submitAudit = async () => {
  if (!currentAccount.value) return
  if (auditForm.status !== 1 && auditForm.status !== 2) {
    ElMessage.warning('请选择审核结果')
    return
  }
  submitting.value = true
  try {
    await api.post(`/admin/accounts/${currentAccount.value.id}/audit`, {
      status: auditForm.status,
      remark: auditForm.remark
    })
    ElMessage.success('审核提交成功')
    auditDialogVisible.value = false
    fetchAccounts()
  } catch (error) {
    console.error('Submit audit error:', error)
    ElMessage.error(error.response?.data?.message || '审核提交失败')
  } finally {
    submitting.value = false
  }
}

const violationDialogVisible = ref(false)
const violationSubmitting = ref(false)
const violationForm = reactive({ reason: '' })

const openViolationDialog = (row) => {
  currentAccount.value = row
  violationForm.reason = ''
  violationDialogVisible.value = true
}

const submitViolation = async () => {
  if (!currentAccount.value) return
  if (!violationForm.reason.trim()) {
    ElMessage.warning('请输入下架原因')
    return
  }
  violationSubmitting.value = true
  try {
    await api.post(`/admin/accounts/${currentAccount.value.id}/violation-off-shelf`, {
      reason: violationForm.reason
    })
    ElMessage.success('已违规下架')
    violationDialogVisible.value = false
    fetchAccounts()
  } catch (error) {
    console.error('Submit violation error:', error)
    ElMessage.error(error.response?.data?.message || '下架失败')
  } finally {
    violationSubmitting.value = false
  }
}

const toggleRecommend = async (row) => {
  try {
    const res = await api.post(`/admin/accounts/${row.id}/recommend`, {
      is_top: !row.is_top
    })
    ElMessage.success(res.data?.message || '操作成功')
    fetchAccounts()
  } catch (error) {
    console.error('Toggle recommend error:', error)
    ElMessage.error(error.response?.data?.message || '操作失败')
  }
}

onMounted(() => {
  fetchGames()
  fetchAccounts()
})
</script>

<style scoped>
.accounts-manage {
  padding: 16px;
}

.filter-card {
  margin-bottom: 16px;
}

.filter-card :deep(.el-card__body) {
  padding-bottom: 0;
}

.filter-form {
  display: flex;
  flex-wrap: wrap;
  gap: 0;
}

.no-image {
  display: inline-block;
  width: 60px;
  height: 40px;
  line-height: 40px;
  text-align: center;
  background: #f5f7fa;
  color: #909399;
  font-size: 12px;
  border-radius: 4px;
}

.no-carousel {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 240px;
  background: #f5f7fa;
  color: #909399;
  border-radius: 4px;
}

.price {
  color: #f56c6c;
  font-weight: 600;
}

.price-original {
  color: #909399;
  text-decoration: line-through;
}

.multi-line {
  white-space: pre-wrap;
  word-break: break-all;
  line-height: 1.6;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

.audit-dialog-content {
  padding: 0 4px;
}
</style>
