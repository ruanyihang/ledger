<?php

namespace app\admin\controller;

use app\BaseController;
use think\App;
use think\captcha\facade\Captcha;
use think\facade\Session;

class Login extends BaseController
{

    // 显示登录页面（如果前端需要，可以返回HTML或JSON）
    public function index()
    {
        return dealReturn(function () {
            // 获取POST数据
            $admin_nickname = $this->request->param('admin_nickname');
            $admin_password = $this->request->param('admin_password');

            // 验证用户名和密码（这里假设你有一个用户模型，并且使用密码加密）
            // 假设你的用户模型是app\model\User
            $user = \app\model\Admin::where('admin_nickname', $admin_nickname)
                ->field('admin_id,admin_nickname,admin_password')->find();

            if (!$user) {
                throw_exception('用户不存在',1);
            }

            // 验证密码，假设数据库中存储的是加密后的密码
            if (!password_verify($admin_password, $user->admin_password)) {
                throw_exception('密码错误',2);
            }
            $captcha = $this->request->param('captcha');
            if( !captcha_check($captcha ))
            {
                throw_exception('验证码错误',2);
            }
            // 登录成功，设置session
            Session::set('admin_id', $user->admin_id);

            return $user;
        });
    }

    // 退出登录
    public function logout()
    {
        Session::clear();
        return json(['code' => 200, 'msg' => '退出成功']);
    }

    public function captcha(){
        return Captcha::create();
    }

}
