<template>
  <div class="coupon-page">
    <h2 class="page-title">优惠券中心</h2>

    <el-tabs v-model="activeTab" @tab-change="handleTabChange">
      <el-tab-pane label="领券中心" name="available" />
      <el-tab-pane label="我的优惠券" name="mine" />
    </el-tabs>

    <!-- 领券中心 -->
    <div v-if="activeTab === 'available'" v-loading="loading">
      <el-empty v-if="!loading && availableList.length === 0" description="暂无可领取的优惠券" />
      <div v-else class="coupon-list">
        <div v-for="item in availableList" :key="item.id" class="coupon-card">
          <div class="coupon-value" :class="getValueClass(item.type)">
            <template v-if="item.type === 1">
              <div class="v-main">¥{{ item.discount_amount }}</div>
              <div class="v-sub">满{{ item.min_amount }}可用</div>
            </template>
            <template v-else-if="item.type === 2">
              <div class="v-main">{{ item.discount_rate }}<span class="v-unit">折</span></div>
            </template>
            <template v-else>
              <div class="v-main">¥{{ item.discount_amount }}</div>
            </template>
            <div class="value-type">{{ getTypeText(item.type) }}</div>
          </div>
          <div class="coupon-info">
            <div class="info-name">{{ item.name }}</div>
            <div class="info-row">
              <span class="label">适用范围：</span>
              <span>{{ item.scope_type === 2 ? '指定游戏' : '全场通用' }}</span>
              <span v-if="item.scope_type === 2 && item.game_name" class="game-tag">{{ item.game_name }}</span>
            </div>
            <div class="info-row">
              <span class="label">有效期：</span>
              <span>{{ formatDate(item.start_time) }} 至 {{ formatDate(item.end_time) }}</span>
            </div>
            <div class="info-actions">
              <el-button
                type="primary"
                size="small"
                :loading="receivingId === item.id"
                @click="handleReceive(item)"
              >
                立即领取
              </el-button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 我的优惠券 -->
    <div v-else>
      <el-tabs v-model="mineStatus" @tab-change="handleMineStatusChange">
        <el-tab-pane label="可用" name="available" />
        <el-tab-pane label="已使用" name="used" />
        <el-tab-pane label="已过期" name="expired" />
      </el-tabs>

      <div v-loading="loading">
        <el-empty v-if="!loading && mineList.length === 0" :description="emptyTextMap[mineStatus]" />
        <div v-else class="coupon-list">
          <div
            v-for="item in mineList"
            :key="item.id"
            class="coupon-card"
            :class="{ 'coupon-disabled': mineStatus !== 'available' }"
          >
            <div class="coupon-value" :class="getValueClass(item.type)">
              <template v-if="item.type === 1">
                <div class="v-main">¥{{ item.discount_amount }}</div>
                <div class="v-sub">满{{ item.min_amount }}可用</div>
              </template>
              <template v-else-if="item.type === 2">
                <div class="v-main">{{ item.discount_rate }}<span class="v-unit">折</span></div>
              </template>
              <template v-else>
                <div class="v-main">¥{{ item.discount_amount }}</div>
              </template>
              <div class="value-type">{{ getTypeText(item.type) }}</div>
            </div>
            <div class="coupon-info">
              <div class="info-name">{{ item.name }}</div>
              <div class="info-row">
                <span class="label">适用范围：</span>
                <span>{{ item.scope_type === 2 ? '指定游戏' : '全场通用' }}</span>
                <span v-if="item.scope_type === 2 && item.game_name" class="game-tag">{{ item.game_name }}</span>
              </div>
              <div class="info-row">
                <span class="label">有效期：</span>
                <span>{{ formatDate(item.start_time) }} 至 {{ formatDate(item.end_time) }}</span>
              </div>
              <div class="info-actions">
                <el-button
                  v-if="mineStatus === 'available'"
                  type="primary"
                  size="small"
                  @click="goUse"
                >
                  去使用
                </el-button>
                <el-tag v-else-if="mineStatus === 'used'" type="info" size="small">已使用</el-tag>
                <el-tag v-else type="info" size="small">已过期</el-tag>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import api from '@/utils/api'

const router = useRouter()

