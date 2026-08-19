<template>
  <div class="banners-manage">
    <el-card shadow="never" class="filter-card">
      <el-form :inline="true" :model="filters" class="filter-form">
        <el-form-item label="位置">
          <el-select v-model="filters.position" placeholder="全部" clearable style="width: 140px">
            <el-option label="全部" :value="null" />
            <el-option label="首页" value="home" />
            <el-option label="列表页" value="list" />
            <el-option label="详情页" value="detail" />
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
          <el-button type="primary" :icon="Search" @click="fetchList">查询</el-button>
          <el-button :icon="Refresh" @click="reset">重置</el-button>
          <el-button type="primary" :icon="Plus" @click="openDialog()">新增Banner</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-row :gutter="16" v-loading="loading">
      <el-col
        v-for="banner in list"
        :key="banner.id"
        :xs="24"
        :sm="12"
        :md="8"
        :lg="6"
        class="banner-col"
      >
        <el-card class="banner-card" shadow="hover">
          <div class="banner-image-wrapper">
            <el-image
              :src="banner.image"
              :alt="banner.title"
              class="banner-image"
              fit="cover"
              :preview-src-list="[banner.image]"
              hide-on-click-modal
            />
            <div class="banner-overlay">
              <el-tag :type="banner.status ? 'success' : 'info'" size="small" effect="dark">
                {{ banner.status ? '已上架' : '已下架' }}
              </el-tag>
            </div>
          </div>
          <div class="banner-info">
            <h3 class="banner-title">{{ banner.title }}</h3>
            <div class="banner-meta">
              <span class="meta-item">
                <el-icon><Location /></el-icon>
                {{ getPositionText(banner.position) }}
              </span>
              <span class="meta-item">排序：{{ banner.sort }}</span>
            </div>
            <div class="banner-link" v-if="banner.link_type">
              <el-tag size="small" effect="plain">
                {{ getLinkTypeText(banner.link_type) }}
              </el-tag>
              <span class="link-value">{{ banner.link_value || '-' }}</span>
            </div>
            <div class="banner-actions">
              <el-button type="primary" size="small" link @click="openDialog(banner)">
                编辑
              </el-button>
              <el-switch
                v-model="banner.status"
                :active-value="1"
                :inactive-value="0"
                @change="toggleStatus(banner)"
                size="small"
                class="ml-2"
              />
              <el-popconfirm
                title="确定要删除该Banner吗？"
                @confirm="handleDelete(banner)"
                class="ml-auto"
              >
                <template #reference>
                  <el-button type="danger" size="small" link>删除</el-button>
                </template>
              </el-popconfirm>
            </div>
          </div>
        </el-card>
      </el-col>
    </el-row>

    <el-empty
      v-if="!loading && list.length === 0"
      description="暂无Banner数据，点击右上角新增"
      class="empty-state"
    />

    <div v-if="pagination.total > 0" class="pagination-wrapper">
      <el-pagination
        v-model:current-page="pagination.current_page"
        v-model:page-size="pagination.page_size"
        :page-sizes="[8, 16, 24]"
        :total="pagination.total"
        layout="total, sizes, prev, pager, next, jumper"
        background
        @size-change="fetchList"
        @current-change="fetchList"
      />
    </div>

    <!-- 新增/编辑弹窗 -->
    <el-dialog
      v-model="dialogVisible"
      :title="form.id ? '编辑Banner' : '新增Banner'"
      width="640px"
      :close-on-click-modal="false"
      destroy-on-close
    >
      <el-form ref="formRef" :model="form" :rules="rules" label-width="100px">
        <el-form-item label="标题" prop="title">
          <el-input v-model="form.title" placeholder="请输入Banner标题" maxlength="50" show-word-limit />
        </el-form-item>
        <el-form-item label="图片URL" prop="image">
          <el-input v-model="form.image" placeholder="请输入Banner图片URL" />
          <div v-if="form.image" class="image-preview">
            <el-image
              :src="form.image"
              :alt="form.title || 'Banner预览'"
              style="width: 240px; height: 100px; border-radius: 4px; margin-top: 8px"
              fit="cover"
            />
          </div>
        </el-form-item>
        <el-form-item label="位置">
          <el-select v-model="form.position" placeholder="请选择位置" style="width: 100%">
            <el-option label="首页" value="home" />
            <el-option label="列表页" value="list" />
            <el-option label="详情页" value="detail" />
          </el-select>
        </el-form-item>
        <el-form-item label="跳转类型">
          <el-select v-model="form.link_type" placeholder="无跳转" clearable style="width: 100%">
            <el-option label="无跳转" :value="0" />
            <el-option label="商品详情" :value="1" />
            <el-option label="外部链接" :value="2" />
            <el-option label="游戏分类" :value="3" />
          </el-select>
        </el-form-item>
        <el-form-item v-if="form.link_type" label="跳转值">
          <el-input
            v-model="form.link_value"
            :placeholder="form.link_type === 1 ? '商品ID' : (form.link_type === 2 ? '完整URL' : (form.link_type === 3 ? '游戏ID' : '值'))"
          />
        </el-form-item>
        <el-form-item label="排序">
          <el-input-number v-model="form.sort" :min="0" :max="999" style="width: 200px" />
          <span class="ml-2 text-gray-500">数字越大越靠前</span>
        </el-form-item>
        <el-form-item label="上架时间">
          <el-date-picker
            v-model="form.date_range"
            type="datetimerange"
            range-separator="至"
            start-placeholder="开始时间"
            end-placeholder="结束时间"
            value-format="YYYY-MM-DD HH:mm:ss"
            style="width: 100%"
          />
          <div class="form-tip">不填则长期有效</div>
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">上架</el-radio>
            <el-radio :value="0">下架</el-radio>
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
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh, Plus, Location } from '@element-plus/icons-vue'
import api from '@/utils/api'

