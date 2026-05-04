<?php
require_once 'config.php';

// 清除所有会话数据
$_SESSION = array();

// 如果使用了会话cookie，删除它
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// 销毁会话
session_destroy();

// 重定向到登录页面
header('Location: login.php');
exit;
?>
