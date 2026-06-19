<?php
// index.php - 主路由（修复函数重复）

// ========== 错误处理 ==========
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// ========== CORS ==========
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// ========== 辅助函数（只在这里定义一次） ==========
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getInput() {
    return json_decode(file_get_contents('php://input'), true) ?: [];
}

// ========== 加载模块 ==========
require_once __DIR__ . '/server.php';
require_once __DIR__ . '/client.php';

// ========== 路由解析 ==========
$path = '';

if (isset($_SERVER['PATH_INFO']) && $_SERVER['PATH_INFO'] !== '') {
    $path = trim($_SERVER['PATH_INFO'], '/');
} elseif (isset($_SERVER['REQUEST_URI'])) {
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $uri = str_replace('/index.php', '', $uri);
    $uri = trim($uri, '/');
    if ($uri !== '') {
        $path = $uri;
    }
} elseif (isset($_GET['route'])) {
    $path = trim($_GET['route'], '/');
}

$method = $_SERVER['REQUEST_METHOD'];

// ========== 路由分发 ==========
try {
    $result = null;
    
    switch ($path) {
        case 'health':
            if ($method === 'GET') {
                $result = ['code' => 200, 'data' => ['status' => 'ok', 'timestamp' => time(), 'service' => 'chatroom-backend']];
            }
            break;
            
        case 'auth/login':
            if ($method === 'POST') {
                $result = handleLogin();
            }
            break;
            
        case 'auth/logout':
            if ($method === 'POST') {
                $result = handleLogout();
            }
            break;
            
        case 'auth/user':
            if ($method === 'GET') {
                $result = handleGetUser();
            }
            break;
            
        case 'messages':
            if ($method === 'GET') {
                $result = handleGetMessages();
            } elseif ($method === 'POST') {
                $result = handleSendMessage();
            }
            break;
            
        case 'messages/external':
            if ($method === 'POST') {
                $result = handleExternalMessage();
            }
            break;
            
        case 'messages/command':
            if ($method === 'POST') {
                $result = handleCommand();
            }
            break;
            
        case 'messages/user':
            if ($method === 'GET') {
                $result = handleGetUserMessages();
            }
            break;
            
        case 'messages/detail':
            if ($method === 'GET') {
                $result = handleGetMessageDetail();
            }
            break;
            
        case '':
            if ($method === 'GET') {
                $result = [
                    'code' => 200,
                    'data' => [
                        'service' => 'chatroom-backend',
                        'version' => '1.0',
                        'endpoints' => [
                            ['POST', 'auth/login', '用户登录/注册'],
                            ['POST', 'auth/logout', '用户退出'],
                            ['GET', 'auth/user?username=xxx', '获取用户信息'],
                            ['POST', 'messages', '发送文本消息'],
                            ['GET', 'messages?limit=100', '获取消息列表'],
                            ['POST', 'messages/external', '发送外部消息'],
                            ['POST', 'messages/command', '发送控制命令'],
                            ['GET', 'messages/user?username=xxx', '获取用户消息'],
                            ['GET', 'messages/detail?uuid=xxx', '获取消息详情'],
                            ['GET', 'health', '健康检查']
                        ]
                    ]
                ];
            }
            break;
            
        default:
            $result = ['code' => 404, 'error' => '接口不存在', 'path' => $path, 'method' => $method];
            break;
    }
    
    if ($result !== null) {
        jsonResponse($result, $result['code'] ?? 200);
    } else {
        jsonResponse(['error' => 'Method not allowed', 'path' => $path, 'method' => $method], 405);
    }
    
} catch (Exception $e) {
    jsonResponse([
        'error' => '服务器错误',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], 500);
}
?>