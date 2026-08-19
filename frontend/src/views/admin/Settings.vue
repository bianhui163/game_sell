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
            <el-form-item label="提现手续费">
              <el-input-number
                v-model="form.finance.withdraw_fee"
                :min="0"
                :precision="2"
                controls-position="right"
              />
            </el-form-item>
            <el-form-item label="最低提现金额">
              <el-input-number
                v-model="form.finance.min_withdraw_amount"
                :min="0"
                :precision="2"
                controls-position="right"
              />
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
    min_withdraw_amount: 0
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
    pay_wechat_app_id: '',
    pay_wechat_mch_id: '',
    pay_wechat_key: '',
    pay_wechat_secret: '',
    pay_alipay_app_id: '',
    pay_alipay_public_key: '',
    pay_alipay_private_key: '',
    pay_alipay_encrypt_key: ''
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
    const groups = ['site', 'finance', 'sms', 'pay', 'agreement']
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
</style>