const activeTab = ref('available')
const mineStatus = ref('available')
const loading = ref(false)
const availableList = ref([])
const mineList = ref([])
const receivingId = ref(null)

const emptyTextMap = {
  available: '暂无可用优惠券',
  used: '暂无已使用优惠券',
  expired: '暂无已过期优惠券'
}

const getTypeText = (t) => {
  const map = { 1: '满减券', 2: '折扣券', 3: '现金券' }
  return map[t] || '优惠券'
}

const getValueClass = (t) => {
  const map = { 1: 'value-red', 2: 'value-blue', 3: 'value-green' }
  return map[t] || 'value-red'
}

const formatDate = (t) => {
  if (!t) return '-'
  const d = new Date(t)
  if (isNaN(d.getTime())) return t
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}

const handleTabChange = () => {
  if (activeTab.value === 'available') {
    fetchAvailable()
  } else {
    fetchMine()
  }
}

const handleMineStatusChange = () => {
  fetchMine()
}

const fetchAvailable = async () => {
  loading.value = true
  try {
    const res = await api.get('/coupons/available')
    const data = res.data.data || {}
    availableList.value = data.list || data || []
  } catch (err) {
    console.error('Fetch available coupons error:', err)
    availableList.value = []
  } finally {
    loading.value = false
  }
}

const fetchMine = async () => {
  loading.value = true
  try {
    const res = await api.get('/coupons/mine', { params: { status: mineStatus.value } })
    const data = res.data.data || {}
    mineList.value = data.list || data || []
  } catch (err) {
    console.error('Fetch mine coupons error:', err)
    mineList.value = []
  } finally {
    loading.value = false
  }
}

const handleReceive = async (item) => {
  receivingId.value = item.id
  try {
    await api.post(`/coupons/${item.id}/receive`)
    ElMessage.success('领取成功')
    fetchAvailable()
  } catch (err) {
    ElMessage.error(err.response?.data?.message || '领取失败')
  } finally {
    receivingId.value = null
  }
}

const goUse = () => {
  router.push('/accounts')
}

fetchAvailable()
</script>

<style scoped>
.coupon-page { padding: 0; }

.page-title {
  font-size: 20px; font-weight: 600; color: #303133;
  margin: 0 0 20px;
}

.coupon-list {
  display: flex; flex-direction: column; gap: 12px;
}

.coupon-card {
  display: flex;
  background: #fff;
  border: 1px solid #ebeef5;
  border-radius: 8px;
  overflow: hidden;
  transition: box-shadow 0.2s;
}

.coupon-card:hover {
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
}

.coupon-value {
  width: 150px;
  min-width: 150px;
  padding: 18px 12px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: #fff;
  text-align: center;
}

.value-red { background: linear-gradient(135deg, #ff8a80, #f56c6c); }
.value-blue { background: linear-gradient(135deg, #64b5f6, #409eff); }
.value-green { background: linear-gradient(135deg, #81c784, #67c23a); }

.v-main {
  font-size: 28px;
  font-weight: 700;
  line-height: 1.2;
}

.v-unit {
  font-size: 14px;
  font-weight: 500;
}

.v-sub {
  font-size: 12px;
  margin-top: 4px;
  opacity: 0.9;
}

.value-type {
  font-size: 12px;
  margin-top: 8px;
  padding: 2px 8px;
  background: rgba(255, 255, 255, 0.2);
  border-radius: 10px;
}

.coupon-info {
  flex: 1;
  padding: 16px 20px;
  border-left: 1px dashed #e5e7eb;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.info-name {
  font-size: 15px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 8px;
}

.info-row {
  font-size: 13px;
  color: #6b7280;
  margin-bottom: 6px;
  line-height: 1.6;
}

.label { color: #9ca3af; margin-right: 4px; }

.game-tag {
  display: inline-block;
  background: #f3f4f6;
  padding: 1px 8px;
  border-radius: 4px;
  font-size: 12px;
  color: #6b7280;
  margin-left: 6px;
}

.info-actions {
  margin-top: 8px;
  text-align: right;
}

.coupon-disabled .coupon-value {
  background: linear-gradient(135deg, #d1d5db, #9ca3af);
}

.coupon-disabled .v-main,
.coupon-disabled .v-sub {
  opacity: 0.7;
}
</style>
