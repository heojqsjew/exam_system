# 试卷保密传送系统

基于 PHP + MySQL 的试卷安全传输系统，采用 AES+RSA 混合加密技术保护试卷文件。

## 系统特点

- **混合加密技术**：使用 AES-256 加密文件内容，RSA-2048 加密 AES 密钥
- **三级权限管理**：出题教师、审批人员、下载人员
- **完整审批流程**：上传 → 审批 → 下载的完整工作流
- **操作日志记录**：记录所有下载行为，便于审计
- **安全可靠**：加密后的文件即使被截获也无法解密

## 系统要求

- PHP 7.0 或更高版本
- MySQL 5.6 或更高版本
- OpenSSL 扩展
- 足够的磁盘空间存储加密文件

## 安装步骤

### 1. 创建数据库

```sql
CREATE DATABASE exam_secure_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. 配置数据库

编辑 `config.php` 文件，修改数据库连接信息：

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '你的密码');
define('DB_NAME', 'exam_secure_system');
```

### 3. 设置目录权限

确保以下目录可写：

```bash
chmod 755 uploads/
chmod 755 keys/
```

### 4. 运行安装脚本

在浏览器中访问 `install.php`，系统将自动创建数据库表和默认用户。

### 5. 删除安装脚本

安装完成后，删除 `install.php` 文件：

```bash
rm install.php
```

## 默认账号

| 用户名 | 角色 | 密码 |
|--------|------|------|
| teacher1 | 出题教师 | 123456 |
| teacher2 | 出题教师 | 123456 |
| approver1 | 审批人员 | 123456 |
| approver2 | 审批人员 | 123456 |
| downloader1 | 下载人员 | 123456 |
| admin | 系统管理员 | 123456 |

## 使用流程

### 出题教师

1. 登录系统
2. 点击"上传试卷"
3. 选择文件并填写相关信息
4. 系统自动加密并保存
5. 在"我的试卷"中查看状态

### 审批人员

1. 登录系统
2. 查看"待审批"列表
3. 对试卷进行通过/拒绝操作
4. 可添加审批备注

### 下载人员

1. 登录系统
2. 查看"下载试卷"列表
3. 点击下载按钮
4. 系统自动解密并提供下载
5. 在"下载记录"中查看历史

## 加密原理

```
上传流程：
1. 生成随机 AES-256 密钥
2. 使用 AES-256-CBC 加密文件内容
3. 使用 RSA-2048 公钥加密 AES 密钥
4. 保存加密后的文件和加密后的密钥

下载流程：
1. 使用 RSA-2048 私钥解密 AES 密钥
2. 使用 AES-256-CBC 解密文件内容
3. 提供原始文件下载
```

## 文件结构

```
exam_system/
├── config.php          # 配置文件
├── database.sql        # 数据库结构
├── install.php         # 安装脚本
├── login.php           # 登录页面
├── logout.php          # 退出登录
├── index.php           # 系统首页
├── upload.php          # 上传试卷
├── my_files.php        # 我的试卷
├── pending.php         # 待审批
├── all_files.php       # 全部试卷
├── download.php        # 下载试卷
├── my_downloads.php    # 下载记录
├── includes/
│   └── Encryption.php  # 加密类
├── uploads/            # 加密文件存储目录
└── keys/               # RSA密钥存储目录
```

## 安全建议

1. **使用 HTTPS**：生产环境务必使用 HTTPS 协议
2. **保护私钥**：`keys/rsa_private.pem` 文件必须严格保护
3. **定期备份**：定期备份数据库和加密文件
4. **访问控制**：限制服务器目录的访问权限
5. **日志监控**：定期审查下载日志

## 技术栈

- **后端**：PHP 7.0+
- **数据库**：MySQL 5.6+
- **加密算法**：
  - AES-256-CBC（对称加密文件）
  - RSA-2048（非对称加密密钥）
- **前端**：原生 HTML/CSS/JavaScript

## 许可证

本项目仅供学习和研究使用。
