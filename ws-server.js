// ws-server.js
const WebSocket = require("ws");
const http = require("http");
const url = require("url");

// HTTP server สำหรับรับ msg ผ่าน GET
const server = http.createServer((req, res) => {
    const query = url.parse(req.url, true).query;
    if (query.msg) {
        console.log("Broadcast:", query.msg);
            let payload = query.msg;

    try {
        payload = JSON.parse(payload); // แปลงสตริง → object
    } catch {}

    broadcast(JSON.stringify(payload)); // broadcast JSON ที่ถูกต้อง
    }
    res.writeHead(200);
    res.end("OK");
});

const wss = new WebSocket.Server({ server });

console.log("WebSocket Server started at ws://0.0.0.0:8081");

wss.on("connection", (ws) => {
    console.log("Client connected");
    ws.on("close", () => console.log("Client disconnected"));
});

function broadcast(msg) {
    for (const client of wss.clients) {
        if (client.readyState === WebSocket.OPEN) {
            client.send(msg);
        }
    }
}

server.listen(8081);
