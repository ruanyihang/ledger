<template>
  <div class="transactions-container">
    <!-- 搜索和操作区域 -->
    <el-card class="search-card" shadow="never">
      <el-row :gutter="20">
        <el-col :span="18">
          <el-form :inline="true" :model="searchForm" class="search-form">
            <el-form-item label="时间范围">
              <el-date-picker
                v-model="searchForm.dateRange"
                type="daterange"
                range-separator="至"
                start-placeholder="开始日期"
                end-placeholder="结束日期"
                format="YYYY-MM-DD"
                value-format="YYYY-MM-DD"
                :clearable="true"
              />
            </el-form-item>
            <!-- 移除了账本选择下拉框 -->
            <el-form-item>
              <el-button type="primary" @click="handleSearch" :loading="loading">查询</el-button>
              <el-button @click="resetSearch" :loading="loading">重置</el-button>
            </el-form-item>
          </el-form>
        </el-col>
        <el-col :span="6" class="action-buttons">
          <el-button type="success" :icon="Upload" @click="handleImport">导入</el-button>
          <el-button type="primary" :icon="Download" @click="handleExport">导出</el-button>
        </el-col>
      </el-row>
    </el-card>

    <!-- 交易记录表格 -->
    <el-card class="table-card" shadow="never">
      <el-table :data="recordList" v-loading="loading" stripe style="width: 100%">
        <!-- 账本列改为显示账本ID -->
        <el-table-column prop="accountId" label="账本 ID" width="100" />
        <el-table-column label="类型" width="100">
          <template #default="scope">
            <el-tag :type="scope.row.type === 'income' ? 'success' : 'danger'" effect="light" size="small">
              {{ scope.row.type === 'income' ? '收入' : '支出' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="金额" width="150">
          <template #default="scope">
            <span :style="{ color: scope.row.type === 'income' ? '#67c23a' : '#f56c6c', fontWeight: 'bold' }">
              {{ formatAmount(scope.row.amount, scope.row.type) }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="remark" label="说明" min-width="200" show-overflow-tooltip />
        <el-table-column prop="date" label="日期" width="120" />
      </el-table>

      <!-- 分页 -->
      <el-pagination
        v-if="total > 0"
        background
        layout="total, prev, pager, next, sizes"
        :total="total"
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
import { ref, reactive, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { Upload, Download } from '@element-plus/icons-vue'
import axios from 'axios'
import { ElMessage } from 'element-plus'

const route = useRoute()

// 搜索表单
const searchForm = reactive({
  dateRange: [] // [start, end]
})

// 交易记录数据
const recordList = ref([])
const total = ref(0)
const loading = ref(false)

// 分页相关
const currentPage = ref(1)
const pageSize = ref(20)

// 从 URL 获取 account_id
const accountId = ref(null)

/**
 * 获取交易记录
 */
const fetchRecords = async () => {
  if (!accountId.value) {
    ElMessage.warning('缺少账本 ID 参数')
    return
  }

  loading.value = true
  try {
    const params = {
      first_num: (currentPage.value - 1) * pageSize.value,
      num: pageSize.value,
      account_id: accountId.value
    }

    // 添加时间范围参数
    if (searchForm.dateRange && searchForm.dateRange.length === 2) {
      params.start_date = searchForm.dateRange[0]
      params.end_date = searchForm.dateRange[1]
    }

    const res = await axios.get('/admin/User/getAccountLog', { params })
    if (res.data.code === 0) {
      const list = res.data.data.list || []
      // 映射字段
      recordList.value = list.map(item => ({
        id: item.log_id,
        accountId: item.log_aid, // 账本 ID
        type: item.category_type === 1 ? 'income' : 'expense', // 1收入 2支出
        amount: parseFloat(item.log_amount) || 0,
        remark: item.log_remark || '',
        date: item.log_date || ''
      }))
      total.value = res.data.data.total || 0
    } else {
      ElMessage.error('获取记录失败：' + res.data.msg)
    }
  } catch (error) {
    console.error('请求失败', error)
    ElMessage.error('请求失败')
  } finally {
    loading.value = false
  }
}

// 查询
const handleSearch = () => {
  currentPage.value = 1
  fetchRecords()
}

// 重置
const resetSearch = () => {
  searchForm.dateRange = []
  currentPage.value = 1
  fetchRecords()
}

// 页码变化
const handlePageChange = (page) => {
  currentPage.value = page
  fetchRecords()
}

// 每页条数变化
const handleSizeChange = (size) => {
  pageSize.value = size
  currentPage.value = 1
  fetchRecords()
}

// 格式化金额（添加符号和千位分隔符）
const formatAmount = (amount, type) => {
  const sign = type === 'income' ? '+' : '-'
  return sign + ' ¥ ' + amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',')
}

// 导入（模拟）
const handleImport = () => {
  ElMessage.info('导入功能开发中...')
}

// 导出（模拟）
const handleExport = () => {
  ElMessage.info('导出功能开发中...')
}

// 初始化
onMounted(() => {
  // 获取 URL 中的 account_id 参数
  const id = route.query.accountId || route.query.account_id
  if (id) {
    accountId.value = Number(id)
    fetchRecords()
  } else {
    ElMessage.warning('未指定账本 ID')
  }
})
</script>

<style scoped lang="scss">
.transactions-container {
  padding: 20px;

  .search-card {
    margin-bottom: 20px;

    .search-form {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
    }

    .action-buttons {
      display: flex;
      justify-content: flex-end;
      align-items: center;
      gap: 12px;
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
