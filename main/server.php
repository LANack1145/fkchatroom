<?php
// server.php - 后端数据处理（核心逻辑）

// ========== 数据库类 ==========
class Database {
    private static $instance = null;
    private $db;
    
    private function __construct() {
        $this->db = new SQLite3(__DIR__ . '/chat.db');
        $this->initTables();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function initTables() {
        // 用户表
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS users (
                username VARCHAR(50) PRIMARY KEY,
                uuid VARCHAR(36) NOT NULL,
                first_login INTEGER,
                last_login INTEGER,
                login_count INTEGER DEFAULT 0,
                is_active INTEGER DEFAULT 1,
                created_at INTEGER
            )
        ");
        
        // 消息表
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                uuid VARCHAR(36) NOT NULL,
                signal_type VARCHAR(2) NOT NULL,
                data_type VARCHAR(10),
                sender_name VARCHAR(50) NOT NULL,
                content TEXT,
                image_hash VARCHAR(64),
                image_path VARCHAR(500),
                image_size INTEGER,
                external_data VARCHAR(256),
                control_code VARCHAR(50),
                control_params TEXT,
                created_at INTEGER NOT NULL,
                status TEXT DEFAULT 'active'
            )
        ");
        
        // 索引
        $this->db->exec("CREATE INDEX IF NOT EXISTS idx_messages_signal_type ON messages(signal_type)");
        $this->db->exec("CREATE INDEX IF NOT EXISTS idx_messages_sender ON messages(sender_name)");
        $this->db->exec("CREATE INDEX IF NOT EXISTS idx_messages_created ON messages(created_at DESC)");
    }
    
    public function getConnection() {
        return $this->db;
    }
    
    public function prepare($sql) {
        return $this->db->prepare($sql);
    }
    
    public function query($sql) {
        return $this->db->query($sql);
    }
    
    public function lastInsertRowId() {
        return $this->db->lastInsertRowID();
    }
}

// ========== 信令处理器 ==========
class SignalHandler {
    private $udpHost = '127.0.0.1';
    private $udpPort = 9527;
    private $responsePort = 9528;
    
    /**
     * 发送UDP信令
     */
    public function sendSignal($data) {
        $message = json_encode($data);
        $fp = @fsockopen('udp://' . $this->udpHost, $this->udpPort, $errno, $errstr, 0.3);
        if ($fp) {
            fwrite($fp, $message);
            fclose($fp);
            error_log("[UDP] 发送信令: " . $data['signal'] ?? 'unknown');
            return true;
        }
        error_log("[UDP] 发送失败: " . $errstr);
        return false;
    }
    
    /**
     * 等待UDP响应（用于认证，超时3秒）
     */
    public function waitResponse($timeout = 3) {
        $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if (!$sock) return null;
        
        socket_bind($sock, '0.0.0.0', $this->responsePort);
        socket_set_nonblock($sock);
        
        $start = time();
        while (time() - $start < $timeout) {
            $buf = '';
            $from = '';
            $port = 0;
            if (@socket_recvfrom($sock, $buf, 4096, 0, $from, $port)) {
                socket_close($sock);
                return json_decode($buf, true);
            }
            usleep(100000);
        }
        
        socket_close($sock);
        return null;
    }
    
    /**
     * 生成UUID
     */
    public function generateUuid() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}

// ========== 服务器核心 ==========
class Server {
    private static $db = null;
    private static $signal = null;
    
    private static function init() {
        if (self::$db === null) {
            self::$db = Database::getInstance();
        }
        if (self::$signal === null) {
            self::$signal = new SignalHandler();
        }
    }
    
    // ========== 认证方法 ==========
    
    /**
     * 用户登录
     */
    public static function login($username, $password) {
        self::init();
        
        // 检查本地缓存
        if (self::isUserCached($username)) {
            return self::loginOnly($username, $password);
        }
        
        return self::loginRegister($username, $password);
    }
    
