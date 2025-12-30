<template>
  <div class="login-container">
    <div class="login-box">
      <!-- 左侧装饰区域 -->
      <div class="login-left">
        <div class="logo-area">
          <h1 class="logo-text">账本管理系统</h1>
          <p class="logo-subtitle">Ledger Management System</p>
        </div>
        <div class="feature-list">
          <div class="feature-item">
            <el-icon><CircleCheck /></el-icon>
            <span>多账户管理</span>
          </div>
          <div class="feature-item">
            <el-icon><CircleCheck /></el-icon>
            <span>智能分类统计</span>
          </div>
          <div class="feature-item">
            <el-icon><CircleCheck /></el-icon>
            <span>数据安全加密</span>
          </div>
          <div class="feature-item">
            <el-icon><CircleCheck /></el-icon>
            <span>跨平台同步</span>
          </div>
        </div>
      </div>

      <!-- 右侧登录表单 -->
      <div class="login-right">
        <div class="login-form-container">
          <div class="form-header">
            <h2>管理员登录</h2>
            <p>请输入您的账号信息</p>
          </div>

          <el-form
            ref="loginFormRef"
            :model="loginForm"
            :rules="loginRules"
            class="login-form"
            @submit.prevent="handleLogin"
          >
            <el-form-item prop="username">
              <el-input
                v-model="loginForm.username"
                placeholder="请输入用户名"
                size="large"
                :prefix-icon="User"
              >
                <template #prepend>
                  <el-icon><User /></el-icon>
                </template>
              </el-input>
            </el-form-item>

            <el-form-item prop="password">
              <el-input
                v-model="loginForm.password"
                type="password"
                placeholder="请输入密码"
                size="large"
                :prefix-icon="Lock"
                show-password
              >
                <template #prepend>
                  <el-icon><Lock /></el-icon>
                </template>
              </el-input>
            </el-form-item>

            <el-form-item prop="captcha">
              <div class="captcha-container">
                <el-input
                  v-model="loginForm.captcha"
                  placeholder="请输入验证码"
                  size="large"
                  :prefix-icon="Key"
                  class="captcha-input"
                >
                  <template #prepend>
                    <el-icon><Key /></el-icon>
                  </template>
                </el-input>
                <div class="captcha-img" @click="refreshCaptcha">
                  <img :src="captchaUrl" alt="验证码" v-if="captchaUrl" />
                  <div class="captcha-placeholder" v-else>
                    <el-icon><Picture /></el-icon>
                  </div>
                </div>
              </div>
            </el-form-item>

            <el-form-item>
              <el-checkbox v-model="rememberMe">记住我</el-checkbox>
              <el-link type="primary" class="forgot-link" :underline="false">
                忘记密码？
              </el-link>
            </el-form-item>

            <el-form-item>
              <el-button
                type="primary"
                size="large"
                class="login-btn"
                :loading="loading"
                @click="handleLogin"
              >
                {{ loading ? '登录中...' : '登录' }}
              </el-button>
            </el-form-item>

            <div class="other-login">
              <el-divider>其他登录方式</el-divider>
              <div class="login-methods">
                <el-button circle class="login-method-btn">
                  <el-icon><ChatDotRound /></el-icon>
                </el-button>
                <el-button circle class="login-method-btn">
                  <el-icon><Phone /></el-icon>
                </el-button>
                <el-button circle class="login-method-btn">
                  <el-icon><Message /></el-icon>
                </el-button>
              </div>
            </div>
          </el-form>
        </div>

        <div class="footer">
          <p class="copyright">© 2024 账本管理系统 版权所有</p>
          <div class="footer-links">
            <el-link type="info" :underline="false">用户协议</el-link>
            <el-divider direction="vertical" />
            <el-link type="info" :underline="false">隐私政策</el-link>
            <el-divider direction="vertical" />
            <el-link type="info" :underline="false">帮助中心</el-link>
          </div>
        </div>
      </div>
    </div>

    <!-- 登录成功提示 -->
    <el-dialog
      v-model="loginSuccess"
      title="登录成功"
      width="400px"
      :show-close="false"
      center
    >
      <div class="success-content">
        <el-icon color="#67C23A" size="60"><CircleCheckFilled /></el-icon>
        <p style="margin-top: 20px;">欢迎回来，{{ userInfo.nickname || '管理员' }}！</p>
      </div>
      <template #footer>
        <el-button type="primary" @click="goToDashboard">进入管理后台</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import {
  User,
  Lock,
  Key,
  Picture,
  ChatDotRound,
  Phone,
  Message,
  CircleCheckFilled,
  CircleCheck
} from '@element-plus/icons-vue'
import axios from 'axios'

const router = useRouter()

// 表单数据
const loginForm = reactive({
  username: '',
  password: '',
  captcha: ''
})

// 表单验证规则
const loginRules = reactive({
  username: [
    { required: true, message: '请输入用户名', trigger: 'blur' },
    { min: 3, max: 20, message: '长度在 3 到 20 个字符', trigger: 'blur' }
  ],
  password: [
    { required: true, message: '请输入密码', trigger: 'blur' },
    { min: 6, max: 20, message: '长度在 6 到 20 个字符', trigger: 'blur' }
  ],
  captcha: [
    { required: true, message: '请输入验证码', trigger: 'blur' },
    { min: 4, max: 6, message: '验证码为4-6位', trigger: 'blur' }
  ]
})

