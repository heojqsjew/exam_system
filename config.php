<?php
/**
 * 试卷保密传送系统 - 配置文件
 */

// 数据库配置
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'exam_secure_system');

// 系统配置
define('SITE_NAME', '试卷保密传送系统');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('KEYS_DIR', __DIR__ . '/keys/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB

// 用户角色定义
define('ROLE_TEACHER', 1);    // 出题教师
define('ROLE_APPROVER', 2);  // 审批人员
define('ROLE_DOWNLOADER', 3); // 下载人员

// 试卷状态定义
define('STATUS_PENDING', 0);   // 待审批
define('STATUS_APPROVED', 1);  // 已通过
define('STATUS_REJECTED', 2);  // 已拒绝

// 启动会话
session_start();

// 数据库连接类
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($this->connection->connect_error) {
            die("数据库连接失败: " . $this->connection->connect_error);
        }
        $this->connection->set_charset("utf8mb4");
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
}

// 获取数据库连接
function getDB() {
    return Database::getInstance()->getConnection();
}

// 检查用户是否登录
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// 检查用户角色
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] == $role;
}

// 要求登录
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// 要求特定角色
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        die('权限不足');
    }
}

// 获取角色名称
function getRoleName($role) {
    switch($role) {
        case ROLE_TEACHER: return '出题教师';
        case ROLE_APPROVER: return '审批人员';
        case ROLE_DOWNLOADER: return '下载人员';
        default: return '未知';
    }
}

// 获取状态名称
function getStatusName($status) {
    switch($status) {
        case STATUS_PENDING: return '<span class="status-pending">待审批</span>';
        case STATUS_APPROVED: return '<span class="status-approved">已通过</span>';
        case STATUS_REJECTED: return '<span class="status-rejected">已拒绝</span>';
        default: return '未知';
    }
}
?>
