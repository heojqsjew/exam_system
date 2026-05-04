<?php
require_once 'config.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

// 根据不同角色获取统计数据
$stats = array();

if (hasRole(ROLE_TEACHER)) {
    // 出题教师统计
    $result = $db->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as rejected
    FROM exam_files WHERE uploader_id = $userId");
    $stats = $result->fetch_assoc();
} elseif (hasRole(ROLE_APPROVER)) {
    // 审批人员统计
    $result = $db->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as rejected
    FROM exam_files");
    $stats = $result->fetch_assoc();
} elseif (hasRole(ROLE_DOWNLOADER)) {
    // 下载人员统计
    $result = $db->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as available
    FROM exam_files");
    $stats = $result->fetch_assoc();
    
    // 我的下载次数
    $result2 = $db->query("SELECT COUNT(*) as my_downloads FROM download_logs WHERE downloader_id = $userId");
    $downloadStats = $result2->fetch_assoc();
    $stats['my_downloads'] = $downloadStats['my_downloads'];
}

// 获取最近上传的试卷
$recentFiles = array();
if (hasRole(ROLE_TEACHER)) {
    $result = $db->query("SELECT f.*, u.real_name as approver_name 
        FROM exam_files f 
        LEFT JOIN users u ON f.approver_id = u.id 
        WHERE f.uploader_id = $userId 
        ORDER BY f.created_at DESC LIMIT 5");
} elseif (hasRole(ROLE_APPROVER)) {
    $result = $db->query("SELECT f.*, u.real_name as uploader_name, u2.real_name as approver_name 
        FROM exam_files f 
        JOIN users u ON f.uploader_id = u.id 
        LEFT JOIN users u2 ON f.approver_id = u2.id 
        ORDER BY f.created_at DESC LIMIT 5");
} else {
    $result = $db->query("SELECT f.*, u.real_name as uploader_name 
        FROM exam_files f 
        JOIN users u ON f.uploader_id = u.id 
        WHERE f.status = 1 
        ORDER BY f.created_at DESC LIMIT 5");
}
while ($row = $result->fetch_assoc()) {
    $recentFiles[] = $row;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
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
        }
        
        /* 顶部导航 */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 60px;
        }
        
        .navbar-brand {
            font-size: 20px;
            font-weight: bold;
        }
        
        .navbar-menu {
            display: flex;
            gap: 30px;
        }
        
        .navbar-menu a {
            color: white;
            text-decoration: none;
            font-size: 14px;
            opacity: 0.9;
            transition: opacity 0.3s;
        }
        
        .navbar-menu a:hover {
            opacity: 1;
        }
        
        .navbar-user {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 14px;
        }
        
        .navbar-user a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
        }
        
        .navbar-user a:hover {
            opacity: 1;
        }
        
        /* 主内容区 */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }
        
        /* 欢迎区域 */
        .welcome-section {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .welcome-section h1 {
            color: #333;
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .welcome-section p {
            color: #666;
            font-size: 14px;
        }
        
        .role-badge {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-left: 10px;
        }
        
        /* 统计卡片 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-card-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .stat-card-icon.blue { background: #e3f2fd; }
        .stat-card-icon.green { background: #e8f5e9; }
        .stat-card-icon.orange { background: #fff3e0; }
        .stat-card-icon.red { background: #ffebee; }
        .stat-card-icon.purple { background: #f3e5f5; }
        
        .stat-card-value {
            font-size: 32px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-card-label {
            color: #666;
            font-size: 14px;
        }
        
        /* 功能按钮 */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .btn-secondary:hover {
            background: #667eea;
            color: white;
        }
        
        /* 表格样式 */
        .content-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .content-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .content-card-title {
            font-size: 18px;
            color: #333;
        }
        
        .content-card-more {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            color: #666;
            font-weight: 500;
            font-size: 13px;
            text-transform: uppercase;
        }
        
        td {
            color: #333;
            font-size: 14px;
        }
        
        tr:hover {
            background: #f9f9f9;
        }
        
        .status-pending { color: #ff9800; }
        .status-approved { color: #4caf50; }
        .status-rejected { color: #f44336; }
        
        .file-size {
            color: #888;
            font-size: 13px;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #888;
        }
        
        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand">&#128274; <?php echo SITE_NAME; ?></div>
            <div class="navbar-menu">
                <a href="index.php">首页</a>
                <?php if (hasRole(ROLE_TEACHER)): ?>
                <a href="upload.php">上传试卷</a>
                <a href="my_files.php">我的试卷</a>
                <?php endif; ?>
                <?php if (hasRole(ROLE_APPROVER)): ?>
                <a href="pending.php">待审批</a>
                <a href="all_files.php">全部试卷</a>
                <?php endif; ?>
                <?php if (hasRole(ROLE_DOWNLOADER)): ?>
                <a href="download.php">下载试卷</a>
                <a href="my_downloads.php">下载记录</a>
                <?php endif; ?>
            </div>
            <div class="navbar-user">
                <span><?php echo $_SESSION['real_name']; ?> (<?php echo getRoleName($_SESSION['user_role']); ?>)</span>
                <a href="logout.php">退出</a>
            </div>
        </div>
    </nav>
    
    <div class="main-container">
        <!-- 欢迎区域 -->
        <div class="welcome-section">
            <h1>
                欢迎，<?php echo $_SESSION['real_name']; ?>！
                <span class="role-badge"><?php echo getRoleName($_SESSION['user_role']); ?></span>
            </h1>
            <p>试卷保密传送系统采用 AES+RSA 混合加密技术，确保试卷传输过程的安全性。</p>
        </div>
        
        <!-- 统计卡片 -->
        <div class="stats-grid">
            <?php if (hasRole(ROLE_TEACHER)): ?>
            <div class="stat-card">
                <div class="stat-card-icon blue">&#128196;</div>
                <div class="stat-card-value"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-card-label">我的试卷总数</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon orange">&#9203;</div>
                <div class="stat-card-value"><?php echo $stats['pending'] ?? 0; ?></div>
                <div class="stat-card-label">待审批</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon green">&#9989;</div>
                <div class="stat-card-value"><?php echo $stats['approved'] ?? 0; ?></div>
                <div class="stat-card-label">已通过</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon red">&#10060;</div>
                <div class="stat-card-value"><?php echo $stats['rejected'] ?? 0; ?></div>
                <div class="stat-card-label">已拒绝</div>
            </div>
            <?php elseif (hasRole(ROLE_APPROVER)): ?>
            <div class="stat-card">
                <div class="stat-card-icon blue">&#128196;</div>
                <div class="stat-card-value"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-card-label">试卷总数</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon orange">&#9203;</div>
                <div class="stat-card-value"><?php echo $stats['pending'] ?? 0; ?></div>
                <div class="stat-card-label">待审批</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon green">&#9989;</div>
                <div class="stat-card-value"><?php echo $stats['approved'] ?? 0; ?></div>
                <div class="stat-card-label">已通过</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon red">&#10060;</div>
                <div class="stat-card-value"><?php echo $stats['rejected'] ?? 0; ?></div>
                <div class="stat-card-label">已拒绝</div>
            </div>
            <?php elseif (hasRole(ROLE_DOWNLOADER)): ?>
            <div class="stat-card">
                <div class="stat-card-icon blue">&#128196;</div>
                <div class="stat-card-value"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-card-label">试卷总数</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon green">&#9989;</div>
                <div class="stat-card-value"><?php echo $stats['available'] ?? 0; ?></div>
                <div class="stat-card-label">可下载</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon purple">&#128229;</div>
                <div class="stat-card-value"><?php echo $stats['my_downloads'] ?? 0; ?></div>
                <div class="stat-card-label">我的下载次数</div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- 快捷操作 -->
        <div class="action-buttons">
            <?php if (hasRole(ROLE_TEACHER)): ?>
            <a href="upload.php" class="btn btn-primary">&#128316; 上传新试卷</a>
            <a href="my_files.php" class="btn btn-secondary">&#128196; 查看我的试卷</a>
            <?php endif; ?>
            <?php if (hasRole(ROLE_APPROVER)): ?>
            <a href="pending.php" class="btn btn-primary">&#9203; 待审批试卷</a>
            <a href="all_files.php" class="btn btn-secondary">&#128196; 全部试卷</a>
            <?php endif; ?>
            <?php if (hasRole(ROLE_DOWNLOADER)): ?>
            <a href="download.php" class="btn btn-primary">&#128229; 下载试卷</a>
            <a href="my_downloads.php" class="btn btn-secondary">&#128463; 下载记录</a>
            <?php endif; ?>
        </div>
        
        <!-- 最近试卷 -->
        <div class="content-card">
            <div class="content-card-header">
                <h2 class="content-card-title">最近上传的试卷</h2>
                <?php if (hasRole(ROLE_TEACHER)): ?>
                <a href="my_files.php" class="content-card-more">查看全部 &rarr;</a>
                <?php elseif (hasRole(ROLE_APPROVER)): ?>
                <a href="all_files.php" class="content-card-more">查看全部 &rarr;</a>
                <?php endif; ?>
            </div>
            
            <?php if (empty($recentFiles)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">&#128196;</div>
                <p>暂无试卷记录</p>
            </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>文件名</th>
                        <th>科目</th>
                        <th>大小</th>
                        <th>上传时间</th>
                        <th>状态</th>
                        <?php if (hasRole(ROLE_APPROVER)): ?>
                        <th>上传人</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentFiles as $file): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($file['file_name']); ?></td>
                        <td><?php echo htmlspecialchars($file['subject'] ?? '-'); ?></td>
                        <td class="file-size"><?php echo number_format($file['file_size'] / 1024, 2); ?> KB</td>
                        <td><?php echo date('Y-m-d H:i', strtotime($file['created_at'])); ?></td>
                        <td><?php echo getStatusName($file['status']); ?></td>
                        <?php if (hasRole(ROLE_APPROVER)): ?>
                        <td><?php echo htmlspecialchars($file['uploader_name'] ?? '-'); ?></td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
