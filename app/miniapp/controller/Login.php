<?php

namespace app\miniapp\controller;

use app\BaseController;
use app\model\Category;
use think\facade\Cache;
use think\facade\Config;
use think\facade\Db;
use Firebase\JWT\JWT;
use app\miniapp\logic\WxBizDataCrypt;
class Login extends Common
{
    public function loginByWechat()
    {
        return dealReturn(function(){
            $ip = $this->request->ip();
            $key = 'login_limit:' . $ip;

            $count = Cache::get($key, 0);
            if ($count >= 10) {
//                return ['code' => 429, 'message' => '操作过于频繁，请稍后再试'];
            }
            Cache::set($key, $count + 1, 3600);

            $params = $this->request->post();

            // 1. 参数验证（现在只需要 code 和用户基本信息）
            if (empty($params['code'])) {
                return json(['code' => 400, 'message' => '参数不完整']);
            }
            $nickName = $params['nickName'] ?? '';
            $avatarUrl = $params['avatarUrl'] ?? '';
            $gender = $params['gender'] ?? 0;

            // 2. 获取 session_key 和 openid
            $sessionInfo = $this->getSessionKey($params['code']);
            if (!$sessionInfo || empty($sessionInfo['openid'])) {
                return json(['code' => 401, 'message' => '获取session_key失败']);
            }

            $openid = $sessionInfo['openid'];
            $unionid = $sessionInfo['unionid'] ?? '';
            // 查询用户是否存在（根据 openid）
            $user = Db::name('user')->where('user_openid', $openid)->find();

            $now = time();

            if (!$user) {
                // 新用户注册（不需要手机号，直接插入）
                $userId = Db::name('user')->insertGetId([
                    'user_openid'   => $openid,
                    'user_unionid'  => $unionid,
                    'user_nickname' => $nickName,
                    'user_avatar'   => $avatarUrl,
                    'user_gender'   => $gender,
                    'user_createtime' => $now,
                    'user_updatetime' => $now,
                    'user_phone'=>''
                ]);
            } else {
                // 老用户更新信息（可更新昵称、头像）
                Db::name('user')->where('user_id', $user['user_id'])->update([
                    'user_nickname' => $nickName ?: $user['user_nickname'],
                    'user_avatar'   => $avatarUrl ?: $user['user_avatar'],
                    'user_gender'   => $gender,
                    'user_updatetime' => $now,
                ]);
                $userId = $user['user_id'];
            }

            // 4. 创建/获取默认账本（根据你的业务逻辑）
            $defaultAccountId = $this->ensureDefaultAccount($userId, $now);
            if ($defaultAccountId) {
                Db::name('user')->where('user_id', $userId)->update(['user_default_aid' => $defaultAccountId]);
            }


            // 5. 生成 JWT Token
            $token = $this->generateToken($userId, $user['user_phone'], $user['user_nickname'], $openid,$user['user_avatar']); // 无手机号

            // 6. 返回用户信息
            $userInfo = Db::name('user')->where('user_id', $userId)
                ->field('user_id, user_nickname, user_avatar, user_gender, user_default_aid, user_createtime')
                ->find();

            return [
                'token' => $token,
                'user_info' => $userInfo,
                'is_new_user' => !$user
            ];

        });
    }
    /**
     * 获取微信 session_key
     */
    private function getSessionKey($code)
    {
        $appid = env('WX_MINI_APPID');
        $secret = env('WX_MINI_SECRET');

        $url = "https://api.weixin.qq.com/sns/jscode2session?appid={$appid}&secret={$secret}&js_code={$code}&grant_type=authorization_code";

        $response = file_get_contents($url);
        $data = json_decode($response, true);

        if (isset($data['errcode']) && $data['errcode'] != 0) {
            // 记录错误日志
            \think\facade\Log::error('微信登录失败：' . json_encode($data));
            return false;
        }

        return [
            'openid' => $data['openid'] ?? '',
            'session_key' => $data['session_key'] ?? '',
            'unionid' => $data['unionid'] ?? ''
        ];
    }

    /**
     * 解密手机号
     */
    private function decryptPhoneNumber($encryptedData, $iv, $sessionKey)
    {

        $appid = env('WX_MINI_APPID');
        $pc = new WXBizDataCrypt($appid, $sessionKey);
        $errCode = $pc->decryptData($encryptedData, $iv, $data);

        if ($errCode == 0) {
            return json_decode($data, true);
        }

        \think\facade\Log::error('解密手机号失败，错误码：' . $errCode);
        return [];
    }

    /**
     * 注册新用户
     */
    private function registerNewUser($phone, $openid, $unionid, $timestamp)
    {
        $userData = [
            'user_phone' => $phone,
            'user_openid' => $openid,
            'user_unionid' => $unionid,
            'user_lasttime' => $timestamp,
            'user_createtime' => $timestamp,
            'user_updatetime' => $timestamp,
            'user_status' => 1
        ];

        $userId = Db::name('user')->insertGetId($userData);

        // 记录注册日志
        \think\facade\Log::info('新用户注册', [
            'user_id' => $userId,
            'phone' => $phone,
            'openid' => $openid
        ]);

        return $userId;
    }

