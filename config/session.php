<?php
// +----------------------------------------------------------------------
// | 会话设置
// +----------------------------------------------------------------------

return [
    // session name
    'name'           => 'PHPSESSID',
    // SESSION_ID的提交变量,解决flash上传跨域
    'var_session_id' => '',
    // 驱动方式 支持file cache
    'type'           => 'file',
    // 存储连接标识 当type使用cache的时候有效
    'store'          => null,
    // 过期时间
    'expire'         => 3600*24*365,
    // 前缀
    'prefix'         => '',
    // 安全传输（仅HTTP）
    'secure'         => false,
    // 仅HTTP访问
    'httponly'       => true,
    // 同域设置（可以设置Lax、Strict、None）
    'samesite'       => 'Lax',
];