<template>
  <div class="history-page">
    <div class="page-header">
      <h2 class="page-title">浏览历史</h2>
      <el-button v-if="history.length > 0" type="danger" plain size="small" @click="clearAll">
        清空记录
      </el-button>
    </div>

    <el-empty v-if="history.length === 0" description="暂无浏览记录" />

    <div v-else class="history-list">
      <div v-for="item in history" :key="item.id" class="history-item" @click="goDetail(item.id)">
        <div class="history-img">
          <img :src="item.cover_image || defaultImg" :alt="item.title" />
          <div v-if="item.inspect_status === 1" class="badge-verified">已验号</div>
        </div>
        <div class="history-info">
          <h3 class="history-title">{{ item.title || item.game_name + ' · ' + item.server_name }}</h3>
          <div class="history-tags">
            <span class="tag-game">{{ item.game_name }}</span>
            <span v-if="item.rank" class="tag-rank">{{ item.rank }}</span>
          </div>
          <div class="history-meta">
            <span class="price">¥{{ item.price }}</span>
            <span class="view-time">{{ formatTime(item.view_time) }}</span>
          </div>
        </div>
        <el-button type="danger" link size="small" @click.stop="removeOne(item.id)">
          删除
        </el-button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { getBrowseHistory, saveBrowseHistory, clearBrowseHistory, addBrowseHistory } from '@/utils/localStore'

const router = useRouter()
const history = ref([])
const defaultImg = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI4MCI+PHJlY3Qgd2lkdGg9IjgwIiBoZWlnaHQ9IjgwIiBmaWxsPSIjZjNmNGY2Ii8+PC9zdmc+'

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const now = Date.now()
  const diff = now - d.getTime()
  if (diff < 60000) return '刚刚'
  if (diff < 3600000) return `${Math.floor(diff / 60000)}分钟前`
  if (diff < 86400000) return `${Math.floor(diff / 3600000)}小时前`
  if (diff < 604800000) return `${Math.floor(diff / 86400000)}天前`
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}

const loadHistory = () => {
  history.value = getBrowseHistory()
}

const goDetail = (id) => {
  router.push(`/accounts/${id}`)
}

const removeOne = (id) => {
  history.value = history.value.filter(item => item.id !== id)
  saveBrowseHistory(history.value)
  ElMessage.success('已删除')
}

const clearAll = async () => {
  try {
    await ElMessageBox.confirm('确认清空所有浏览记录？', '提示', {
      type: 'warning',
      confirmButtonText: '确认清空',
      cancelButtonText: '取消'
    })
  } catch { return }
  history.value = []
  clearBrowseHistory()
  ElMessage.success('已清空浏览记录')
}

onMounted(() => {
  loadHistory()
})

defineExpose({
  addRecord(account) {
    addBrowseHistory(account)
    loadHistory()
  }
})
</script>

<style scoped>
.history-page { padding: 0; }

.page-header {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 20px;
}

.page-title {
  font-size: 20px; font-weight: 600; color: #303133;
  margin: 0;
}

.history-list { display: flex; flex-direction: column; gap: 10px; }

.history-item {
  display: flex; align-items: center; gap: 12px;
  background: #fff; border: 1px solid #ebeef5; border-radius: 8px;
  padding: 12px 16px; cursor: pointer; transition: all 0.2s;
}

.history-item:hover {
  border-color: #c0c4cc; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.history-img {
  position: relative; width: 64px; height: 64px; border-radius: 6px;
  overflow: hidden; flex-shrink: 0;
}

.history-img img { width: 100%; height: 100%; object-fit: cover; }

.badge-verified {
  position: absolute; bottom: 2px; right: 2px;
  background: #10b981; color: #fff; font-size: 10px;
  padding: 1px 4px; border-radius: 3px;
}

.history-info { flex: 1; min-width: 0; }

.history-title {
  font-size: 14px; font-weight: 600; color: #303133;
  margin: 0 0 6px; white-space: nowrap; overflow: hidden;
  text-overflow: ellipsis;
}

.history-tags { display: flex; gap: 6px; margin-bottom: 4px; }

.tag-game {
  background: #eef2ff; color: #4f46e5; font-size: 11px;
  padding: 1px 6px; border-radius: 3px;
}

.tag-rank {
  background: #fef3c7; color: #d97706; font-size: 11px;
  padding: 1px 6px; border-radius: 3px;
}

.history-meta { display: flex; align-items: center; gap: 12px; }

.price { font-size: 16px; font-weight: 700; color: #ef4444; }

.view-time { font-size: 12px; color: #9ca3af; }
</style>
