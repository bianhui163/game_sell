<template>
  <div class="image-upload">
    <div class="preview-list" v-if="previewList.length">
      <div v-for="(url, index) in previewList" :key="url + index" class="preview-item">
        <el-image :src="url" fit="cover" class="preview-img" :preview-src-list="previewList" />
        <button type="button" class="remove-btn" @click="removeAt(index)" title="删除">×</button>
      </div>
    </div>
    <el-upload
      v-if="canAdd"
      class="uploader"
      :show-file-list="false"
      :http-request="customUpload"
      :before-upload="beforeUpload"
      accept="image/jpeg,image/png,image/gif,image/webp"
      :disabled="uploading"
    >
      <div class="upload-trigger">
        <el-icon v-if="!uploading" :size="22"><Plus /></el-icon>
        <el-icon v-else class="is-loading" :size="22"><Loading /></el-icon>
        <span>{{ uploading ? '上传中...' : tip }}</span>
      </div>
    </el-upload>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { ElMessage } from 'element-plus'
import { Plus, Loading } from '@element-plus/icons-vue'
import api from '@/utils/api'

const props = defineProps({
  modelValue: {
    type: [String, Array],
    default: ''
  },
  multiple: {
    type: Boolean,
    default: false
  },
  limit: {
    type: Number,
    default: 1
  },
  tip: {
    type: String,
    default: '上传图片'
  },
  maxSizeMb: {
    type: Number,
    default: 5
  }
})

const emit = defineEmits(['update:modelValue'])

const uploading = ref(false)
const localList = ref([])

watch(
  () => props.modelValue,
  (val) => {
    if (props.multiple) {
      localList.value = Array.isArray(val) ? [...val].filter(Boolean) : []
    } else {
      localList.value = val ? [val] : []
    }
  },
  { immediate: true }
)

const previewList = computed(() => localList.value)
const canAdd = computed(() => localList.value.length < props.limit)

const beforeUpload = (file) => {
  const okType = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'].includes(file.type)
  if (!okType) {
    ElMessage.error('仅支持 jpeg/png/gif/webp')
    return false
  }
  if (file.size / 1024 / 1024 > props.maxSizeMb) {
    ElMessage.error(`图片不能超过 ${props.maxSizeMb}MB`)
    return false
  }
  return true
}

const customUpload = async (options) => {
  uploading.value = true
  try {
    const formData = new FormData()
    formData.append('file', options.file)
    const res = await api.post('/upload', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    const url = res.data?.data?.url
    if (!url) {
      throw new Error('未返回图片地址')
    }
    if (props.multiple) {
      const next = [...localList.value, url].slice(0, props.limit)
      localList.value = next
      emit('update:modelValue', next)
    } else {
      localList.value = [url]
      emit('update:modelValue', url)
    }
    ElMessage.success('上传成功')
    options.onSuccess?.(res.data)
  } catch (e) {
    ElMessage.error(e.response?.data?.message || e.message || '上传失败')
    options.onError?.(e)
  } finally {
    uploading.value = false
  }
}

const removeAt = (index) => {
  const next = [...localList.value]
  next.splice(index, 1)
  localList.value = next
  emit('update:modelValue', props.multiple ? next : (next[0] || ''))
}
</script>

<style scoped>
.image-upload {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: flex-start;
}
.preview-list {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}
.preview-item {
  position: relative;
  width: 96px;
  height: 96px;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid #e5e7eb;
}
.preview-img {
  width: 100%;
  height: 100%;
}
.remove-btn {
  position: absolute;
  top: 2px;
  right: 2px;
  width: 22px;
  height: 22px;
  border: none;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.55);
  color: #fff;
  cursor: pointer;
  line-height: 20px;
  padding: 0;
}
.upload-trigger {
  width: 96px;
  height: 96px;
  border: 1px dashed #c0c4cc;
  border-radius: 8px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  color: #909399;
  font-size: 12px;
  cursor: pointer;
  background: #fafafa;
}
.upload-trigger:hover {
  border-color: #409eff;
  color: #409eff;
}
</style>
