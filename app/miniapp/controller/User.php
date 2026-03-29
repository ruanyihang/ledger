<?php

namespace app\miniapp\controller;

use app\model\AccountLog;
use think\Request;
class User extends Common
{
    protected $admin_id;
    public function __construct(Request $request){
        $this->admin_id = $this->check_login();
        $this->request = $request;
    }


    public function getList(){
        return dealReturn(function () {
            $first_num = input('first_num');
            $num = input('num');
            $nickname = input('nickname');
            $con = [];
            if($nickname){
                $con[] = ['user_nickname','like',"%$nickname%"];
            }
            $list = \app\model\User::where($con)->limit($first_num,$num)->select()->toArray();
            $total = \app\model\User::where($con)->count();
            return [
                'list'=>$list,
                'total'=>$total
            ];
        });
    }

    public function getUserAccount(){
        return dealReturn(function () {
            $first_num = input('first_num');
            $num = input('num');
            $user_id = input('user_id');
            if(!$user_id){
                throw_exception('请传入用户id',1002);
            }
            $list = \app\model\Account::where('account_uid',$user_id)->limit($first_num,$num)->select()->toArray();
            $total = \app\model\Account::where('account_uid',$user_id)->count();
            return [
                'list'=>$list,
                'total'=>$total
            ];
        });
    }
    public function getAccountLog(){
        return dealReturn(function () {
           $first_num = input('first_num');
           $num = input('num');
           $account_id = input('account_id');
           $start_time = input('start_time');
           $end_time = input('end_time');
            if(!$account_id){
                throw_exception('请传入账本id',1002);
            }
            $list = AccountLog::where('log_aid',$account_id)->limit($first_num,$num)->select()->toArray();
            $total = \app\model\AccountLog::where('log_aid',$account_id)->count();
            return [
                'list'=>$list,
                'total'=>$total
            ];
        });

    }

}