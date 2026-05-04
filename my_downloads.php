<?php
require_once 'config.php';
requireRole(ROLE_DOWNLOADER);

$db = getDB();
$userId = $_SESSION['user_id'];

// 获取下载记录
$result = $db->query("SELECT l.*, f.file_name, f.subject, f.exam_date, u.real_name as uploader_name 
    FROM download_logs l 
    JOIN exam_files f ON l.file_id = f.id 
    JOIN users u ON f.uploader_id = u.id 
    WHERE l.downloader_id = $userId 
    ORDER BY l.download_time DESC");

$downloads = array();
while ($row = $result->fetch_assoc()) {
    $downloads[] = $row;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>下载记录 - <?php echo SITE_NAME; ?></title>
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
        
        .navbar-brand a {
            color: white;
            text-decoration: none;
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
        }
        
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .page-header h1 {
            color: #333;
            font-size: 24px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        /* 统计 */
        .stat-bar {
            background: white;
            border-radius: 10px;
            padding: 20px 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            gap: 40px;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .stat-item-value {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-item-label {
            color: #666;
            font-size: 14px;
        }
        
        /* 内容卡片 */
        .content-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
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
            background: #f8f9fa;
            color: #666;
            font-weight: 500;
            font-size: 13px;
        }
        
        td {
            color: #333;
            font-size: 14px;
        }
        
        tr:hover {
            background: #f9f9f9;
        }
        
        .file-name {
            font-weight: 500;
        }
        
        .file-meta {
            color: #666;
            font-size: 12px;
            margin-top: 3px;
        }
        
        .uploader-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .uploader-avatar {
            width: 28px;
            height: 28px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
        }
        
        .download-time {
            color: #666;
            font-size: 13px;
        }
        
        .ip-address {
            color: #888;
            font-size: 12px;
            font-family: monospace;
        }
        
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #888;
        }
        
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: #333;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand"><a href="index.php">&#128274; <?php echo SITE_NAME; ?></a></div>
            <div class="navbar-menu">
                <a href="index.php">首页</a>
                <a href="download.php">下载试卷</a>
                <a href="my_downloads.php">下载记录</a>
            </div>
            <div class="navbar-user">
                <span><?php echo $_SESSION['real_name']; ?></span>
                <a href="logout.php">退出</a>
            </div>
        </div>
    </nav>
    
    <div class="main-container">
        <div class="page-header">
            <h1>我的下载记录</h1>
            <a href="download.php" class="btn btn-primary">&#128229; 去下载试卷</a>
        </div>
        
        <div class="stat-bar">
            <div class="stat-item">
                <div class="stat-item-value"><?php echo count($downloads); ?></div>
                <div class="stat-item-label">总下载次数</div>
            </div>
            <div class="stat-item">
                <div class="stat-item-value"><?php echo count(array_unique(array_column($downloads, 'file_id'))); ?></div>
                <div class="stat-item-label">下载文件数</div>
            </div>
        </div>
        
        <div class="content-card">
            <?php if (empty($downloads)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">&#128463;</div>
                <h3>暂无下载记录</h3>
                <p>您还没有下载过任何试卷</p>
            </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>文件信息</th>
                        <th>科目</th>
                        <th>上传人</th>
                        <th>下载时间</th>
                        <th>IP地址</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($downloads as $download): ?>
                    <tr>
                        <td>
                            <div class="file-name"><?php echo htmlspecialchars($download['file_name']); ?></div>
                            <?php if ($download['subject']): ?>
                            <div class="file-meta"><?php echo htmlspecialchars($download['subject']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($download['subject'] ?? '-'); ?></td>
                        <td>
                            <div class="uploader-info">
                                <div class="uploader-avatar"><?php echo mb_substr($download['uploader_name'], 0, 1); ?></div>
                                <span><?php echo htmlspecialchars($download['uploader_name']); ?></span>
                            </div>
                        </td>
                        <td class="download-time"><?php echo date('Y-m-d H:i:s', strtotime($download['download_time'])); ?></td>
                        <td class="ip-address"><?php echo htmlspecialchars($download['ip_address'] ?? '-'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
