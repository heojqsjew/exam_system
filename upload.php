<?php
require_once 'config.php';
requireRole(ROLE_TEACHER);

require_once 'includes/Encryption.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 检查文件上传
    if (!isset($_FILES['exam_file']) || $_FILES['exam_file']['error'] != UPLOAD_ERR_OK) {
        $error = '请选择要上传的文件';
    } else {
        $file = $_FILES['exam_file'];
        $description = trim($_POST['description'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $examDate = $_POST['exam_date'] ?? '';
        
        // 检查文件大小
        if ($file['size'] > MAX_FILE_SIZE) {
            $error = '文件大小超过限制（最大50MB）';
        } else {
            try {
                // 初始化加密类
                $encryption = new Encryption();
                
                // 生成唯一的文件名
                $uniqueId = uniqid('exam_', true);
                $encryptedFileName = $uniqueId . '.enc';
                $encryptedFilePath = UPLOAD_DIR . $encryptedFileName;
                
                // 加密文件
                $encryptInfo = $encryption->fullEncrypt($file['tmp_name'], $encryptedFilePath);
                
                // 保存到数据库
                $db = getDB();
                $stmt = $db->prepare("INSERT INTO exam_files 
                    (file_name, file_size, file_type, encrypted_path, encrypted_key, aes_iv, description, uploader_id, subject, exam_date, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
                
                $stmt->bind_param("sisssssiss", 
                    $file['name'],
                    $file['size'],
                    $file['type'],
                    $encryptedFileName,
                    $encryptInfo['encrypted_key'],
                    $encryptInfo['iv'],
                    $description,
                    $_SESSION['user_id'],
                    $subject,
                    $examDate
                );
                
                if ($stmt->execute()) {
                    $message = '试卷上传成功！文件已加密，等待审批。';
                } else {
                    $error = '保存到数据库失败：' . $stmt->error;
                    // 删除已上传的加密文件
                    @unlink($encryptedFilePath);
                }
                
            } catch (Exception $e) {
                $error = '加密失败：' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>上传试卷 - <?php echo SITE_NAME; ?></title>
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
        
        .navbar-brand {
            font-size: 20px;
            font-weight: bold;
        }
        
        .navbar-brand a {
            color: white;
            text-decoration: none;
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
            max-width: 800px;
            margin: 40px auto;
            padding: 0 30px;
        }
        
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            color: #333;
            font-size: 24px;
        }
        
        .page-header p {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .form-card {
            background: white;
            border-radius: 10px;
            padding: 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group label .required {
            color: #f44336;
            margin-left: 3px;
        }
        
        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        /* 文件上传区域 */
        .file-upload-area {
            border: 2px dashed #ccc;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #fafafa;
        }
        
        .file-upload-area:hover {
            border-color: #667eea;
            background: #f5f7ff;
        }
        
        .file-upload-area.dragover {
            border-color: #667eea;
            background: #e8eeff;
        }
        
        .file-upload-area input[type="file"] {
            display: none;
        }
        
        .file-upload-icon {
            font-size: 48px;
            color: #999;
            margin-bottom: 15px;
        }
        
        .file-upload-text {
            color: #666;
            font-size: 14px;
        }
        
        .file-upload-hint {
            color: #999;
            font-size: 12px;
            margin-top: 10px;
        }
        
        .file-selected {
            display: none;
            background: #e8f5e9;
            border: 1px solid #4caf50;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
        
        .file-selected.show {
            display: block;
        }
        
        .file-selected-name {
            font-weight: 500;
            color: #2e7d32;
        }
        
        .file-selected-size {
            color: #666;
            font-size: 13px;
            margin-top: 5px;
        }
        
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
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
        
        .encryption-info {
            background: #e3f2fd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .encryption-info h3 {
            color: #1565c0;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .encryption-info p {
            color: #555;
            font-size: 13px;
            line-height: 1.6;
        }
        
        .encryption-info ul {
            margin-top: 10px;
            margin-left: 20px;
            color: #555;
            font-size: 13px;
        }
        
        .encryption-info li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <div class="navbar-brand"><a href="index.php">&#128274; <?php echo SITE_NAME; ?></a></div>
            <div class="navbar-user">
                <span><?php echo $_SESSION['real_name']; ?></span>
                <a href="logout.php">退出</a>
            </div>
        </div>
    </nav>
    
    <div class="main-container">
        <div class="page-header">
            <h1>上传试卷</h1>
            <p>上传的试卷将使用 AES+RSA 混合加密技术进行加密保护</p>
        </div>
        
        <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="form-card">
            
            
            <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
                <div class="form-group">
                    <label>选择文件 <span class="required">*</span></label>
                    <div class="file-upload-area" id="dropZone">
                        <input type="file" name="exam_file" id="examFile" required>
                        <div class="file-upload-icon">&#128193;</div>
                        <div class="file-upload-text">点击选择文件或拖拽文件到此处</div>
                        <div class="file-upload-hint">支持 Word、PDF、ZIP 等格式，最大 50MB</div>
                    </div>
                    <div class="file-selected" id="fileSelected">
                        <div class="file-selected-name" id="fileName"></div>
                        <div class="file-selected-size" id="fileSize"></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="subject">科目 <span class="required">*</span></label>
                    <input type="text" id="subject" name="subject" placeholder="例如：高等数学" required>
                </div>
                
                <div class="form-group">
                    <label for="exam_date">考试日期</label>
                    <input type="date" id="exam_date" name="exam_date">
                </div>
                
                <div class="form-group">
                    <label for="description">试卷描述</label>
                    <textarea id="description" name="description" placeholder="请输入试卷描述信息，如适用班级、考试时长等..."></textarea>
                </div>
                
                <button type="submit" class="btn-submit">&#128316; 上传并加密试卷</button>
            </form>
        </div>
    </div>
    
    <script>
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('examFile');
        const fileSelected = document.getElementById('fileSelected');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        
        dropZone.addEventListener('click', () => fileInput.click());
        
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                const file = this.files[0];
                fileName.textContent = file.name;
                fileSize.textContent = '大小: ' + (file.size / 1024).toFixed(2) + ' KB';
                fileSelected.classList.add('show');
            }
        });
        
        // 拖拽上传
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });
        
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });
        
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                const file = files[0];
                fileName.textContent = file.name;
                fileSize.textContent = '大小: ' + (file.size / 1024).toFixed(2) + ' KB';
                fileSelected.classList.add('show');
            }
        });
    </script>
</body>
</html>
