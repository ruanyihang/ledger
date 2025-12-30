<template>
  <div class="dashboard">
    <el-container>
      <!-- 侧边栏 -->
      <el-aside width="200px" class="sidebar">
        <div class="logo">
          <h2>账本管理</h2>
        </div>
        <el-menu
          active-text-color="#ffd04b"
          background-color="#545c64"
          class="el-menu-vertical"
          default-active="1"
          text-color="#fff"
          router
        >
          <el-menu-item index="/dashboard">
            <el-icon><Odometer /></el-icon>
            <span>控制台</span>
          </el-menu-item>
          <el-sub-menu index="2">
            <template #title>
              <el-icon><UserFilled /></el-icon>
              <span>用户管理</span>
            </template>
            <el-menu-item index="/dashboard/users">用户列表</el-menu-item>
            <el-menu-item index="/dashboard/users/add">添加用户</el-menu-item>
          </el-sub-menu>
          <el-sub-menu index="3">
            <template #title>
              <el-icon><Money /></el-icon>
              <span>账户管理</span>
            </template>
            <el-menu-item index="/dashboard/accounts">账户列表</el-menu-item>
            <el-menu-item index="/dashboard/transactions">交易记录</el-menu-item>
          </el-sub-menu>
          <el-menu-item index="/dashboard/reports">
            <el-icon><DataAnalysis /></el-icon>
            <span>报表统计</span>
          </el-menu-item>
          <el-menu-item index="/dashboard/settings">
            <el-icon><Setting /></el-icon>
            <span>系统设置</span>
          </el-menu-item>
        </el-menu>
      </el-aside>

      <!-- 主内容区 -->
      <el-container>
        <!-- 顶部导航 -->
        <el-header class="header">
          <div class="header-left">
            <el-breadcrumb separator="/">
              <el-breadcrumb-item :to="{ path: '/' }">首页</el-breadcrumb-item>
              <el-breadcrumb-item>控制台</el-breadcrumb-item>
            </el-breadcrumb>
          </div>
          <div class="header-right">
            <el-dropdown>
              <span class="user-info">
                <el-avatar :size="32" :src="userAvatar" />
                <span class="user-name">{{ userName }}</span>
                <el-icon class="el-icon--right">
                  <arrow-down />
                </el-icon>
              </span>
              <template #dropdown>
                <el-dropdown-menu>
                  <el-dropdown-item>个人中心</el-dropdown-item>
                  <el-dropdown-item>修改密码</el-dropdown-item>
                  <el-dropdown-item divided @click="handleLogout">退出登录</el-dropdown-item>
                </el-dropdown-menu>
              </template>
            </el-dropdown>
          </div>
        </el-header>

        <!-- 内容区 -->
        <el-main class="main-content">
          <router-view />

          <!-- 默认内容 -->
          <div class="welcome" v-if="$route.path === '/dashboard'">
            <h1>欢迎使用账本管理系统</h1>
            <p>请从左侧菜单选择功能</p>
          </div>
        </el-main>
      </el-container>
    </el-container>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessageBox } from 'element-plus'
import {
  Odometer,
  UserFilled,
  Money,
  DataAnalysis,
  Setting,
  ArrowDown
} from '@element-plus/icons-vue'

const router = useRouter()
const userAvatar = ref('')
const userName = ref('管理员')

// 获取用户信息
const getUserInfo = () => {
  const userInfo = localStorage.getItem('admin_info') || sessionStorage.getItem('admin_info')
  if (userInfo) {
    const info = JSON.parse(userInfo)
    userName.value = info.nickname || '管理员'
    // 这里可以设置用户头像
  }
}

// 退出登录
const handleLogout = () => {
  ElMessageBox.confirm('确定要退出登录吗？', '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(() => {
    // 清除登录状态
    localStorage.removeItem('admin_token')
    localStorage.removeItem('admin_info')
    sessionStorage.removeItem('admin_token')
    sessionStorage.removeItem('admin_info')

    // 跳转到登录页
    router.push('/login')
  })
}

onMounted(() => {
  getUserInfo()
})
</script>

<style scoped lang="scss">
.dashboard {
  height: 100vh;
  overflow: hidden;
}

.sidebar {
  background-color: #545c64;
  height: 100vh;

  .logo {
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    border-bottom: 1px solid #434a50;

    h2 {
      margin: 0;
      font-size: 18px;
    }
  }

  .el-menu-vertical {
    border-right: none;
  }
}

.header {
  background-color: white;
  border-bottom: 1px solid #e6e6e6;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 20px;

  .user-info {
    display: flex;
    align-items: center;
    cursor: pointer;

    .user-name {
      margin: 0 10px;
    }
  }
}

.main-content {
  background-color: #f0f2f5;
  min-height: calc(100vh - 60px);

  .welcome {
    text-align: center;
    padding-top: 100px;

    h1 {
      color: #333;
      margin-bottom: 20px;
    }

    p {
      color: #666;
      font-size: 16px;
    }
  }
}
</style>
