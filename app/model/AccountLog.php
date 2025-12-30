<?php
namespace app\model;

use think\Model;

class AccountLog extends Model
{
    // 设置表名
    protected $table = 'account_log';

    // 设置主键
    protected $pk = 'log_id';

    // 关闭自动写入时间戳（因为字段名不标准）
    protected $autoWriteTimestamp = true;

    // 指定时间字段名
    protected $createTime = 'log_createtime';
    protected $updateTime = 'log_updatetime';
    protected $deleteTime = 'log_deltime';
}