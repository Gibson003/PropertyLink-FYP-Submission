import express from 'express';
import { spawn, ChildProcess, execFileSync } from 'child_process';
import { createProxyMiddleware, debugProxyErrorsPlugin, proxyEventsPlugin } from 'http-proxy-middleware';
import { fileURLToPath } from 'url';
import { dirname, join } from 'path';
import { createServer, isIPv4 } from 'net';
import { networkInterfaces } from 'os';
import { homedir } from 'os';
import { mkdirSync, chmodSync, appendFileSync, existsSync, statSync, readdirSync, unlinkSync, renameSync } from 'fs';
import { randomBytes } from 'crypto';

const app = express();
const PORT = 3000;
const PHP_PORT = 8888;
const PHP_HOST = '127.0.0.1';
const PROJECT_ROOT = dirname(fileURLToPath(import.meta.url));

let phpProcess: ChildProcess | null = null;
let stopping = false;
const LOG_ROOT = join(process.platform === 'win32'
  ? (process.env.LOCALAPPDATA || homedir())
  : (process.env.XDG_STATE_HOME || join(homedir(), '.local', 'state')), 'PropertyLink');
const LOG_DIR = join(LOG_ROOT, 'logs');
const SECURITY_DIR = join(LOG_ROOT, 'security');