    private static function loginRegister($username, $password) {
        $requestId = uniqid('auth_', true);
        
        // 发送@lr信令
        $signal = [
            'signal' => '@lr',
            'request_id' => $requestId,
            'username' => $username,
            'password' => $password,
            'timestamp' => time()
        ];
        
        self::$signal->sendSignal($signal);
        
        // 等待响应
        $response = self::$signal->waitResponse();
        
        if ($response && isset($response['success']) && $response['success']) {
            $uuid = $response['uuid'] ?? '';
            self::cacheUser($username, $uuid);
            return ['success' => true, 'message' => '登录成功', 'uuid' => $uuid];
        }
        
        $errorMsg = $response['message'] ?? '认证服务无响应';
        return ['success' => false, 'message' => $errorMsg];
    }
    
    private static function loginOnly($username, $password) {
        $requestId = uniqid('auth_', true);
        
        $signal = [
            'signal' => '@l',
            'request_id' => $requestId,
            'username' => $username,
            'password' => $password,
            'timestamp' => time()
        ];
        
        self::$signal->sendSignal($signal);
        
        $response = self::$signal->waitResponse();
        
        if ($response && isset($response['success']) && $response['success']) {
            self::updateUserLogin($username);
            return ['success' => true, 'message' => '登录成功', 'uuid' => $response['uuid'] ?? ''];
        }
        
        $errorMsg = $response['message'] ?? '用户名或密码错误';
        return ['success' => false, 'message' => $errorMsg];
    }
    
    /**
     * 用户退出
     */
    public static function logout($username) {
        self::init();
        
        $signal = [
            'signal' => '@v',
            'timestamp' => time(),
            'user' => ['name' => $username],
            'reason' => 'user_logout'
        ];
        
        self::$signal->sendSignal($signal);
        
        return ['success' => true];
    }
    
    /**
     * 获取用户信息
     */
    public static function getUserInfo($username) {
        self::init();
        $conn = self::$db->getConnection();
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = :u");
        $stmt->bindValue(':u', $username);
        $result = $stmt->execute();
        return $result->fetchArray(SQLITE3_ASSOC);
    }
    
    // ========== 用户缓存 ==========
    
    private static function isUserCached($username) {
        $conn = self::$db->getConnection();
        $stmt = $conn->prepare("SELECT username FROM users WHERE username = :u");
        $stmt->bindValue(':u', $username);
        $result = $stmt->execute();
        return $result->fetchArray() ? true : false;
    }
    
