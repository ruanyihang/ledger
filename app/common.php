<?php
// 应用公共文件
use think\facade\Session;

function dealReturn(callable $callback, string $successMsg = '操作成功', int $successCode = 0, int $errorCode = 1)
{
    try {
        // 执行匿名函数
        \think\facade\Db::startTrans();
        $data = $callback();
        \think\facade\Db::commit();

        // 返回统一格式
        return json([
            'data' => $data,
            'msg'  => $successMsg,
            'code' => $successCode
        ]);

    } catch (\Exception $e) {
        \think\facade\Db::rollback();
        // 捕获异常
        return json([
            'data' => null,
            'msg'  => $e->getMessage(),
            'code' => $errorCode
        ]);
    }
}
function throw_exception($message, $code = 1)
{
    throw new \Exception($message, $code);
}