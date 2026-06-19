# 聊天室后端 API 接口文档

## 基础信息

| 项目 | 说明 |
|------|------|
| 服务名称 | 聊天室后端服务 |
| 基础URL | `http://localhost:8000` |
| 响应格式 | JSON |
| 字符编码 | UTF-8 |
| 请求方式 | GET / POST |

---

## 一、认证接口

### 1.1 用户登录/注册

**接口地址：** `POST /auth/login`

**功能说明：** 
- 新用户：自动注册并登录
- 已注册用户：验证密码后登录

**请求参数：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| username | string | ✅ | 用户名 |
| password | string | ✅ | 密码 |

**请求示例：**
```bash
curl -X POST http://localhost:8000/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"alice","password":"123456"}'
```

**响应示例（成功）：**
```json
{
    "code": 200,
    "data": {
        "success": true,
        "message": "登录成功",
        "uuid": "uuid_67a3f8d1e2c4b"
    }
}
```

**响应示例（失败）：**
```json
{
    "code": 401,
    "error": "用户名或密码错误"
}
```
或
```json
{
    "code": 401,
    "error": "认证服务无响应"
}
```

---

### 1.2 用户退出

**接口地址：** `POST /auth/logout`

**功能说明：** 用户主动退出登录，发送@v信令通知外部服务

**请求参数：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| username | string | ✅ | 用户名 |

**请求示例：**
```bash
curl -X POST http://localhost:8000/auth/logout \
  -H "Content-Type: application/json" \
  -d '{"username":"alice"}'
```

**响应示例：**
```json
{
    "code": 200,
    "data": {
        "success": true
    }
}
```

---

### 1.3 获取用户信息

**接口地址：** `GET /auth/user?username={username}`

**功能说明：** 获取用户的基本信息

**请求参数：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| username | string | ✅ | 用户名（URL参数） |

**请求示例：**
```bash
curl http://localhost:8000/auth/user?username=alice
```

**响应示例（成功）：**
```json
{
    "code": 200,
    "data": {
        "username": "alice",
        "uuid": "uuid_67a3f8d1e2c4b",
        "first_login": 1702656000,
        "last_login": 1702742400,
        "login_count": 5,
        "is_active": 1,
        "created_at": 1702656000
    }
}
```

**响应示例（失败）：**
```json
{
    "code": 404,
    "error": "用户不存在"
}
```

---

## 二、消息接口

### 2.1 发送文本消息

**接口地址：** `POST /messages`

**功能说明：** 用户发送聊天室文本消息（@m text）

**请求参数：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| sender | string | ✅ | 发送者用户名 |
| content | string | ✅ | 消息内容 |

**请求示例：**
```bash
curl -X POST http://localhost:8000/messages \
  -H "Content-Type: application/json" \
  -d '{"sender":"alice","content":"Hello World"}'
```

**响应示例：**
```json
{
    "code": 200,
    "data": {
        "success": true,
        "message_id": "550e8400-e29b-41d4-a716-446655440000",
        "db_id": 123
    }
}
```

---

### 2.2 获取消息列表

**接口地址：** `GET /messages?limit={limit}&offset={offset}`

**功能说明：** 获取所有消息（按时间倒序排列）

**请求参数：**

| 参数 | 类型 | 必填 | 默认值 | 说明 |
|------|------|------|--------|------|
| limit | integer | ❌ | 100 | 返回条数（最大500） |
| offset | integer | ❌ | 0 | 偏移量，用于分页 |

**请求示例：**
```bash
curl http://localhost:8000/messages?limit=10
```

**响应示例：**
```json
{
    "code": 200,
    "data": {
        "messages": [
            {
                "id": 1,
                "uuid": "550e8400-e29b-41d4-a716-446655440000",
                "signal_type": "@m",
                "data_type": "text",
                "sender_name": "alice",
                "content": "Hello World",
                "image_hash": null,
                "image_path": null,
                "image_size": null,
                "external_data": null,
                "control_code": null,
                "control_params": null,
                "created_at": 1702656000,
                "status": "active"
            }
        ],
        "total": 1
    }
}
```

---

### 2.3 发送外部消息

**接口地址：** `POST /messages/external`

