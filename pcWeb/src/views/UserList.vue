<template>
  <div class="users-container">
    <!-- 搜索区域 -->
    <el-card class="search-card" shadow="never">
      <el-form :inline="true" :model="searchForm" class="search-form">
        <el-form-item label="昵称">
          <el-input
            v-model="searchForm.user_nickname"
            placeholder="请输入用户昵称"
            clearable
            @keyup.enter="handleSearch"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleSearch" :loading="loading">搜索</el-button>
          <el-button @click="resetSearch" :loading="loading">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <!-- 用户列表表格 -->
    <el-card class="table-card" shadow="never">
      <el-table :data="userList" v-loading="loading" stripe style="width: 100%">
        <el-table-column prop="user_id" label="ID" width="80" />
        <el-table-column prop="user_nickname" label="昵称" min-width="120" />
        <el-table-column label="头像" width="80">
          <template #default="scope">
            <el-avatar
              :src="scope.row.user_avatar"
              :size="40"
              v-if="scope.row.user_avatar"
            />
            <el-avatar :size="40" v-else>用户</el-avatar>
          </template>
        </el-table-column>
        <el-table-column prop="user_openid" label="OpenID" min-width="200" show-overflow-tooltip />
        <el-table-column prop="user_createtime" label="创建时间" width="180" />

        <!-- 操作列 -->
        <el-table-column label="操作" width="120" fixed="right">
          <template #default="scope">
            <el-button type="primary" link @click="viewAccount(scope.row)">
              查看账本
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <!-- 分页组件 -->
      <el-pagination
        v-if="total > 0"
        background
        layout="prev, pager, next"
        :total="total"
        :page-size="pageSize"
        v-model:current-page="currentPage"
        @current-change="handlePageChange"
        class="pagination"
      />
    </el-card>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router' // 引入 useRoute 获取查询参数
import axios from 'axios'
import { ElMessage } from 'element-plus'

const router = useRouter()
const route = useRoute() // 获取当前路由对象

// 搜索表单
const searchForm = reactive({
  user_nickname: ''
})

// 列表数据
const userList = ref([])
const total = ref(0)
const loading = ref(false)

// 分页参数
const currentPage = ref(1)
const pageSize = ref(10)

// 获取用户列表
const fetchUsers = async () => {
  loading.value = true
  try {
    const first_num = (currentPage.value - 1) * pageSize.value
    const params = {
      first_num,
      num: pageSize.value,
      nickname: searchForm.user_nickname.trim() || undefined
    }
    const res = await axios.get('/admin/User/getList', { params })
    if (res.data.code === 0) {
      userList.value = res.data.data.list || []
      total.value = res.data.data.total || 0
    } else {
      ElMessage.error('获取用户列表失败：' + res.data.msg)
    }
  } catch (error) {
    console.error('请求失败', error)
    ElMessage.error('请求用户列表失败')
  } finally {
    loading.value = false
  }
}

// 搜索
const handleSearch = () => {
  currentPage.value = 1
  fetchUsers()
}

// 重置搜索
const resetSearch = () => {
  searchForm.user_nickname = ''
  currentPage.value = 1
  fetchUsers()
}

// 页码改变
const handlePageChange = (page) => {
  currentPage.value = page
  fetchUsers()
}

// 查看账本按钮点击事件
const viewAccount = (row) => {
  router.push({
    path: '/dashboard/accounts',
    query: { userId: row.user_id }
  })
}

// 初始化加载
onMounted(() => {
  fetchUsers()

  // 新增：获取 URL 中的 user_id 参数，如果存在则自动跳转到账本页面
  const userId = route.query.user_id
  if (userId) {
    // 构造一个简单的用户对象，包含 user_id
    const user = { user_id: parseInt(userId) }
    viewAccount(user)
  }
})
</script>

<style scoped lang="scss">
.users-container {
  padding: 20px;

  .search-card {
    margin-bottom: 20px;

    .search-form {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
    }
  }

  .table-card {
    :deep(.el-table) {
      margin-top: 10px;
    }

    .pagination {
      margin-top: 20px;
      display: flex;
      justify-content: flex-end;
    }
  }
}
</style>
