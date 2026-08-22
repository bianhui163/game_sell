<template>
  <div class="settings-page">
    <div class="page-header">
      <h2 class="page-title">系统设置</h2>
    </div>

    <el-card shadow="never" v-loading="loading">
      <el-tabs v-model="activeTab">
        <el-tab-pane label="站点配置" name="site">
          <el-form :model="form.site" label-width="120px">
            <el-form-item label="站点名称">
              <el-input v-model="form.site.site_name" placeholder="请输入站点名称" />
            </el-form-item>
            <el-form-item label="ICP备案号">
              <el-input v-model="form.site.site_icp" placeholder="请输入ICP备案号" />
            </el-form-item>
            <el-form-item label="LOGO URL">
              <el-input v-model="form.site.site_logo" placeholder="请输入LOGO URL" />
            </el-form-item>
            <el-form-item label="客服电话">
              <el-input v-model="form.site.site_phone" placeholder="请输入客服电话" />
            </el-form-item>
            <el-form-item label="客服微信号">
              <el-input v-model="form.site.site_wechat" placeholder="请输入客服微信号" />
            </el-form-item>
            <el-form-item label="客服QQ">
              <el-input v-model="form.site.site_qq" placeholder="请输入客服QQ" />
            </el-form-item>
            <el-form-item label="商务邮箱">
              <el-input v-model="form.site.site_email" placeholder="请输入商务邮箱" />
            </el-form-item>
            <el-form-item label="在线时段">
              <el-input v-model="form.site.site_service_hours" placeholder="如 9:00 - 22:00" />
            </el-form-item>
            <el-form-item label="公司地址">
              <el-input v-model="form.site.site_address" placeholder="请输入公司地址" />
            </el-form-item>
          </el-form>
        </el-tab-pane>

        <el-tab-pane label="费率配置" name="finance">
          <el-form :model="form.finance" label-width="120px">
            <el-form-item label="佣金比例">
              <el-input-number
                v-model="form.finance.commission_rate"
                :min="0"
                :max="1"
                :step="0.01"
                :precision="2"
                controls-position="right"
              />
            </el-form-item>
            <el-form-item label="验号服务费">
              <el-input-number
                v-model="form.finance.inspect_fee"
                :min="0"
                :precision="2"
                controls-position="right"
              />
            </el-form-item>
            <el-form-item label="7天包赔费率">
              <el-input-number
                v-model="form.finance.compensate_7d_rate"
                :min="0"
                :max="1"
                :step="0.01"
                :precision="2"
                controls-position="right"
              />
            </el-form-item>
            <el-form-item label="15天包赔费率">
              <el-input-number
                v-model="form.finance.compensate_15d_rate"
                :min="0"
                :max="1"
                :step="0.01"
                :precision="2"
                controls-position="right"
              />
            </el-form-item>
            <el-form-item label="提现手续费（元/笔）">
              <el-input-number
                v-model="form.finance.withdraw_fee"
                :min="0"
                :precision="2"
                controls-position="right"
              />
            </el-form-item>
            <el-form-item label="最低提现金额（元）">
              <el-input-number
                v-model="form.finance.min_withdraw_amount"
                :min="0"
                :precision="2"
                controls-position="right"
              />
            </el-form-item>
            <el-form-item label="提现打款模式">
              <el-radio-group v-model="form.finance.withdraw_payout_mode">
                <el-radio label="mock">mock（审批即到账）</el-radio>
                <el-radio label="manual">manual（人工确认到账）</el-radio>
                <el-radio label="live">live（渠道自动打款）</el-radio>
              </el-radio-group>
            </el-form-item>
          </el-form>
        </el-tab-pane>

        <el-tab-pane label="短信配置" name="sms">
          <el-form :model="form.sms" label-width="160px">
            <el-form-item label="短信服务商">
              <el-radio-group v-model="form.sms.sms_provider">
                <el-radio label="aliyun">阿里云</el-radio>
                <el-radio label="tencent">腾讯云</el-radio>
              </el-radio-group>
            </el-form-item>
            <el-divider content-position="left">阿里云短信配置</el-divider>
            <el-form-item label="AccessKeyId">
              <el-input v-model="form.sms.sms_aliyun_access_key_id" placeholder="阿里云 AccessKeyId" />
            </el-form-item>
            <el-form-item label="AccessKeySecret">
              <el-input v-model="form.sms.sms_aliyun_access_key_secret" type="password" show-password placeholder="阿里云 AccessKeySecret" />
            </el-form-item>
            <el-form-item label="短信签名">
              <el-input v-model="form.sms.sms_aliyun_sign_name" placeholder="阿里云短信签名" />
            </el-form-item>
            <el-form-item label="验证码模板CODE">
              <el-input v-model="form.sms.sms_aliyun_template_code" placeholder="阿里云验证码模板 CODE" />
            </el-form-item>
            <el-divider content-position="left">腾讯云短信配置</el-divider>
            <el-form-item label="SecretId">
              <el-input v-model="form.sms.sms_tencent_secret_id" placeholder="腾讯云 SecretId" />
            </el-form-item>
            <el-form-item label="SecretKey">
              <el-input v-model="form.sms.sms_tencent_secret_key" type="password" show-password placeholder="腾讯云 SecretKey" />
            </el-form-item>
            <el-form-item label="短信签名">
              <el-input v-model="form.sms.sms_tencent_sign_name" placeholder="腾讯云短信签名" />
            </el-form-item>
            <el-form-item label="验证码模板ID">
              <el-input v-model="form.sms.sms_tencent_template_id" placeholder="腾讯云验证码模板 ID" />
            </el-form-item>
            <el-form-item label="短信应用ID">
              <el-input v-model="form.sms.sms_tencent_app_id" placeholder="腾讯云短信应用 ID" />
            </el-form-item>
            <el-form-item label="SDKAppId">
              <el-input v-model="form.sms.sms_tencent_sdk_app_id" placeholder="腾讯云 SDKAppId" />
            </el-form-item>
          </el-form>
        </el-tab-pane>

        <el-tab-pane label="支付配置" name="pay">
          <el-form :model="form.pay" label-width="160px">
            <el-form-item label="支付模式">
              <el-radio-group v-model="form.pay.pay_mode">
                <el-radio label="mock">mock（模拟）</el-radio>
                <el-radio label="live">live（真实渠道）</el-radio>
              </el-radio-group>
            </el-form-item>
            <el-divider content-position="left">微信支付配置</el-divider>
            <el-form-item label="AppID">
              <el-input v-model="form.pay.pay_wechat_app_id" placeholder="微信支付 AppID" />
            </el-form-item>
            <el-form-item label="商户号">
              <el-input v-model="form.pay.pay_wechat_mch_id" placeholder="微信支付商户号" />
            </el-form-item>
            <el-form-item label="API密钥">
              <el-input v-model="form.pay.pay_wechat_key" type="password" show-password placeholder="微信支付 API 密钥" />
            </el-form-item>
            <el-form-item label="AppSecret">
              <el-input v-model="form.pay.pay_wechat_secret" type="password" show-password placeholder="微信支付 AppSecret" />
            </el-form-item>
            <el-form-item label="回调URL">
              <el-input v-model="form.pay.pay_wechat_notify_url" placeholder="https://域名/api/v1/pay/notify/wechat" />
            </el-form-item>
            <el-form-item label="商户证书路径">
              <el-input v-model="form.pay.pay_wechat_cert_path" placeholder="可选，证书文件绝对路径" />
            </el-form-item>
            <el-form-item label="商户私钥路径">
              <el-input v-model="form.pay.pay_wechat_key_path" placeholder="可选，私钥文件绝对路径" />
            </el-form-item>
            <el-form-item label="商户证书序列号">
              <el-input v-model="form.pay.pay_wechat_serial_no" placeholder="微信商户 API 证书序列号（V3 签名）" />
            </el-form-item>
            <el-form-item label="平台证书序列号">
              <el-input v-model="form.pay.pay_wechat_platform_serial" placeholder="V3 验签用" />
            </el-form-item>
            <el-form-item label="平台公钥">
              <el-input v-model="form.pay.pay_wechat_platform_public_key" type="textarea" :rows="3" placeholder="V3 验签用公钥" />
            </el-form-item>
            <el-divider content-position="left">支付宝配置</el-divider>
            <el-form-item label="AppID">
              <el-input v-model="form.pay.pay_alipay_app_id" placeholder="支付宝 AppID" />
            </el-form-item>
            <el-form-item label="支付宝公钥">
              <el-input v-model="form.pay.pay_alipay_public_key" type="textarea" :rows="4" placeholder="支付宝公钥" />
            </el-form-item>
            <el-form-item label="应用私钥">
              <el-input v-model="form.pay.pay_alipay_private_key" type="textarea" :rows="4" placeholder="支付宝应用私钥" />
            </el-form-item>
            <el-form-item label="AES加密密钥">
              <el-input v-model="form.pay.pay_alipay_encrypt_key" type="password" show-password placeholder="支付宝 AES 加密密钥（可选）" />
            </el-form-item>
            <el-form-item label="网关地址">
              <el-input v-model="form.pay.pay_alipay_gateway" placeholder="https://openapi.alipay.com/gateway.do" />
            </el-form-item>
            <el-form-item label="异步回调URL">
              <el-input v-model="form.pay.pay_alipay_notify_url" placeholder="https://域名/api/v1/pay/notify/alipay" />
            </el-form-item>
            <el-form-item label="同步回跳URL">
              <el-input v-model="form.pay.pay_alipay_return_url" placeholder="前端支付结果页" />
            </el-form-item>
            <el-divider content-position="left">Live 自检</el-divider>
            <el-form-item label="配置检查">
              <el-button :loading="payDiagLoading" @click="fetchPayDiagnostics">运行自检</el-button>
              <span v-if="payDiagSummary" class="diag-summary">
                通过 {{ payDiagSummary.ok }} / 告警 {{ payDiagSummary.warn }} / 错误 {{ payDiagSummary.error }}
              </span>
            </el-form-item>
            <el-form-item v-if="payDiagGroups.length" label="结果">
              <div class="diag-groups">
                <div v-for="group in payDiagGroups" :key="group.name" class="diag-group">
                  <div class="diag-group-title">{{ group.name }}</div>
                  <div v-for="(item, idx) in group.items" :key="idx" class="diag-item">
                    <el-tag :type="diagTagType(item.level)" size="small">{{ item.name }}</el-tag>
                    <span class="diag-detail">{{ item.detail }}</span>
                  </div>
                </div>
              </div>
            </el-form-item>
            <el-form-item v-if="payCallbackUrls.wechat" label="回调地址">
              <div class="callback-urls">
                <div>微信：{{ payCallbackUrls.wechat }}</div>
                <div>支付宝：{{ payCallbackUrls.alipay }}</div>
              </div>
            </el-form-item>
          </el-form>
        </el-tab-pane>

        <el-tab-pane label="人脸配置" name="face">
          <el-form :model="form.face" label-width="160px">
            <el-form-item label="核验模式">
              <el-radio-group v-model="form.face.face_mode">
                <el-radio label="mock">mock</el-radio>
                <el-radio label="live">live</el-radio>
              </el-radio-group>
            </el-form-item>
            <el-form-item label="服务商">
              <el-radio-group v-model="form.face.face_provider">
                <el-radio label="aliyun">阿里云</el-radio>
              </el-radio-group>
            </el-form-item>
            <el-form-item label="AccessKeyId">
              <el-input v-model="form.face.face_aliyun_access_key_id" placeholder="阿里云 AccessKeyId" />
            </el-form-item>
            <el-form-item label="AccessKeySecret">
              <el-input v-model="form.face.face_aliyun_access_key_secret" type="password" show-password />
            </el-form-item>
            <el-form-item label="场景ID">
              <el-input v-model="form.face.face_aliyun_scene_id" placeholder="阿里云人脸场景 ID" />
            </el-form-item>
            <el-form-item label="接入点">
              <el-input v-model="form.face.face_aliyun_endpoint" placeholder="cloudauth.aliyuncs.com" />
            </el-form-item>
            <el-form-item label="H5核验页地址">
              <el-input v-model="form.face.face_h5_base_url" placeholder="阿里云 CloudAuth H5 或自建中转页 URL" />
            </el-form-item>
            <el-form-item label="完成回跳URL">
              <el-input v-model="form.face.face_return_url" placeholder="核验完成后回到前台的地址" />
            </el-form-item>
          </el-form>
        </el-tab-pane>

        <el-tab-pane label="协议管理" name="agreement">
          <el-form :model="form.agreement" label-width="120px">
            <el-form-item label="用户协议">
              <el-input
                v-model="form.agreement.agreement_user"
                type="textarea"
                :rows="10"
                placeholder="请输入用户协议内容"
              />
            </el-form-item>
            <el-form-item label="隐私政策">
              <el-input
                v-model="form.agreement.agreement_privacy"
                type="textarea"
                :rows="10"
                placeholder="请输入隐私政策内容"
              />
            </el-form-item>
            <el-form-item label="交易规则">
              <el-input
                v-model="form.agreement.agreement_trade"
                type="textarea"
                :rows="10"
                placeholder="请输入交易规则内容"
              />
            </el-form-item>
          </el-form>
        </el-tab-pane>
      </el-tabs>
    </el-card>

    <div class="save-bar">
      <el-button type="primary" :loading="saving" @click="handleSave">保存配置</el-button>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import api from '@/utils/api'

