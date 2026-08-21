<template>
  <div class="credit-page">
    <h2 class="page-title">卖家信用</h2>

    <!-- 信用概览 -->
    <el-card shadow="never" class="credit-overview" v-loading="loading">
      <div class="overview-grid">
        <div class="credit-score-box">
          <div class="score-ring" :style="{ background: getScoreGradient(creditInfo.score) }">
            <span class="score-value">{{ creditInfo.score || 100 }}</span>
            <span class="score-label">信用分</span>
          </div>
        </div>
        <div class="credit-level-box">
          <div class="level-badge" :class="`level-${creditInfo.level}`">
            <el-icon :size="28"><GoldMedal /></el-icon>
            <span class="level-name">{{ getLevelName(creditInfo.level) }}</span>
          </div>
          <p class="level-desc">{{ getLevelDesc(creditInfo.level) }}</p>
        </div>
        <div class="credit-stats">
          <div class="stat-item">
            <span class="stat-value">{{ creditInfo.total_orders || 0 }}</span>
            <span class="stat-label">累计成交</span>
          </div>
          <div class="stat-item">
            <span class="stat-value">{{ creditInfo.good_rate || '100%' }}</span>
            <span class="stat-label">好评率</span>
          </div>
          <div class="stat-item">
            <span class="stat-value">{{ creditInfo.appeal_count || 0 }}</span>
            <span class="stat-label">被申诉次数</span>
          </div>
          <div class="stat-item">
            <span class="stat-value">{{ creditInfo.complain_count || 0 }}</span>
            <span class="stat-label">投诉次数</span>
          </div>
        </div>
      </div>
    </el-card>

    <!-- 信用等级说明 -->
    <el-card shadow="never" class="mt-4">
      <template #header><span class="card-title">信用等级权益</span></template>
      <el-table :data="levelTable" stripe>
        <el-table-column prop="level" label="等级" width="80">
          <template #default="{ row }">
            <el-tag :type="row.tagType" size="small">{{ row.level }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="range" label="分数区间" width="120" />
        <el-table-column prop="desc" label="说明" />
        <el-table-column prop="benefits" label="权益">
          <template #default="{ row }">
            <span v-for="b in row.benefits" :key="b" class="benefit-tag">{{ b }}</span>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <!-- 信用变动记录 -->
    <el-card shadow="never" class="mt-4">
      <template #header><span class="card-title">信用变动记录</span></template>
      <el-empty v-if="records.length === 0" description="暂无信用变动记录" />
      <el-table v-else :data="records" stripe>
        <el-table-column prop="create_time" label="时间" width="160">
          <template #default="{ row }">{{ formatTime(row.create_time) }}</template>
        </el-table-column>
        <el-table-column prop="type" label="变动类型" width="120">
          <template #default="{ row }">
            <el-tag :type="row.change_value > 0 ? 'success' : 'danger'" size="small">
              {{ row.change_value > 0 ? '加分' : '扣分' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="change_value" label="变动分值" width="100">
          <template #default="{ row }">
            <span :class="row.change_value > 0 ? 'text-green' : 'text-red'">
              {{ row.change_value > 0 ? '+' : '' }}{{ row.change_value }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="remark" label="变动原因" />
        <el-table-column prop="after_score" label="变动后分数" width="120" />
      </el-table>
    </el-card>

    <!-- 信用提升指南 -->
    <el-card shadow="never" class="mt-4">
      <template #header><span class="card-title">信用提升指南</span></template>
      <el-alert type="success" :closable="false" class="mb-3">
        <template #title>保持良好信用，享受更多平台权益！</template>
      </el-alert>
      <ul class="guide-list">
        <li><el-icon color="#10b981"><CircleCheckFilled /></el-icon> 准时配合验号和换绑，每次加2分</li>
        <li><el-icon color="#10b981"><CircleCheckFilled /></el-icon> 获得买家好评，每次加1分</li>
        <li><el-icon color="#10b981"><CircleCheckFilled /></el-icon> 连续30天无投诉，加5分</li>
        <li><el-icon color="#ef4444"><CircleCloseFilled /></el-icon> 恶意取消订单，每次扣5分</li>
        <li><el-icon color="#ef4444"><CircleCloseFilled /></el-icon> 账号被找回，每次扣20分</li>
        <li><el-icon color="#ef4444"><CircleCloseFilled /></el-icon> 虚假描述被投诉成立，每次扣10分</li>
      </ul>
    </el-card>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { GoldMedal, CircleCheckFilled, CircleCloseFilled } from '@element-plus/icons-vue'
import api from '@/utils/api'

const loading = ref(false)
const creditInfo = ref({})
const records = ref([])

const levelTable = [
  { level: 'V1', range: '0-59', desc: '新手卖家', tagType: 'info', benefits: ['基础发布权限', '标准提现速度'] },
  { level: 'V2', range: '60-79', desc: '普通卖家', tagType: '', benefits: ['发布数量+5', '优先客服'] },
  { level: 'V3', range: '80-99', desc: '优质卖家', tagType: 'success', benefits: ['专属标识', '提现T+1', '搜索加权'] },
  { level: 'V4', range: '100-119', desc: '金牌卖家', tagType: 'warning', benefits: ['首页推荐', '提现T+0', '专属客服'] },
  { level: 'V5', range: '120+', desc: '钻石卖家', tagType: 'danger', benefits: ['平台认证', '保证金减免', 'VIP通道'] }
]

const getLevelName = (lv) => ({ 1: 'V1 新手', 2: 'V2 普通', 3: 'V3 优质', 4: 'V4 金牌', 5: 'V5 钻石' }[lv] || 'V1 新手')
const getLevelDesc = (lv) => ({
  1: '新注册卖家，拥有基础交易权限',
  2: '稳定运营卖家，享受更多权益',
  3: '优质服务卖家，搜索加权展示',
  4: '高信誉卖家，享受VIP提现速度',
  5: '顶级卖家，享受平台最高权益'
}[lv] || '新注册卖家')

const getScoreGradient = (score) => {
  if (score >= 120) return 'conic-gradient(#a855f7, #7c3aed)'
  if (score >= 100) return 'conic-gradient(#f59e0b, #d97706)'
  if (score >= 80) return 'conic-gradient(#10b981, #059669)'
  if (score >= 60) return 'conic-gradient(#3b82f6, #2563eb)'
  return 'conic-gradient(#6b7280, #4b5563)'
}

const formatTime = (t) => {
  if (!t) return ''
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const fetchCredit = async () => {
  loading.value = true
  try {
    const res = await api.get('/user-center/credit')
    creditInfo.value = res.data.data || { score: 100, level: 1, total_orders: 0, good_rate: '100%', appeal_count: 0, complain_count: 0 }
  } catch (err) {
    // 后端接口可能不存在，使用默认值
    creditInfo.value = { score: 100, level: 3, total_orders: 0, good_rate: '100%', appeal_count: 0, complain_count: 0 }
  } finally {
    loading.value = false
  }
}

const fetchRecords = async () => {
  try {
    const res = await api.get('/user-center/credit/records')
    records.value = res.data.data?.list || []
  } catch (err) {
    records.value = []
  }
}

onMounted(() => {
  fetchCredit()
  fetchRecords()
})
</script>

<style scoped>
.credit-page { padding: 0; }

.page-title {
  font-size: 20px; font-weight: 600; color: #303133;
  margin: 0 0 20px;
}

.overview-grid {
  display: grid;
  grid-template-columns: auto 1fr 2fr;
  gap: 32px;
  align-items: center;
}

.credit-score-box { display: flex; justify-content: center; }

.score-ring {
  width: 120px; height: 120px; border-radius: 50%;
  display: flex; flex-direction: column;
  align-items: center; justify-content: center;
  color: #fff;
}

.score-value { font-size: 32px; font-weight: 700; line-height: 1; }
.score-label { font-size: 12px; margin-top: 4px; opacity: 0.9; }

.level-badge {
  display: flex; align-items: center; gap: 8px;
  margin-bottom: 8px;
}

.level-name { font-size: 20px; font-weight: 700; color: #303133; }

.level-desc { font-size: 13px; color: #6b7280; margin: 0; }

.credit-stats {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
}

.stat-item {
  text-align: center;
  padding: 12px;
  background: #f9fafb;
  border-radius: 8px;
}

.stat-value { display: block; font-size: 22px; font-weight: 700; color: #303133; }
.stat-label { font-size: 12px; color: #9ca3af; }

.mt-4 { margin-top: 16px; }
.mb-3 { margin-bottom: 12px; }

.card-title { font-weight: 600; font-size: 15px; }

.benefit-tag {
  display: inline-block;
  background: #eef2ff; color: #4f46e5;
  font-size: 12px; padding: 2px 8px;
  border-radius: 4px; margin: 2px;
}

.text-green { color: #10b981; font-weight: 600; }
.text-red { color: #ef4444; font-weight: 600; }

.guide-list {
  list-style: none; padding: 0; margin: 0;
  display: flex; flex-direction: column; gap: 10px;
}

.guide-list li {
  display: flex; align-items: center; gap: 8px;
  font-size: 14px; color: #4b5563;
}

@media (max-width: 768px) {
  .overview-grid { grid-template-columns: 1fr; gap: 16px; text-align: center; }
  .credit-stats { grid-template-columns: repeat(2, 1fr); }
  .level-badge { justify-content: center; }
}
</style>
