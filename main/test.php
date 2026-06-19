<?php
// test.php - 使用file_get_contents（不依赖cURL）

// ========== 颜色函数 ==========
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

// ========== HTTP请求函数（不依赖cURL） ==========
function apiRequest($method, $path, $data = null) {
    $url = 'http://localhost:8000/' . ltrim($path, '/');
    
    $options = [
        'http' => [
            'method' => $method,
            'header' => "Content-Type: application/json\r\n",
            'ignore_errors' => true,
            'timeout' => 10
        ]
    ];
    
    if ($data) {
        $options['http']['content'] = json_encode($data);
    }
    
    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);
    
    // 获取状态码
    $statusCode = 200;
    if (isset($http_response_header[0])) {
        preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0], $matches);
        $statusCode = intval($matches[1] ?? 200);
    }
    
    return [
        'code' => $statusCode,
        'data' => json_decode($response, true)
    ];
}

// ========== 测试函数 ==========
function test($name, $callback) {
    echo color("\n[测试] " . $name, 'cyan');
    echo str_repeat('-', 50) . "\n";
    try {
        $result = $callback();
        if ($result['code'] >= 200 && $result['code'] < 300) {
            echo color("  ✓ 通过 (HTTP " . $result['code'] . ")", 'green');
            if ($result['data']) {
                echo color("  响应: " . json_encode($result['data'], JSON_UNESCAPED_UNICODE), 'gray');
            }
        } else {
            echo color("  ✗ 失败", 'red');
            echo color("  状态码: " . $result['code'], 'red');
            if (isset($result['data']['error'])) {
                echo color("  错误: " . $result['data']['error'], 'red');
            }
        }
        return $result;
    } catch (Exception $e) {
        echo color("  ✗ 异常: " . $e->getMessage(), 'red');
        return null;
    }
}

// ========== 主测试 ==========
echo color("\n========================================", 'cyan');
echo color("  聊天室后端测试 v1.0", 'white');
echo color("  API地址: http://localhost:8000", 'cyan');
echo color("========================================\n", 'cyan');

// 1. 健康检查
test('健康检查', function() {
    return apiRequest('GET', 'health');
});

// 2. 新用户注册/登录 (@lr)
$username = 'tester_' . time();
$password = '123456';
$loginResult = test('新用户注册/登录 (@lr)', function() use ($username, $password) {
    return apiRequest('POST', 'auth/login', [
        'username' => $username,
        'password' => $password
    ]);
});

// 3. 再次登录 (@l)
if ($loginResult && $loginResult['code'] === 200) {
    test('再次登录 (@l)', function() use ($username, $password) {
        return apiRequest('POST', 'auth/login', [
            'username' => $username,
            'password' => $password
        ]);
    });
}

// 4. 发送消息 (@m text)
$sendResult = test('发送文本消息 (@m)', function() use ($username) {
    return apiRequest('POST', 'messages', [
        'sender' => $username,
        'content' => 'Hello World from test! ' . time()
    ]);
});

// 5. 获取消息列表
test('获取消息列表', function() {
    return apiRequest('GET', 'messages?limit=10');
});

// 6. 发送外部消息 (@e)
test('发送外部消息 (@e)', function() {
    return apiRequest('POST', 'messages/external', [
        'sender' => 'monitor',
        'data' => 'CPU:85% MEM:72%',
        'source' => '测试系统'
    ]);
});

// 7. 发送控制命令 (@s)
test('发送控制命令 (@s)', function() use ($username) {
    return apiRequest('POST', 'messages/command', [
        'sender' => $username,
        'command' => '/ping',
        'params' => []
    ]);
});

// 8. 获取用户消息
test('获取用户消息', function() use ($username) {
    return apiRequest('GET', 'messages/user?username=' . $username . '&limit=5');
});

// 9. 获取消息详情
if ($sendResult && $sendResult['code'] === 200) {
    $messageId = $sendResult['data']['data']['message_id'] ?? '';
    if ($messageId) {
        test('获取消息详情', function() use ($messageId) {
            return apiRequest('GET', 'messages/detail?uuid=' . $messageId);
        });
    }
}

// 10. 获取用户信息
test('获取用户信息', function() use ($username) {
    return apiRequest('GET', 'auth/user?username=' . $username);
});

// 11. 用户退出
test('用户退出 (@v)', function() use ($username) {
    return apiRequest('POST', 'auth/logout', [
        'username' => $username
    ]);
});

echo color("\n========================================", 'cyan');
echo color("  测试完成", 'white');
echo color("========================================\n", 'cyan');
?>