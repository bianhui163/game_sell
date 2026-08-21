<template>
  <div class="messages-page">
    <div class="page-header">
      <h2 class="page-title">消息中心</h2>
      <el-button :icon="Check" @click="markAllRead" :disabled="unreadCount === 0">
        全部已读
      </el-button>
    </div>

    <el-tabs v-model="currentType" @tab-change="handleTabChange" class="message-tabs">
      <el-tab-pane
        v-for="t in typeOptions"
        :key="t.value"
        :label="t.label"
        :name="String(t.value)"
      />
    </el-tabs>

    <div v-loading="loading">
      <el-empty v-if="!loading && messages.length === 0" description="暂无消息" />

      <div v-else class="message-list">
        <el-card
          v-for="msg in messages"
          :key="msg.id"
          shadow="hover"
          :class="['message-card', { 'unread': msg.is_read === 0 }]"
          @click="viewMessage(msg)"
        >
          <div class="message-content">
            <div class="message-left">
              <el-badge v-if="msg.is_read === 0" :is-dot="true" class="unread-dot" />
              <div class="message-info">
                <h4 class="message-title">{{ msg.title }}</h4>
                <p class="message-text">{{ msg.content }}</p>
                <span class="message-time">{{ formatTime(msg.create_time) }}</span>
              </div>
            </div>
            <el-tag :type="getTypeTag(msg.type)" size="small" class="message-tag">
              {{ getTypeText(msg.type) }}
            </el-tag>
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
        @size-change="fetchMessages"
        @current-change="fetchMessages"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Check } from '@element-plus/icons-vue'
import { useRouter } from 'vue-router'
import api from '@/utils/api'

const router = useRouter()
const messages = ref([])
const loading = ref(false)
const currentType = ref('all')

const typeOptions = [
  { label: '全部', value: 'all' },
  { label: '系统', value: 1 },
  { label: '订单', value: 2 },
  { label: '申诉', value: 3 },
  { label: '营销', value: 4 }
]

const pagination = reactive({
  current_page: 1,
  page_size: 20,
  total: 0
})

const unreadCount = computed(() => messages.value.filter(m => m.is_read === 0).length)

const getTypeText = (t) => ({ 1: '系统', 2: '订单', 3: '申诉', 4: '营销' }[t] || '其他')
const getTypeTag = (t) => ({ 1: 'info', 2: 'primary', 3: 'danger', 4: 'success' }[t] || 'info')

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const now = new Date()
  const diff = now - d
  if (diff < 60000) return '刚刚'
  if (diff < 3600000) return `${Math.floor(diff / 60000)} 分钟前`
  if (diff < 86400000) return `${Math.floor(diff / 3600000)} 小时前`
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const fetchMessages = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.current_page,
      page_size: pagination.page_size
    }
    if (currentType.value !== 'all') {
      params.type = currentType.value
    }
    const res = await api.get('/user-center/messages', { params })
    const data = res.data.data || {}
    messages.value = data.list || []
    pagination.total = data.total || 0
  } catch (e) {
    console.error('Fetch messages error:', e)
    ElMessage.error(e.response?.data?.message || '获取消息失败')
  } finally {
    loading.value = false
  }
}

const handleTabChange = () => {
  pagination.current_page = 1
  fetchMessages()
}

const viewMessage = async (msg) => {
  if (msg.is_read === 0) {
    try {
      await api.post(`/user-center/messages/${msg.id}/read`)
      msg.is_read = 1
    } catch (e) {
      console.error('Mark read error:', e)
    }
  }
  if (msg.link_type === 'order' && msg.link_value) {
    if (/^\d+$/.test(String(msg.link_value))) {
      router.push(`/orders/${msg.link_value}`)
    } else {
      ElMessage.warning('历史消息无法直接跳转，请从订单列表查看')
    }
  } else if (msg.link_type === 'account' && msg.link_value) {
    router.push(`/accounts/${msg.link_value}`)
  }
}

const markAllRead = async () => {
  try {
    await api.post('/user-center/messages/read-all')
    messages.value.forEach(m => (m.is_read = 1))
    ElMessage.success('已全部标记为已读')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || '操作失败')
  }
}

onMounted(() => {
  fetchMessages()
})
</script>

<style scoped>
.messages-page {
  padding: 0;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.page-title {
  font-size: 20px;
  font-weight: 600;
  color: #303133;
  margin: 0;
}

.message-tabs {
  margin-bottom: 16px;
}

.message-tabs :deep(.el-tabs__nav-wrap)::after {
  background-color: transparent;
}

.message-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.message-card {
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s, background 0.2s;
}

.message-card:hover {
  transform: translateX(2px);
}

.message-card.unread {
  background: #f0f5ff;
  border-color: #adc8ff;
}

.message-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}

.message-left {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  flex: 1;
  min-width: 0;
}

.unread-dot {
  margin-top: 8px;
  flex-shrink: 0;
}

.message-info {
  flex: 1;
  min-width: 0;
}

.message-title {
  font-size: 15px;
  font-weight: 600;
  color: #303133;
  margin: 0 0 6px;
}

.message-card.unread .message-title {
  color: #1d39c4;
}

.message-text {
  font-size: 13px;
  color: #606266;
  margin: 0 0 8px;
  line-height: 1.5;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.message-time {
  font-size: 12px;
  color: #909399;
}

.message-tag {
  flex-shrink: 0;
}

.pagination-wrapper {
  display: flex;
  justify-content: flex-end;
  margin-top: 20px;
}
</style>
