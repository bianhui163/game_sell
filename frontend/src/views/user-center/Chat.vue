<template>
  <div class="chat-page">
    <div class="chat-layout" :class="{ 'show-chat': mobileView === 'chat' }">
      <!-- 左侧会话列表 -->
      <aside class="session-panel">
        <div class="panel-header">
          <h2 class="page-title">站内消息</h2>
        </div>

        <div v-loading="sessionLoading" class="session-body">
          <el-empty
            v-if="!sessionLoading && sessions.length === 0"
            description="暂无会话"
            :image-size="80"
          />

          <ul v-else class="session-list">
            <li
              v-for="s in sessions"
              :key="s.id"
              :class="['session-item', { active: activeSessionId === s.id }]"
              @click="selectSession(s)"
            >
              <el-avatar :size="44" :src="s.peer?.avatar">
                {{ (s.peer?.nickname || 'U')[0] }}
              </el-avatar>
              <div class="session-info">
                <div class="session-top">
                  <span class="session-name">
                    {{ s.peer?.nickname || '匿名用户' }}
                  </span>
                  <span class="session-time">{{ formatTime(s.last_time || s.last_message_time || s.update_time) }}</span>
                </div>
                <div class="session-bottom">
                  <span class="session-preview">
                    {{ s.last_message || '暂无消息' }}
                  </span>
                  <el-badge
                    v-if="s.unread_count > 0"
                    :value="s.unread_count"
                    :max="99"
                    class="session-unread"
                  />
                </div>
              </div>
            </li>
          </ul>
        </div>
      </aside>

      <!-- 右侧聊天窗口 -->
      <section class="chat-panel">
        <!-- 空状态 -->
        <div v-if="!activeSession" class="chat-empty">
          <el-empty description="请选择一个会话开始聊天" :image-size="120" />
        </div>

        <template v-else>
          <!-- 顶部 alert + 对方信息 -->
          <el-alert
            class="evidence-alert"
            title="聊天记录将作为交易凭证保存"
            type="warning"
            :closable="false"
            show-icon
          />

          <header class="chat-header">
            <el-button
              class="mobile-back"
              :icon="ArrowLeft"
              circle
              size="small"
              @click="mobileView = 'list'"
            />
            <el-avatar :size="36" :src="activeSession.peer?.avatar">
              {{ (activeSession.peer?.nickname || 'U')[0] }}
            </el-avatar>
            <div class="peer-info">
              <div class="peer-name">
                {{ activeSession.peer?.nickname || '匿名用户' }}
              </div>
              <div class="peer-sub">
                {{ activeSession.peer?.id ? `ID: ${activeSession.peer.id}` : '' }}
              </div>
            </div>
          </header>

          <!-- 消息区域 -->
          <div ref="messageBoxRef" class="message-box" v-loading="messageLoading">
            <el-empty
              v-if="!messageLoading && messages.length === 0"
              description="暂无消息，发送第一条吧"
              :image-size="80"
            />

            <div v-else class="message-list">
              <div
                v-for="msg in messages"
                :key="msg.id"
                :class="['message-item', isMine(msg) ? 'mine' : 'other']"
              >
                <el-avatar :size="32" :src="msg.sender?.avatar">
                  {{ (msg.sender?.nickname || 'U')[0] }}
                </el-avatar>
                <div class="bubble">
                  <div class="bubble-text">{{ msg.content }}</div>
                  <div class="bubble-time">{{ formatTime(msg.create_time) }}</div>
                </div>
              </div>
            </div>
          </div>

          <!-- 底部输入区 -->
          <footer class="chat-footer">
            <el-input
              v-model="inputText"
              type="textarea"
              :rows="2"
              resize="none"
              placeholder="请输入消息，回车发送"
              @keydown.enter.prevent="handleSend"
            />
            <el-button
              type="primary"
              :icon="Promotion"
              :loading="sending"
              :disabled="!inputText.trim()"
              @click="handleSend"
            >
              发送
            </el-button>
          </footer>
        </template>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref, nextTick, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { ElMessage } from 'element-plus'
