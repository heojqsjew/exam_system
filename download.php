<?php
require_once 'config.php';
requireRole(ROLE_DOWNLOADER);

require_once 'includes/Encryption.php';

$db = getDB();
$userId = $_SESSION['user_id'];

// 处理下载请求
if (isset($_GET['download']) && is_numeric($_GET['download'])) {
    $fileId = intval($_GET['download']);
    
    // 获取文件信息
    $stmt = $db->prepare("SELECT * FROM exam_files WHERE id = ? AND status = 1");
    $stmt->bind_param("i", $fileId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($file = $result->fetch_assoc()) {
        try {
            // 初始化加密类
            $encryption = new Encryption();
            
            // 解密AES密钥
            $aesKey = $encryption->decryptAESKey($file['encrypted_key']);
            
            // 创建临时解密文件
            $tempFile = tempnam(sys_get_temp_dir(), 'decrypt_');
            $encryptedPath = UPLOAD_DIR . $file['encrypted_path'];
            
            // 解密文件
            $encryption->decryptFile($encryptedPath, $tempFile, $aesKey, $file['aes_iv']);
            
            // 记录下载日志
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $logStmt = $db->prepare("INSERT INTO download_logs (file_id, downloader_id, ip_address, user_agent) VALUES (?, ?, ?, ?)");
            $logStmt->bind_param("iiss", $fileId, $userId, $ip, $userAgent);
            $logStmt->execute();
            
            // 更新下载次数
            $db->query("UPDATE exam_files SET download_count = download_count + 1 WHERE id = $fileId");
            
            // 发送文件
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $file['file_name'] . '"');
            header('Content-Length: ' . filesize($tempFile));
            header('Cache-Control: no-cache, must-revalidate');
            
            readfile($tempFile);
            
            //删除临时文件
            // @unlink($tempFile);
            exit;
            
        } catch (Exception $e) {
            $error = '解密失败：' . $e->getMessage();
        } finally {
        // 清理临时文件
            if (!empty($tempFile) && file_exists($tempFile)) {
                @unlink($tempFile);
            }
        }
    } else {
        $error = '文件不存在或未通过审批';
    }
}

// 获取搜索参数
$search = trim($_GET['search'] ?? '');

// 获取可下载的试卷列表
$sql = "SELECT f.*, u.real_name as uploader_name 
        FROM exam_files f 
        JOIN users u ON f.uploader_id = u.id 
        WHERE f.status = 1";

if ($search) {
    $sql .= " AND (f.file_name LIKE ? OR f.subject LIKE ?)";
}

$sql .= " ORDER BY f.approve_time DESC";

$stmt = $db->prepare($sql);

if ($search) {
    $searchLike = "%$search%";
    $stmt->bind_param("ss", $searchLike, $searchLike);
}

$stmt->execute();
$result = $stmt->get_result();
$files = array();
while ($row = $result->fetch_assoc()) {
    $files[] = $row;
}

// 获取统计
$statsResult = $db->query("SELECT 
    COUNT(*) as total_available,
    (SELECT COUNT(*) FROM download_logs WHERE downloader_id = $userId) as my_downloads
FROM exam_files WHERE status = 1");
$stats = $statsResult->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>下载试卷 - <?php echo SITE_NAME; ?></title>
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
        
        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        
        /* 统计卡片 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
            max-width: 500px;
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
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-card-label {
            color: #666;
            font-size: 14px;
        }
        
        /* 搜索和说明 */
        .info-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .info-section h3 {
            color: #333;
            font-size: 16px;
            margin-bottom: 10px;
        }
        
        .info-section p {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .search-box {
            display: flex;
            margin-top: 20px;
            max-width: 400px;
        }
        
        .search-box input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px 0 0 8px;
            font-size: 14px;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .search-box button {
            padding: 12px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 0 8px 8px 0;
            cursor: pointer;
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
        
        .btn-download {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 8px 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            transition: all 0.3s;
        }
        
        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .download-count {
            color: #888;
            font-size: 12px;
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
            <h1>下载试卷</h1>
        </div>
        
        <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-value"><?php echo $stats['total_available']; ?></div>
                <div class="stat-card-label">可下载试卷</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-value"><?php echo $stats['my_downloads']; ?></div>
                <div class="stat-card-label">我的下载次数</div>
            </div>
        </div>
        
        <div class="info-section">
            <h3>&#128274; 安全下载说明</h3>
            <p>系统将自动解密试卷文件，解密过程在服务器端安全完成。下载的文件为原始未加密文件，请妥善保管。</p>
            <form class="search-box" method="get">
                <input type="text" name="search" placeholder="搜索文件名、科目..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">&#128269; 搜索</button>
            </form>
        </div>
        
        <div class="content-card">
            <?php if (empty($files)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">&#128196;</div>
                <h3>暂无可下载的试卷</h3>
                <p>请等待审批人员审批通过后，试卷将显示在此处</p>
            </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>文件信息</th>
                        <th>科目/考试日期</th>
                        <th>上传人</th>
                        <th>大小</th>
                        <th>审批时间</th>
                        <th>下载次数</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($files as $file): ?>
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
                        <td><?php echo date('Y-m-d H:i', strtotime($file['approve_time'])); ?></td>
                        <td class="download-count"><?php echo $file['download_count']; ?> 次</td>
                        <td>
                            <a href="?download=<?php echo $file['id']; ?>" class="btn-download">&#128229; 下载</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
