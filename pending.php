<?php
require_once 'config.php';
requireRole(ROLE_APPROVER);

$db = getDB();

// 处理审批操作
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['file_id'], $_POST['action'])) {
    $fileId = intval($_POST['file_id']);
    $action = $_POST['action'];
    $remark = trim($_POST['remark'] ?? '');
    $approverId = $_SESSION['user_id'];
    
    $newStatus = ($action == 'approve') ? STATUS_APPROVED : STATUS_REJECTED;
    
    $stmt = $db->prepare("UPDATE exam_files SET status = ?, approver_id = ?, approve_time = NOW(), approve_remark = ? WHERE id = ? AND status = 0");
    $stmt->bind_param("iisi", $newStatus, $approverId, $remark, $fileId);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        header('Location: pending.php?success=1');
        exit;
    } else {
        $error = '审批操作失败';
    }
}

// 获取待审批列表
$result = $db->query("SELECT f.*, u.real_name as uploader_name 
    FROM exam_files f 
    JOIN users u ON f.uploader_id = u.id 
    WHERE f.status = 0 
    ORDER BY f.created_at DESC");
$pendingFiles = array();
while ($row = $result->fetch_assoc()) {
    $pendingFiles[] = $row;
}

// 获取已审批列表
$result2 = $db->query("SELECT f.*, u.real_name as uploader_name, u2.real_name as approver_name 
    FROM exam_files f 
    JOIN users u ON f.uploader_id = u.id 
    LEFT JOIN users u2 ON f.approver_id = u2.id 
    WHERE f.status != 0 
    ORDER BY f.approve_time DESC LIMIT 20");
$processedFiles = array();
while ($row = $result2->fetch_assoc()) {
    $processedFiles[] = $row;
}

// 获取统计
$statsResult = $db->query("SELECT 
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
    <title>待审批试卷 - <?php echo SITE_NAME; ?></title>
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
        
        /* 统计卡片 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .stat-card-value {
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-card-value.orange { color: #ff9800; }
        .stat-card-value.green { color: #4caf50; }
        .stat-card-value.red { color: #f44336; }
        
        .stat-card-label {
            color: #666;
            font-size: 14px;
        }
        
        /* 内容卡片 */
        .content-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
        }
        
        .card-header h2 {
            font-size: 18px;
            color: #333;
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
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
        }
        
        .file-size {
            color: #888;
            font-size: 13px;
        }
        
        /* 审批表单 */
        .approve-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .approve-form input[type="text"] {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 13px;
            width: 150px;
        }
        
        .btn-approve, .btn-reject {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-approve {
            background: #4caf50;
            color: white;
        }
        
        .btn-approve:hover {
            background: #45a049;
        }
        
        .btn-reject {
            background: #f44336;
            color: white;
        }
        
        .btn-reject:hover {
            background: #da190b;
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
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #888;
        }
        
        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .section-title {
            font-size: 16px;
            color: #333;
            margin: 30px 0 15px;
            padding-left: 10px;
            border-left: 4px solid #667eea;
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
            <h1>试卷审批</h1>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">审批操作成功！</div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-value orange"><?php echo $stats['pending']; ?></div>
                <div class="stat-card-label">待审批</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-value green"><?php echo $stats['approved']; ?></div>
                <div class="stat-card-label">已通过</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-value red"><?php echo $stats['rejected']; ?></div>
                <div class="stat-card-label">已拒绝</div>
            </div>
        </div>
        
        <h2 class="section-title">&#9203; 待审批试卷</h2>
        <div class="content-card">
            <?php if (empty($pendingFiles)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">&#9989;</div>
                <p>暂无待审批的试卷</p>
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
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingFiles as $file): ?>
                    <tr>
                        <td>
                            <div class="file-name"><?php echo htmlspecialchars($file['file_name']); ?></div>
                            <?php if ($file['description']): ?>
                            <div class="file-meta"><?php echo htmlspecialchars(mb_substr($file['description'], 0, 40)); ?><?php echo mb_strlen($file['description']) > 40 ? '...' : ''; ?></div>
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
                            <form method="POST" class="approve-form" onsubmit="return confirm('确定要执行此操作吗？');">
                                <input type="hidden" name="file_id" value="<?php echo $file['id']; ?>">
                                <input type="text" name="remark" placeholder="审批备注（可选）">
                                <button type="submit" name="action" value="approve" class="btn-approve">&#9989; 通过</button>
                                <button type="submit" name="action" value="reject" class="btn-reject">&#10060; 拒绝</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        
        <h2 class="section-title">&#128463; 最近审批记录</h2>
        <div class="content-card">
            <?php if (empty($processedFiles)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">&#128196;</div>
                <p>暂无审批记录</p>
            </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>文件信息</th>
                        <th>科目</th>
                        <th>上传人</th>
                        <th>审批结果</th>
                        <th>审批人</th>
                        <th>审批时间</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($processedFiles as $file): ?>
                    <tr>
                        <td>
                            <div class="file-name"><?php echo htmlspecialchars($file['file_name']); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($file['subject'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($file['uploader_name']); ?></td>
                        <td>
                            <?php if ($file['status'] == STATUS_APPROVED): ?>
                            <span class="status-approved">&#9989; 已通过</span>
                            <?php else: ?>
                            <span class="status-rejected">&#10060; 已拒绝</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($file['approver_name']); ?></td>
                        <td class="approve-info"><?php echo date('Y-m-d H:i', strtotime($file['approve_time'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