const loading = ref(false)
const saving = ref(false)
const activeTab = ref('site')
const payDiagLoading = ref(false)
const payDiagGroups = ref([])
const payDiagSummary = ref(null)
const payCallbackUrls = ref({ wechat: '', alipay: '' })

const form = reactive({
  site: {
    site_name: '',
    site_icp: '',
    site_logo: '',
    site_phone: '',
    site_wechat: '',
    site_email: '',
    site_qq: '',
    site_address: '',
    site_service_hours: '9:00 - 22:00'
  },
  finance: {
    commission_rate: 0,
    inspect_fee: 0,
    compensate_7d_rate: 0,
    compensate_15d_rate: 0,
    withdraw_fee: 0,
    min_withdraw_amount: 0,
    withdraw_payout_mode: 'mock'
  },
  sms: {
    sms_provider: 'aliyun',
    sms_aliyun_access_key_id: '',
    sms_aliyun_access_key_secret: '',
    sms_aliyun_sign_name: '',
    sms_aliyun_template_code: '',
    sms_tencent_secret_id: '',
    sms_tencent_secret_key: '',
    sms_tencent_sign_name: '',
    sms_tencent_template_id: '',
    sms_tencent_app_id: '',
    sms_tencent_sdk_app_id: ''
  },
  pay: {
    pay_mode: 'mock',
    pay_wechat_app_id: '',
    pay_wechat_mch_id: '',
    pay_wechat_key: '',
    pay_wechat_secret: '',
    pay_wechat_notify_url: '',
    pay_wechat_cert_path: '',
    pay_wechat_key_path: '',
    pay_wechat_serial_no: '',
    pay_wechat_platform_serial: '',
    pay_wechat_platform_public_key: '',
    pay_alipay_app_id: '',
    pay_alipay_public_key: '',
    pay_alipay_private_key: '',
    pay_alipay_encrypt_key: '',
    pay_alipay_gateway: 'https://openapi.alipay.com/gateway.do',
    pay_alipay_notify_url: '',
    pay_alipay_return_url: ''
  },
  face: {
    face_mode: 'mock',
    face_provider: 'aliyun',
    face_aliyun_access_key_id: '',
    face_aliyun_access_key_secret: '',
    face_aliyun_scene_id: '',
    face_aliyun_endpoint: 'cloudauth.aliyuncs.com',
    face_h5_base_url: '',
    face_return_url: ''
  },
  agreement: {
    agreement_user: '',
    agreement_privacy: '',
    agreement_trade: ''
  }
})

