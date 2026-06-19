# test_client.py - Python测试脚本
import socket
import json
import sys
import time
import sqlite3

UDP_HOST = '127.0.0.1'
UDP_PORT = 9527
CHAT_URL = 'http://localhost:8000/chat.php'

def send_udp(data):
    sock = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
    message = json.dumps(data).encode()
    sock.sendto(message, (UDP_HOST, UDP_PORT))
    sock.close()
    print("✓ UDP消息已发送")

def listen_udp():
    sock = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
    sock.bind(('127.0.0.1', 9528))
    sock.settimeout(1)
    print("监听UDP消息...")
    while True:
        try:
            data, addr = sock.recvfrom(4096)
            print(f"\n[{time.strftime('%H:%M:%S')}] 收到: {json.dumps(json.loads(data), indent=2)}")
        except socket.timeout:
            continue

def show_help():
    print("""
========================================
  信令聊天室 - Python测试客户端
========================================

用法: python test_client.py [命令] [参数]

命令:
  listen             监听UDP消息
  send @m [用户] [消息]    发送文本消息
  send @e [用户] [数据]    发送外部消息
  send @s [用户] [/命令]   发送控制命令
  db show [表名]    显示表内容
  db query [SQL]    执行查询
  help              显示帮助
""")

if __name__ == '__main__':
    if len(sys.argv) < 2:
        show_help()
        sys.exit(0)
    
    cmd = sys.argv[1]
    
    if cmd == 'listen':
        listen_udp()
        
    elif cmd == 'send':
        stype = sys.argv[2]
        if stype == '@m':
            sender = sys.argv[3] if len(sys.argv) > 3 else 'tester'
            content = sys.argv[4] if len(sys.argv) > 4 else 'test'
            send_udp({
                'signal': '@m',
                'data_type': 'text',
                'message_id': str(time.time()),
                'timestamp': int(time.time()),
                'sender': {'name': sender},
                'payload': {'content': content}
            })
            print(f"发送 @m: {sender} -> {content}")
            
        elif stype == '@e':
            sender = sys.argv[3] if len(sys.argv) > 3 else 'external'
            data = sys.argv[4] if len(sys.argv) > 4 else 'test_data'
            send_udp({
                'signal': '@e',
                'message_id': str(time.time()),
                'timestamp': int(time.time()),
                'sender': {'name': sender},
                'payload': {'data': data}
            })
            print(f"发送 @e: {sender} -> {data}")
            
        elif stype == '@s':
            sender = sys.argv[3] if len(sys.argv) > 3 else 'admin'
            command = sys.argv[4] if len(sys.argv) > 4 else '/help'
            send_udp({
                'signal': '@s',
                'data_type': 'control',
                'message_id': str(time.time()),
                'timestamp': int(time.time()),
                'sender': {'name': sender},
                'payload': {'code': command, 'params': sys.argv[5:]}
            })
            print(f"发送 @s: {sender} -> {command}")
            
    elif cmd == 'db':
        db = sqlite3.connect('chat.db')
        action = sys.argv[2] if len(sys.argv) > 2 else 'show'
        if action == 'show':
            table = sys.argv[3] if len(sys.argv) > 3 else 'messages'
            cursor = db.execute(f"SELECT * FROM {table} ORDER BY id DESC LIMIT 20")
            print(f"\n=== {table} 表 ===\n")
            for row in cursor.fetchall():
                print(row)
        elif action == 'query':
            sql = sys.argv[3] if len(sys.argv) > 3 else 'SELECT * FROM messages LIMIT 5'
            cursor = db.execute(sql)
            for row in cursor.fetchall():
                print(row)
        db.close()
        
    else:
        show_help()