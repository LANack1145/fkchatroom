<?php
// test_server.php - 完整测试服务端

define('UDP_LISTEN_PORT', 9527);
define('UDP_RESPONSE_PORT', 9528);
define('DB_FILE', 'chat.db');

// ========== 颜色输出（修复undefined key问题） ==========
function color($text, $color = 'white') {
    $colors = [
        'red' => "\033[31m",
        'green' => "\033[32m",
        'yellow' => "\033[33m",
        'blue' => "\033[34m",
        'magenta' => "\033[35m",
        'cyan' => "\033[36m",
        'white' => "\033[37m",
        'gray' => "\033[90m",
        'reset' => "\033[0m"
    ];
    return ($colors[$color] ?? '') . $text . $colors['reset'];
}

// ========== 数据库 ==========
$db = new SQLite3(DB_FILE);

// 认证用户表（只读，由外部应用管理）
$db->exec("
CREATE TABLE IF NOT EXISTS auth_users (
    username VARCHAR(50) PRIMARY KEY,
    password_hash VARCHAR(255),
    uuid VARCHAR(36),
    created_at INTEGER,
    is_active INTEGER DEFAULT 1,
    last_login INTEGER,
    login_count INTEGER DEFAULT 0
)");

// 插入测试用户
$testUsers = [
    ['alice', '123456'],
    ['bob', '123456'],
    ['charlie', '123456'],
    ['admin', 'admin123']
];

foreach ($testUsers as $user) {
    $stmt = $db->prepare("
        INSERT OR IGNORE INTO auth_users (username, password_hash, uuid, created_at)
        VALUES (:u, :p, :uuid, :t)
    ");
    $stmt->bindValue(':u', $user[0]);
    $stmt->bindValue(':p', hash('sha256', $user[1]));
    $stmt->bindValue(':uuid', uniqid('uuid_'));
    $stmt->bindValue(':t', time());
    $stmt->execute();
}

// ========== 信令处理 ==========
function hashPassword($pwd) {
    return hash('sha256', $pwd);
}

function sendResponse($data) {
    $message = json_encode($data);
    $fp = @fsockopen('udp://127.0.0.1', UDP_RESPONSE_PORT, $errno, $errstr, 0.1);
    if ($fp) {
        fwrite($fp, $message);
        fclose($fp);
        return true;
    }
    return false;
}

// 处理 @lr - 首次登录验证
function handleLR($data, $db) {
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    $requestId = $data['request_id'] ?? '';
    
    echo color("\n┌─────────────────────────────────────────", 'gray');
    echo color("│ 收到信令: @lr (首次登录验证)", 'cyan');
    echo color("├─────────────────────────────────────────", 'gray');
    echo color("│ 用户名: " . $username, 'yellow');
    echo color("│ 密码: " . str_repeat('*', strlen($password)), 'yellow');
    
    // 查询用户
    $stmt = $db->prepare("SELECT * FROM auth_users WHERE username = :u AND is_active = 1");
    $stmt->bindValue(':u', $username);
    $result = $stmt->execute();
    $user = $result->fetchArray(SQLITE3_ASSOC);
    
    if ($user) {
        // 用户存在，验证密码
        if ($user['password_hash'] === hashPassword($password)) {
            // 更新登录信息
            $stmt = $db->prepare("UPDATE auth_users SET last_login = :t, login_count = login_count + 1 WHERE username = :u");
            $stmt->bindValue(':t', time());
            $stmt->bindValue(':u', $username);
            $stmt->execute();
            
            echo color("│ 结果: ✓ 登录成功", 'green');
            echo color("└─────────────────────────────────────────", 'gray');
            
            sendResponse([
                'success' => true,
                'message' => '登录成功',
                'uuid' => $user['uuid'],
                'request_id' => $requestId
            ]);
            return;
        } else {
            echo color("│ 结果: ✗ 密码错误", 'red');
            echo color("└─────────────────────────────────────────", 'gray');
            
            sendResponse([
                'success' => false,
                'message' => '密码错误',
                'request_id' => $requestId
            ]);
            return;
        }
    } else {
        // 用户不存在，自动注册
        $uuid = uniqid('uuid_');
        $stmt = $db->prepare("
            INSERT INTO auth_users (username, password_hash, uuid, created_at, last_login)
            VALUES (:u, :p, :uuid, :t, :t)
        ");
        $stmt->bindValue(':u', $username);
        $stmt->bindValue(':p', hashPassword($password));
        $stmt->bindValue(':uuid', $uuid);
        $stmt->bindValue(':t', time());
        $stmt->execute();
        
        echo color("│ 结果: ✓ 注册成功 (新用户)", 'green');
        echo color("└─────────────────────────────────────────", 'gray');
        
        sendResponse([
            'success' => true,
            'message' => '注册成功',
            'uuid' => $uuid,
            'request_id' => $requestId
        ]);
    }
}

// 处理 @l - 仅密码验证
function handleL($data, $db) {
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    $requestId = $data['request_id'] ?? '';
    
    echo color("\n┌─────────────────────────────────────────", 'gray');
    echo color("│ 收到信令: @l (仅密码验证)", 'cyan');
    echo color("├─────────────────────────────────────────", 'gray');
    echo color("│ 用户名: " . $username, 'yellow');
    echo color("│ 密码: " . str_repeat('*', strlen($password)), 'yellow');
    
    // 查询用户
    $stmt = $db->prepare("SELECT * FROM auth_users WHERE username = :u AND is_active = 1");
    $stmt->bindValue(':u', $username);
    $result = $stmt->execute();
    $user = $result->fetchArray(SQLITE3_ASSOC);
    
    if ($user) {
        if ($user['password_hash'] === hashPassword($password)) {
            $stmt = $db->prepare("UPDATE auth_users SET last_login = :t, login_count = login_count + 1 WHERE username = :u");
            $stmt->bindValue(':t', time());
            $stmt->bindValue(':u', $username);
            $stmt->execute();
            
            echo color("│ 结果: ✓ 密码验证通过", 'green');
            echo color("└─────────────────────────────────────────", 'gray');
            
            sendResponse([
                'success' => true,
                'message' => '验证通过',
                'uuid' => $user['uuid'],
                'request_id' => $requestId
            ]);
            return;
        }
    }
    
    echo color("│ 结果: ✗ 用户名或密码错误", 'red');
    echo color("└─────────────────────────────────────────", 'gray');
    
    sendResponse([
        'success' => false,
        'message' => '用户名或密码错误',
        'request_id' => $requestId
    ]);
}

// 处理 @v - 正常退出
function handleV($data) {
    $username = $data['user']['name'] ?? 'unknown';
    
    echo color("\n┌─────────────────────────────────────────", 'gray');
    echo color("│ 收到信令: @v (正常退出)", 'magenta');
    echo color("├─────────────────────────────────────────", 'gray');
    echo color("│ 用户: " . $username, 'yellow');
    echo color("│ 原因: " . ($data['reason'] ?? 'user_logout'), 'yellow');
    echo color("└─────────────────────────────────────────", 'gray');
}

// 处理 @k - 异常断开
function handleK($data) {
    $username = $data['user']['name'] ?? 'unknown';
    
    echo color("\n┌─────────────────────────────────────────", 'gray');
    echo color("│ 收到信令: @k (异常断开)", 'red');
    echo color("├─────────────────────────────────────────", 'gray');
    echo color("│ 用户: " . $username, 'yellow');
    echo color("│ 原因: " . ($data['reason'] ?? 'connection_lost'), 'yellow');
    if (isset($data['kicked_by'])) {
        echo color("│ 被踢出者: " . $data['kicked_by'], 'red');
    }
    echo color("└─────────────────────────────────────────", 'gray');
}

// 处理 @m - 消息
function handleM($data) {
    $sender = $data['sender']['name'] ?? 'unknown';
    $msgType = $data['data_type'] ?? 'text';
    
    echo color("\n┌─────────────────────────────────────────", 'gray');
    echo color("│ 收到信令: @m (" . $msgType . ")", 'blue');
    echo color("├─────────────────────────────────────────", 'gray');
    echo color("│ 发送者: " . $sender, 'yellow');
    
    if ($msgType === 'text') {
        $content = $data['payload']['content'] ?? '';
        echo color("│ 内容: " . $content, 'white');
    } elseif ($msgType === 'image') {
        $path = $data['payload']['path'] ?? '';
        echo color("│ 图片: " . $path, 'white');
    }
    echo color("└─────────────────────────────────────────", 'gray');
}

// 处理 @e - 外部消息
function handleE($data) {
    $sender = $data['sender']['name'] ?? 'external';
    $extData = $data['payload']['data'] ?? '';
    
    echo color("\n┌─────────────────────────────────────────", 'gray');
    echo color("│ 收到信令: @e (外部消息)", 'magenta');
    echo color("├─────────────────────────────────────────", 'gray');
    echo color("│ 发送者: " . $sender, 'yellow');
    echo color("│ 数据: " . $extData, 'white');
    echo color("└─────────────────────────────────────────", 'gray');
}

// 处理 @s - 控制命令
function handleS($data) {
    $sender = $data['sender']['name'] ?? 'admin';
    $command = $data['payload']['code'] ?? '';
    $params = $data['payload']['params'] ?? [];
    
    echo color("\n┌─────────────────────────────────────────", 'gray');
    echo color("│ 收到信令: @s (控制命令)", 'yellow');
    echo color("├─────────────────────────────────────────", 'gray');
    echo color("│ 发送者: " . $sender, 'yellow');
    echo color("│ 命令: " . $command, 'white');
    if (!empty($params)) {
        echo color("│ 参数: " . json_encode($params), 'white');
    }
    echo color("└─────────────────────────────────────────", 'gray');
}

// ========== 主程序 ==========
echo color("\n========================================", 'cyan');
echo color("  信令测试服务器 v2.0", 'white');
echo color("  监听端口: " . UDP_LISTEN_PORT, 'cyan');
echo color("  响应端口: " . UDP_RESPONSE_PORT, 'cyan');
echo color("========================================\n", 'cyan');

echo color("\n[系统] 测试用户已创建:", 'green');
echo "  alice / 123456";
echo "  bob / 123456";
echo "  charlie / 123456";
echo "  admin / admin123";

echo color("\n[系统] 启动UDP监听...", 'green');

$sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
if (!$sock) {
    die(color("\n✗ 无法创建UDP Socket", 'red'));
}

socket_bind($sock, '0.0.0.0', UDP_LISTEN_PORT);
socket_set_nonblock($sock);

echo color("\n[系统] 监听中... (按 Ctrl+C 退出)\n", 'green');

while (true) {
    $buf = '';
    $from = '';
    $port = 0;
    
    if (@socket_recvfrom($sock, $buf, 4096, 0, $from, $port)) {
        $data = json_decode($buf, true);
        if ($data) {
            $signal = $data['signal'] ?? '';
            
            switch($signal) {
                case '@lr': handleLR($data, $db); break;
                case '@l': handleL($data, $db); break;
                case '@v': handleV($data); break;
                case '@k': handleK($data); break;
                case '@m': handleM($data); break;
                case '@e': handleE($data); break;
                case '@s': handleS($data); break;
                default:
                    echo color("\n[未知] 收到未识别的信令: " . $signal, 'red');
                    echo color("  数据: " . json_encode($data), 'gray');
            }
        }
    }
    usleep(10000);
}

socket_close($sock);
?>