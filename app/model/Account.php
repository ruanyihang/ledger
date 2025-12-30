<?php
namespace app\model;

use think\Model;

class Account extends Model
{
    // 设置表名
    protected $table = 'account';

    // 设置主键
    protected $pk = 'account_id';

    // 关闭自动写入时间戳（因为字段名不标准）
    protected $autoWriteTimestamp = true;

    // 指定时间字段名
    protected $createTime = 'account_createtime';
    protected $updateTime = 'account_updatetime';
    protected $deleteTime = 'account_deltime';
}