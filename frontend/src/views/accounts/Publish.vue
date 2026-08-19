<template>
  <div class="publish-page">
    <h1 class="page-title">{{ isEdit ? '编辑账号' : '发布账号' }}</h1>

    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="120px"
      label-position="right"
      v-loading="loading"
    >
      <!-- 基本信息 -->
      <el-card shadow="never" class="form-card">
        <template #header>
          <span class="card-title">基本信息</span>
        </template>

        <el-row :gutter="20">
          <el-col :xs="24" :sm="12">
            <el-form-item label="游戏分类" prop="game_id">
              <el-cascader
                v-model="form.game_id"
                :options="gameOptions"
                :props="{ value: 'id', label: 'name', children: 'children', checkStrictly: true, emitPath: false }"
                placeholder="请选择游戏"
                style="width: 100%"
                @change="onGameChange"
              />
            </el-form-item>
          </el-col>

          <el-col :xs="24" :sm="12">
            <el-form-item label="区服名称" prop="server_name">
              <el-input
                v-model="form.server_name"
                placeholder="例如：艾欧尼亚"
                maxlength="50"
                show-word-limit
              />
            </el-form-item>
          </el-col>

          <el-col :xs="24" :sm="12">
            <el-form-item label="角色名称">
              <el-input
                v-model="form.role_name"
                placeholder="角色名称（可选）"
                maxlength="20"
                show-word-limit
              />
            </el-form-item>
          </el-col>

          <el-col :xs="24" :sm="12">
            <el-form-item label="账号密码" prop="password">
              <el-input
                v-model="form.password"
                placeholder="账号登录密码"
                maxlength="500"
                show-password
              />
              <span class="form-tip">密码将加密存储，请确保准确</span>
            </el-form-item>
          </el-col>
        </el-row>
      </el-card>

      <!-- 账号详情 -->
      <el-card shadow="never" class="form-card">
        <template #header>
          <span class="card-title">账号详情</span>
        </template>

        <el-row :gutter="20">
          <el-col :xs="24" :sm="8">
            <el-form-item label="段位">
              <el-input
                v-model="form.rank"
                placeholder="例如：钻石 III"
                maxlength="30"
              />
            </el-form-item>
          </el-col>

          <el-col :xs="24" :sm="8">
            <el-form-item label="等级">
              <el-input-number
                v-model="form.level"
                :min="0"
                :max="999"
                style="width: 100%"
                placeholder="例如：30"
              />
            </el-form-item>
          </el-col>

          <el-col :xs="24" :sm="8">
            <el-form-item label="账号标题">
              <el-input
                v-model="form.title"
                placeholder="账号标题（可选）"
                maxlength="100"
                show-word-limit
              />
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="账号描述">
          <el-input
            v-model="form.description"
            type="textarea"
            :rows="5"
            :maxlength="500"
            show-word-limit
            placeholder="详细描述账号情况，如英雄数量、皮肤数量、符文情况等（最多 500 字）"
          />
        </el-form-item>
      </el-card>

      <!-- 绑定信息 -->
      <el-card shadow="never" class="form-card">
        <template #header>
          <span class="card-title">绑定信息</span>
        </template>

        <el-row :gutter="20">
          <el-col :xs="24" :sm="8">
            <el-form-item label="手机绑定">
              <el-radio-group v-model="form.bind_phone">
                <el-radio :value="1">已绑定</el-radio>
                <el-radio :value="0">未绑定</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>

          <el-col :xs="24" :sm="8">
            <el-form-item label="邮箱绑定">
              <el-radio-group v-model="form.bind_email">
                <el-radio :value="1">已绑定</el-radio>
                <el-radio :value="0">未绑定</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>

          <el-col :xs="24" :sm="8">
            <el-form-item label="实名认证">
              <el-radio-group v-model="form.bind_real_name">
                <el-radio :value="1">已实名</el-radio>
                <el-radio :value="0">未实名</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="换绑说明">
          <el-input
            v-model="form.can_bind_desc"
            type="textarea"
            :rows="2"
            :maxlength="200"
            show-word-limit
            placeholder="说明是否可换绑、换绑方式、注意事项等（最多 200 字）"
          />
        </el-form-item>
      </el-card>

      <!-- 价格与图片 -->
      <el-card shadow="never" class="form-card">
        <template #header>
          <span class="card-title">价格与图片</span>
        </template>

        <el-row :gutter="20">
          <el-col :xs="24" :sm="12">
            <el-form-item label="售价" prop="price">
              <el-input-number
                v-model="form.price"
                :min="0.01"
                :precision="2"
                :step="10"
                style="width: 100%"
                placeholder="请输入售价"
              />
            </el-form-item>
          </el-col>

          <el-col :xs="24" :sm="12">
            <el-form-item label="原价">
              <el-input-number
                v-model="form.origin_price"
                :min="0.01"
                :precision="2"
                :step="10"
                style="width: 100%"
                placeholder="原价（可选）"
              />
            </el-form-item>
          </el-col>
        </el-row>

        <el-form-item label="主图" prop="cover_image">
          <ImageUpload v-model="form.cover_image" tip="上传主图" />
          <span class="form-tip">建议尺寸：800x600，支持 JPG/PNG 格式</span>
        </el-form-item>

        <el-form-item label="详情图片">
          <ImageUpload v-model="form.images" :multiple="true" :limit="20" tip="上传详情图" />
          <span class="form-tip">至少 5 张，最多 20 张（已传 {{ getValidImageCount() }} 张）</span>
        </el-form-item>
      </el-card>

      <!-- 错误提示 -->
      <el-alert
        v-if="error"
        :title="error"
        type="error"
        :closable="false"
        show-icon
        class="mb-4"
      />

      <!-- 提交按钮 -->
      <div class="form-actions">
        <el-button
          type="primary"
          size="large"
          :loading="submitting"
          class="submit-btn"
          @click="handleSubmit"
        >
          {{ submitting ? (isEdit ? '保存中...' : '发布中...') : (isEdit ? '保存修改' : '发布账号') }}
        </el-button>
        <el-button size="large" @click="resetForm">重置</el-button>
        <el-button size="large" @click="goBack">取消</el-button>
      </div>
    </el-form>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ElMessage } from 'element-plus'