**功能说明：** 外部应用向聊天室发送消息（@e），数据长度限制256位

**请求参数：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| sender | string | ✅ | 发送者标识 |
| data | string | ✅ | 外部数据（≤256位） |
| source | string | ❌ | 来源应用名称 |

**请求示例：**
```bash
curl -X POST http://localhost:8000/messages/external \
  -H "Content-Type: application/json" \
  -d '{"sender":"monitor","data":"CPU:85% MEM:72%","source":"监控系统"}'
```

**响应示例：**
```json
{
    "code": 200,
    "data": {
        "success": true,
        "message_id": "550e8400-e29b-41d4-a716-446655440001",
        "db_id": 124
    }
}
```

**错误响应（数据超长）：**
```json
{
    "code": 400,
    "data": {
        "success": false,
        "error": "外部数据超过256位限制"
    }
}
```

---

### 2.4 发送控制命令

**接口地址：** `POST /messages/command`

**功能说明：** 发送控制命令（@s），如 `/ping`、`/help` 等

**请求参数：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| sender | string | ✅ | 发送者用户名 |
| command | string | ✅ | 命令（如 /ping） |
| params | array | ❌ | 命令参数列表 |

**请求示例：**
```bash
curl -X POST http://localhost:8000/messages/command \
  -H "Content-Type: application/json" \
  -d '{"sender":"alice","command":"/ping","params":[]}'
```

**响应示例：**
```json
{
    "code": 200,
    "data": {
        "success": true,
        "message_id": "550e8400-e29b-41d4-a716-446655440002"
    }
}
```

---

### 2.5 获取用户消息

**接口地址：** `GET /messages/user?username={username}&limit={limit}`

**功能说明：** 获取指定用户的聊天记录

**请求参数：**

| 参数 | 类型 | 必填 | 默认值 | 说明 |
|------|------|------|--------|------|
| username | string | ✅ | - | 用户名 |
| limit | integer | ❌ | 50 | 返回条数 |

**请求示例：**
```bash
curl http://localhost:8000/messages/user?username=alice&limit=10
```

**响应示例：**
```json
{
    "code": 200,
    "data": {
        "messages": [
            {
                "id": 1,
                "uuid": "550e8400-e29b-41d4-a716-446655440000",
                "signal_type": "@m",
                "data_type": "text",
                "sender_name": "alice",
                "content": "Hello World",
                "created_at": 1702656000,
                "status": "active"
            }
        ]
    }
}
```

---

### 2.6 获取消息详情

**接口地址：** `GET /messages/detail?uuid={uuid}`

**功能说明：** 根据UUID获取单条消息的完整信息

**请求参数：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| uuid | string | ✅ | 消息UUID |

**请求示例：**
```bash
curl http://localhost:8000/messages/detail?uuid=550e8400-e29b-41d4-a716-446655440000
```

**响应示例（成功）：**
```json
{
    "code": 200,
    "data": {
        "id": 1,
        "uuid": "550e8400-e29b-41d4-a716-446655440000",
        "signal_type": "@m",
        "data_type": "text",
        "sender_name": "alice",
        "content": "Hello World",
        "created_at": 1702656000,
        "status": "active"
    }
}
```

**响应示例（失败）：**
```json
{
    "code": 404,
    "error": "消息不存在"
}
```

---

## 三、系统接口

### 3.1 健康检查

**接口地址：** `GET /health`

**功能说明：** 检查服务是否正常运行

**请求示例：**
```bash
curl http://localhost:8000/health
```

**响应示例：**
```json
{
    "code": 200,
    "data": {
        "status": "ok",
        "timestamp": 1702656000,
        "service": "chatroom-backend"
    }
}
```

---

## 四、接口速查表

| 方法 | 路径 | 说明 | 认证要求 |
|------|------|------|---------|
| GET | /health | 健康检查 | 无 |
| POST | /auth/login | 用户登录/注册 | 无 |
| POST | /auth/logout | 用户退出 | 无（建议携带用户名） |
| GET | /auth/user | 获取用户信息 | 无 |
| POST | /messages | 发送文本消息 | 无 |
| GET | /messages | 获取消息列表 | 无 |
| POST | /messages/external | 发送外部消息 | 无 |
| POST | /messages/command | 发送控制命令 | 无 |
| GET | /messages/user | 获取用户消息 | 无 |
| GET | /messages/detail | 获取消息详情 | 无 |