import { ArrowLeft, Promotion } from '@element-plus/icons-vue'
import api from '@/utils/api'

const route = useRoute()
const sessions = ref([])
const activeSessionId = ref(null)
const activeSession = ref(null)
const messages = ref([])

const sessionLoading = ref(false)
const messageLoading = ref(false)
const sending = ref(false)

const inputText = ref('')
const messageBoxRef = ref(null)

// 移动端视图切换：list / chat
const mobileView = ref('list')

const isMine = (msg) => {
  // 后端字段名兼容：is_self / sender.is_self / sender_id 匹配当前登录用户
  if (msg.is_self === 1 || msg.is_self === true) return true
  if (msg.sender?.is_self === true) return true
  return msg.direction === 'out'
}

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  if (isNaN(d.getTime())) return String(t)
  const now = new Date()
  const diff = now - d
  const pad = (n) => String(n).padStart(2, '0')
  const sameDay =
    d.getFullYear() === now.getFullYear() &&
    d.getMonth() === now.getMonth() &&
    d.getDate() === now.getDate()
  if (diff < 60000) return '刚刚'
  if (diff < 3600000) return `${Math.floor(diff / 60000)} 分钟前`
  if (sameDay) return `${pad(d.getHours())}:${pad(d.getMinutes())}`
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const fetchSessions = async () => {
  sessionLoading.value = true
  try {
    const res = await api.get('/chat/sessions')
    const data = res.data.data
    if (Array.isArray(data)) {
      sessions.value = data
    } else if (Array.isArray(data?.list)) {
      sessions.value = data.list
    } else {
      sessions.value = []
    }
  } catch (e) {
    console.error('Fetch chat sessions error:', e)
    sessions.value = []
  } finally {
    sessionLoading.value = false
  }
}

const fetchMessages = async (sessionId) => {
  if (!sessionId) return
  messageLoading.value = true
  try {
    const res = await api.get(`/chat/sessions/${sessionId}/messages`)
    const data = res.data.data
    if (Array.isArray(data)) {
      messages.value = data
    } else if (Array.isArray(data?.list)) {
      messages.value = data.list
    } else {
      messages.value = []
    }
    scrollToBottom()
  } catch (e) {
    console.error('Fetch messages error:', e)
    messages.value = []
  } finally {
    messageLoading.value = false
  }
}

const selectSession = (s) => {
  activeSessionId.value = s.id
  activeSession.value = s
  // 选中后清掉本地未读红点
  s.unread_count = 0
  mobileView.value = 'chat'
  fetchMessages(s.id)
}

const scrollToBottom = () => {
  nextTick(() => {
    const box = messageBoxRef.value
    if (box) {
      box.scrollTop = box.scrollHeight
    }
  })
}

const handleSend = async () => {
  const content = inputText.value.trim()
  if (!content || !activeSessionId.value) return
  sending.value = true
  try {
    const res = await api.post(`/chat/sessions/${activeSessionId.value}/messages`, {
      content,
      type: 'text'
    })
    const newMsg = res.data.data
    if (newMsg) {
      messages.value.push(newMsg)
    } else {
      // 接口未返回完整消息时本地兜底展示
      messages.value.push({
        id: Date.now(),
        content,
        create_time: new Date().toISOString(),
        is_self: 1,
        sender: activeSession.value?.peer ? null : null
      })
    }
    inputText.value = ''
    scrollToBottom()
  } catch (e) {
    console.error('Send message error:', e)
    ElMessage.error(e.response?.data?.message || '发送失败')
  } finally {
    sending.value = false
  }
}

const openSessionFromQuery = async () => {
  const sellerId = route.query.seller_id || route.query.peer_id
  if (!sellerId) return
  try {
    const res = await api.post('/chat/sessions', {
      seller_id: Number(sellerId),
      order_id: route.query.order_id ? Number(route.query.order_id) : undefined
    })
    const session = res.data.data
    if (session?.id) {
      await fetchSessions()
      const found = sessions.value.find((s) => s.id === session.id) || session
      selectSession(found)
    }
  } catch (e) {
    console.error('Open chat session error:', e)
    ElMessage.error(e.response?.data?.message || '创建会话失败')
  }
}

