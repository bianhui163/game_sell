<template>
  <footer class="site-footer">
    <div class="footer-inner">
      <div class="footer-grid">
        <!-- 平台介绍 -->
        <div class="footer-col">
          <h3 class="footer-brand">{{ site.siteName }}</h3>
          <p class="footer-desc">
            第三方游戏账号担保交易平台，通过平台资金托管、官方验号、换绑协助、售后仲裁四大核心能力，保障买卖双方交易安全。
          </p>
        </div>

        <!-- 快速链接 -->
        <div class="footer-col">
          <h4 class="footer-title">快速链接</h4>
          <ul class="footer-links">
            <li><router-link to="/accounts" class="footer-link">账号市场</router-link></li>
            <li><router-link to="/publish" class="footer-link">发布账号</router-link></li>
            <li><router-link to="/user-center/orders" class="footer-link">我的订单</router-link></li>
            <li><router-link to="/user-center/tickets" class="footer-link">客服工单</router-link></li>
          </ul>
        </div>

        <!-- 帮助中心 -->
        <div class="footer-col">
          <h4 class="footer-title">帮助与规则</h4>
          <ul class="footer-links">
            <li><router-link to="/help#faq" class="footer-link">常见问题</router-link></li>
            <li><router-link to="/help#rules" class="footer-link">交易规则</router-link></li>
            <li><router-link to="/help#anti-fraud" class="footer-link">防骗指南</router-link></li>
            <li><router-link to="/help#process" class="footer-link">交易流程</router-link></li>
            <li><router-link to="/help#agreement" class="footer-link">用户协议</router-link></li>
          </ul>
        </div>

        <!-- 联系客服 -->
        <div class="footer-col">
          <h4 class="footer-title">联系我们</h4>
          <ul class="footer-contact">
            <li>
              <el-icon color="#ef4444"><Phone /></el-icon>
              <span>客服热线：{{ site.phone }}</span>
            </li>
            <li>
              <el-icon color="#07c160"><ChatDotRound /></el-icon>
              <span>在线客服：{{ site.serviceHours }}</span>
            </li>
            <li v-if="site.config.site_wechat">
              <el-icon color="#07c160"><ChatDotRound /></el-icon>
              <span>客服微信：{{ site.wechat }}</span>
            </li>
            <li>
              <el-icon color="#1677ff"><Message /></el-icon>
              <span>商务合作：{{ site.email }}</span>
            </li>
            <li v-if="site.address">
              <el-icon color="#8b5cf6"><Location /></el-icon>
              <span>{{ site.address }}</span>
            </li>
          </ul>
        </div>
      </div>

      <!-- 底部备案 -->
      <div class="footer-bottom">
        <div class="footer-legal">
          <router-link to="/help#agreement" class="legal-link">用户服务协议</router-link>
          <span class="legal-divider">|</span>
          <router-link to="/help#rules" class="legal-link">交易规则</router-link>
          <span class="legal-divider">|</span>
          <router-link to="/help#anti-fraud" class="legal-link">防骗指南</router-link>
          <span class="legal-divider">|</span>
          <router-link to="/help#contact" class="legal-link">联系我们</router-link>
        </div>
        <p class="footer-copyright">
          &copy; 2024-{{ year }} {{ site.siteName }}. All rights reserved.
        </p>
        <p class="footer-icp">
          <span>{{ site.config.site_icp || '备案号请在后台系统设置中配置' }}</span>
        </p>
      </div>
    </div>
  </footer>
</template>

<script setup>
import { onMounted } from 'vue'
import { Phone, ChatDotRound, Message, Location } from '@element-plus/icons-vue'
import { useSiteStore } from '@/stores/site'

const site = useSiteStore()
const year = new Date().getFullYear()
onMounted(() => site.fetchConfig())
</script>

<style scoped>
.site-footer {
  background: #1e293b;
  color: #cbd5e1;
  margin-top: auto;
}

.footer-inner {
  max-width: 1280px;
  margin: 0 auto;
  padding: 48px 16px 24px;
}

.footer-grid {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 1.5fr;
  gap: 40px;
  padding-bottom: 32px;
  border-bottom: 1px solid #334155;
}

@media (max-width: 768px) {
  .footer-grid {
    grid-template-columns: 1fr;
    gap: 24px;
  }
}

.footer-brand {
  font-size: 18px;
  font-weight: 700;
  color: #fff;
  margin: 0 0 12px;
}

.footer-desc {
  font-size: 13px;
  line-height: 1.8;
  color: #94a3b8;
  margin: 0;
}

.footer-title {
  font-size: 14px;
  font-weight: 600;
  color: #e2e8f0;
  margin: 0 0 16px;
}

.footer-links {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.footer-link {
  font-size: 13px;
  color: #94a3b8;
  text-decoration: none;
  transition: color 0.2s;
}

.footer-link:hover {
  color: #60a5fa;
}

.footer-contact {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.footer-contact li {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: #94a3b8;
}

.footer-bottom {
  padding-top: 24px;
  text-align: center;
}

.footer-legal {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin-bottom: 12px;
  flex-wrap: wrap;
}

.legal-link {
  font-size: 12px;
  color: #94a3b8;
  text-decoration: none;
  transition: color 0.2s;
}

.legal-link:hover {
  color: #60a5fa;
}

.legal-divider {
  color: #475569;
  font-size: 12px;
}

.footer-copyright {
  font-size: 12px;
  color: #64748b;
  margin: 0 0 6px;
}

.footer-icp {
  font-size: 12px;
  color: #64748b;
  margin: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  flex-wrap: wrap;
}
</style>