---

## 五、错误码说明

| 状态码 | 说明 | 处理建议 |
|--------|------|---------|
| 200 | 成功 | 正常处理 |
| 400 | 参数错误 | 检查请求参数是否完整 |
| 401 | 认证失败 | 检查用户名/密码 |
| 404 | 资源不存在 | 检查路径或参数 |
| 405 | 方法不允许 | 检查请求方法 |
| 500 | 服务器错误 | 查看服务日志 |

---

## 六、消息类型说明

| 类型 | 标识 | 说明 | 使用场景 |
|------|------|------|---------|
| 聊天消息 | @m | 用户发送的聊天消息 | 普通聊天 |
| 外部消息 | @e | 外部应用发送的消息 | 监控告警、系统通知 |
| 控制命令 | @s | 系统控制命令 | /ping、/help等 |

### 消息字段说明

| 字段 | 类型 | 说明 |
|------|------|------|
| id | integer | 数据库自增ID |
| uuid | string | 消息全局唯一标识 |
| signal_type | string | @m / @e / @s |
| data_type | string | text / image / control |
| sender_name | string | 发送者用户名 |
| content | text | 文本消息内容 |
| external_data | string(256) | 外部消息数据 |
| control_code | string | 控制命令 |
| control_params | json | 命令参数 |
| created_at | integer | 创建时间戳 |
| status | string | active / deleted |

---

## 七、代码示例

### Python 调用示例

```python
import requests
import json

class ChatRoomAPI:
    def __init__(self, base_url='http://localhost:8000'):
        self.base_url = base_url
    
    def _request(self, method, path, data=None):
        url = f'{self.base_url}/{path}'
        headers = {'Content-Type': 'application/json'}
        
        if method == 'GET':
            response = requests.get(url, headers=headers)
        else:
            response = requests.post(url, json=data, headers=headers)
        
        return response.json()
    
    # 用户登录
    def login(self, username, password):
        return self._request('POST', 'auth/login', {
            'username': username,
            'password': password
        })
    
    # 用户退出
    def logout(self, username):
        return self._request('POST', 'auth/logout', {
            'username': username
        })
    
    # 发送消息
    def send_message(self, sender, content):
        return self._request('POST', 'messages', {
            'sender': sender,
            'content': content
        })
    
    # 发送外部消息
    def send_external(self, sender, data, source='external'):
        return self._request('POST', 'messages/external', {
            'sender': sender,
            'data': data,
            'source': source
        })
    
    # 发送命令
    def send_command(self, sender, command, params=None):
        return self._request('POST', 'messages/command', {
            'sender': sender,
            'command': command,
            'params': params or []
        })
    
    # 获取消息列表
    def get_messages(self, limit=100):
        return self._request('GET', f'messages?limit={limit}')
    
    # 获取用户消息
    def get_user_messages(self, username, limit=50):
        return self._request('GET', f'messages/user?username={username}&limit={limit}')

# 使用示例
if __name__ == '__main__':
    api = ChatRoomAPI()
    
    # 登录
    result = api.login('alice', '123456')
    print('登录:', result)
    
    # 发送消息
    result = api.send_message('alice', 'Hello from Python!')
    print('发送消息:', result)
    
    # 发送外部消息（监控告警）
    result = api.send_external('monitor', 'CPU:85% MEM:72%', '监控系统')
    print('外部消息:', result)
    
    # 发送命令
    result = api.send_command('alice', '/ping')
    print('命令:', result)
    
    # 获取消息
    result = api.get_messages(10)
    print('消息列表:', result)
```

---

### JavaScript / Node.js 调用示例

