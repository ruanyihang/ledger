<?php
namespace app\model;

use think\Model;

class User extends Model
{
    // 设置表名
    protected $table = 'user';

    // 设置主键
    protected $pk = 'user_id';

    // 关闭自动写入时间戳（因为字段名不标准）
    protected $autoWriteTimestamp = true;

    // 指定时间字段名
    protected $createTime = 'user_createtime';
    protected $updateTime = 'user_updatetime';
    protected $deleteTime = 'user_deltime';
}