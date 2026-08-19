<template>
  <div class="help-page">
    <!-- 顶部搜索Hero -->
    <section class="help-hero">
      <div class="hero-inner">
        <h1 class="hero-title">有问题？我们来帮您</h1>
        <p class="hero-subtitle">
          常见问题、交易规则、防骗指南 · 7×24小时专业客服随时为您服务
        </p>
        <div class="hero-search">
          <el-input
            v-model="searchKeyword"
            size="large"
            placeholder="搜索问题关键词，如：如何换绑、验号需要多久、申请退款..."
            clearable
            @keyup.enter="jumpToSearch"
          >
            <template #prefix>
              <el-icon :size="18"><Search /></el-icon>
            </template>
            <template #append>
              <el-button type="primary" :icon="Search" @click="jumpToSearch">
                搜索
              </el-button>
            </template>
          </el-input>
        </div>
      </div>
    </section>

    <!-- 快捷入口 -->
    <section class="quick-section">
      <el-row :gutter="20">
        <el-col :xs="12" :sm="6" v-for="q in quickEntries" :key="q.id">
          <div class="quick-card" @click="activeSection = q.anchor">
            <el-icon :size="32" :color="q.color">
              <component :is="q.icon" />
            </el-icon>
            <div class="q-title">{{ q.title }}</div>
            <div class="q-desc">{{ q.desc }}</div>
          </div>
        </el-col>
      </el-row>
    </section>

    <el-row :gutter="24" class="content-wrapper">
      <!-- 左侧目录 -->
      <el-col :xs="24" :md="6">
        <div class="side-nav sticky">
          <h4 class="nav-title">帮助中心</h4>
          <el-menu
            :default-active="activeSection"
            class="help-menu"
            @select="onMenuSelect"
          >
            <el-menu-item index="faq">
              <el-icon><QuestionFilled /></el-icon>
              <span>常见问题 FAQ</span>
            </el-menu-item>
            <el-menu-item index="rules">
              <el-icon><Document /></el-icon>
              <span>交易规则</span>
            </el-menu-item>
            <el-menu-item index="anti-fraud">
              <el-icon><Warning /></el-icon>
              <span>防骗指南</span>
            </el-menu-item>
            <el-menu-item index="process">
              <el-icon><Connection /></el-icon>
              <span>交易流程</span>
            </el-menu-item>
            <el-menu-item index="agreement">
              <el-icon><Reading /></el-icon>
              <span>用户协议</span>
            </el-menu-item>
            <el-menu-item index="contact">
              <el-icon><Service /></el-icon>
              <span>联系客服</span>
            </el-menu-item>
          </el-menu>
        </div>
      </el-col>

      <!-- 右侧内容 -->
      <el-col :xs="24" :md="18">
        <!-- FAQ -->
        <section id="faq" ref="faqRef" class="content-section">
          <h2 class="section-title">
            <el-icon class="t-icon"><QuestionFilled /></el-icon>
            常见问题 FAQ
          </h2>
          <el-collapse v-model="faqActive" class="faq-collapse">
            <el-collapse-item
              v-for="(item, idx) in faqList"
              :key="idx"
              :name="`faq-${idx}`"
              :title="item.q"
            >
              <div class="collapse-content" v-html="item.a"></div>
            </el-collapse-item>
          </el-collapse>
        </section>

        <!-- 交易规则 -->
        <section id="rules" ref="rulesRef" class="content-section">
          <h2 class="section-title">
            <el-icon class="t-icon"><Document /></el-icon>
            平台交易规则
          </h2>
          <div class="rule-list">
            <div v-for="rule in ruleList" :key="rule.id" class="rule-card">
              <div class="rule-header">
                <el-tag type="primary" effect="dark" size="large">{{ rule.id }}</el-tag>
                <span class="rule-name">{{ rule.title }}</span>
              </div>
              <div class="rule-body">{{ rule.content }}</div>
            </div>
          </div>
        </section>

        <!-- 防骗指南 -->
        <section id="anti-fraud" ref="antiFraudRef" class="content-section">
          <h2 class="section-title">
            <el-icon class="t-icon"><Warning /></el-icon>
            防骗安全指南
          </h2>
          <el-alert
            type="error"
            :closable="false"
            show-icon
            title="警惕诈骗！平台工作人员绝不会私下联系您"
            description="任何要求您添加私人微信/QQ、点击陌生链接、脱离平台付款的均为诈骗，请立即举报。"
            class="mb-4"
          />
          <el-row :gutter="16">
            <el-col :xs="24" :sm="12" v-for="t in fraudTips" :key="t.id">
              <div :class="['fraud-card', t.type]">
                <div class="fraud-title">
                  <el-icon :size="22">
                    <component :is="t.type === 'danger' ? 'CircleCloseFilled' : 'CircleCheckFilled'" />
                  </el-icon>
                  <span>{{ t.title }}</span>
                </div>
                <ul class="fraud-list">
                  <li v-for="(item, i) in t.items" :key="i">{{ item }}</li>
                </ul>
              </div>
            </el-col>
          </el-row>
        </section>

        <!-- 交易流程 -->
        <section id="process" ref="processRef" class="content-section">
          <h2 class="section-title">
            <el-icon class="t-icon"><Connection /></el-icon>
            交易流程说明
          </h2>
          <el-steps :active="100" finish-status="success" align-center class="process-steps">
            <el-step title="1. 浏览下单" description="搜索/筛选账号，提交订单选择服务" />
            <el-step title="2. 买家付款" description="支付到平台托管账户，资金受保护" />
            <el-step title="3. 官方验号" description="专业验号员核验，出具验号报告" />
            <el-step title="4. 协助换绑" description="配合客服完成手机/邮箱/实名变更" />
            <el-step title="5. 确认收货" description="登录验证账号无误后确认收货" />
            <el-step title="6. 放款结算" description="平台向卖家结算款项（T+1到账）" />
          </el-steps>
          <div class="process-note">
            <el-icon color="#f59e0b"><InfoFilled /></el-icon>
            <span>交易全程平台介入，任何纠纷请提交工单或拨打客服热线处理，切勿私下协商</span>
          </div>
        </section>

        <!-- 用户协议 -->
        <section id="agreement" ref="agreementRef" class="content-section">
          <h2 class="section-title">
            <el-icon class="t-icon"><Reading /></el-icon>
            用户服务协议
          </h2>
          <div class="agreement-doc">
            <h3>一、服务条款接受</h3>
            <p>欢迎使用本平台游戏账号交易服务。通过注册、登录或使用本平台服务，即表示您已阅读、理解并同意本协议全部条款。</p>
            <h3>二、账号交易规范</h3>
            <p>1. 卖家必须保证账号来源合法、信息真实，不得发布盗号、封号、违规账号；</p>
            <p>2. 买家应通过平台正规流程完成交易，禁止通过任何第三方渠道私下交易；</p>
            <p>3. 平台收取成交额8%作为服务佣金，从卖家结算款项中扣除。</p>
            <h3>三、资金与担保</h3>
            <p>1. 买家付款进入平台托管账户，确认收货后放款给卖家；</p>
            <p>2. 验号不符、换绑失败等情况，买家可申请全额退款；</p>
            <p>3. 订单支付后30分钟未支付自动取消，释放账号库存。</p>
            <h3>四、增值服务说明</h3>
            <p>1. 官方验号服务：9.9元/次，平台人工核验账号真实性；</p>
            <p>2. 7天找回包赔：收取售价3%，7天内账号被找回全额赔付；</p>
            <p>3. 15天找回包赔：收取售价5%，15天内账号被找回全额赔付。</p>
            <h3>五、违规处理</h3>
            <p>1. 发布虚假信息、盗号找回、恶意退款等行为将扣除信用分并封禁账号；</p>
            <p>2. 涉嫌违法犯罪的线索，平台将移交公安机关处理。</p>
          </div>
        </section>

        <!-- 联系客服 -->
        <section id="contact" ref="contactRef" class="content-section">
          <h2 class="section-title">
            <el-icon class="t-icon"><Service /></el-icon>
            联系我们
          </h2>
          <el-row :gutter="20">
            <el-col :xs="24" :sm="8" v-for="c in contactList" :key="c.id">
              <div class="contact-card">
                <el-icon :size="36" :color="c.color">
                  <component :is="c.icon" />
                </el-icon>
                <div class="c-title">{{ c.title }}</div>
                <div class="c-value">{{ c.value }}</div>
                <div class="c-desc">{{ c.desc }}</div>
              </div>
            </el-col>
          </el-row>

          <div class="qr-row mt-6">
            <div class="qr-item">
              <div class="qr-box">
                <el-icon :size="80" color="#07c160"><ChatDotRound /></el-icon>
              </div>
              <div class="qr-label">官方客服微信</div>
              <div class="qr-sub">{{ site.config.site_wechat ? `微信：${site.wechat}` : '请在后台配置客服微信' }}</div>
            </div>
            <div class="qr-item">
              <div class="qr-box">
                <el-icon :size="80" color="#1677ff"><ChatDotRound /></el-icon>
              </div>
              <div class="qr-label">官方QQ客服</div>
              <div class="qr-sub">{{ site.qq ? `QQ：${site.qq}` : '请在后台配置客服QQ' }}</div>
            </div>
            <div class="business-info">
              <h4>公司信息</h4>
              <p>平台名称：{{ site.siteName }}</p>
              <p v-if="site.address">办公地址：{{ site.address }}</p>
              <p>工作时间：{{ site.serviceHours }}</p>
              <p v-if="site.config.site_icp">ICP备案号：{{ site.config.site_icp }}</p>
            </div>
          </div>
        </section>
      </el-col>
    </el-row>
  </div>
