import { createRouter, createWebHistory } from 'vue-router'
import LoginView from '../views/LoginView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      redirect: '/login'
    },
    {
      path: '/login',
      name: 'login',
      component: LoginView
    },
    {
      path: '/dashboard',
      name: 'dashboard',
      component: () => import('../views/DashboardView.vue'),
      children: [
        {
          path: '/dashboard/users',
          name: 'userList',
          component: () => import('../views/UserList.vue')
        },
        {
          path: '/dashboard/accounts',
          name: 'accountList',
          component: () => import('../views/Account.vue')
        },
        {
          path: '/dashboard/reports',
          name: 'reports',
          component: () => import('../views/Reports.vue')
        },
        {
          path: '/dashboard/transactions',
          name: 'transactions',
          component: () => import('../views/Transactions.vue')
        }
        ]
    }
  ]
})

// 路由守卫（登录验证）
router.beforeEach((to, from, next) => {
  // const isLoggedIn = localStorage.getItem('admin_token') || sessionStorage.getItem('admin_token')

  // 如果未登录且访问的不是登录页，重定向到登录页
  // if (!isLoggedIn && to.name !== 'login') {
  //   next('/login')
  // }else if (isLoggedIn && to.name === 'login') {
  //   next('/dashboard')
  // }
  // else {
    next()
  // }
})

export default router