function prepareProtectedLogs() {
  mkdirSync(LOG_DIR, { recursive: true, mode: 0o700 });
  mkdirSync(SECURITY_DIR, { recursive: true, mode: 0o700 });
  if (process.platform === 'win32') {
    const quote = (value: string) => "'" + value.replace(/'/g, "''") + "'";
    const script = `$acl=New-Object System.Security.AccessControl.DirectorySecurity;
      $acl.SetAccessRuleProtection($true,$false);
      $sid=[System.Security.Principal.WindowsIdentity]::GetCurrent().User;$acl.SetOwner($sid);
      foreach($identity in @($sid,([System.Security.Principal.SecurityIdentifier]::new('S-1-5-18')))) {
        $acl.AddAccessRule([System.Security.AccessControl.FileSystemAccessRule]::new($identity,'FullControl','ContainerInherit,ObjectInherit','None','Allow'))
      };[System.IO.Directory]::SetAccessControl(${quote(LOG_ROOT)},$acl);
      [System.IO.Directory]::SetAccessControl(${quote(LOG_DIR)},$acl);
      [System.IO.Directory]::SetAccessControl(${quote(SECURITY_DIR)},$acl);
      if(-not ([System.IO.Directory]::GetAccessControl(${quote(LOG_DIR)})).AreAccessRulesProtected){exit 1}`;
    try {
      execFileSync('powershell.exe', ['-NoProfile', '-NonInteractive', '-EncodedCommand',
        Buffer.from("$ErrorActionPreference='Stop';" + script, 'utf16le').toString('base64')], { stdio: 'ignore' });
    } catch {
      throw new Error('Protected PropertyLink diagnostic directory could not be secured. Server not started.');
    }
  } else {
    chmodSync(LOG_ROOT, 0o700);
    chmodSync(LOG_DIR, 0o700);
    chmodSync(SECURITY_DIR, 0o700);
  }
}

function recordServerError(event: 'php_engine_error' | 'diagnostic_failure' | 'proxy_failure' | 'backend_failure', status?: number, id = randomBytes(8).toString('hex')): string {
  try {
    const day = new Date().toISOString().slice(0, 10);
    const file = join(LOG_DIR, `engine-${day}.jsonl`);
    const line = JSON.stringify({ time: new Date().toISOString(), id, event, ...(status ? { status } : {}) }) + '\n';
    if (existsSync(file) && statSync(file).size + Buffer.byteLength(line) > 5 * 1024 * 1024) {
      if (existsSync(file + '.1')) unlinkSync(file + '.1');
      renameSync(file, file + '.1');
    }
    appendFileSync(file, line, { mode: 0o600 });
    const oldest = new Date(Date.now() - 6 * 86400000).toISOString().slice(0, 10);
    for (const name of readdirSync(LOG_DIR)) {
      const match = /^engine-(\d{4}-\d{2}-\d{2})\.jsonl(?:\.1)?$/.exec(name);
      if (match && match[1] < oldest) unlinkSync(join(LOG_DIR, name));
    }
  } catch {
    console.error(`PropertyLink diagnostic persistence unavailable. Reference ${id}`);
  }
  return id;
}

function recordPhpDiagnostics(lines: string[]): void {
  for (const line of lines) {
    if (/PropertyLink diagnostic persistence unavailable/.test(line)) recordServerError('diagnostic_failure');
    else if (/\b(?:PHP )?(?:Fatal error|Parse error|Warning|Notice|Deprecated|Uncaught)\b/i.test(line)) recordServerError('php_engine_error');
  }
}

function getLanAddress(): string | undefined {
  const address = process.env.PROPERTYLINK_LAN_IP;
  if (address === undefined) return undefined;
  if (!isIPv4(address)) {
    throw new Error('PROPERTYLINK_LAN_IP must be an explicitly assigned private IPv4 address.');
  }
  const octets = address.split('.').map(Number);
  const privateAddress = octets[0] === 10 ||
    (octets[0] === 172 && octets[1] >= 16 && octets[1] <= 31) ||
    (octets[0] === 192 && octets[1] === 168);
  const localInterface = Object.values(networkInterfaces()).flat().find(entry =>
    entry?.family === 'IPv4' && !entry.internal && entry.address === address);
  if (!privateAddress || !localInterface) {
    throw new Error('PROPERTYLINK_LAN_IP must match a private IPv4 address on this computer; public, loopback and unassigned addresses are not allowed.');
  }
  const numericAddress = octets.reduce((value, octet) => (value << 8) | octet, 0) >>> 0;
  const netmask = localInterface.netmask.split('.').map(Number)
    .reduce((value, octet) => (value << 8) | octet, 0) >>> 0;
  if (numericAddress === ((numericAddress & netmask) >>> 0) ||
      numericAddress === ((numericAddress | ~netmask) >>> 0)) {
    throw new Error('PROPERTYLINK_LAN_IP cannot be a subnet network or broadcast address.');
  }
  return address;
}

function requireFreePort(port: number, host = PHP_HOST): Promise<void> {
  return new Promise((resolve, reject) => {
    // Check binding directly: a firewall can drop TCP connection probes even
    // when the selected LAN port is available. Never probe a wildcard address.
    const probe = createServer();
    probe.once('error', (error: NodeJS.ErrnoException) => {
      reject(new Error(error.code === 'EADDRINUSE'
        ? `Port ${port} on ${host} is already in use. If PropertyLink is running, open http://localhost:3000.`
        : `Unable to bind local port ${port} on ${host}.`));
    });
    probe.listen({ host, port, exclusive: true }, () => {
      probe.close(error => error ? reject(error) : resolve());
    });
  });
}

function ensurePhpInstalled() {
  try {
    execFileSync('php', ['--version'], { stdio: 'ignore' });
  } catch {
    throw new Error('PHP is not available. Install PHP and add it to PATH before starting PropertyLink.');
  }
  const modules = execFileSync('php', ['-m'], { encoding: 'utf8' });
  if (!/^pdo_pgsql\s*$/im.test(modules)) {
    throw new Error('Enable extension=pdo_pgsql in php.ini to connect to Supabase.');
  }
  for (const required of ['fileinfo', 'curl']) {
    if (!new RegExp(`^${required}\\s*$`, 'im').test(modules)) {
      throw new Error(`Enable extension=${required} in php.ini for property image uploads, then restart PropertyLink.`);
    }
  }
}

function startPhpServer(): Promise<void> {
  return new Promise((resolve, reject) => {
    ensurePhpInstalled();

    console.log(`Starting PHP built-in server on ${PHP_HOST}:${PHP_PORT}...`);
    phpProcess = spawn('php', ['-d', 'display_errors=0', '-d', 'display_startup_errors=0',
      '-d', 'log_errors=1', '-d', 'error_log=php://stderr', '-d', 'zend.exception_ignore_args=1',
      '-d', 'expose_php=0', '-d', 'error_reporting=E_ALL',
      '-S', `${PHP_HOST}:${PHP_PORT}`, '-t', PROJECT_ROOT, join(PROJECT_ROOT, 'bin/dev-router.php')], {
      cwd: PROJECT_ROOT,
      stdio: ['ignore', 'inherit', 'pipe']
    });
    const timeout = setTimeout(() => reject(new Error('PHP did not start within 5 seconds. Check whether port 8888 is already in use.')), 5000);
    let ready = false;
    let diagnosticBuffer = '';
    phpProcess.stderr?.on('data', (chunk: Buffer) => {
      // Never forward raw engine text or access-log URLs (which can contain PII).
      diagnosticBuffer += chunk.toString();
      if (diagnosticBuffer.length > 65536) {
        recordServerError('php_engine_error');
        diagnosticBuffer = '';
      }
      const lines = diagnosticBuffer.split('\n');
      diagnosticBuffer = lines.pop() || '';
      recordPhpDiagnostics(lines);
      if (chunk.toString().includes('Development Server') && chunk.toString().includes('started')) {
        ready = true;
        clearTimeout(timeout);
        resolve();
      }
    });

    phpProcess.on('error', (err) => {
      clearTimeout(timeout);
      reject(err);
    });

    phpProcess.on('exit', (code, signal) => {
      clearTimeout(timeout);
      if (!ready) reject(new Error('PHP failed to start. Check the error above and whether port 8888 is already in use.'));
      else if (!stopping) {
        console.error(`PHP stopped (${code ?? signal}). Restart with npm run dev.`);
        process.exit(1);
      }
    });
  });
}

async function run() {
  // LAN access is opt-in and never changes the loopback-only PHP backend.
  const lanAddress = getLanAddress();
  await requireFreePort(PORT);
  if (lanAddress) await requireFreePort(PORT, lanAddress);
  await requireFreePort(PHP_PORT);
  prepareProtectedLogs();
  await startPhpServer();

  app.disable('x-powered-by');

  // Keep configuration, source files and CLI utilities outside the public routes.
  app.use((req, res, next) => {
    let path: string;
    try {
      path = decodeURIComponent(req.path).replace(/\\/g, '/');
    } catch {
      res.sendStatus(400);
      return;
    }
    if (path.split('/').some(segment => segment.startsWith('.')) ||
        /^\/(?:config|includes|database|bin|app|node_modules|src|tests|docs)(?:\/|$)/i.test(path) ||
        /\.(?:ts|tsx|json|sql|lock|log|md)$/i.test(path)) {
      res.sendStatus(404);
      return;
    }
    next();
  });

  // Proxy all requests directly to the native PHP web server
  app.use(
    createProxyMiddleware({
      target: `http://${PHP_HOST}:${PHP_PORT}`,
      changeOrigin: false,
      ws: true,
      // Keep lifecycle/error listeners, excluding the default URL logging plugin.
      ejectPlugins: true,
      plugins: [debugProxyErrorsPlugin, proxyEventsPlugin],
      selfHandleResponse: true,
      on: {
        proxyReq(upstream, request) {
          // Never trust a client-supplied identity header or forwarding chain.
          upstream.setHeader('X-PropertyLink-Client-IP', request.socket.remoteAddress || '127.0.0.1');
        },
        proxyRes(backend, _request, response) {
          const status = backend.statusCode || 502;
          if (status === 503 && backend.headers['x-propertylink-availability'] === 'business-schema-missing') {
            // Explicit expected availability response only. Never forward arbitrary backend error HTML.
            const supplied = backend.headers['x-propertylink-error-id'];
            const id = recordServerError('backend_failure', status,
              typeof supplied === 'string' && /^[a-f0-9]{16}$/.test(supplied) ? supplied : undefined);
            backend.resume();
            response.writeHead(503, { 'Content-Type': 'text/html; charset=UTF-8', 'Cache-Control': 'no-store', 'X-PropertyLink-Error-ID': id });
            response.end(`<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>PropertyLink — Business setup required</title><main style="max-width:48rem;margin:3rem auto;padding:1rem;font-family:system-ui"><h1>Business Management — database setup required</h1><p>The current environment does not have the required business schema or security prerequisites. These modules cannot save or retrieve business records yet.</p><p>Your original database has not been migrated or replaced. Properties, Customers, Follow-ups and Viewings remain available. Ask the administrator to verify the approved manual-management setup for independent PDF agreements and simple handovers. No migration is executed automatically.</p><p>Reference: ${id}</p><p><a href="/admin/index.php">Return to Dashboard</a> · <a href="/admin/customers.php">Customers</a></p></main></html>`);
            return;
          }
          if (status >= 500) {
            const supplied = backend.headers['x-propertylink-error-id'];
            const id = recordServerError('backend_failure', status,
              typeof supplied === 'string' && /^[a-f0-9]{16}$/.test(supplied) ? supplied : undefined);
            backend.resume();
            response.writeHead(status, { 'Content-Type': 'text/plain; charset=UTF-8', 'Cache-Control': 'no-store' });
            response.end(`The request could not be completed. Please try again. Reference: ${id}`);
            return;
          }
          const headers = { ...backend.headers };
          delete headers['x-powered-by'];
          response.writeHead(status, headers);
          backend.pipe(response);
        },
        error(_error, _request, response) {
          const id = recordServerError('proxy_failure', 502);
          if ('writeHead' in response) {
            if (!response.headersSent) response.writeHead(502, { 'Content-Type': 'text/plain; charset=UTF-8', 'Cache-Control': 'no-store' });
            response.end(`The service is temporarily unavailable. Please try again. Reference: ${id}`);
          } else response.end();
        }
      }
    })
  );

  for (const host of [PHP_HOST, ...(lanAddress ? [lanAddress] : [])]) {
    await new Promise<void>((resolve, reject) => {
      const server = app.listen(PORT, host, () => {
        console.log(host === PHP_HOST
          ? `PropertyLink Application running at http://localhost:${PORT}`
          : `PropertyLink private LAN testing at http://${host}:${PORT} (Windows Firewall may restrict access).`);
        resolve();
      });
      server.on('error', reject);
    });
  }
}

// Clean up child process on exit
process.on('SIGTERM', () => {
  stopping = true;
  if (phpProcess) phpProcess.kill('SIGTERM');
  process.exit(0);
});

process.on('SIGINT', () => {
  stopping = true;
  if (phpProcess) phpProcess.kill('SIGINT');
  process.exit(0);
});

run().catch((err) => {
  stopping = true;
  console.error(err instanceof Error ? err.message : 'Unable to start PropertyLink.');
  if (phpProcess) phpProcess.kill();
  process.exit(1);
});
