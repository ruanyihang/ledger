<?php
namespace app\model;

use think\Model;

class Admin extends Model
{
    // 设置表名
    protected $table = 'admin';

    // 设置主键
    protected $pk = 'admin_id';

    // 关闭自动写入时间戳（因为字段名不标准）
    protected $autoWriteTimestamp = true;

    // 指定时间字段名
    protected $createTime = 'admin_createtime';
    protected $updateTime = 'admin_updatetime';
    protected $deleteTime = 'admin_deltime';
}