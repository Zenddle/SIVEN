const fs = require('fs');
const path = require('path');
const http = require('http');

const port = Number(process.env.PORT || 8080);
const backends = (process.env.BACKENDS || '127.0.0.1:8081,127.0.0.1:8082,127.0.0.1:8083,127.0.0.1:8084')
    .split(',')
    .map((backend) => backend.trim())
    .filter(Boolean);
const logFile = path.join(__dirname, '..', '..', 'docs', 'load', 'proxy.log');

fs.mkdirSync(path.dirname(logFile), { recursive: true });

let next = 0;

const server = http.createServer((req, res) => {
    const started = Date.now();
    const chunks = [];

    req.on('data', (chunk) => chunks.push(chunk));
    req.on('end', () => {
        const backend = backends[next % backends.length];
        next += 1;

        const [host, backendPort] = backend.split(':');
        const proxy = http.request({
            host,
            port: Number(backendPort),
            method: req.method,
            path: req.url,
            headers: { ...req.headers, host: backend },
        }, (upstream) => {
            res.writeHead(upstream.statusCode, upstream.headers);
            upstream.pipe(res);
            upstream.on('end', () => log(req, res, started));
        });

        proxy.on('error', (error) => {
            res.writeHead(502, { 'Content-Type': 'application/json' });
            res.end(JSON.stringify({ error: 'UPSTREAM_ERROR', message: error.message }));
            log(req, res, started, error.message);
        });

        proxy.end(Buffer.concat(chunks));
    });
});

function log(req, res, started, error) {
    const line = `${new Date().toISOString()} ${req.method} ${req.url} -> ${res.statusCode} ${Date.now() - started}ms${error ? ` error=${error}` : ''}\n`;
    fs.appendFileSync(logFile, line);
}

server.listen(port, '127.0.0.1', () => console.log(`load proxy on ${port}`));