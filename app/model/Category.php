<?php
namespace app\model;

use think\Model;

class Category extends Model
{
    // 设置表名
    protected $table = 'category';

    // 设置主键
    protected $pk = 'category_id';

    // 关闭自动写入时间戳（因为字段名不标准）
    protected $autoWriteTimestamp = true;

    // 指定时间字段名
    protected $createTime = 'category_createtime';
    protected $updateTime = 'category_updatetime';
    protected $deleteTime = 'category_deltime';
}