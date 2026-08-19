<template>
  <div class="cart-page">
    <div class="page-header">
      <h2 class="page-title">购物车</h2>
      <span class="page-count">共 {{ cartItems.length }} 件</span>
    </div>

    <!-- 空购物车 -->
    <el-empty
      v-if="cartItems.length === 0"
      description="购物车空空如也"
      :image-size="120"
    >
      <el-button type="primary" @click="$router.push('/accounts')">去逛逛</el-button>
    </el-empty>

    <!-- 购物车列表 -->
    <template v-else>
      <div class="cart-toolbar">
        <el-checkbox v-model="allChecked">全选</el-checkbox>
        <el-button
          type="danger"
          plain
          :icon="Delete"
          :disabled="checkedCount === 0"
          @click="handleBatchDelete"
        >
          批量删除
        </el-button>
      </div>

      <el-card shadow="never" class="cart-list-card">
        <div class="cart-list">
          <div
            v-for="item in cartItems"
            :key="item.id"
            class="cart-item"
          >
            <el-checkbox v-model="item.checked" class="item-check" />
            <el-image
              :src="item.cover_image"
              :alt="item.title"
              fit="cover"
              class="item-cover"
              @click="goDetail(item)"
            >
              <template #error>
                <div class="cover-fallback">无图</div>
              </template>
            </el-image>
            <div class="item-info" @click="goDetail(item)">
              <h4 class="item-title">{{ item.title }}</h4>
              <div class="item-meta">
                <span v-if="item.game_name">游戏：{{ item.game_name }}</span>
                <span v-if="item.server_name">区服：{{ item.server_name }}</span>
              </div>
            </div>
            <div class="item-price">¥{{ item.price }}</div>
            <el-button
              type="danger"
              :icon="Delete"
              circle
              size="small"
              class="item-remove"
              @click="handleRemove(item)"
            />
          </div>
        </div>
      </el-card>

      <!-- 底部固定结算栏 -->
      <div class="cart-footer">
        <div class="footer-inner">
          <el-checkbox v-model="allChecked">全选</el-checkbox>
          <div class="footer-right">
            <span class="total-label">
              合计：<span class="total-price">¥{{ totalAmount.toFixed(2) }}</span>
            </span>
            <el-button
              type="primary"
              size="large"
              :disabled="checkedCount === 0"
              @click="handleCheckout"
            >
              去结算<span v-if="checkedCount > 0">（{{ checkedCount }}）</span>
            </el-button>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete } from '@element-plus/icons-vue'
import { useRouter } from 'vue-router'
import { getCartItems, saveCartItems } from '@/utils/localStore'

const router = useRouter()

const cartItems = ref([])

const checkedCount = computed(() =>
  cartItems.value.filter((i) => i.checked).length
)

const allChecked = computed({
  get: () =>
    cartItems.value.length > 0 && cartItems.value.every((i) => i.checked),
  set: (val) => {
    cartItems.value.forEach((i) => (i.checked = val))
  }
})

const totalAmount = computed(() =>
  cartItems.value
    .filter((i) => i.checked)
    .reduce((sum, i) => sum + Number(i.price || 0), 0)
)

const loadCart = () => {
  cartItems.value = getCartItems().map((i) => ({ ...i, checked: !!i.checked }))
}

const persistCart = () => {
  saveCartItems(cartItems.value)
}

const addToCart = (account) => {
  if (!account || !account.id) {
    ElMessage.warning('账号信息无效')
    return false
  }
  if (cartItems.value.some((i) => i.id === account.id)) {
    ElMessage.info('该账号已在购物车中')
    return false
  }
  cartItems.value.unshift({
    id: account.id,
    cover_image: account.cover_image || '',
    title: [account.game_name, account.role_name].filter(Boolean).join(' · ') || '游戏账号',
    game_name: account.game_name || '',
    server_name: account.server_name || '',
    price: Number(account.price || 0),
    added_at: Date.now(),
    checked: true
  })
  persistCart()
  ElMessage.success('已加入购物车')
  return true
}

