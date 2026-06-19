<?php
// mock_auth.php - 模拟外部认证服务

echo "启动模拟认证服务...\n";

$sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
if (!$sock) {
    die("无法创建UDP Socket\n");
}

socket_bind($sock, '0.0.0.0', 9527);
socket_set_nonblock($sock);

echo "监听端口 9527，等待认证请求...\n";
echo "按 Ctrl+C 退出\n\n";

// 预置测试用户
$testUsers = [
    'alice' => '123456',
    'bob' => '123456',
    'admin' => 'admin123'
];

while (true) {
    $buf = '';
    $from = '';
    $port = 0;
    
    if (@socket_recvfrom($sock, $buf, 4096, 0, $from, $port)) {
        $data = json_decode($buf, true);
        
        if (!$data) continue;
        
        $signal = $data['signal'] ?? '';
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';
        $requestId = $data['request_id'] ?? '';
        
        echo "[收到] $signal - 用户: $username\n";
        
        $success = false;
        $uuid = 'uuid_' . uniqid();
        
        if ($signal === '@lr' || $signal === '@l') {
            // 验证用户
            if (isset($testUsers[$username]) && $testUsers[$username] === $password) {
                $success = true;
                echo "  ✓ 验证通过\n";
            } else {
                // 新用户自动注册（测试模式）
                $testUsers[$username] = $password;
                $success = true;
                echo "  ✓ 新用户自动注册: $username\n";
            }
        }
        
        // 发送响应
        $response = [
            'success' => $success,
            'message' => $success ? '认证成功' : '认证失败',
            'uuid' => $uuid,
            'request_id' => $requestId
        ];
        
        $respSock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        socket_sendto($respSock, json_encode($response), strlen(json_encode($response)), 0, '127.0.0.1', 9528);
        socket_close($respSock);
        
        echo "  → 响应已发送\n";
    }
    
    usleep(10000);
}

socket_close($sock);
?>