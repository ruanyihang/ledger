import request from '../utils/request'

// 登录接口
export function login(data) {
  return request({
    url: '/admin/Login/login',
    method: 'post',
    data
  })
}

// 获取用户信息
export function getUserInfo() {
  return request({
    url: '/admin/Login/info',
    method: 'get'
  })
}

// 退出登录
export function logout() {
  return request({
    url: '/admin/Login/logout',
    method: 'post'
  })
}

// 获取验证码
export function getCaptcha() {
  return request({
    url: '/captcha',
    method: 'get'
  })
}