const handleRemove = async (item) => {
  try {
    await ElMessageBox.confirm('确定要从购物车删除该账号吗？', '提示', {
      type: 'warning'
    })
    cartItems.value = cartItems.value.filter((i) => i.id !== item.id)
    persistCart()
    ElMessage.success('已删除')
  } catch (e) {
    if (e !== 'cancel') {
      ElMessage.error('删除失败')
    }
  }
}

const handleBatchDelete = async () => {
  if (checkedCount.value === 0) return
  try {
    await ElMessageBox.confirm(
      `确定要删除选中的 ${checkedCount.value} 件商品吗？`,
      '提示',
      { type: 'warning' }
    )
    cartItems.value = cartItems.value.filter((i) => !i.checked)
    persistCart()
    ElMessage.success('已批量删除')
  } catch (e) {
    if (e !== 'cancel') {
      ElMessage.error('删除失败')
    }
  }
}

const handleCheckout = () => {
  const first = cartItems.value.find((i) => i.checked)
  if (!first) {
    ElMessage.warning('请选择要结算的商品')
    return
  }
  // 账号交易为一次性交易，仅取第一个选中项
  router.push(`/order/create?account_id=${first.id}`)
}

const goDetail = (item) => {
  if (item.id) router.push(`/accounts/${item.id}`)
}

defineExpose({ addToCart })

onMounted(() => {
  loadCart()
})
</script>

<style scoped>
.cart-page {
  max-width: 1200px;
  margin: 0 auto;
  padding: 24px 16px 100px;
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

.cart-toolbar {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 12px;
  padding: 12px 16px;
  background: #fff;
  border: 1px solid #ebeef5;
  border-radius: 8px;
}

.cart-list-card {
  border-radius: 8px;
}

.cart-list {
  display: flex;
  flex-direction: column;
}

.cart-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px 8px;
  border-bottom: 1px solid #f0f0f0;
  transition: background 0.2s;
}

.cart-item:last-child {
  border-bottom: none;
}

.cart-item:hover {
  background: #fafafa;
}

.item-check {
  flex-shrink: 0;
}

.item-cover {
  width: 80px;
  height: 60px;
  border-radius: 6px;
  flex-shrink: 0;
  cursor: pointer;
  background: #f5f7fa;
}

.cover-fallback {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #c0c4cc;
  font-size: 12px;
  background: #f5f7fa;
}

.item-info {
  flex: 1;
  min-width: 0;
  cursor: pointer;
}

.item-title {
  font-size: 15px;
  font-weight: 600;
  color: #303133;
  margin: 0 0 8px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.item-meta {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
  color: #606266;
  font-size: 13px;
}

.item-price {
  font-size: 18px;
  font-weight: 700;
  color: #f56c6c;
  flex-shrink: 0;
  min-width: 90px;
  text-align: right;
}

.item-remove {
  flex-shrink: 0;
}

/* 底部固定结算栏 */
.cart-footer {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  background: #fff;
  border-top: 1px solid #ebeef5;
  box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.06);
  z-index: 100;
}

.footer-inner {
  max-width: 1200px;
  margin: 0 auto;
  padding: 14px 16px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.footer-right {
  display: flex;
  align-items: center;
  gap: 20px;
}

.total-label {
  font-size: 14px;
  color: #303133;
}

.total-price {
  font-size: 22px;
  font-weight: 700;
  color: #f56c6c;
}

@media (max-width: 768px) {
  .cart-page {
    padding: 16px 12px 100px;
  }

  .cart-item {
    gap: 10px;
    padding: 12px 4px;
  }

  .item-cover {
    width: 64px;
    height: 48px;
  }

  .item-title {
    font-size: 14px;
  }

  .item-meta {
    gap: 8px;
    font-size: 12px;
  }

  .item-price {
    font-size: 16px;
    min-width: 70px;
  }

  .footer-inner {
    padding: 12px;
    flex-wrap: wrap;
    gap: 8px;
  }

  .footer-right {
    gap: 12px;
  }

  .total-price {
    font-size: 18px;
  }
}
</style>
