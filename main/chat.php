<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>终端聊天室</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: #0d1117;
            color: #c9d1d9;
            font-family: '微软雅黑', 'Microsoft YaHei', monospace;
            font-size: 12px;
            padding: 16px;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .messages {
            flex: 1;
            overflow-y: auto;
            border: 1px solid #1f6f8b;
            padding: 8px;
            margin-bottom: 10px;
            background: #0d1117;
        }
        .message {
            border-bottom: 1px solid #21262d;
            padding: 3px 0;
            white-space: pre-wrap;
            word-break: break-all;
            font-size: 11px;
        }
        .message.system {
            color: #8b949e;
            font-style: italic;
        }
        .message .tag {
            font-size: 9px;
            padding: 1px 4px;
            border-radius: 3px;
            margin-right: 4px;
            display: inline-block;
        }
        .message .tag-m { background: #58a6ff; color: #0d1117; }
        .message .tag-e { background: #2ea043; color: #0d1117; }
        .message .tag-s { background: #f0883e; color: #0d1117; }
        .time {
            color: #8b949e;
            margin-right: 10px;
            font-size: 10px;
        }
        .username {
            color: #ffb86c;
            margin-right: 10px;
            font-size: 11px;
        }
        .content {
            color: #c9d1d9;
        }
        .external-data {
            color: #8b949e;
            font-size: 11px;
        }
        .control-code {
            color: #f0883e;
        }
        .delete {
            color: #f85149;
            text-decoration: none;
            margin-left: 10px;
            font-size: 10px;
            cursor: pointer;
        }
        .delete:hover {
            color: #ff7b72;
        }
        .input-area {
            border-top: 1px solid #1f6f8b;
            padding-top: 8px;
        }
        .input-area form {
            display: flex;
            gap: 6px;
        }
        .input-area input, .input-area button {
            background: #161b22;
            border: 1px solid #1f6f8b;
            color: #c9d1d9;
            font-family: '微软雅黑', 'Microsoft YaHei', monospace;
            font-size: 12px;
            padding: 6px 10px;
        }
        .input-area input {
            flex: 1;
        }
        .input-area input:focus {
            outline: none;
            border-color: #58a6ff;
        }
        .input-area button {
            cursor: pointer;
        }
        .input-area button:hover {
            background: #1f6f8b;
            color: #0d1117;
        }
        .auth-bar {
            margin-bottom: 10px;
            padding: 6px 8px;
            border: 1px solid #1f6f8b;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #161b22;
            font-size: 11px;
            flex-wrap: wrap;
            gap: 6px;
        }
        .auth-form {
            display: inline-flex;
            gap: 6px;
            flex-wrap: wrap;
            align-items: center;
        }
        .auth-form input {
            font-size: 11px;
            padding: 4px 8px;
            background: #0d1117;
            border: 1px solid #1f6f8b;
            color: #c9d1d9;
            font-family: '微软雅黑', 'Microsoft YaHei', monospace;
        }
        .auth-form input:focus {
            outline: none;
            border-color: #58a6ff;
        }
        .auth-form button {
            font-size: 11px;
            padding: 4px 10px;
            background: #161b22;
            border: 1px solid #1f6f8b;
            color: #c9d1d9;
            cursor: pointer;
            font-family: '微软雅黑', 'Microsoft YaHei', monospace;
        }
        .auth-form button:hover {
            background: #1f6f8b;
            color: #0d1117;
        }
        .error {
            color: #f85149;
            margin-left: 10px;
            font-size: 11px;
        }
        .success-msg {
            color: #2ea043;
            margin-left: 10px;
            font-size: 11px;
        }
        a {
            color: #58a6ff;
            text-decoration: none;
            font-size: 11px;
            cursor: pointer;
        }
        a:hover {
            text-decoration: underline;
        }
        .user-info {
            font-size: 11px;
        }
        .logout-link {
            font-size: 11px;
            cursor: pointer;
        }
        .status-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 6px;
        }
        .status-dot.online { background: #2ea043; }
        .status-dot.offline { background: #8b949e; }
        .loading {
            color: #8b949e;
            font-size: 11px;
            text-align: center;
            padding: 20px;
        }
        .empty {
            color: #8b949e;
            text-align: center;
            padding: 20px;
            font-size: 12px;
        }
        /* 滚动条样式 */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #161b22;
        }
        ::-webkit-scrollbar-thumb {
            background: #30363d;
            border-radius: 3px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #1f6f8b;
        }
    </style>
</head>
<body>

<div id="app">
    <!-- 认证栏 -->
    <div class="auth-bar" id="authBar">
        <div id="authContent">
            <!-- 由JS动态渲染 -->
        </div>
    </div>

    <!-- 消息列表 -->
    <div class="messages" id="messages">
        <div class="loading">加载中...</div>
    </div>

    <!-- 输入区域 -->
    <div class="input-area" id="inputArea" style="display:none;">
        <form id="messageForm" onsubmit="return sendMessage(event)">
            <input type="text" id="msgInput" placeholder="输入消息，按回车发送" autocomplete="off" autofocus>
            <button type="submit">发送</button>
        </form>
    </div>
</div>

<script>
// ============================================================
//  配置
// ============================================================
const API_BASE = 'http://localhost:8000';
const POLL_INTERVAL = 3000;

// ============================================================
//  状态
// ============================================================
let state = {
    username: localStorage.getItem('chat_username') || '',
    isLoggedIn: false,
    messages: [],
    pollingTimer: null,
    lastMessageId: 0
};

// ============================================================
//  API 调用
// ============================================================
async function apiRequest(method, path, data = null) {
    const url = `${API_BASE}/${path}`;
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json'
        }
    };
    if (data) {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(url, options);
        const result = await response.json();
        return { status: response.status, data: result };
    } catch (e) {
        console.error('API请求失败:', e);
        return { status: 500, data: { error: '网络错误' } };
    }
}

// ============================================================
//  认证相关
// ============================================================
async function handleLogin(username, password) {
    const result = await apiRequest('POST', 'auth/login', { username, password });
    
    if (result.status === 200 && result.data.data?.success) {
        state.username = username;
        state.isLoggedIn = true;
        localStorage.setItem('chat_username', username);
        renderAuthBar();
        renderMessages();
        showInputArea(true);
        startPolling();
        return { success: true };
    } else {
        const errorMsg = result.data?.error || result.data?.data?.message || '登录失败';
        return { success: false, error: errorMsg };
    }
}

async function handleLogout() {
    if (!state.username) return;
    
    await apiRequest('POST', 'auth/logout', { username: state.username });
    
    state.isLoggedIn = false;
    state.username = '';
    localStorage.removeItem('chat_username');
    state.messages = [];
    stopPolling();
    showInputArea(false);
    renderAuthBar();
    renderMessages();
}

// ============================================================
//  消息相关
// ============================================================
async function sendMessage(e) {
    e.preventDefault();
    const input = document.getElementById('msgInput');
    const content = input.value.trim();
    if (!content || !state.isLoggedIn) return false;
    
    // 检查是否为命令
    if (content.startsWith('/')) {
        const parts = content.split(' ');
        const command = parts[0];
        const params = parts.slice(1);
        await apiRequest('POST', 'messages/command', {
            sender: state.username,
            command: command,
            params: params
        });
    } else {
        await apiRequest('POST', 'messages', {
            sender: state.username,
            content: content
        });
    }
    
    input.value = '';
    input.focus();
    return false;
}

async function fetchMessages() {
    if (!state.isLoggedIn) return;
    
    const result = await apiRequest('GET', `messages?limit=100`);
    
    if (result.status === 200 && result.data.data?.messages) {
        const messages = result.data.data.messages;
        // 检查是否有新消息
        if (messages.length > 0) {
            const latestId = messages[messages.length - 1]?.id || 0;
            if (latestId > state.lastMessageId) {
                state.messages = messages;
                state.lastMessageId = latestId;
                renderMessages();
            }
        }
    }
}

// ============================================================
//  渲染函数
// ============================================================
function renderAuthBar() {
    const container = document.getElementById('authContent');
    
    if (state.isLoggedIn && state.username) {
        container.innerHTML = `
            <span class="user-info">
                <span class="status-dot online"></span>
                用户: <strong>${escapeHtml(state.username)}</strong> 已登录
            </span>
            <div>
                <a class="logout-link" onclick="handleLogout()">[退出登录]</a>
            </div>
        `;
    } else {
        container.innerHTML = `
            <form class="auth-form" onsubmit="return doLogin(event)">
                <input type="text" id="loginUsername" placeholder="用户名" required value="${escapeHtml(state.username)}">
                <input type="password" id="loginPassword" placeholder="密码" required>
                <button type="submit">登录</button>
                <span id="authError" class="error"></span>
            </form>
        `;
        // 如果之前有用户名，自动聚焦到密码框
        if (state.username) {
            setTimeout(() => {
                const pwd = document.getElementById('loginPassword');
                if (pwd) pwd.focus();
            }, 100);
        }
    }
}

function renderMessages() {
    const container = document.getElementById('messages');
    
    if (!state.isLoggedIn) {
        container.innerHTML = `<div class="empty">请登录后查看消息</div>`;
        return;
    }
    
    if (state.messages.length === 0) {
        container.innerHTML = `<div class="empty">暂无消息，发送第一条吧~</div>`;
        return;
    }
    
    let html = '';
    for (const msg of state.messages) {
        const time = new Date(msg.created_at * 1000).toLocaleTimeString();
        const sender = escapeHtml(msg.sender_name || '系统');
        const signalType = msg.signal_type || '';
        const dataType = msg.data_type || '';
        
        let contentHtml = '';
        let tagHtml = '';
        
        if (signalType === '@m' && dataType === 'text') {
            tagHtml = `<span class="tag tag-m">@m</span>`;
            contentHtml = `<span class="content">${escapeHtml(msg.content || '')}</span>`;
        } else if (signalType === '@m' && dataType === 'image') {
            tagHtml = `<span class="tag tag-m">📷</span>`;
            contentHtml = `<span class="content">[图片] ${escapeHtml(msg.image_path || '')}</span>`;
        } else if (signalType === '@e') {
            tagHtml = `<span class="tag tag-e">@e</span>`;
            contentHtml = `<span class="external-data">${escapeHtml(msg.external_data || '')}</span>`;
        } else if (signalType === '@s') {
            tagHtml = `<span class="tag tag-s">⚡</span>`;
            contentHtml = `<span class="control-code">${escapeHtml(msg.control_code || '')}</span>`;
            if (msg.control_params && msg.control_params !== '[]') {
                contentHtml += ` <span style="color:#8b949e;font-size:10px;">${escapeHtml(msg.control_params)}</span>`;
            }
        } else {
            contentHtml = `<span class="content">${escapeHtml(msg.content || msg.external_data || '')}</span>`;
        }
        
        // 删除按钮（仅自己的消息）
        let deleteHtml = '';
        if (state.isLoggedIn && msg.sender_name === state.username && signalType === '@m') {
            deleteHtml = `<span class="delete" onclick="deleteMessage('${msg.uuid}')">[删除]</span>`;
        }
        
        html += `
            <div class="message" data-id="${msg.id}">
                <span class="time">[${time}]</span>
                ${tagHtml}
                <span class="username">&lt;${sender}&gt;</span>
                ${contentHtml}
                ${deleteHtml}
            </div>
        `;
    }
    
    container.innerHTML = html;
    container.scrollTop = container.scrollHeight;
}

function showInputArea(show) {
    document.getElementById('inputArea').style.display = show ? 'block' : 'none';
}

// ============================================================
//  登录表单处理
// ============================================================
async function doLogin(e) {
    e.preventDefault();
    const username = document.getElementById('loginUsername').value.trim();
    const password = document.getElementById('loginPassword').value.trim();
    const errorEl = document.getElementById('authError');
    
    if (!username || !password) {
        errorEl.textContent = '请输入用户名和密码';
        return false;
    }
    
    errorEl.textContent = '⏳ 验证中...';
    errorEl.style.color = '#58a6ff';
    
    const result = await handleLogin(username, password);
    
    if (result.success) {
        errorEl.textContent = '';
        document.getElementById('msgInput')?.focus();
    } else {
        errorEl.textContent = '❌ ' + result.error;
        errorEl.style.color = '#f85149';
    }
    
    return false;
}

// ============================================================
//  删除消息
// ============================================================
async function deleteMessage(uuid) {
    if (!confirm('删除这条消息？')) return;
    
    // 直接调用API删除（需要实现删除接口，这里通过发送特殊命令模拟）
    // 实际应该实现 DELETE /messages/:uuid
    // 暂时通过发送命令来删除
    await apiRequest('POST', 'messages/command', {
        sender: state.username,
        command: '/delete',
        params: [uuid]
    });
    
    // 刷新消息列表
    await fetchMessages();
}

// ============================================================
//  轮询
// ============================================================
function startPolling() {
    stopPolling();
    fetchMessages(); // 立即获取一次
    state.pollingTimer = setInterval(fetchMessages, POLL_INTERVAL);
}

function stopPolling() {
    if (state.pollingTimer) {
        clearInterval(state.pollingTimer);
        state.pollingTimer = null;
    }
}

// ============================================================
//  工具函数
// ============================================================
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ============================================================
//  初始化
// ============================================================
function init() {
    // 检查是否有保存的用户名
    if (state.username) {
        // 显示登录状态，等待用户输入密码
        renderAuthBar();
        renderMessages();
        // 自动聚焦到密码框
        setTimeout(() => {
            const pwd = document.getElementById('loginPassword');
            if (pwd) pwd.focus();
        }, 200);
    } else {
        renderAuthBar();
        renderMessages();
        setTimeout(() => {
            const user = document.getElementById('loginUsername');
            if (user) user.focus();
        }, 200);
    }
}

// 页面加载完成后初始化
document.addEventListener('DOMContentLoaded', init);
</script>

</body>
</html>