</template>

<script setup>
import { ref, computed, nextTick, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import {
  Search, QuestionFilled, Document, Warning, Connection, Reading, Service,
  ShoppingCart, Wallet, Lock, Medal, InfoFilled, CircleCloseFilled, CircleCheckFilled,
  Phone, ChatDotRound, Message, Place
} from '@element-plus/icons-vue'
import { useSiteStore } from '@/stores/site'

const site = useSiteStore()
site.fetchConfig()

const route = useRoute()
const searchKeyword = ref('')
const activeSection = ref('faq')
const faqActive = ref(['faq-0'])

const faqRef = ref(null)
const rulesRef = ref(null)
const antiFraudRef = ref(null)
const processRef = ref(null)
const agreementRef = ref(null)
const contactRef = ref(null)

const quickEntries = [
  { id: 1, title: '新手必看', desc: '5分钟了解交易流程', icon: ShoppingCart, color: '#409eff', anchor: 'process' },
  { id: 2, title: '资金安全', desc: '担保交易机制说明', icon: Wallet, color: '#10b981', anchor: 'rules' },
  { id: 3, title: '常见问题', desc: '交易/验号/退款FAQ', icon: QuestionFilled, color: '#f59e0b', anchor: 'faq' },
  { id: 4, title: '防骗指南', desc: '识破各类欺诈套路', icon: Lock, color: '#ef4444', anchor: 'anti-fraud' }
]

const faqList = [
  {
    q: '如何保障我的账号交易资金安全？',
    a: `平台采用 <b>担保交易机制</b>：买家付款先进入平台托管账户，不会直接打给卖家。
    整个交易流程（验号→换绑→确认收货）全部完成后，款项才会结算给卖家。
    若出现验号不符、换绑失败、账号找回等情况，买家可申请<b>全额退款</b>。`
  },
  {
    q: '官方验号服务是什么？需要多久？',
    a: `官方验号是平台提供的增值服务（¥9.9/单），由专业验号员登录账号，逐一核对：
    游戏/区服/段位/等级/英雄/皮肤/绑定信息等是否与卖家描述一致，
    并出具带公章的<b>官方验号报告</b>。验号时效：下单后4小时内开始，24小时内完成。`
  },
  {
    q: '什么是找回包赔服务？如何申请赔付？',
    a: `找回包赔是针对"账号被卖家/原始注册人找回"的风险保障服务：
    <br>• 7天包赔（售价3%）：7天内账号被找回，<b>全额赔付</b>；
    <br>• 15天包赔（售价5%）：15天内账号被找回，<b>全额赔付</b>。
    <br>申请赔付需提供：登录失败截图、联系卖家记录、实名信息截图，平台核实后24小时内先行赔付。`
  },
  {
    q: '换绑需要多久？需要我配合做什么？',
    a: `换绑通常需要 30分钟 ~ 2小时，复杂账号（实名已绑定、人脸验证等）最长不超过24小时。
    买家需要配合：<br>1. 提供新的未绑定手机号和邮箱；<br>2. 接收并提供验证码；
    <br>3. 必要时配合完成人脸/实名核验。全程由<b>平台客服</b>主导，不会让您直接接触卖家。`
  },
  {
    q: '确认收货后发现账号有问题怎么办？',
    a: `若购买了找回包赔服务，在包赔期内账号被找回可直接申请赔付。
    其他问题请在 <b>订单详情 → 申请申诉</b> 提交工单，并上传举证材料，
    平台将在24小时内介入仲裁处理。`
  },
  {
    q: '为什么要做实名认证？不做可以交易吗？',
    a: `根据《网络安全法》及反洗钱监管要求，<b>所有交易用户必须完成实名认证</b>（姓名+身份证+人脸核验）。
    未完成实名认证的用户可以浏览账号，但无法下单、充值、提现。平台严格保护用户隐私信息，加密存储绝不外泄。`
  },
  {
    q: '卖家多久能收到款？提现需要多久？',
    a: `买家确认收货后，<b>实时入账</b>到卖家平台余额。
    <br>提现规则：
    <br>• 最低提现金额 50 元；
    <br>• 微信/支付宝提现 T+0 到账（通常数分钟）；
    <br>• 银行卡提现 T+1 工作日到账；
    <br>• 首次提现需完成实名认证与收款账户绑定。`
  },
  {
    q: '充值/提现/交易需要手续费吗？',
    a: `• 买家充值：微信/支付宝渠道按 0.6% 收取；余额充值无额外费用；
    <br>• 买家付款：无需额外支付手续费，全部费用（平台佣金）已含在账号售价中；
    <br>• 卖家结算：平台扣除售价 8% 作为佣金后全额结算；
    <br>• 卖家提现：按笔收取标准手续费，具体以提现页展示为准。`
  }
]

const ruleList = [
  {
    id: '第一条', title: '账号发布规则',
    content: '卖家必须保证发布的账号来源合法、信息真实有效，包括但不限于：游戏、区服、段位、等级、绑定状态、截图等。严禁发布：盗号、封禁中、黑产、涉赌涉诈、与描述严重不符的账号。首次违规扣除信用分 5 分，再次违规冻结卖家权限。'
  },
  {
    id: '第二条', title: '禁止私下交易',
    content: '所有交易必须通过平台担保流程完成。禁止任何形式的引导脱离平台：包括但不限于在描述、截图、聊天、电话中留下微信号、QQ号、手机号、外部链接等。一经核实：首次扣除信用分 10 分，二次直接封禁账号并冻结全部余额。'
  },
  {
    id: '第三条', title: '验号与描述不符处理',
    content: '验号发现与描述存在差异：① 微小差异（皮肤数误差±5等）：平台通知买家，可选择继续或退款；② 重大差异（段位不符、封禁状态、绑定不一致等）：买家可直接申请全额退款，卖家承担验号费用。'
  },
  {
    id: '第四条', title: '换绑配合义务',
    content: '卖家须在验号通过后 2 小时内响应并配合换绑。因卖家原因超时未配合，买家可取消订单，卖家承担相应费用；买家须在换绑协助阶段 30 分钟内响应并提供验证码，超时不配合视为放弃换绑，默认进入收货倒计时。'
  },
  {
    id: '第五条', title: '确认收货与放款',
    content: '换绑完成后买家有 72 小时确认收货期。期间未提出异议则自动确认收货。确认收货后资金结算至卖家余额，T+1 可提现。买家恶意拖延确认（已登录验证但不点确认），平台核实后可强制确认收货。'
  },
  {
    id: '第六条', title: '申诉仲裁规则',
    content: '交易纠纷提交申诉后，平台根据：验号报告、聊天记录、举证截图、登录记录等客观证据仲裁。仲裁时效：简单 24 小时、常规 3 工作日、复杂 7 工作日。仲裁结果为最终结果，双方须无条件执行。'
  }
]

const fraudTips = [
  {
    id: 1, type: 'danger', title: '❌ 这些都是诈骗',
    items: [
      '「平台客服」主动加你微信/QQ —— 假冒客服',
      '卖家要求QQ沟通不走平台聊天 —— 准备跑路',
      '让你点击"验号链接"输入账号密码 —— 钓鱼链接',
      '说卡单要求再付款激活 —— 连环骗局',
      '要求取消平台订单走支付宝转账 —— 私下交易无保障',
      '称支持花呗分期让你扫他收款码 —— 钱到他手直接拉黑'
    ]
  },
  {
    id: 2, type: 'danger', title: '❌ 千万别做的事',
    items: [
      '不要给任何人发验证码（包括号称客服的）',
      '不要点击任何非本站域名的链接',
      '不要下载陌生客服发送的任何.exe/.apk',
      '不要开启任何远程协助/屏幕共享软件',
      '不要相信"先确认收货再换绑"的鬼话',
      '不要使用对方提供的"专用浏览器"或"安全插件"'
    ]
  },
  {
    id: 3, type: 'success', title: '✅ 正确操作方式',
    items: [
      '全程在APP/官网内聊天，不转移阵地',
      '所有操作均通过平台页面按钮完成',
      '客服只在平台工单系统内回复消息',
      '只扫平台订单页弹出的官方支付二维码',
      '任何异常情况拨打客服热线核实',
      '发现可疑行为立即点击"举报"按钮'
    ]
  },
  {
    id: 4, type: 'success', title: '✅ 保护您的账号',
    items: [
      '账号密码不要告诉任何人（含客服）',
      '定期修改登录密码和支付密码',
      '开启登录设备锁和异地短信提醒',
      '不使用公共WiFi登录支付页面',
      '使用人脸识别等高级安全校验方式',
      '收到异地登录短信立即修改密码并冻结余额'
    ]
  }
]

const contactList = computed(() => [
  {
    id: 1, icon: Phone, color: '#ef4444',
    title: '客服热线', value: site.phone,
    desc: site.serviceHours
  },
  {
    id: 2, icon: ChatDotRound, color: '#07c160',
    title: '在线客服', value: site.config.site_wechat ? `微信：${site.wechat}` : '点此进入工单',
    desc: '平均响应时间 < 3分钟'
  },
  {
    id: 3, icon: Message, color: '#409eff',
    title: '商务合作', value: site.email,
    desc: site.serviceHours
  },
  {
    id: 4, icon: Place, color: '#8b5cf6',
    title: '公司地址', value: site.address || '暂未配置',
    desc: '来访请预约'
  }
])

const sectionRefMap = computed(() => ({
  faq: faqRef,
  rules: rulesRef,
  'anti-fraud': antiFraudRef,
  process: processRef,
  agreement: agreementRef,
  contact: contactRef
}))

const jumpToSearch = () => {
  if (searchKeyword.value) {
    faqActive.value = []
    const keys = searchKeyword.value.split(/\s+/)
    faqList.forEach((f, idx) => {
      if (keys.some(k => f.q.includes(k) || f.a.includes(k))) {
        faqActive.value.push(`faq-${idx}`)
      }
    })
    if (faqActive.value.length === 0) {
      faqActive.value = ['faq-0']
    }
    onMenuSelect('faq')
  }
}

const onMenuSelect = async (key) => {
  activeSection.value = key
  await nextTick()
  const ref = sectionRefMap.value[key]
  if (ref?.value) {
    ref.value.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

onMounted(() => {
  const hash = route.hash.replace('#', '')
  if (hash && sectionRefMap.value[hash]) {
    setTimeout(() => onMenuSelect(hash), 100)
  }
})
</script>

<style scoped>
.help-page {
  padding-bottom: 80px;
}

/* Hero */
.help-hero {
  background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #2563eb 100%);
  color: #fff;
  padding: 56px 20px 80px;
}

.hero-inner {
  max-width: 960px;
  margin: 0 auto;
  text-align: center;
}

.hero-title {
  font-size: 34px;
  font-weight: 700;
  margin: 0 0 12px;
  letter-spacing: 1px;
}

.hero-subtitle {
  font-size: 15px;
  opacity: 0.88;
  margin: 0 0 28px;
}

.hero-search :deep(.el-input__wrapper) {
  padding: 8px 16px;
  box-shadow: none;
  border-radius: 12px 0 0 12px;
}

.hero-search :deep(.el-input-group__append) {
  border-radius: 0 12px 12px 0;
  padding: 0;
  border: none;
}

.hero-search :deep(.el-input-group__append .el-button) {
  height: 100%;
  padding: 0 30px;
  border-radius: 0 12px 12px 0;
}

/* 快捷入口 */
.quick-section {
  max-width: 1280px;
  margin: -40px auto 40px;
  padding: 0 16px;
  position: relative;
  z-index: 2;
}

.quick-card {
  background: #fff;
  border-radius: 12px;
  padding: 24px 18px;
  text-align: center;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
  cursor: pointer;
  transition: all 0.25s;
  margin-bottom: 16px;
}

.quick-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
}

.q-title {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
  margin: 10px 0 4px;
}

.q-desc {
  font-size: 12px;
  color: #6b7280;
}

/* 内容布局 */
.content-wrapper {
  max-width: 1280px;
  margin: 0 auto;
  padding: 0 16px;
}

.sticky {
  position: sticky;
  top: 20px;
}

.side-nav {
  background: #fff;
  border-radius: 12px;
  padding: 16px 12px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
}

.nav-title {
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
  padding: 0 12px 12px;
  margin: 0;
  border-bottom: 1px solid #f3f4f6;
}

.help-menu {
  border: none;
  background: transparent;
  margin-top: 8px;
}

.help-menu :deep(.el-menu-item) {
  border-radius: 8px;
  margin: 2px 0;
  height: 44px;
  line-height: 44px;
}

/* 内容区 */
.content-section {
  background: #fff;
  border-radius: 12px;
  padding: 28px 32px;
  margin-bottom: 24px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
}

.section-title {
  font-size: 20px;
  font-weight: 600;
  color: #1f2937;
  margin: 0 0 20px;
  padding-bottom: 14px;
  border-bottom: 2px solid #f3f4f6;
  display: flex;
  align-items: center;
  gap: 10px;
}

.t-icon {
  color: #4f46e5;
  font-size: 22px;
}

/* FAQ */
.faq-collapse :deep(.el-collapse-item__header) {
  font-size: 14px;
  font-weight: 500;
  color: #374151;
  padding-left: 10px;
}

.collapse-content {
  font-size: 13px;
  color: #4b5563;
  line-height: 1.9;
  padding: 4px 10px;
}

/* 规则卡片 */
.rule-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.rule-card {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 18px 22px;
  transition: all 0.2s;
}

.rule-card:hover {
  border-color: #c7d2fe;
  background: #fafbff;
}

.rule-header {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 10px;
}

.rule-name {
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
}

.rule-body {
  font-size: 13px;
  color: #4b5563;
  line-height: 1.85;
}

/* 防骗 */
.mb-4 {
  margin-bottom: 16px;
}

.mt-6 {
  margin-top: 24px;
}

.fraud-card {
  padding: 18px 20px;
  border-radius: 10px;
  margin-bottom: 16px;
  border: 1px solid;
}

.fraud-card.danger {
  background: #fef2f2;
  border-color: #fecaca;
}

.fraud-card.success {
  background: #f0fdf4;
  border-color: #bbf7d0;
}

.fraud-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 15px;
  font-weight: 600;
  color: #1f2937;
  margin-bottom: 12px;
}

.fraud-card.danger .fraud-title {
  color: #b91c1c;
}

.fraud-card.success .fraud-title {
  color: #166534;
}

.fraud-list {
  margin: 0;
  padding-left: 22px;
  font-size: 13px;
  color: #374151;
  line-height: 1.9;
}

/* 流程 */
.process-steps {
  padding: 20px 0 8px;
  background: #f9fafb;
  border-radius: 10px;
  margin-bottom: 16px;
}

.process-note {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding: 14px 18px;
  background: #fffbeb;
  border: 1px solid #fde68a;
  border-radius: 8px;
  font-size: 13px;
  color: #92400e;
  line-height: 1.6;
}

/* 协议 */
.agreement-doc {
  font-size: 13px;
  color: #4b5563;
  line-height: 1.9;
}

.agreement-doc h3 {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
  margin: 20px 0 8px;
}

.agreement-doc p {
  margin: 6px 0;
}

/* 联系 */
.contact-card {
  background: #f9fafb;
  border-radius: 10px;
  padding: 28px 20px;
  text-align: center;
  margin-bottom: 16px;
  transition: all 0.2s;
}

.contact-card:hover {
  background: #eef2ff;
  transform: translateY(-2px);
}

.c-title {
  font-size: 14px;
  color: #6b7280;
  margin: 12px 0 4px;
}

.c-value {
  font-size: 18px;
  font-weight: 600;
  color: #1f2937;
}

.c-desc {
  font-size: 12px;
  color: #9ca3af;
  margin-top: 4px;
}

/* 二维码 */
.qr-row {
  display: flex;
  flex-wrap: wrap;
  gap: 32px;
  background: linear-gradient(135deg, #fafbff 0%, #f5f3ff 100%);
  padding: 32px;
  border-radius: 10px;
}

.qr-item {
  text-align: center;
  width: 160px;
  flex-shrink: 0;
}

.qr-box {
  background: #fff;
  border-radius: 10px;
  width: 140px;
  height: 140px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 12px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
}

.qr-label {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.qr-sub {
  font-size: 12px;
  color: #6b7280;
  margin-top: 2px;
}

.business-info {
  flex: 1;
  min-width: 280px;
}

.business-info h4 {
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
  margin: 0 0 12px;
}

.business-info p {
  font-size: 13px;
  color: #4b5563;
  margin: 6px 0;
  line-height: 1.7;
}
</style>