// 状态
const loading = ref(false)
const rememberMe = ref(false)
const captchaUrl = ref('')
const loginSuccess = ref(false)
const userInfo = ref({})
const loginFormRef = ref()

// 初始化验证码
const initCaptcha = () => {
  // 模拟验证码图片URL，实际项目中应该是后端接口
  captchaUrl.value = `http://127.0.0.1:8001/admin/Login/captcha?${Date.now()}`
}

// 刷新验证码
const refreshCaptcha = () => {
  initCaptcha()
  loginForm.captcha = ''
}

// 处理登录
const handleLogin = async () => {
  if (!loginFormRef.value) return

  // 验证表单
  const valid = await loginFormRef.value.validate()
  if (!valid) return

  loading.value = true

  try {
    // 模拟登录请求，实际项目中替换为你的真实接口
    const response = await axios.post('/admin/Login', {
      admin_nickname: loginForm.username,
      admin_password: loginForm.password,
      captcha: loginForm.captcha
    }, {
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
      }
    })

    const { code, msg, data } = response.data

    if (code === 0) {
      // 登录成功
      userInfo.value = data || {}

      // 保存登录状态（实际项目中应该使用更安全的方式）
      if (rememberMe.value) {
        localStorage.setItem('admin_token', data?.token || '')
        localStorage.setItem('admin_info', JSON.stringify(data))
      } else {
        sessionStorage.setItem('admin_token', data?.token || '')
        sessionStorage.setItem('admin_info', JSON.stringify(data))
      }

      // 显示成功对话框
      loginSuccess.value = true

      ElMessage.success(msg || '登录成功')
    } else {
      // 登录失败
      ElMessage.error(msg || '登录失败')
      refreshCaptcha() // 刷新验证码
    }
  } catch (error) {
    console.error('登录请求失败:', error)
    ElMessage.error('网络错误，请检查连接')
    refreshCaptcha()
  } finally {
    loading.value = false
  }
}

// 跳转到后台首页
const goToDashboard = () => {
  loginSuccess.value = false
  router.push('/dashboard')
}

// 组件挂载时初始化
onMounted(() => {
  initCaptcha()

  // 检查是否有记住的账号
  const savedUsername = localStorage.getItem('saved_username')
  if (savedUsername) {
    loginForm.username = savedUsername
    rememberMe.value = true
  }
})
</script>

<style scoped lang="scss">
.login-container {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  padding: 20px;
}

.login-box {
  width: 100%;
  max-width: 1000px;
  background: white;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  display: flex;
  min-height: 600px;
}

.login-left {
  flex: 1;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 60px 40px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.logo-area {
  text-align: center;
  margin-bottom: 40px;
}

.logo-text {
  font-size: 32px;
  font-weight: bold;
  margin-bottom: 10px;
  letter-spacing: 2px;
}

.logo-subtitle {
  font-size: 14px;
  opacity: 0.8;
  letter-spacing: 1px;
}

.feature-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.feature-item {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 16px;

  .el-icon {
    font-size: 20px;
    color: #52c41a;
  }
}

.login-right {
  flex: 1;
  padding: 40px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.login-form-container {
  max-width: 400px;
  margin: 0 auto;
  width: 100%;
}

.form-header {
  text-align: center;
  margin-bottom: 40px;

  h2 {
    font-size: 28px;
    color: #333;
    margin-bottom: 8px;
  }

  p {
    color: #666;
    font-size: 14px;
  }
}

.login-form {
  :deep(.el-form-item) {
    margin-bottom: 24px;
  }

  :deep(.el-input__wrapper) {
    border-radius: 10px;
  }
}

.captcha-container {
  display: flex;
  gap: 10px;
  align-items: center;

  .captcha-input {
    flex: 1;
  }

  .captcha-img {
    width: 120px;
    height: 40px;
    border: 1px solid #dcdfe6;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f5f7fa;

    img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .captcha-placeholder {
      color: #c0c4cc;

      .el-icon {
        font-size: 24px;
      }
    }

    &:hover {
      border-color: #c0c4cc;
    }
  }
}

.forgot-link {
  float: right;
}

.login-btn {
  width: 100%;
  height: 48px;
  font-size: 16px;
  border-radius: 10px;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  border: none;

  &:hover {
    opacity: 0.9;
  }
}

.other-login {
  margin-top: 30px;

  .login-methods {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 20px;

    .login-method-btn {
      width: 44px;
      height: 44px;
      font-size: 20px;
      border: 1px solid #dcdfe6;

      &:hover {
        border-color: #409eff;
        color: #409eff;
      }
    }
  }
}

.footer {
  text-align: center;
  margin-top: 40px;

  .copyright {
    color: #999;
    font-size: 12px;
    margin-bottom: 10px;
  }

  .footer-links {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;

    :deep(.el-divider) {
      margin: 0;
    }
  }
}

.success-content {
  text-align: center;
  padding: 20px;

  p {
    font-size: 16px;
    color: #333;
  }
}

// 响应式设计
@media (max-width: 768px) {
  .login-box {
    flex-direction: column;
    max-width: 400px;
  }

  .login-left {
    padding: 40px 20px;
    display: none; // 在小屏幕隐藏左侧
  }

  .login-right {
    padding: 30px 20px;
  }
}
</style>
