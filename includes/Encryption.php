<?php
/**
 * 混合加密类 - AES加密文件 + RSA加密密钥
 */
class Encryption {
    
    // AES配置
    private $aesMethod = 'AES-256-CBC';
    private $aesKeyLength = 32; // 256位
    private $ivLength = 16;     // 128位
    
    // RSA配置
    private $privateKey;
    private $publicKey;
    private $keySize = 2048;
    
    /**
     * 构造函数 - 加载或生成RSA密钥对
     */
    public function __construct() {
        $this->loadOrGenerateKeys();
    }
    
    /**
     * 加载或生成RSA密钥对
     */
    private function loadOrGenerateKeys() {
        $privateKeyFile = KEYS_DIR . 'rsa_private.pem';
        $publicKeyFile = KEYS_DIR . 'rsa_public.pem';
        
        // 如果密钥文件存在，直接加载
        if (file_exists($privateKeyFile) && file_exists($publicKeyFile)) {
            $this->privateKey = file_get_contents($privateKeyFile);
            $this->publicKey = file_get_contents($publicKeyFile);
        } else {
            // 生成新的密钥对
            $this->generateKeyPair($privateKeyFile, $publicKeyFile);
        }
    }
    
    /**
     * 生成RSA密钥对
     */
    private function generateKeyPair($privateKeyFile, $publicKeyFile) {
        $config = array(
            "private_key_bits" => $this->keySize,
            "private_key_type" => OPENSSL_KEYTYPE_RSA,
        );
        
        $res = openssl_pkey_new($config);
        if (!$res) {
            throw new Exception('RSA密钥生成失败');
        }
        
        // 导出私钥
        openssl_pkey_export($res, $privateKey);
        
        // 导出公钥
        $publicKeyDetails = openssl_pkey_get_details($res);
        $publicKey = $publicKeyDetails['key'];
        
        // 保存到文件
        file_put_contents($privateKeyFile, $privateKey);
        file_put_contents($publicKeyFile, $publicKey);
        
        // 设置权限
        chmod($privateKeyFile, 0600);
        chmod($publicKeyFile, 0644);
        
        $this->privateKey = $privateKey;
        $this->publicKey = $publicKey;
    }
    
    /**
     * 生成随机AES密钥
     */
    public function generateAESKey() {
        return openssl_random_pseudo_bytes($this->aesKeyLength);
    }
    
    /**
     * 生成随机IV
     */
    public function generateIV() {
        return openssl_random_pseudo_bytes($this->ivLength);
    }
    
