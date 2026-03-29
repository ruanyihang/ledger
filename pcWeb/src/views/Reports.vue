<template>
  <div class="reports-container">
    <!-- 日期范围选择 -->
    <el-card class="search-card" shadow="never">
      <el-form :inline="true" class="search-form">
        <el-form-item label="统计时间">
          <el-date-picker
            v-model="dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            format="YYYY-MM-DD"
            value-format="YYYY-MM-DD"
            :clearable="false"
            @change="handleDateChange"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleDateChange" :loading="loading">查询</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <!-- 饼图卡片：收入类别与支出类别 -->
    <el-row :gutter="20">
      <el-col :span="12">
        <el-card class="chart-card" shadow="never">
          <template #header>
            <span>收入类别分布</span>
          </template>
          <div ref="incomeChartRef" class="chart" />
        </el-card>
      </el-col>
      <el-col :span="12">
        <el-card class="chart-card" shadow="never">
          <template #header>
            <span>支出类别分布</span>
          </template>
          <div ref="expenseChartRef" class="chart" />
        </el-card>
      </el-col>
    </el-row>

    <!-- 柱状图卡片：每日收支 -->
    <el-card class="chart-card full-width" shadow="never" style="margin-top: 20px;">
      <template #header>
        <span>每日收支趋势</span>
      </template>
      <div ref="dailyChartRef" class="chart" style="height: 400px;" />
    </el-card>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import * as echarts from 'echarts'
import axios from 'axios'
import { ElMessage } from 'element-plus'

const route = useRoute()

// 账本 ID（从路由获取）
const accountId = ref(null)

// 日期范围（默认最近7天）
const dateRange = ref([])
const loading = ref(false)

// 初始化日期范围为最近7天
const initDateRange = () => {
  const end = new Date()
  const start = new Date()
  start.setDate(start.getDate() - 6)
  dateRange.value = [
    start.toISOString().split('T')[0],
    end.toISOString().split('T')[0]
  ]
}
initDateRange()

// 图表实例
let incomeChart = null
let expenseChart = null
let dailyChart = null

// 图表 ref
const incomeChartRef = ref(null)
const expenseChartRef = ref(null)
const dailyChartRef = ref(null)

// 初始化图表
const initCharts = () => {
  if (!incomeChartRef.value || !expenseChartRef.value || !dailyChartRef.value) return

  incomeChart = echarts.init(incomeChartRef.value)
  expenseChart = echarts.init(expenseChartRef.value)
  dailyChart = echarts.init(dailyChartRef.value)
}

// 获取报表数据并更新图表
const fetchReportData = async () => {
  if (!accountId.value) {
    ElMessage.error('缺少账本ID')
    return
  }
  if (!dateRange.value || dateRange.value.length !== 2) return

  loading.value = true
  try {
    const params = {
      start_time: dateRange.value[0],
      end_time: dateRange.value[1],
      account_id: accountId.value
    }
    const res = await axios.get('/admin/User/getReport', { params })
    if (res.data.code === 0) {
      const data = res.data.data
      updateCharts(data)
    } else {
      ElMessage.error('获取报表失败：' + res.data.msg)
    }
  } catch (error) {
    console.error('请求失败', error)
    ElMessage.error('请求报表失败')
  } finally {
    loading.value = false
  }
}

// 更新所有图表数据
const updateCharts = (data) => {
  // 收入饼图
  const srCount = data.sr_count || []
  const incomeData = srCount.map(item => ({
    name: item.name,
    value: parseFloat(item.amount) || 0
  }))
  incomeChart.setOption({
    tooltip: { trigger: 'item', formatter: '{b}: {c}元 ({d}%)' },
    legend: { orient: 'vertical', left: 'left' },
    series: [
      {
        name: '收入',
        type: 'pie',
        radius: '50%',
        data: incomeData,
        emphasis: { itemStyle: { shadowBlur: 10, shadowOffsetX: 0, shadowColor: 'rgba(0,0,0,0.5)' } },
        label: { show: true, formatter: '{b}: {d}%' }
      }
    ]
  })

  // 支出饼图
  const zcCount = data.zc_count || []
  const expenseData = zcCount.map(item => ({
    name: item.name,
    value: parseFloat(item.amount) || 0
  }))
  expenseChart.setOption({
    tooltip: { trigger: 'item', formatter: '{b}: {c}元 ({d}%)' },
    legend: { orient: 'vertical', left: 'left' },
    series: [
      {
        name: '支出',
        type: 'pie',
        radius: '50%',
        data: expenseData,
        emphasis: { itemStyle: { shadowBlur: 10, shadowOffsetX: 0, shadowColor: 'rgba(0,0,0,0.5)' } },
        label: { show: true, formatter: '{b}: {d}%' }
      }
    ]
  })

  // 每日收支柱状图
  const dayCount = data.day_count || []
  // 按日期排序
  dayCount.sort((a, b) => a.date.localeCompare(b.date))
  const dates = dayCount.map(item => item.date)
  const incomeSeries = dayCount.map(item => parseFloat(item.sr_amount) || 0)
  const expenseSeries = dayCount.map(item => parseFloat(item.zc_amount) || 0)

  dailyChart.setOption({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    legend: { data: ['收入', '支出'] },
    xAxis: {
      type: 'category',
      data: dates,
      axisLabel: { rotate: dates.length > 7 ? 30 : 0 }
    },
    yAxis: { type: 'value', name: '金额 (元)' },
    series: [
      { name: '收入', type: 'bar', data: incomeSeries, color: '#67c23a' },
      { name: '支出', type: 'bar', data: expenseSeries, color: '#f56c6c' }
    ]
  })
}

// 日期变化处理
const handleDateChange = () => {
  fetchReportData()
}

// 窗口大小变化时调整图表
const handleResize = () => {
  incomeChart?.resize()
  expenseChart?.resize()
  dailyChart?.resize()
}

onMounted(() => {
  // 获取 accountId
  const id = route.query.accountId || route.query.account_id
  if (id) {
    accountId.value = Number(id)
    initCharts()
    fetchReportData()
  } else {
    ElMessage.error('未指定账本ID')
  }

  window.addEventListener('resize', handleResize)
})

onUnmounted(() => {
  window.removeEventListener('resize', handleResize)
  incomeChart?.dispose()
  expenseChart?.dispose()
  dailyChart?.dispose()
})
</script>

<style scoped lang="scss">
.reports-container {
  padding: 20px;

  .search-card {
    margin-bottom: 20px;
  }

  .chart-card {
    :deep(.el-card__header) {
      font-weight: bold;
      background-color: #f9fafc;
    }
  }

  .chart {
    width: 100%;
    height: 300px;
  }

  .full-width {
    width: 100%;
  }
}
</style>
