<?php
// client.php - 用户逻辑处理（移除重复函数）

// ========== 注意：getInput() 和 jsonResponse() 已在 index.php 中定义 ==========

// ========== 认证处理器 ==========
function handleLogin() {
    $input = getInput();
    
    if (empty($input['username']) || empty($input['password'])) {
        return ['code' => 400, 'error' => '用户名和密码必填'];
    }
    
    $result = Server::login($input['username'], $input['password']);
    
    if ($result['success']) {
        return ['code' => 200, 'data' => $result];
    } else {
        return ['code' => 401, 'error' => $result['message']];
    }
}

function handleLogout() {
    $input = getInput();
    
    if (empty($input['username'])) {
        return ['code' => 400, 'error' => '用户名必填'];
    }
    
    $result = Server::logout($input['username']);
    return ['code' => 200, 'data' => $result];
}

function handleGetUser() {
    $username = $_GET['username'] ?? '';
    
    if (empty($username)) {
        return ['code' => 400, 'error' => '用户名必填'];
    }
    
    $user = Server::getUserInfo($username);
    
    if ($user) {
        return ['code' => 200, 'data' => $user];
    } else {
        return ['code' => 404, 'error' => '用户不存在'];
    }
}

// ========== 消息处理器 ==========
function handleSendMessage() {
    $input = getInput();
    
    if (empty($input['sender']) || empty($input['content'])) {
        return ['code' => 400, 'error' => '发送者和内容必填'];
    }
    
    $result = Server::sendTextMessage($input['sender'], $input['content']);
    return ['code' => $result['success'] ? 200 : 500, 'data' => $result];
}

function handleGetMessages() {
    $limit = intval($_GET['limit'] ?? 100);
    $offset = intval($_GET['offset'] ?? 0);
    
    if ($limit > 500) $limit = 500;
    
    $messages = Server::getMessages($limit, $offset);
    return ['code' => 200, 'data' => ['messages' => $messages, 'total' => count($messages)]];
}

function handleExternalMessage() {
    $input = getInput();
    
    if (empty($input['sender']) || empty($input['data'])) {
        return ['code' => 400, 'error' => '发送者和数据必填'];
    }
    
    $result = Server::receiveExternalMessage(
        $input['sender'],
        $input['data'],
        $input['source'] ?? 'api'
    );
    
    return ['code' => $result['success'] ? 200 : 400, 'data' => $result];
}

function handleCommand() {
    $input = getInput();
    
    if (empty($input['sender']) || empty($input['command'])) {
        return ['code' => 400, 'error' => '发送者和命令必填'];
    }
    
    $result = Server::handleCommand($input['sender'], $input['command'], $input['params'] ?? []);
    return ['code' => 200, 'data' => $result];
}

function handleGetUserMessages() {
    $username = $_GET['username'] ?? '';
    $limit = intval($_GET['limit'] ?? 50);
    
    if (empty($username)) {
        return ['code' => 400, 'error' => '用户名必填'];
    }
    
    $messages = Server::getUserMessages($username, $limit);
    return ['code' => 200, 'data' => ['messages' => $messages]];
}

function handleGetMessageDetail() {
    $uuid = $_GET['uuid'] ?? '';
    
    if (empty($uuid)) {
        return ['code' => 400, 'error' => '消息UUID必填'];
    }
    
    $message = Server::getMessageByUuid($uuid);
    
    if ($message) {
        return ['code' => 200, 'data' => $message];
    } else {
        return ['code' => 404, 'error' => '消息不存在'];
    }
}
?>