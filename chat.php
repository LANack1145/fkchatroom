<?php
session_start();

$db = new SQLite3('chat.db');
$db->exec("CREATE TABLE IF NOT EXISTS users (
    username TEXT PRIMARY KEY,
    password TEXT
)");
$db->exec("CREATE TABLE IF NOT EXISTS messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT,
    content TEXT,
    time INTEGER
)");

if ($_POST['action'] === 'register' && $_POST['username'] && $_POST['password']) {
    $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
    try {
        $stmt = $db->prepare("INSERT INTO users VALUES (:u, :p)");
        $stmt->bindValue(':u', $_POST['username']);
        $stmt->bindValue(':p', $hashed);
        $stmt->execute();
        $reg_error = false;
        $_SESSION['username'] = $_POST['username'];
        header('Location: ?');
        exit;
    } catch (Exception $e) {
        $reg_error = "用户名已存在";
    }
}

if ($_POST['action'] === 'login' && $_POST['username'] && $_POST['password']) {
    $stmt = $db->prepare("SELECT password FROM users WHERE username = :u");
    $stmt->bindValue(':u', $_POST['username']);
    $result = $stmt->execute();
    $row = $result->fetchArray();
    if ($row && password_verify($_POST['password'], $row['password'])) {
        $_SESSION['username'] = $_POST['username'];
        header('Location: ?');
        exit;
    } else {
        $login_error = "用户名或密码错误";
    }
}

if ($_GET['logout']) {
    session_destroy();
    header('Location: ?');
    exit;
}

if ($_SESSION['username'] && $_POST['msg']) {
    $stmt = $db->prepare("INSERT INTO messages (username, content, time) VALUES (:u, :c, :t)");
    $stmt->bindValue(':u', $_SESSION['username']);
    $stmt->bindValue(':c', $_POST['msg']);
    $stmt->bindValue(':t', time());
    $stmt->execute();
    header('Location: ?');
    exit;
}

if ($_SESSION['username'] && $_GET['delete']) {
    $stmt = $db->prepare("DELETE FROM messages WHERE id = :id AND username = :u");
    $stmt->bindValue(':id', $_GET['delete']);
    $stmt->bindValue(':u', $_SESSION['username']);
    $stmt->execute();
    header('Location: ?');
    exit;
}
?>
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
        .delete {
            color: #f85149;
            text-decoration: none;
            margin-left: 10px;
            font-size: 10px;
        }
        .delete:hover {
            color: #ff7b72;
        }
        .input-area {
            border-top: 1px solid #1f6f8b;
            padding-top: 8px;
        }
        form {
            display: flex;
            gap: 6px;
        }
        input, button {
            background: #161b22;
            border: 1px solid #1f6f8b;
            color: #c9d1d9;
            font-family: '微软雅黑', 'Microsoft YaHei', monospace;
            font-size: 12px;
            padding: 6px 10px;
        }
        input {
            flex: 1;
        }
        input:focus {
            outline: none;
            border-color: #58a6ff;
        }
        button {
            cursor: pointer;
        }
        button:hover {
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
        }
        .auth-form {
            display: inline-flex;
            gap: 6px;
        }
        .auth-form input {
            font-size: 11px;
            padding: 4px 8px;
        }
        .auth-form button {
            font-size: 11px;
            padding: 4px 10px;
        }
        .error {
            color: #f85149;
            margin-left: 10px;
            font-size: 11px;
        }
        a {
            color: #58a6ff;
            text-decoration: none;
            font-size: 11px;
        }
        a:hover {
            text-decoration: underline;
        }
        hr {
            border-color: #21262d;
        }
        .user-info {
            font-size: 11px;
        }
        .logout-link {
            font-size: 11px;
        }
    </style>
</head>
<body>
<div class="auth-bar">
    <?php if ($_SESSION['username']): ?>
        <span class="user-info">用户: <?php echo htmlspecialchars($_SESSION['username']); ?> 已登录</span>
        <div>
            <a href="?logout=1" class="logout-link">[退出登录]</a>
        </div>
    <?php else: ?>
        <form method="post" class="auth-form">
            <input type="text" name="username" placeholder="用户名" required>
            <input type="password" name="password" placeholder="密码" required>
            <button type="submit" name="action" value="login">登录</button>
            <button type="submit" name="action" value="register">注册</button>
            <?php if (isset($reg_error)): ?><span class="error"><?php echo $reg_error; ?></span><?php endif; ?>
            <?php if (isset($login_error)): ?><span class="error"><?php echo $login_error; ?></span><?php endif; ?>
        </form>
    <?php endif; ?>
</div>

<?php if ($_SESSION['username']): ?>
    <div class="messages" id="messages">
        <?php
        $result = $db->query("SELECT id, username, content, time FROM messages ORDER BY id DESC LIMIT 200");
        $messages = [];
        while ($row = $result->fetchArray()) {
            $messages[] = $row;
        }
        foreach (array_reverse($messages) as $msg):
        ?>
            <div class="message">
                <span class="time">[<?php echo date('H:i:s', $msg['time']); ?>]</span>
                <span class="username">&lt;<?php echo htmlspecialchars($msg['username']); ?>&gt;</span>
                <span class="content"><?php echo htmlspecialchars($msg['content']); ?></span>
                <?php if ($msg['username'] === $_SESSION['username']): ?>
                    <a href="?delete=<?php echo $msg['id']; ?>" class="delete" onclick="return confirm('删除这条消息？')">[删除]</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="input-area">
        <form method="post">
            <input type="text" name="msg" placeholder="输入消息，按回车发送" autocomplete="off" autofocus>
            <button type="submit">发送</button>
        </form>
    </div>

    <script>
        const msgDiv = document.getElementById('messages');
        msgDiv.scrollTop = msgDiv.scrollHeight;
        setInterval(() => {
            fetch(window.location.href)
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newMsgDiv = doc.getElementById('messages');
                    if (newMsgDiv && msgDiv.innerHTML !== newMsgDiv.innerHTML) {
                        msgDiv.innerHTML = newMsgDiv.innerHTML;
                        msgDiv.scrollTop = msgDiv.scrollHeight;
                    }
                });
        }, 3000);
    </script>
<?php endif; ?>
</body>
</html>
