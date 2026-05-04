<?php
/**
 * 试卷保密传送系统 - 安装脚本
 * 
 * 使用方法：
 * 1. 创建数据库 exam_secure_system
 * 2. 修改 config.php 中的数据库配置
 * 3. 访问 install.php 完成安装
 */

require_once 'config.php';

$message = '';
$error = '';

try {
    $db = getDB();
    
    // 创建用户表
    $db->query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE COMMENT '用户名',
        password VARCHAR(255) NOT NULL COMMENT '密码哈希',
        real_name VARCHAR(50) NOT NULL COMMENT '真实姓名',
        role TINYINT NOT NULL DEFAULT 1 COMMENT '角色:1出题教师,2审批人员,3下载人员',
        email VARCHAR(100) COMMENT '邮箱',
        phone VARCHAR(20) COMMENT '电话',
        is_active TINYINT DEFAULT 1 COMMENT '是否启用',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_role (role),
        INDEX idx_username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表'");
    
    // 创建试卷文件表
    $db->query("CREATE TABLE IF NOT EXISTS exam_files (
        id INT AUTO_INCREMENT PRIMARY KEY,
        file_name VARCHAR(255) NOT NULL COMMENT '原始文件名',
        file_size INT NOT NULL COMMENT '文件大小(字节)',
        file_type VARCHAR(100) COMMENT '文件类型',
        encrypted_path VARCHAR(500) NOT NULL COMMENT '加密文件存储路径',
        encrypted_key TEXT NOT NULL COMMENT 'RSA加密的AES密钥',
        aes_iv VARCHAR(64) NOT NULL COMMENT 'AES初始化向量',
        description TEXT COMMENT '试卷描述',
        uploader_id INT NOT NULL COMMENT '上传者ID',
        subject VARCHAR(100) COMMENT '科目',
        exam_date DATE COMMENT '考试日期',
        status TINYINT DEFAULT 0 COMMENT '状态:0待审批,1已通过,2已拒绝',
        approver_id INT COMMENT '审批人ID',
        approve_time DATETIME COMMENT '审批时间',
        approve_remark TEXT COMMENT '审批备注',
        download_count INT DEFAULT 0 COMMENT '下载次数',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (uploader_id) REFERENCES users(id),
        FOREIGN KEY (approver_id) REFERENCES users(id),
        INDEX idx_status (status),
        INDEX idx_uploader (uploader_id),
        INDEX idx_exam_date (exam_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='试卷文件表'");
    
    // 创建下载日志表
    $db->query("CREATE TABLE IF NOT EXISTS download_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        file_id INT NOT NULL COMMENT '文件ID',
        downloader_id INT NOT NULL COMMENT '下载者ID',
        download_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ip_address VARCHAR(45) COMMENT 'IP地址',
        user_agent TEXT COMMENT '用户代理',
        FOREIGN KEY (file_id) REFERENCES exam_files(id),
        FOREIGN KEY (downloader_id) REFERENCES users(id),
        INDEX idx_file_id (file_id),
        INDEX idx_downloader (downloader_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='下载日志表'");
    
    // 检查是否已有用户
    $result = $db->query("SELECT COUNT(*) as count FROM users");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        // 插入默认用户 (密码: 123456)
        $passwordHash = password_hash('123456', PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("INSERT INTO users (username, password, real_name, role, email) VALUES 
            ('teacher1', ?, '张老师', 1, 'teacher1@school.edu.cn'),
            ('teacher2', ?, '李老师', 1, 'teacher2@school.edu.cn'),
            ('approver1', ?, '王主任', 2, 'approver1@school.edu.cn'),
            ('approver2', ?, '赵主任', 2, 'approver2@school.edu.cn'),
            ('downloader1', ?, '刘老师', 3, 'downloader1@school.edu.cn'),
            ('admin', ?, '系统管理员', 1, 'admin@school.edu.cn')");
        
        $stmt->bind_param("ssssss", $passwordHash, $passwordHash, $passwordHash, $passwordHash, $passwordHash, $passwordHash);
        $stmt->execute();
        
        $message = '数据库表创建成功！默认用户已创建。';
    } else {
        $message = '数据库表已存在，无需重复安装。';
    }
    
    // 生成RSA密钥对
    if (!file_exists(KEYS_DIR . 'rsa_private.pem') || !file_exists(KEYS_DIR . 'rsa_public.pem')) {
        require_once 'includes/Encryption.php';
        $encryption = new Encryption();
        $message .= ' RSA密钥对已生成。';
    }
    
    // 检查目录权限
    if (!is_writable(UPLOAD_DIR)) {
        $error = '警告：uploads 目录不可写，请设置权限为 755 或 777';
    }
    if (!is_writable(KEYS_DIR)) {
        $error = '警告：keys 目录不可写，请设置权限为 755 或 777';
    }
    
} catch (Exception $e) {
    $error = '安装失败：' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系统安装 - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Microsoft YaHei', Arial, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .install-container {
            background: white;
            border-radius: 10px;
            padding: 40px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            max-width: 600px;
            width: 100%;
        }
        
        .install-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .install-header h1 {
            color: #333;
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .install-header p {
            color: #666;
            font-size: 14px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        
        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        
        .info-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .info-section h3 {
            color: #333;
            font-size: 16px;
            margin-bottom: 15px;
        }
        
        .info-section table {
            width: 100%;
            font-size: 14px;
        }
        
        .info-section td {
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .info-section td:first-child {
            color: #666;
            width: 100px;
        }
        
        .info-section tr:last-child td {
            border-bottom: none;
        }
        
        .btn {
            display: block;
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .warning {
            background: #fff3e0;
            border-left: 4px solid #ff9800;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #e65100;
        }
        
        .warning strong {
            display: block;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="install-container">
        <div class="install-header">
            <h1>&#128274; <?php echo SITE_NAME; ?></h1>
            <p>系统安装向导</p>
        </div>
        
        <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="warning">
            <strong>&#9888; 安全提示</strong>
            安装完成后，请删除 install.php 文件以确保系统安全。
        </div>
        
        <div class="info-section">
            <h3>默认测试账号</h3>
            <table>
                <tr>
                    <td>teacher1</td>
                    <td>出题教师 (密码: 123456)</td>
                </tr>
                <tr>
                    <td>approver1</td>
                    <td>审批人员 (密码: 123456)</td>
                </tr>
                <tr>
                    <td>downloader1</td>
                    <td>下载人员 (密码: 123456)</td>
                </tr>
            </table>
        </div>
        
        <a href="login.php" class="btn">前往登录页面</a>
    </div>
</body>
</html>