    private static function cacheUser($username, $uuid) {
        $conn = self::$db->getConnection();
        $now = time();
        $stmt = $conn->prepare("
            INSERT OR REPLACE INTO users (username, uuid, first_login, last_login, login_count, created_at)
            VALUES (:u, :uuid, COALESCE((SELECT first_login FROM users WHERE username=:u), :now), :now, 
                    COALESCE((SELECT login_count FROM users WHERE username=:u), 0) + 1, :now)
        ");
        $stmt->bindValue(':u', $username);
        $stmt->bindValue(':uuid', $uuid);
        $stmt->bindValue(':now', $now);
        return $stmt->execute();
    }
    
    private static function updateUserLogin($username) {
        $conn = self::$db->getConnection();
        $stmt = $conn->prepare("
            UPDATE users SET last_login = :now, login_count = login_count + 1
            WHERE username = :u
        ");
        $stmt->bindValue(':now', time());
        $stmt->bindValue(':u', $username);
        return $stmt->execute();
    }
    
    // ========== 消息方法 ==========
    
    /**
     * 发送文本消息 (@m text)
     */
    public static function sendTextMessage($sender, $content) {
        self::init();
        
        $uuid = self::$signal->generateUuid();
        $now = time();
        
        // 存储到数据库
        $conn = self::$db->getConnection();
        $stmt = $conn->prepare("
            INSERT INTO messages (uuid, signal_type, data_type, sender_name, content, created_at)
            VALUES (:u, '@m', 'text', :s, :c, :t)
        ");
        $stmt->bindValue(':u', $uuid);
        $stmt->bindValue(':s', $sender);
        $stmt->bindValue(':c', $content);
        $stmt->bindValue(':t', $now);
        $stmt->execute();
        
        $dbId = self::$db->lastInsertRowId();
        
        // 发送@m信令
        $signal = [
            'signal' => '@m',
            'data_type' => 'text',
            'message_id' => $uuid,
            'timestamp' => $now,
            'sender' => ['name' => $sender],
            'payload' => ['content' => $content]
        ];
        self::$signal->sendSignal($signal);
        
        return ['success' => true, 'message_id' => $uuid, 'db_id' => $dbId];
    }
    
    /**
     * 接收外部消息 (@e)
     */
    public static function receiveExternalMessage($sender, $data, $source = 'external') {
        self::init();
        
        if (strlen($data) > 256) {
            return ['success' => false, 'error' => '外部数据超过256位限制'];
        }
        
        $uuid = self::$signal->generateUuid();
        $now = time();
        
        // 存储到数据库
        $conn = self::$db->getConnection();
        $stmt = $conn->prepare("
            INSERT INTO messages (uuid, signal_type, sender_name, external_data, created_at)
            VALUES (:u, '@e', :s, :d, :t)
        ");
        $stmt->bindValue(':u', $uuid);
        $stmt->bindValue(':s', $sender);
        $stmt->bindValue(':d', $data);
        $stmt->bindValue(':t', $now);
        $stmt->execute();
        
        $dbId = self::$db->lastInsertRowId();
        
        // 发送@e信令（只通知，不带数据）
        $signal = [
            'signal' => '@e',
            'message_id' => $uuid,
            'timestamp' => $now,
            'sender' => ['name' => $sender, 'source' => $source]
        ];
        self::$signal->sendSignal($signal);
        
        return ['success' => true, 'message_id' => $uuid, 'db_id' => $dbId];
    }
    
    /**
     * 处理控制命令 (@s)
     */
    public static function handleCommand($sender, $command, $params = []) {
        self::init();
        
        $uuid = self::$signal->generateUuid();
        $now = time();
        
        // 存储到数据库
        $conn = self::$db->getConnection();
        $stmt = $conn->prepare("
            INSERT INTO messages (uuid, signal_type, data_type, sender_name, control_code, control_params, created_at)
            VALUES (:u, '@s', 'control', :s, :c, :p, :t)
        ");
        $stmt->bindValue(':u', $uuid);
        $stmt->bindValue(':s', $sender);
        $stmt->bindValue(':c', $command);
        $stmt->bindValue(':p', json_encode($params));
        $stmt->bindValue(':t', $now);
        $stmt->execute();
        
        // 发送@s信令
        $signal = [
            'signal' => '@s',
            'data_type' => 'control',
            'message_id' => $uuid,
            'timestamp' => $now,
            'sender' => ['name' => $sender],
            'payload' => ['code' => $command, 'params' => $params]
        ];
        self::$signal->sendSignal($signal);
        
        return ['success' => true, 'message_id' => $uuid];
    }
    
    /**
     * 获取消息列表
     */
    public static function getMessages($limit = 100, $offset = 0) {
        self::init();
        $conn = self::$db->getConnection();
        $result = $conn->query("
            SELECT * FROM messages 
            WHERE status = 'active' 
            ORDER BY created_at DESC 
            LIMIT $limit OFFSET $offset
        ");
        
        $messages = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $messages[] = $row;
        }
        
        return array_reverse($messages);
    }
    
    /**
     * 根据UUID获取消息
     */
    public static function getMessageByUuid($uuid) {
        self::init();
        $conn = self::$db->getConnection();
        $stmt = $conn->prepare("SELECT * FROM messages WHERE uuid = :u");
        $stmt->bindValue(':u', $uuid);
        $result = $stmt->execute();
        return $result->fetchArray(SQLITE3_ASSOC);
    }
    
    /**
     * 获取用户消息
     */
    public static function getUserMessages($username, $limit = 50) {
        self::init();
        $conn = self::$db->getConnection();
        $stmt = $conn->prepare("
            SELECT * FROM messages 
            WHERE sender_name = :u AND status = 'active'
            ORDER BY created_at DESC 
            LIMIT :limit
        ");
        $stmt->bindValue(':u', $username);
        $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
        $result = $stmt->execute();
        
        $messages = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $messages[] = $row;
        }
        
        return array_reverse($messages);
    }
}
?>