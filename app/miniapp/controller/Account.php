<?php

namespace app\miniapp\controller;

use app\model\AccountLog;
use app\model\Category;
use think\Request;
class Account extends Common
{
    protected $admin_id;
    public function __construct(Request $request){
        $admin_info =  $this->check_login();
        $this->admin_id = $admin_info['user_id'];
        $this->request = $request;
    }

    public function findAccount(){
        return dealReturn(function(){
            $account_id = $this->request->param('account_id');
            return \app\model\Account::find($account_id);
        });
    }
    public function getAccountList(){
        return dealReturn(function(){

            return \app\model\Account::where('account_uid','=',$this->admin_id)->select()->toArray();
        });
    }

    //获取月份金额统计
    public function getMonthAccountCount(){
        return dealReturn(function(){
            $month = $this->request->post('month');
            $account_id = $this->request->post('account_id');

            $logs = AccountLog::where('log_aid','=',$account_id)
                ->join('category','category_id = log_cid')
                ->where('log_date','between',[$month.'-01',date('Y-m-d',strtotime($month.'-01 +1 month -1 day'))])
                ->select()->toArray();

            $day_detail = [];
            $category_detail = [];
            $total_income = 0;
            $total_expense = 0;
            $net_balance = 0;
            foreach($logs as $log){
                $d = date('j',strtotime($log['log_date']));
                if(!isset($day_detail[$d])){
                    $day_detail[$d] = 0;
                }
                if($log['category_type'] == 1){
                    $total_income += $log['log_amount'];
                    $day_detail[$d] += $log['log_amount'];
                    $net_balance += $log['log_amount'];
                }else{
                    $total_expense += $log['log_amount'];
                    $day_detail[$d] -= $log['log_amount'];
                    $net_balance -= $log['log_amount'];
                }
                if(!isset($category_detail[$log['category_id']])) {
                    $category_detail[$log['category_id']] = 0;
                }
                $category_detail[$log['category_id']] += $log['log_amount'];
            }
            $return_category_arr = [];
            $categorys = Category::where('category_uid','=',$this->admin_id)->select()->toArray();
            $category_arr = [];
            foreach($categorys as $category){
                $category_arr[$category['category_id']] = $category;
            }
            foreach($category_detail as $k=>$detail){
                if(!isset($category_arr[$k])){
                    continue;
                }
                $category = $category_arr[$k];
                $return_category_arr[] = [
                    'category_name' =>$category['category_name'],
                    'type'=>$category['category_type'],
                    'amount'=>$detail,
                ];
            }

            return [
                'account_id'=>$account_id,
                'year'=>date('Y',strtotime($month.'-01')),
                'month'=>date('m',strtotime($month.'-01')),
                'total_income'=>$total_income,
                'total_expense'=>$total_expense,
                'net_balance'=>$net_balance,
                'day_detail'=>$day_detail,
                'category_detail'=>$return_category_arr,
            ];
        });
    }

    public function addAccountLog(){
        return dealReturn(function(){
            $add_data = [
                'log_aid'     => $this->request->param('log_aid'),
                'log_cid'     => $this->request->param('log_cid'),
                'log_amount'  => $this->request->param('log_amount'),
                'log_remark'  => $this->request->param('log_remark'),
                'log_date'    => $this->request->param('log_date'),
            ];

            // 2. 定义验证规则
            $rules = [
                'log_aid'     => 'require|integer|gt:0', // 必填 + 整数 + 大于0（确保是有效的ID）
                'log_cid'     => 'require|integer|gt:0', // 必填 + 整数 + 大于0
                'log_amount'  => 'require|regex:/^\d+(\.\d{1,2})?$/', // 必填 + 金额格式（最多两位小数）
//                'log_remark'  => 'require', // 必填
                'log_date'    => 'require|dateFormat:Y-m-d', // 必填 + 匹配YYYY-mm-dd格式
            ];

            // 3. 定义验证提示信息（可选，但建议添加，提升用户体验）
            $message = [
                'log_aid.require'    => '关联ID（log_aid）不能为空',
                'log_aid.integer'    => '关联ID（log_aid）必须是数字',
                'log_aid.gt'         => '关联ID（log_aid）必须大于0',

                'log_cid.require'    => '分类ID（log_cid）不能为空',
                'log_cid.integer'    => '分类ID（log_cid）必须是数字',
                'log_cid.gt'         => '分类ID（log_cid）必须大于0',

                'log_amount.require' => '金额不能为空',
                'log_amount.regex'   => '金额格式错误，仅支持整数或最多两位小数',

                'log_remark.require' => '备注不能为空',

                'log_date.require'   => '日期不能为空',
                'log_date.dateFormat'=> '日期格式错误，请使用YYYY-mm-dd格式',
            ];

            // 4. 执行验证
            try {
                // 使用TP8的验证器进行数据验证
                validate()->check($add_data, $rules, $message);
                $category = Category::find($add_data['log_cid']);
                if(!$category){
                    throw_exception('未找到对应类型',2);
                }
                // 1 收入 2 支出
                $type = $category['category_type'];
                //修改对应账户金额
                $account = \app\model\Account::find($add_data['log_aid']);
                $amount = $account['account_amount'];
                if($type == 1){
                    $amount =$amount+$add_data['log_amount'];
                }else{
                    $amount =$amount-$add_data['log_amount'];
                }
                \app\model\Account::where('account_id','=',$account['account_id'])->update(['account_amount'=>$amount]);

                return AccountLog::insertGetId($add_data);
            } catch (\think\exception\ValidateException $e) {
                // 验证失败，返回错误信息
                throw_exception($e->getMessage(),2);
            }
        });
    }