onMounted(async () => {
  await fetchSessions()
  await openSessionFromQuery()
})
</script>

<style scoped>
.chat-page {
  padding: 0;
}

.chat-layout {
  display: flex;
  height: calc(100vh - 220px);
  min-height: 480px;
  border: 1px solid #ebeef5;
  border-radius: 8px;
  overflow: hidden;
  background: #fff;
}

/* 左侧会话列表 */
.session-panel {
  width: 30%;
  min-width: 240px;
  max-width: 360px;
  border-right: 1px solid #ebeef5;
  display: flex;
  flex-direction: column;
  background: #fafafa;
}

.panel-header {
  padding: 16px;
  border-bottom: 1px solid #ebeef5;
  background: #fff;
}

.page-title {
  font-size: 20px;
  font-weight: 600;
  color: #303133;
  margin: 0;
}

.session-body {
  flex: 1;
  overflow-y: auto;
}

.session-list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.session-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  cursor: pointer;
  transition: background 0.2s;
  border-bottom: 1px solid #f0f0f0;
}

.session-item:hover {
  background: #f0f5ff;
}

.session-item.active {
  background: #ecf5ff;
  border-left: 3px solid #409eff;
  padding-left: 13px;
}

.session-info {
  flex: 1;
  min-width: 0;
}

.session-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 4px;
}

.session-name {
  font-size: 14px;
  font-weight: 600;
  color: #303133;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 70%;
}

.session-time {
  font-size: 12px;
  color: #909399;
  flex-shrink: 0;
}

.session-bottom {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
}

.session-preview {
  font-size: 13px;
  color: #909399;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  flex: 1;
  min-width: 0;
}

.session-unread {
  flex-shrink: 0;
}

/* 右侧聊天窗口 */
.chat-panel {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-width: 0;
  position: relative;
}

.chat-empty {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
}

.evidence-alert {
  border-radius: 0;
  border-left: none;
  border-right: none;
  border-top: none;
}

.chat-header {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-bottom: 1px solid #ebeef5;
  background: #fff;
}

.mobile-back {
  display: none;
}

.peer-info {
  flex: 1;
  min-width: 0;
}

.peer-name {
  font-size: 15px;
  font-weight: 600;
  color: #303133;
}

.peer-sub {
  font-size: 12px;
  color: #909399;
  margin-top: 2px;
}

.message-box {
  flex: 1;
  overflow-y: auto;
  padding: 16px;
  background: #f5f7fa;
}

.message-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.message-item {
  display: flex;
  align-items: flex-start;
  gap: 8px;
}

.message-item.mine {
  flex-direction: row-reverse;
}

.bubble {
  max-width: 70%;
  padding: 10px 14px;
  border-radius: 8px;
  font-size: 14px;
  line-height: 1.5;
  word-break: break-all;
}

.message-item.other .bubble {
  background: #f4f4f5;
  color: #000;
}

.message-item.mine .bubble {
  background: #409eff;
  color: #fff;
}

.bubble-text {
  white-space: pre-wrap;
}

.bubble-time {
  font-size: 11px;
  margin-top: 4px;
  opacity: 0.7;
}

/* 底部输入区 */
.chat-footer {
  display: flex;
  align-items: flex-end;
  gap: 12px;
  padding: 12px 16px;
  border-top: 1px solid #ebeef5;
  background: #fff;
}

.chat-footer :deep(.el-textarea) {
  flex: 1;
}

/* 移动端响应式 */
@media (max-width: 768px) {
  .chat-layout {
    height: calc(100vh - 180px);
    min-height: 400px;
  }

  .session-panel {
    width: 100%;
    max-width: none;
    flex: 1;
    border-right: none;
  }

  .chat-panel {
    display: none;
    flex: 1;
  }

  .mobile-back {
    display: inline-flex;
  }

  .chat-layout.show-chat .session-panel {
    display: none;
  }

  .chat-layout.show-chat .chat-panel {
    display: flex;
  }

  .bubble {
    max-width: 80%;
  }
}
</style>
