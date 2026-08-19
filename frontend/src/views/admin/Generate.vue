<template>
  <div class="generate-page">
    <h2 class="page-title">代码生成器</h2>

    <el-alert type="info" :closable="false" show-icon class="mb-4">
      <template #title>
        选择数据库表，填写菜单名称后一键生成：Model + Service + Controller + Vue页面 + API路由 + 菜单记录。生成后刷新页面即可看到新菜单。
      </template>
    </el-alert>

    <el-row :gutter="20">
      <!-- 左侧：表列表 -->
      <el-col :span="10">
        <el-card shadow="never">
          <template #header>
            <div class="card-header">
              <span>数据库表</span>
              <el-input
                v-model="tableSearch"
                placeholder="搜索表名"
                clearable
                size="small"
                style="width: 200px"
                :prefix-icon="Search"
              />
            </div>
          </template>

          <el-table
            v-loading="tableLoading"
            :data="filteredTables"
            height="500"
            border
            highlight-current-row
            @current-change="handleTableSelect"
          >
            <el-table-column prop="name" label="表名" min-width="160" show-overflow-tooltip />
            <el-table-column prop="comment" label="说明" min-width="120" show-overflow-tooltip />
          </el-table>
        </el-card>
      </el-col>

      <!-- 右侧：字段预览 + 生成配置 -->
      <el-col :span="14">
        <el-card shadow="never" v-loading="columnLoading">
          <template #header>
            <span>字段预览 & 生成配置</span>
          </template>

          <div v-if="selectedTable">
            <el-descriptions :column="2" border size="small" class="mb-4">
              <el-descriptions-item label="表名">{{ selectedTable.name }}</el-descriptions-item>
              <el-descriptions-item label="说明">{{ selectedTable.comment || '-' }}</el-descriptions-item>
            </el-descriptions>

            <el-table :data="columns" border size="small" class="mb-4" max-height="250">
              <el-table-column prop="name" label="字段名" width="140" />
              <el-table-column prop="data_type" label="类型" width="100" />
              <el-table-column prop="comment" label="注释" min-width="120" show-overflow-tooltip />
              <el-table-column label="识别" width="100" align="center">
                <template #default="{ row }">
                  <el-tag v-if="row.is_image" size="small" type="success">图片</el-tag>
                  <el-tag v-else-if="row.is_textarea" size="small" type="warning">文本域</el-tag>
                  <el-tag v-else-if="row.is_enum" size="small" type="danger">枚举</el-tag>
                  <span v-else>-</span>
                </template>
              </el-table-column>
            </el-table>

            <el-form :model="genForm" label-width="100px" :rules="genRules" ref="genFormRef">
              <el-form-item label="菜单名称" prop="title">
                <el-input v-model="genForm.title" placeholder="如：文章管理" maxlength="50" />
              </el-form-item>
              <el-form-item label="菜单图标">
                <el-select v-model="genForm.icon" placeholder="选择图标" filterable clearable style="width: 100%">
                  <el-option v-for="name in iconNames" :key="name" :label="name" :value="name">
                    <span style="display: flex; align-items: center; gap: 8px;">
                      <el-icon><component :is="getIcon(name)" /></el-icon>
                      <span>{{ name }}</span>
                    </span>
                  </el-option>
                </el-select>
              </el-form-item>
              <el-form-item label="父级菜单">
                <el-cascader
                  v-model="genForm.parent_id"
                  :options="menuOptions"
                  :props="cascaderProps"
                  placeholder="顶级菜单"
                  clearable
                  style="width: 100%"
                />
              </el-form-item>
              <el-form-item>
                <el-button type="primary" :loading="generateLoading" @click="handleGenerate">
                  <el-icon class="mr-1"><MagicStick /></el-icon>
                  一键生成代码
                </el-button>
                <el-button @click="resetForm">重置</el-button>
              </el-form-item>
            </el-form>
          </div>

          <el-empty v-else description="请从左侧选择一个数据库表" />
        </el-card>

        <!-- 生成结果 -->
        <el-card v-if="generatedFiles.length" shadow="never" class="mt-4">
          <template #header>
            <div class="card-header">
              <span>生成结果</span>
              <el-tag type="success" size="small">成功生成 {{ generatedFiles.length }} 个文件</el-tag>
            </div>
          </template>
          <div class="file-list">
            <div v-for="file in generatedFiles" :key="file" class="file-item">
              <el-icon><Document /></el-icon>
              <span>{{ file }}</span>
            </div>
          </div>
        </el-card>
      </el-col>
    </el-row>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, MagicStick, Document } from '@element-plus/icons-vue'