    /**
     * 更新现有用户
     */
    private function updateExistingUser($user, $phone, $openid, $unionid, $timestamp)
    {
        $updateData = [
            'user_lasttime' => $timestamp,
            'user_updatetime' => $timestamp
        ];

        // 如果手机号或openid不同，更新
        if ($user['user_phone'] != $phone) {
            $updateData['user_phone'] = $phone;
        }

        if ($user['user_openid'] != $openid) {
            $updateData['user_openid'] = $openid;
        }

        if (!empty($unionid) && $user['user_unionid'] != $unionid) {
            $updateData['user_unionid'] = $unionid;
        }

        Db::name('user')
            ->where('user_id', $user['user_id'])
            ->update($updateData);

        return $user['user_id'];
    }

    /**
     * 确保用户有默认账本
     */
    private function ensureDefaultAccount($userId, $timestamp)
    {
        // 先查询是否已有默认账本
        $defaultAccount = Db::name('account')
            ->where('account_uid', $userId)
            ->order('account_createtime ASC')
            ->find();

        if ($defaultAccount) {
            return $defaultAccount['account_id'];
        }

        // 创建默认账本
        $accountData = [
            'account_name' => '我的账本',
            'account_uid' => $userId,
            'account_amount' => 0.00,
            'account_createtime' => $timestamp,
            'account_updatetime' => $timestamp
        ];

        return Db::name('account')->insertGetId($accountData);
    }

    /**
     * 生成 JWT Token
     */
    private function generateToken($userId, $phone,$nickname, $openid,$img='')
    {
        $secret = env('JWT_SECRET');
        $payload = [
            'user_id' => $userId,
            'phone' => $phone,
            'openid' => $openid,
            'nickname' => $nickname,
            'img'=>$img,
            'iat' => time(), // 签发时间
            'exp' => time() + (365 * 24 * 3600) // 7天过期
        ];

        return JWT::encode($payload, $secret, 'HS256');
    }
    /**
     * 验证Token中间件（供其他接口使用）
     */
    public static function verifyToken($token)
    {
        try {
            $secret = env('JWT_SECRET');
            $decoded = JWT::decode($token, new \Firebase\JWT\Key($secret, 'HS256'));
            return (array) $decoded;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getInfo(){
        return dealReturn(function(){
            $admin_info =  $this->check_login();

            return $admin_info;
        });
    }
    public function editInfo(){
        return dealReturn(function(){
            $admin_info =  $this->check_login();
            $user_id = $admin_info['user_id'];
            $password = $this->request->post('password');
            $updatedata = [
                'user_phone'=>$this->request->post('phone'),
                'user_nickname'=>$this->request->post('nickname'),
                'user_updatetime'=>time()
            ];
            if($password){
                $updatedata['user_password'] = md5($user_id.'_'.$password);
            }

            \app\model\User::where('user_id', $user_id)
                ->update($updatedata);
            $user = \app\model\User::find($user_id);
            return $this->generateToken($user_id, $user['user_phone'],$user['user_nickname'], $user['user_openid'],$img='');
        });
    }

    public function getCategoryList(){
        return dealReturn(function(){
            $admin_info =  $this->check_login();
            $user_id = $admin_info['user_id'];
            return Category::where('category_uid', $user_id)->order('category_id')->select()->toArray();
        });
    }

    public function addCategory(){
        return dealReturn(function(){
            $admin_info =  $this->check_login();
            $user_id = $admin_info['user_id'];
            return Category::insertGetId([
                'category_name'=>$this->request->post('category_name'),
                'category_uid'=>$user_id,
                'category_type'=>$this->request->post('category_type'),
                'category_createtime'=>time(),
                'category_updatetime'=>time()
            ]);
        });
    }

    public function editCategory(){
        return dealReturn(function(){
            $admin_info =  $this->check_login();
            $category_id = $this->request->post('category_id');
            return Category::where('category_id', $category_id)->update([
                'category_name'=>$this->request->post('category_name'),
                'category_type'=>$this->request->post('category_type'),
                'category_updatetime'=>time()
            ]);
        });
    }

    public function getAccountList(){
        return dealReturn(function(){
            $admin_info =  $this->check_login();
            $user_id = $admin_info['user_id'];
            return \app\model\Account::where('account_uid', $user_id)->order('account_id')->select()->toArray();
        });
    }

    public function addAccount(){
        return dealReturn(function(){
            $admin_info =  $this->check_login();
            $user_id = $admin_info['user_id'];
            return \app\model\Account::insertGetId([
                'account_name'=>$this->request->post('account_name'),
                'account_uid'=>$user_id,
                'account_amount'=>0,
                'account_createtime'=>time(),
                'account_updatetime'=>time()
            ]);
        });
    }

    public function editAccount(){
        return dealReturn(function(){
            $admin_info =  $this->check_login();
            $account_id = $this->request->post('account_id');
            return \app\model\Account::where('account_id','=',$account_id)->update([
                'account_name'=>$this->request->post('account_name'),
                'account_amount'=>$this->request->post('account_amount'),
                'account_updatetime'=>time()
            ]);
        });
    }

}
