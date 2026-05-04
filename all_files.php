<?php
require_once 'config.php';
requireRole(ROLE_APPROVER);

$db = getDB();

// 获取筛选参数
$status = isset($_GET['status']) ? intval($_GET['status']) : -1;
$search = trim($_GET['search'] ?? '');

// 构建查询
$sql = "SELECT f.*, u.real_name as uploader_name, u2.real_name as approver_name 
        FROM exam_files f 
        JOIN users u ON f.uploader_id = u.id 
        LEFT JOIN users u2 ON f.approver_id = u2.id 
        WHERE 1=1";
$params = array();
$types = "";

if ($status >= 0) {
    $sql .= " AND f.status = ?";
    $params[] = $status;
    $types .= "i";
}

if ($search) {
    $sql .= " AND (f.file_name LIKE ? OR f.subject LIKE ? OR u.real_name LIKE ?)";
    $searchLike = "%$search%";
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
    $types .= "sss";
}

$sql .= " ORDER BY f.created_at DESC";

$stmt = $db->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$files = array();
while ($row = $result->fetch_assoc()) {
    $files[] = $row;
}

// 获取统计
$statsResult = $db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as rejected
FROM exam_files");
$stats = $statsResult->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>全部试卷 - <?php echo SITE_NAME; ?></title>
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
            margin-bottom: 25px;
        }
        
        .page-header h1 {
            color: #333;
            font-size: 24px;
        }
        
        /* 筛选栏 */
        .filter-bar {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-tabs {
            display: flex;
            gap: 10px;
        }
        
        .filter-tab {
            padding: 8px 16px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 13px;
            color: #666;
            background: #f5f5f5;
            transition: all 0.3s;
        }
        
        .filter-tab:hover,
        .filter-tab.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .filter-tab .count {
            background: rgba(255,255,255,0.3);
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: 5px;
            font-size: 11px;
        }
        
        .search-box {
            display: flex;
            margin-left: auto;
        }
        
        .search-box input {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px 0 0 8px;
            font-size: 14px;
            width: 250px;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .search-box button {
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 0 8px 8px 0;
            cursor: pointer;
        }
        
        /* 表格 */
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
            color: #333;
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
        
        .file-size {
            color: #888;
            font-size: 13px;
        }
        
        .status-pending { 
            color: #ff9800; 
            background: #fff3e0;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
        }
        .status-approved { 
            color: #4caf50; 
            background: #e8f5e9;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
        }
        .status-rejected { 
            color: #f44336; 
            background: #ffebee;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .approve-info {
            color: #666;
            font-size: 12px;
        }
        
        .download-count {
            color: #667eea;
            font-weight: 500;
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
                <a href="pending.php">待审批</a>
                <a href="all_files.php">全部试卷</a>
            </div>
            <div class="navbar-user">
                <span><?php echo $_SESSION['real_name']; ?></span>
                <a href="logout.php">退出</a>
            </div>
        </div>
    </nav>
    
    <div class="main-container">
        <div class="page-header">
            <h1>全部试卷</h1>
        </div>
        
        <div class="filter-bar">
            <div class="filter-tabs">
                <a href="?status=-1" class="filter-tab <?php echo $status == -1 ? 'active' : ''; ?>">
                    全部 <span class="count"><?php echo $stats['total']; ?></span>
                </a>
                <a href="?status=0" class="filter-tab <?php echo $status == 0 ? 'active' : ''; ?>">
                    待审批 <span class="count"><?php echo $stats['pending']; ?></span>
                </a>
                <a href="?status=1" class="filter-tab <?php echo $status == 1 ? 'active' : ''; ?>">
                    已通过 <span class="count"><?php echo $stats['approved']; ?></span>
                </a>
                <a href="?status=2" class="filter-tab <?php echo $status == 2 ? 'active' : ''; ?>">
                    已拒绝 <span class="count"><?php echo $stats['rejected']; ?></span>
                </a>
            </div>
            <form class="search-box" method="get">
                <input type="hidden" name="status" value="<?php echo $status; ?>">
                <input type="text" name="search" placeholder="搜索文件名、科目、上传人..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">&#128269;</button>
            </form>
        </div>
        
        <div class="content-card">
            <?php if (empty($files)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">&#128196;</div>
                <h3>暂无试卷</h3>
                <p>系统中还没有任何试卷记录</p>
            </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>文件信息</th>
                        <th>科目/考试日期</th>
                        <th>上传人</th>
                        <th>大小</th>
                        <th>上传时间</th>
                        <th>状态</th>
                        <th>审批信息</th>
                        <th>下载次数</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($files as $file): ?>
                    <tr>
                        <td>
                            <div class="file-name"><?php echo htmlspecialchars($file['file_name']); ?></div>
                            <?php if ($file['description']): ?>
                            <div class="file-meta"><?php echo htmlspecialchars(mb_substr($file['description'], 0, 30)); ?><?php echo mb_strlen($file['description']) > 30 ? '...' : ''; ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($file['subject'] ?? '-'); ?><br>
                            <span class="file-size"><?php echo $file['exam_date'] ?: '-'; ?></span>
                        </td>
                        <td>
                            <div class="uploader-info">
                                <div class="uploader-avatar"><?php echo mb_substr($file['uploader_name'], 0, 1); ?></div>
                                <span><?php echo htmlspecialchars($file['uploader_name']); ?></span>
                            </div>
                        </td>
                        <td class="file-size"><?php echo number_format($file['file_size'] / 1024, 2); ?> KB</td>
                        <td><?php echo date('Y-m-d H:i', strtotime($file['created_at'])); ?></td>
                        <td>
                            <?php if ($file['status'] == STATUS_PENDING): ?>
                            <span class="status-pending">&#9203; 待审批</span>
                            <?php elseif ($file['status'] == STATUS_APPROVED): ?>
                            <span class="status-approved">&#9989; 已通过</span>
                            <?php else: ?>
                            <span class="status-rejected">&#10060; 已拒绝</span>
                            <?php endif; ?>
                        </td>
                        <td class="approve-info">
                            <?php if ($file['approver_id']): ?>
                            <?php echo htmlspecialchars($file['approver_name']); ?><br>
                            <?php echo date('m-d H:i', strtotime($file['approve_time'])); ?>
                            <?php if ($file['approve_remark']): ?>
                            <br><small>备注: <?php echo htmlspecialchars($file['approve_remark']); ?></small>
                            <?php endif; ?>
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                        <td class="download-count"><?php echo $file['download_count']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
