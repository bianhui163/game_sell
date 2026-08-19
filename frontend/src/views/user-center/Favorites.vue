<template>
  <div class="favorites-page">
    <div class="page-header">
      <h2 class="page-title">我的收藏</h2>
      <span class="page-count">共 {{ pagination.total }} 件</span>
    </div>

    <div v-loading="loading">
      <el-empty v-if="!loading && favorites.length === 0" description="暂无收藏">
        <el-button type="primary" @click="$router.push('/accounts')">去浏览账号</el-button>
      </el-empty>

      <el-row v-else :gutter="16">
        <el-col
          v-for="fav in favorites"
          :key="fav.id"
          :xs="24"
          :sm="12"
          :md="8"
          :lg="8"
        >
          <el-card shadow="hover" class="fav-card">
            <div class="fav-image-wrapper">
              <el-image
                :src="fav.account?.cover_image"
                :alt="fav.account?.game_name"
                class="fav-image"
                fit="cover"
                @click="viewDetail(fav.account)"
              />
              <el-button
                class="fav-remove"
                type="danger"
                circle
                :icon="Delete"
                size="small"
                @click="removeFavorite(fav)"
              />
            </div>
            <div class="fav-content" @click="viewDetail(fav.account)">
              <h4 class="fav-title">
                {{ fav.account?.game_name }} - {{ fav.account?.role_name }}
              </h4>
              <div class="fav-meta">
                <span>区服：{{ fav.account?.server_name || '-' }}</span>
                <span v-if="fav.account?.rank">段位：{{ fav.account?.rank }}</span>
              </div>
              <div class="fav-footer">
                <span class="fav-price">¥{{ fav.account?.price || 0 }}</span>
                <el-tag v-if="fav.account?.sale_status === 5" type="info" size="small">已售出</el-tag>
              </div>
            </div>
          </el-card>
        </el-col>
      </el-row>
    </div>

    <div v-if="pagination.total > 0" class="pagination-wrapper">
      <el-pagination
        v-model:current-page="pagination.current_page"
        v-model:page-size="pagination.page_size"
        :page-sizes="[12, 24, 48]"
        :total="pagination.total"
        layout="total, sizes, prev, pager, next, jumper"
        background
        @size-change="fetchFavorites"
        @current-change="fetchFavorites"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete } from '@element-plus/icons-vue'
import { useRouter } from 'vue-router'
import api from '@/utils/api'

const router = useRouter()
const favorites = ref([])
const loading = ref(false)

const pagination = reactive({
  current_page: 1,
  page_size: 12,
  total: 0
})

const fetchFavorites = async () => {
  loading.value = true
  try {
    const res = await api.get('/favorites', {
      params: {
        page: pagination.current_page,
        page_size: pagination.page_size
      }
    })
    const data = res.data.data || {}
    favorites.value = data.list || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch favorites error:', e)
    ElMessage.error(e.response?.data?.message || '获取收藏失败')
  } finally {
    loading.value = false
  }
}

const removeFavorite = async (fav) => {
  try {
    await ElMessageBox.confirm('确定要取消收藏吗？', '提示', { type: 'warning' })
    await api.post(`/accounts/${fav.account_id}/favorite`)
    ElMessage.success('已取消收藏')
    fetchFavorites()
  } catch (e) {
    if (e !== 'cancel') {
      ElMessage.error(e.response?.data?.message || '取消失败')
    }
  }
}

const viewDetail = (account) => {
  if (account && account.id) {
    router.push(`/accounts/${account.id}`)
  }
}

onMounted(() => {
  fetchFavorites()
})
</script>

<style scoped>
.favorites-page {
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

.page-count {
  color: #909399;
  font-size: 13px;
}

.fav-card {
  margin-bottom: 16px;
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s;
}

.fav-card:hover {
  transform: translateY(-2px);
}

.fav-image-wrapper {
  position: relative;
  width: 100%;
  height: 160px;
  overflow: hidden;
  border-radius: 6px;
  background: #f5f7fa;
}

.fav-image {
  width: 100%;
  height: 100%;
}

.fav-remove {
  position: absolute;
  top: 8px;
  right: 8px;
  opacity: 0;
  transition: opacity 0.2s;
}

.fav-card:hover .fav-remove {
  opacity: 1;
}

.fav-content {
  padding: 12px 4px 0;
}

.fav-title {
  font-size: 15px;
  font-weight: 600;
  color: #303133;
  margin: 0 0 8px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.fav-meta {
  display: flex;
  gap: 12px;
  color: #606266;
  font-size: 13px;
  margin-bottom: 8px;
  flex-wrap: wrap;
}

.fav-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.fav-price {
  font-size: 20px;
  font-weight: 700;
  color: #f56c6c;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 20px;
}
</style>