    /**
     * 加密文件 (AES加密文件内容)
     * @param string $sourcePath 源文件路径
     * @param string $destPath 目标加密文件路径
     * @return array 包含aes_key和iv的数组
     */
    public function encryptFile($sourcePath, $destPath) {
        // 生成随机的AES密钥和IV
        $aesKey = $this->generateAESKey();
        $iv = $this->generateIV();
        
        // 读取源文件
        $fileContent = file_get_contents($sourcePath);
        if ($fileContent === false) {
            throw new Exception('无法读取源文件');
        }
        
        // AES加密
        $encryptedContent = openssl_encrypt(
            $fileContent,
            $this->aesMethod,
            $aesKey,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        if ($encryptedContent === false) {
            throw new Exception('文件加密失败');
        }
        
        // 保存加密后的文件
        if (file_put_contents($destPath, $encryptedContent) === false) {
            throw new Exception('保存加密文件失败');
        }
        
        return array(
            'aes_key' => base64_encode($aesKey),
            'iv' => base64_encode($iv)
        );
    }
    
    /**
     * 解密文件 (AES解密文件内容)
     * @param string $sourcePath 加密文件路径
     * @param string $destPath 解密后文件路径
     * @param string $aesKey Base64编码的AES密钥
     * @param string $iv Base64编码的IV
     * @return bool
     */
    public function decryptFile($sourcePath, $destPath, $aesKey, $iv) {
        // 解码密钥和IV
        $aesKey = base64_decode($aesKey);
        $iv = base64_decode($iv);
        
        // 读取加密文件
        $encryptedContent = file_get_contents($sourcePath);
        if ($encryptedContent === false) {
            throw new Exception('无法读取加密文件');
        }
        
        // AES解密
        $decryptedContent = openssl_decrypt(
            $encryptedContent,
            $this->aesMethod,
            $aesKey,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        if ($decryptedContent === false) {
            throw new Exception('文件解密失败，密钥可能不正确');
        }
        
        // 保存解密后的文件
        if (file_put_contents($destPath, $decryptedContent) === false) {
            throw new Exception('保存解密文件失败');
        }
        
        return true;
    }
    
    /**
     * RSA加密 (用于加密AES密钥)
     * @param string $data 要加密的数据
     * @return string Base64编码的加密数据
     */
    public function rsaEncrypt($data) {
        $encrypted = '';
        $result = openssl_public_encrypt($data, $encrypted, $this->publicKey);
        
        if (!$result) {
            throw new Exception('RSA加密失败');
        }
        
        return base64_encode($encrypted);
    }
    
    /**
     * RSA解密 (用于解密AES密钥)
     * @param string $data Base64编码的加密数据
     * @return string 解密后的数据
     */
    public function rsaDecrypt($data) {
        $decoded = base64_decode($data);
        $decrypted = '';
        $result = openssl_private_decrypt($decoded, $decrypted, $this->privateKey);
        
        if (!$result) {
            throw new Exception('RSA解密失败，可能使用了错误的私钥');
        }
        
        return $decrypted;
    }
    
    /**
     * 加密AES密钥 (使用RSA公钥)
     * @param string $aesKey Base64编码的AES密钥
     * @return string RSA加密后的Base64编码密钥
     */
    public function encryptAESKey($aesKey) {
        return $this->rsaEncrypt(base64_decode($aesKey));
    }
    
    /**
     * 解密AES密钥 (使用RSA私钥)
     * @param string $encryptedKey RSA加密后的Base64编码密钥
     * @return string Base64编码的AES密钥
     */
    public function decryptAESKey($encryptedKey) {
        return base64_encode($this->rsaDecrypt($encryptedKey));
    }
    
    /**
     * 获取公钥 (用于显示或导出)
     */
    public function getPublicKey() {
        return $this->publicKey;
    }
    
    /**
     * 获取私钥 (需要严格保护)
     */
    public function getPrivateKey() {
        return $this->privateKey;
    }
    
    /**
     * 完整的文件加密流程
     * @param string $sourcePath 源文件路径
     * @param string $destPath 加密文件保存路径
     * @return array 包含加密后的密钥信息
     */
    public function fullEncrypt($sourcePath, $destPath) {
        // 1. AES加密文件
        $encryptInfo = $this->encryptFile($sourcePath, $destPath);
        
        // 2. RSA加密AES密钥
        $encryptedKey = $this->encryptAESKey($encryptInfo['aes_key']);
        
        return array(
            'encrypted_key' => $encryptedKey,
            'iv' => $encryptInfo['iv'],
            'original_key' => $encryptInfo['aes_key'] // 仅用于测试，实际应删除
        );
    }
    
    /**
     * 完整的文件解密流程
     * @param string $sourcePath 加密文件路径
     * @param string $destPath 解密文件保存路径
     * @param string $encryptedKey RSA加密的AES密钥
     * @param string $iv Base64编码的IV
     * @return bool
     */
    public function fullDecrypt($sourcePath, $destPath, $encryptedKey, $iv) {
        // 1. RSA解密获取AES密钥
        $aesKey = $this->decryptAESKey($encryptedKey);
        
        // 2. AES解密文件
        return $this->decryptFile($sourcePath, $destPath, $aesKey, $iv);
    }
}
?>