const fetchConfigs = async () => {
  loading.value = true
  try {
    const res = await api.get('/admin/configs')
    const data = res.data.data || {}
    const groups = ['site', 'finance', 'sms', 'pay', 'face', 'agreement']
    groups.forEach((group) => {
      if (data[group] && typeof data[group] === 'object') {
        Object.assign(form[group], data[group])
      }
    })
  } catch (e) {
    console.error('Fetch configs error:', e)
    ElMessage.error(e.response?.data?.message || '获取配置失败')
  } finally {
    loading.value = false
  }
}

const diagTagType = (level) => {
  const map = { ok: 'success', info: 'info', warn: 'warning', error: 'danger' }
  return map[level] || 'info'
}

const fetchPayDiagnostics = async () => {
  payDiagLoading.value = true
  try {
    const res = await api.get('/admin/pay/diagnostics')
    const data = res.data?.data || {}
    payDiagGroups.value = data.groups || []
    payDiagSummary.value = data.summary || null
    payCallbackUrls.value = data.callback_urls || {}
    ElMessage.success('自检完成')
  } catch (e) {
    ElMessage.error(e.response?.data?.message || '自检失败')
  } finally {
    payDiagLoading.value = false
  }
}

const handleSave = async () => {
  const configs = []
  Object.keys(form).forEach((group) => {
    Object.keys(form[group]).forEach((key) => {
      configs.push({ key, value: form[group][key] })
    })
  })
  saving.value = true
  try {
    await api.put('/admin/configs', { configs })
    ElMessage.success('保存成功')
  } catch (e) {
    console.error('Save configs error:', e)
    ElMessage.error(e.response?.data?.message || '保存失败')
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  fetchConfigs()
})
</script>

<style scoped>
.settings-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.page-header {
  display: flex;
  align-items: center;
}
.page-title {
  margin: 0;
  font-size: 20px;
  font-weight: 600;
  color: #1e293b;
}
.save-bar {
  display: flex;
  justify-content: flex-end;
  padding: 16px 0;
}

.diag-summary {
  margin-left: 12px;
  font-size: 13px;
  color: #606266;
}

.diag-groups {
  width: 100%;
  max-height: 280px;
  overflow-y: auto;
}

.diag-group {
  margin-bottom: 12px;
}

.diag-group-title {
  font-weight: 600;
  margin-bottom: 6px;
  color: #303133;
}

.diag-item {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin-bottom: 6px;
  font-size: 13px;
}

.diag-detail {
  color: #606266;
  line-height: 1.5;
}

.callback-urls {
  font-size: 12px;
  color: #606266;
  line-height: 1.6;
  word-break: break-all;
}
</style>
