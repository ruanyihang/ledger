<template>
  <div class="accounts-container">
    <!-- 搜索区域 -->
    <el-card class="search-card" shadow="never">
      <el-form :inline="true" :model="searchForm" class="search-form">
        <el-form-item label="归属用户" required>
          <el-select
            v-model="searchForm.userId"
            placeholder="请选择用户"
            filterable
            remote
            :remote-method="remoteSearchUser"
            :loading="userLoading"
            clearable
            style="width: 240px;"
            @clear="handleUserClear"
          >
            <el-option
              v-for="user in userOptions"
              :key="user.user_id"
              :label="user.user_nickname"
              :value="user.user_id"
            />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleSearch" :loading="accountLoading" :disabled="!searchForm.userId">
            搜索
          </el-button>
          <el-button @click="resetSearch" :loading="accountLoading">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <!-- 账户列表表格 -->
    <el-card class="table-card" shadow="never">
      <el-table :data="accountList" v-loading="accountLoading" stripe style="width: 100%">
        <el-table-column prop="id" label="ID" width="80" />
        <el-table-column prop="userName" label="归属用户" width="120" />
        <el-table-column prop="accountName" label="账户名称" min-width="150" />
        <el-table-column prop="amount" label="金额（元）" width="150">
          <template #default="scope">
            <span :style="{ color: scope.row.amount >= 0 ? '#67c23a' : '#f56c6c' }">
              {{ formatAmount(scope.row.amount) }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="createTime" label="创建时间" width="180" />
        <!-- 新增操作列 -->
        <el-table-column label="操作" width="240" fixed="right">
          <template #default="scope">
            <div style="display: flex; gap: 8px; flex-wrap: nowrap;">
              <el-button type="primary" link @click="viewAccount(scope.row)">
                账本记录
              </el-button>
              <el-button type="success" link @click="viewReport(scope.row)">
                报表
              </el-button>
            </div>
          </template>
        </el-table-column>
      </el-table>

      <!-- 分页 -->
      <el-pagination
        v-if="accountTotal > 0"
        background
        layout="total, prev, pager, next, sizes"
        :total="accountTotal"
        :page-size="pageSize"
        :current-page="currentPage"
        :page-sizes="[20, 50, 100]"
        @current-change="handlePageChange"
        @size-change="handleSizeChange"
        class="pagination"
      />
    </el-card>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router' // 引入 useRouter
import axios from 'axios'
import { ElMessage } from 'element-plus'
import { debounce } from 'lodash-es'

const route = useRoute()
const router = useRouter() // 新增

// 搜索表单
const searchForm = ref({
  userId: null
})

// 用户下拉框相关
const userOptions = ref([])
const userLoading = ref(false)

// 账户列表相关
const accountList = ref([])
const accountTotal = ref(0)
const accountLoading = ref(false)

// 分页相关
const currentPage = ref(1)
const pageSize = ref(20)

// 远程搜索用户...
const remoteSearchUser = debounce(async (query) => {
  if (query === '') {
    fetchUserList()
  } else {
    fetchUserList(query)
  }
}, 300)

const fetchUserList = async (nickname = '') => {
  userLoading.value = true
  try {
    const params = {
      first_num: 0,
      num: 100,
      nickname: nickname || undefined
    }
    const res = await axios.get('/admin/User/getList', { params })
    if (res.data.code === 0) {
      userOptions.value = res.data.data.list || []
    } else {
      ElMessage.error('获取用户列表失败：' + res.data.msg)
    }
  } catch (error) {
    console.error('请求用户列表失败', error)
    ElMessage.error('请求用户列表失败')
  } finally {
    userLoading.value = false
  }
}

const fetchAccounts = async () => {
  const userId = searchForm.value.userId
  if (!userId) {
    accountList.value = []
    accountTotal.value = 0
    return
  }

  accountLoading.value = true
  try {
    const params = {
      first_num: (currentPage.value - 1) * pageSize.value,
      num: pageSize.value,
      user_id: userId
    }
    const res = await axios.get('/admin/User/getUserAccount', { params })
    if (res.data.code === 0) {
      const list = res.data.data.list || []
      accountList.value = list.map(item => ({
        id: item.account_id,
        userId: item.account_uid,
        userName: getUserNameById(item.account_uid),
        accountName: item.account_name,
        amount: parseFloat(item.account_amount) || 0,
        createTime: item.account_createtime || ''
      }))
      accountTotal.value = res.data.data.total || 0
    } else {
      ElMessage.error('获取账户列表失败：' + res.data.msg)
    }
  } catch (error) {
    console.error('请求账户列表失败', error)
    ElMessage.error('请求账户列表失败')
  } finally {
    accountLoading.value = false
  }
}

const getUserNameById = (userId) => {
  const user = userOptions.value.find(u => u.user_id === userId)
  return user ? user.user_nickname : '未知用户'
}

const handleSearch = () => {
  if (!searchForm.value.userId) {
    ElMessage.warning('请先选择归属用户')
    return
  }
  currentPage.value = 1
  fetchAccounts()
}

const resetSearch = () => {
  searchForm.value.userId = null
  currentPage.value = 1
  accountList.value = []
  accountTotal.value = 0
  fetchUserList()
}

const handleUserClear = () => {
  searchForm.value.userId = null
  accountList.value = []
  accountTotal.value = 0
}

const handlePageChange = (page) => {
  currentPage.value = page
  fetchAccounts()
}

const handleSizeChange = (size) => {
  pageSize.value = size
  currentPage.value = 1
  fetchAccounts()
}

const formatAmount = (amount) => {
  return '¥ ' + amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',')
}

// 新增：查看账单记录
const viewTransactions = (row) => {
  router.push({
    path: '/dashboard/transactions',
    query: { accountId: row.id } // 传递 account_id
  })
}
const viewReport = (row) => {
  router.push({
    path: '/dashboard/reports',
    query: { accountId: row.id } // row.id 对应 account_id
  })
}
// 初始化
onMounted(async () => {
  await fetchUserList()
  const userId = route.query.userId
  if (userId) {
    searchForm.value.userId = Number(userId)
    await fetchAccounts()
  }
})
</script>

<style scoped lang="scss">
.accounts-container {
  padding: 20px;

  .search-card {
    margin-bottom: 20px;

    .search-form {
      display: flex;
      flex-wrap: wrap;
      align-items: center;

      :deep(.el-form-item) {
        margin-bottom: 0;
      }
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