    public function editAccountLog(){
        return dealReturn(function(){
            $edit_data = [
                'log_aid'     => $this->request->param('log_aid'),
                'log_cid'     => $this->request->param('log_cid'),
                'log_amount'  => $this->request->param('log_amount'),
                'log_remark'  => $this->request->param('log_remark'),
                'log_date'    => $this->request->param('log_date'),
            ];

            // 2. 定义验证规则
            $rules = [
                'log_aid'     => 'require|integer|gt:0', // 必填 + 整数 + 大于0（确保是有效的ID）
                'log_cid'     => 'require|integer|gt:0', // 必填 + 整数 + 大于0
                'log_amount'  => 'require|regex:/^\d+(\.\d{1,2})?$/', // 必填 + 金额格式（最多两位小数）
//                'log_remark'  => 'require', // 必填
                'log_date'    => 'require|dateFormat:Y-m-d', // 必填 + 匹配YYYY-mm-dd格式
            ];

            // 3. 定义验证提示信息（可选，但建议添加，提升用户体验）
            $message = [
                'log_aid.require'    => '关联ID（log_aid）不能为空',
                'log_aid.integer'    => '关联ID（log_aid）必须是数字',
                'log_aid.gt'         => '关联ID（log_aid）必须大于0',

                'log_cid.require'    => '分类ID（log_cid）不能为空',
                'log_cid.integer'    => '分类ID（log_cid）必须是数字',
                'log_cid.gt'         => '分类ID（log_cid）必须大于0',

                'log_amount.require' => '金额不能为空',
                'log_amount.regex'   => '金额格式错误，仅支持整数或最多两位小数',

                'log_remark.require' => '备注不能为空',

                'log_date.require'   => '日期不能为空',
                'log_date.dateFormat'=> '日期格式错误，请使用YYYY-mm-dd格式',
            ];

            // 4. 执行验证
            try {
                $log_id = $this->request->param('log_id');
                // 使用TP8的验证器进行数据验证
                validate()->check($edit_data, $rules, $message);
                $category = Category::find($edit_data['log_cid']);
                if(!$category){
                    throw_exception('未找到对应类型',2);
                }
                // 1 收入 2 支出
                $type = $category['category_type'];


                //修改对应账户金额
                $account = \app\model\Account::find($edit_data['log_aid']);
                $log = AccountLog::find($log_id);
                $amount = $account['account_amount'];
                if($type == 1){
                    $amount =$amount-$log['log_amount']+$edit_data['log_amount'];
                }else{
                    $amount =$amount+$log['log_amount']-$edit_data['log_amount'];
                }
                \app\model\Account::where('account_id','=',$account['account_id'])->update(['account_amount'=>$amount]);

                return AccountLog::where('log_id','=',$log_id)->update($edit_data);
            } catch (\think\exception\ValidateException $e) {
                // 验证失败，返回错误信息
                throw_exception($e->getMessage(),2);
            }
        });
    }


    public function findAccountLog(){
        return dealReturn(function(){
            $log_id = $this->request->param('log_id');

            return AccountLog::join('category','category_id = log_cid')->find($log_id);
        });
    }
    public function getAccountLogList(){
        return dealReturn(function(){
            $account_id = $this->request->param('account_id');
            $date = $this->request->param('date');

            return AccountLog::where('log_aid','=',$account_id)
                ->where('log_date','=',$date)
                ->join('category','category_id = log_cid')
                ->select()->toArray();
        });
    }

    public function delAccountLog(){
        return dealReturn(function(){
            $log_id = $this->request->param('log_id');
            return AccountLog::destroy($log_id);
        });
    }

    public function getCategory(){
        return dealReturn(function(){
            $user_id = $this->admin_id;

            $sr_categorys = Category::where('category_uid','=',$user_id)
                ->where('category_type','=',1)->select()->toArray();


            $zc_categorys = Category::where('category_uid','=',$user_id)
                ->where('category_type','=',2)->select()->toArray();

            return [
                'sr_categorys'=>$sr_categorys,
                'zc_categorys'=>$zc_categorys,
            ];
        });
    }
}