const list = ref([])
const loading = ref(false)
const submitting = ref(false)
const dialogVisible = ref(false)
const formRef = ref(null)
const form = reactive({
  id: null,
  title: '',
  image: '',
  position: 'home',
  link_type: 0,
  link_value: '',
  sort: 0,
  status: 1,
  date_range: null
})
const filters = reactive({
  position: null,
  status: null
})
const pagination = reactive({
  current_page: 1,
  page_size: 8,
  total: 0
})

const rules = {
  title: [{ required: true, message: '请输入Banner标题', trigger: 'blur' }],
  image: [{ required: true, message: '请输入图片URL', trigger: 'blur' }]
}

const getPositionText = (v) => ({ home: '首页', list: '列表页', detail: '详情页' }[v] || v || '首页')
const getLinkTypeText = (v) =>
  ({ 0: '无跳转', 1: '商品详情', 2: '外部链接', 3: '游戏分类' }[v] || '-')

const buildParams = () => {
  const params = {
    page: pagination.current_page,
    page_size: pagination.page_size
  }
  if (filters.position) params.position = filters.position
  if (filters.status !== null && filters.status !== '') params.status = filters.status
  return params
}

const fetchList = async () => {
  loading.value = true
  try {
    const res = await api.get('/admin/banners', { params: buildParams() })
    const data = res.data.data || {}
    list.value = data.list || data.data || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch banners error:', e)
    ElMessage.error(e.response?.data?.message || '获取Banner列表失败')
  } finally {
    loading.value = false
  }
}

const reset = () => {
  filters.position = null
  filters.status = null
  pagination.current_page = 1
  fetchList()
}

const openDialog = (row) => {
  if (row) {
    Object.assign(form, {
      id: row.id,
      title: row.title,
      image: row.image,
      position: row.position || 'home',
      link_type: row.link_type || 0,
      link_value: row.link_value || '',
      sort: row.sort || 0,
      status: row.status,
      date_range: row.start_time && row.end_time ? [row.start_time, row.end_time] : null
    })
  } else {
    Object.assign(form, {
      id: null,
      title: '',
      image: '',
      position: 'home',
      link_type: 0,
      link_value: '',
      sort: 0,
      status: 1,
      date_range: null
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
      title: form.title,
      image: form.image,
      position: form.position,
      link_type: form.link_type,
      link_value: form.link_value,
      sort: form.sort,
      status: form.status
    }
    if (form.date_range && form.date_range.length === 2) {
      payload.start_time = form.date_range[0]
      payload.end_time = form.date_range[1]
    }
    if (form.id) {
      await api.put(`/admin/banners/${form.id}`, payload)
      ElMessage.success('更新成功')
    } else {
      await api.post('/admin/banners', payload)
      ElMessage.success('创建成功')
    }
    dialogVisible.value = false
    fetchList()
  } catch (e) {
    console.error('Submit banner error:', e)
    ElMessage.error(e.response?.data?.message || '操作失败')
  } finally {
    submitting.value = false
  }
}

const toggleStatus = async (row) => {
  try {
    await api.put(`/admin/banners/${row.id}`, { status: row.status })
    ElMessage.success('状态已更新')
  } catch (e) {
    row.status = row.status ? 0 : 1
    ElMessage.error(e.response?.data?.message || '状态更新失败')
  }
}

const handleDelete = async (row) => {
  try {
    await api.delete(`/admin/banners/${row.id}`)
    ElMessage.success('删除成功')
    fetchList()
  } catch (e) {
    console.error('Delete banner error:', e)
    ElMessage.error(e.response?.data?.message || '删除失败')
  }
}

onMounted(() => {
  fetchList()
})
</script>

<style scoped>
.banners-manage {
  padding: 16px;
}

.filter-card {
  margin-bottom: 16px;
}

.filter-card :deep(.el-card__body) {
  padding-bottom: 0;
}

.banner-col {
  margin-bottom: 16px;
}

.banner-card {
  height: 100%;
  transition: transform 0.2s, box-shadow 0.2s;
}

.banner-card:hover {
  transform: translateY(-2px);
}

.banner-image-wrapper {
  position: relative;
  width: 100%;
  height: 140px;
  overflow: hidden;
  border-radius: 6px;
  background: #f5f7fa;
}

.banner-image {
  width: 100%;
  height: 100%;
}

.banner-overlay {
  position: absolute;
  top: 8px;
  right: 8px;
}

.banner-info {
  padding: 12px 4px 0;
}

.banner-title {
  font-size: 15px;
  font-weight: 600;
  color: #303133;
  margin: 0 0 8px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.banner-meta {
  display: flex;
  gap: 12px;
  color: #909399;
  font-size: 12px;
  margin-bottom: 8px;
}

.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.banner-link {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: #606266;
  margin-bottom: 8px;
}

.link-value {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  flex: 1;
}

.banner-actions {
  display: flex;
  align-items: center;
  border-top: 1px solid #ebeef5;
  padding-top: 8px;
}

.ml-2 {
  margin-left: 8px;
}

.ml-auto {
  margin-left: auto;
}

.text-gray-500 {
  color: #909399;
  font-size: 13px;
}

.form-tip {
  font-size: 12px;
  color: #909399;
  margin-top: 4px;
}

.image-preview {
  width: 100%;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

.empty-state {
  padding: 60px 0;
}
</style>