import {
  Platform, Odometer, User, Box, List, ChatLineRound,
  Money, Grid, Picture, Setting, UserFilled, Key,
  Connection, Star, WarnTriangleFilled, Service, Tools, Menu
} from '@element-plus/icons-vue'
import api from '@/utils/api'

const iconMap = {
  Platform, Odometer, User, Box, List, ChatLineRound,
  Money, Grid, Picture, Setting, UserFilled, Key,
  Connection, Star, WarnTriangleFilled, Service, Tools, Menu, MagicStick, Document
}
const iconNames = Object.keys(iconMap)
function getIcon(name) {
  return iconMap[name] || null
}

const tableLoading = ref(false)
const columnLoading = ref(false)
const generateLoading = ref(false)
const tables = ref([])
const tableSearch = ref('')
const selectedTable = ref(null)
const columns = ref([])
const generatedFiles = ref([])
const genFormRef = ref(null)

const genForm = reactive({
  table: '',
  title: '',
  icon: 'Menu',
  parent_id: 0
})

const genRules = {
  title: [{ required: true, message: '请输入菜单名称', trigger: 'blur' }]
}

// 菜单树选项（用于父级选择）
const menuOptions = ref([])
const cascaderProps = {
  checkStrictly: true,
  emitPath: false,
  value: 'value',
  label: 'label',
  children: 'children'
}

const filteredTables = computed(() => {
  if (!tableSearch.value) return tables.value
  const kw = tableSearch.value.toLowerCase()
  return tables.value.filter(t =>
    t.name.toLowerCase().includes(kw) || (t.comment || '').includes(kw)
  )
})

async function fetchTables() {
  tableLoading.value = true
  try {
    const res = await api.get('/admin/generate/tables')
    tables.value = res.data.data || []
  } catch (e) {
    ElMessage.error('加载表列表失败')
    tables.value = []
  } finally {
    tableLoading.value = false
  }
}

async function fetchMenus() {
  try {
    const res = await api.get('/admin/menus')
    const buildOptions = (nodes) => {
      return nodes.map(node => {
        const opt = { value: node.id, label: node.title }
        if (node.children && node.children.length) {
          opt.children = buildOptions(node.children)
        }
        return opt
      })
    }
    menuOptions.value = buildOptions(res.data.data || [])
  } catch (e) {
    menuOptions.value = []
  }
}

async function handleTableSelect(row) {
  if (!row) return
  selectedTable.value = row
  genForm.table = row.name
  // 自动填充菜单名称
  if (row.comment && !genForm.title) {
    let title = row.comment
    title = title.replace(/表$/, '').replace(/管理$/, '')
    genForm.title = title
  }

  columnLoading.value = true
  try {
    const res = await api.get(`/admin/generate/tables/${row.name}/columns`)
    columns.value = res.data.data || []
  } catch (e) {
    ElMessage.error('加载字段信息失败')
    columns.value = []
  } finally {
    columnLoading.value = false
  }
}

async function handleGenerate() {
  if (!genFormRef.value) return
  try {
    await genFormRef.value.validate()
  } catch {
    return
  }

  if (!genForm.table) {
    ElMessage.warning('请先选择一个数据库表')
    return
  }

  generateLoading.value = true
  generatedFiles.value = []
  try {
    const res = await api.post('/admin/generate', {
      table: genForm.table,
      title: genForm.title,
      icon: genForm.icon,
      parent_id: genForm.parent_id || 0
    })
    generatedFiles.value = res.data.data || []
    ElMessage.success('代码生成成功，刷新后台即可看到新菜单')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || '生成失败')
  } finally {
    generateLoading.value = false
  }
}

function resetForm() {
  genForm.title = ''
  genForm.icon = 'Menu'
  genForm.parent_id = 0
  selectedTable.value = null
  columns.value = []
  generatedFiles.value = []
}

onMounted(() => {
  fetchTables()
  fetchMenus()
})
</script>

<style scoped>
.generate-page {
  padding: 0;
}

.page-title {
  font-size: 20px;
  font-weight: 600;
  margin: 0 0 16px;
  color: #1e293b;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.mb-4 {
  margin-bottom: 16px;
}

.mt-4 {
  margin-top: 16px;
}

.mr-1 {
  margin-right: 4px;
}

.file-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.file-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  background: #f0f9ff;
  border-radius: 4px;
  font-size: 13px;
  color: #0369a1;
  font-family: monospace;
}
</style>