```javascript
// Node.js 环境
const axios = require('axios');

class ChatRoomAPI {
    constructor(baseURL = 'http://localhost:8000') {
        this.client = axios.create({
            baseURL: baseURL,
            headers: { 'Content-Type': 'application/json' }
        });
    }
    
    // 用户登录
    async login(username, password) {
        const response = await this.client.post('/auth/login', { username, password });
        return response.data;
    }
    
    // 用户退出
    async logout(username) {
        const response = await this.client.post('/auth/logout', { username });
        return response.data;
    }
    
    // 发送消息
    async sendMessage(sender, content) {
        const response = await this.client.post('/messages', { sender, content });
        return response.data;
    }
    
    // 发送外部消息
    async sendExternal(sender, data, source = 'external') {
        const response = await this.client.post('/messages/external', { sender, data, source });
        return response.data;
    }
    
    // 发送命令
    async sendCommand(sender, command, params = []) {
        const response = await this.client.post('/messages/command', { sender, command, params });
        return response.data;
    }
    
    // 获取消息列表
    async getMessages(limit = 100) {
        const response = await this.client.get(`/messages?limit=${limit}`);
        return response.data;
    }
    
    // 健康检查
    async health() {
        const response = await this.client.get('/health');
        return response.data;
    }
}

// 使用示例
(async () => {
    const api = new ChatRoomAPI();
    
    // 健康检查
    const health = await api.health();
    console.log('健康检查:', health);
    
    // 登录
    const login = await api.login('alice', '123456');
    console.log('登录:', login);
    
    // 发送消息
    const msg = await api.sendMessage('alice', 'Hello from Node.js!');
    console.log('发送消息:', msg);
    
    // 获取消息列表
    const messages = await api.getMessages(10);
    console.log('消息列表:', messages);
})();
```

---

### Java 调用示例

```java
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.net.URI;
import com.google.gson.Gson;

public class ChatRoomAPI {
    private String baseUrl;
    private HttpClient client;
    private Gson gson;
    
    public ChatRoomAPI(String baseUrl) {
        this.baseUrl = baseUrl;
        this.client = HttpClient.newHttpClient();
        this.gson = new Gson();
    }
    
    // 登录
    public String login(String username, String password) throws Exception {
        LoginRequest req = new LoginRequest(username, password);
        String json = gson.toJson(req);
        
        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(baseUrl + "/auth/login"))
            .header("Content-Type", "application/json")
            .POST(HttpRequest.BodyPublishers.ofString(json))
            .build();
        
        HttpResponse<String> response = client.send(request, HttpResponse.BodyHandlers.ofString());
        return response.body();
    }
    
    // 发送消息
    public String sendMessage(String sender, String content) throws Exception {
        MessageRequest req = new MessageRequest(sender, content);
        String json = gson.toJson(req);
        
        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(baseUrl + "/messages"))
            .header("Content-Type", "application/json")
            .POST(HttpRequest.BodyPublishers.ofString(json))
            .build();
        
        HttpResponse<String> response = client.send(request, HttpResponse.BodyHandlers.ofString());
        return response.body();
    }
    
    // 获取消息列表
    public String getMessages(int limit) throws Exception {
        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(baseUrl + "/messages?limit=" + limit))
            .GET()
            .build();
        
        HttpResponse<String> response = client.send(request, HttpResponse.BodyHandlers.ofString());
        return response.body();
    }
    
    // 内部类
    static class LoginRequest {
        String username;
        String password;
        LoginRequest(String username, String password) {
            this.username = username;
            this.password = password;
        }
    }
    
    static class MessageRequest {
        String sender;
        String content;
        MessageRequest(String sender, String content) {
            this.sender = sender;
            this.content = content;
        }
    }
}
```

---

## 八、外部应用集成流程

```
外部应用 → 调用API → 聊天室 → 存储消息 → 发送UDP信令 → 其他服务
```

### 典型集成场景

**1. 监控系统告警**
```python
# 监控系统检测到异常，发送告警到聊天室
api.send_external(
    sender='monitor',
    data='[告警] CPU使用率超过90%',
    source='监控系统'
)
```

**2. CI/CD 部署通知**
```python
# Jenkins 部署完成后通知
api.send_external(
    sender='jenkins',
    data='[部署] v2.0.1 已部署到生产环境',
    source='CI/CD'
)
```

**3. 业务数据推送**
```python
# ERP系统推送业务数据
api.send_external(
    sender='erp',
    data='今日销售额: ￥1,234,567',
    source='ERP系统'
)
```

---

*文档版本: v1.0*
*更新时间: 2026-06-19*