import api from '@/utils/api'
import ImageUpload from '@/components/ImageUpload.vue'

const router = useRouter()
const route = useRoute()

const formRef = ref(null)
const games = ref([])
const gameOptions = ref([])
const loading = ref(false)
const submitting = ref(false)
const error = ref('')

const isEdit = computed(() => !!route.query.id)

const form = reactive({
  game_id: '',
  server_name: '',
  role_name: '',
  password: '',
  title: '',
  price: null,
  origin_price: null,
  rank: '',
  level: null,
  description: '',
  cover_image: '',
  images: [],
  bind_phone: 1,
  bind_email: 1,
  bind_real_name: 1,
  can_bind_desc: ''
})

const rules = {
  game_id: [{ required: true, message: '请选择游戏', trigger: 'change' }],
  server_name: [{ required: true, message: '请输入区服名称', trigger: 'blur' }],
  password: [{ required: true, message: '请输入账号密码', trigger: 'blur' }],
  price: [{ required: true, message: '请输入售价', trigger: 'blur' }],
  cover_image: [{ required: true, message: '请上传主图', trigger: 'change' }]
}

const fetchGames = async () => {
  try {
    const response = await api.get('/games')
    const data = response.data.data || []
    gameOptions.value = data
    const flat = []
    data.forEach(g => {
      flat.push(g)
      if (g.children) {
        g.children.forEach(c => flat.push(c))
      }
    })
    games.value = flat
  } catch (err) {
    console.error('Fetch games error:', err)
  }
}

const fetchAccount = async (id) => {
  loading.value = true
  try {
    const response = await api.get(`/accounts/${id}`)
    const account = response.data.data

    Object.assign(form, {
      game_id: account.game_id,
      server_name: account.server_name,
      role_name: account.role_name || '',
      password: '',
      title: account.title || '',
      price: account.price,
      origin_price: account.origin_price,
      rank: account.rank || '',
      level: account.level,
      description: account.description || '',
      cover_image: account.cover_image,
      images: account.images?.length >= 5
        ? [...account.images]
        : [...account.images, '', '', '', '', ''].slice(0, 5),
      bind_phone: account.bind_phone,
      bind_email: account.bind_email,
      bind_real_name: account.bind_real_name,
      can_bind_desc: account.can_bind_desc || ''
    })
  } catch (err) {
    error.value = '获取账号信息失败'
    console.error('Fetch account error:', err)
  } finally {
    loading.value = false
  }
}

const onGameChange = () => {
  // 可以根据游戏加载对应区服列表
}

const getValidImageCount = () => {
  return form.images.filter((img) => img && img.trim()).length
}

const addImage = () => {
  if (form.images.length < 20) {
    form.images.push('')
  }
}

const removeImage = (index) => {
  if (form.images.length > 1) {
    form.images.splice(index, 1)
  }
}

const resetForm = () => {
  if (formRef.value) formRef.value.resetFields()
  Object.assign(form, {
    images: []
  })
  error.value = ''
}

const goBack = () => {
  router.back()
}

const handleSubmit = async () => {
  error.value = ''

  if (!formRef.value) return
  try {
    await formRef.value.validate()
  } catch {
    return
  }

  const validImages = form.images.filter((img) => img && img.trim())
  if (validImages.length < 5) {
    ElMessage.error('请至少上传 5 张详情图片')
    return
  }

  submitting.value = true
  try {
    const data = { ...form, images: validImages }

    if (isEdit.value) {
      await api.put(`/accounts/${route.query.id}`, data)
      ElMessage.success('修改成功')
      router.push('/user-center/accounts')
    } else {
      const response = await api.post('/accounts', data)
      ElMessage.success('发布成功，等待审核')
      router.push(`/accounts/${response.data.data.id}`)
    }
  } catch (err) {
    error.value = err.response?.data?.message || (isEdit.value ? '修改失败' : '发布失败')
    ElMessage.error(error.value)
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchGames()
  if (isEdit.value) {
    fetchAccount(route.query.id)
  }
})
</script>

<style scoped>
.publish-page {
  max-width: 1000px;
  margin: 0 auto;
  padding: 24px 16px;
}

.page-title {
  font-size: 24px;
  font-weight: 700;
  color: #1f2937;
  margin: 0 0 20px;
}

.form-card {
  margin-bottom: 16px;
  border-radius: 8px;
}

.card-title {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
}

.form-tip {
  display: block;
  font-size: 12px;
  color: #9ca3af;
  margin-top: 4px;
}

.cover-preview {
  margin-top: 8px;
}

.cover-image {
  width: 200px;
  height: 150px;
  border-radius: 6px;
  border: 1px solid #e5e7eb;
}

.images-editor {
  width: 100%;
}

.images-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.images-count {
  font-size: 13px;
  color: #6b7280;
}

.image-input-row {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
}

.image-index {
  font-size: 13px;
  color: #6b7280;
  min-width: 32px;
  text-align: center;
}

.form-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 16px;
}

.submit-btn {
  min-width: 160px;
}

.mb-4 {
  margin-bottom: 16px;
}
</style>
