-- 试卷保密传送系统 - 数据库结构

-- 创建数据库
CREATE DATABASE IF NOT EXISTS exam_secure_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE exam_secure_system;

-- 用户表
CREATE TABLE IF NOT EXISTS users (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- 试卷文件表
CREATE TABLE IF NOT EXISTS exam_files (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='试卷文件表';

-- 下载日志表
CREATE TABLE IF NOT EXISTS download_logs (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='下载日志表';

-- 系统密钥表 (存储系统RSA密钥对)
CREATE TABLE IF NOT EXISTS system_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    key_type ENUM('private', 'public') NOT NULL,
    key_content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统密钥表';

-- 插入默认用户
-- 密码: 123456 (使用password_hash加密)
INSERT INTO users (username, password, real_name, role, email) VALUES
('teacher1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '张老师', 1, 'teacher1@school.edu.cn'),
('teacher2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '李老师', 1, 'teacher2@school.edu.cn'),
('approver1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王主任', 2, 'approver1@school.edu.cn'),
('approver2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '赵主任', 2, 'approver2@school.edu.cn'),
('downloader1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '刘老师', 3, 'downloader1@school.edu.cn'),
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '系统管理员', 1, 'admin@school.edu.cn');
