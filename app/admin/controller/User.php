<?php

namespace app\admin\controller;

use app\model\AccountLog;
use think\Request;
class User extends Common
{
    protected $admin_id;
    public function __construct(){
        $this->admin_id = $this->check_login();
        $this->request = new Request();
    }


    public function getList(){
        return dealReturn(function () {
            $first_num = input('first_num');
            $num = input('num');
            $list = \app\model\User::limit($first_num,$num)->select()->toArray();
            $total = \app\model\User::count();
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
            $con = [];
            $con[] = ['log_aid','=',$account_id];
            if($start_time){
                $con[] = ['log_date','>=',$start_time];
            }
            if($end_time){
                $con[] = ['log_date','<=',$end_time];
            }
            $list = AccountLog::where($con)
                ->join('category','log_cid = category_id')
                ->limit($first_num,$num)->select()->toArray();
            $total = \app\model\AccountLog::where($con)->count();
            return [
                'list'=>$list,
                'total'=>$total
            ];
        });

    }
    public function getReport(){
        return dealReturn(function () {
            $account_id = input('account_id');
            $start_time = input('start_time');
            $end_time = input('end_time');


            if(!$account_id){
                throw_exception('请传入账本id',1002);
            }

            $con = [];
            $con[] = ['log_aid','=',$account_id];
            if($start_time){
                $con[] = ['log_date','>=',$start_time];
            }
            if($end_time){
                $con[] = ['log_date','<=',$end_time];
            }

            //类型 收入统计
            $sr_count = AccountLog::where($con)
                ->join('category','log_cid = category_id')
                ->where('category_type',1)
                ->field('category_name as name,sum(log_amount) as amount')
                ->group('category_name')
                ->select()->toArray();
            //类型 支出统计
            $zc_count = AccountLog::where($con)
                ->join('category','log_cid = category_id')
                ->where('category_type',2)
                ->field('category_name as name,sum(log_amount) as amount')
                ->group('category_name')
                ->select()->toArray();
            //日期 收入 支出
            $day_count = AccountLog::where($con)
                ->join('category', 'account_log.log_cid = category.category_id') // 补全表名前缀，避免字段冲突
                ->field([
                    'log_date as date', // 按分类名称分组，需包含在field中
                    // 统计category_type=1的金额总和，命名为amount_type1
                    'SUM(CASE WHEN category.category_type = 1 THEN log_amount ELSE 0 END) as sr_amount',
                    // 统计category_type=2的金额总和，命名为amount_type2
                    'SUM(CASE WHEN category.category_type = 2 THEN log_amount ELSE 0 END) as zc_amount'
                ])
                ->group('log_date') // 按分类名称分组
                ->select()
                ->toArray();

            return [
                'sr_count'=>$sr_count,
                'zc_count'=>$zc_count,
                'day_count'=>$day_count
            ];
        });
    }

}