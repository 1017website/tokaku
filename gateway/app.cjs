const http = require('node:http');
const crypto = require('node:crypto');
const fs = require('node:fs/promises');
const path = require('node:path');
const pino = require('pino');
const baileysVersion = require('@whiskeysockets/baileys/package.json').version;
const { setTimeout: delay } = require('node:timers/promises');
const instance = crypto.randomBytes(6).toString('hex');

const token = process.env.GATEWAY_TOKEN || '';
if (token.length < 32) throw new Error('GATEWAY_TOKEN must contain at least 32 characters');
const data = path.resolve(process.env.GATEWAY_DATA_DIR || path.join(__dirname, 'data'));
const sessionDir = path.join(data, 'session');
let sessionIdentity;
let socket, qr, connected = false, reconnectTimer, stopping = false;
let qrRows;
let status = 'starting';
let chain = Promise.resolve();
let lastDisconnect = null;
let failures = 0;
// Keep the last working revision if the hosting provider cannot fetch sw.js.
let webVersion = [2, 3000, 1061047659];
let versionSource = 'fallback';
let nextVersionCheck = 0;
let lastVersionCheck = 0;

async function refreshWebVersion(fetchVersion) {
  if (Date.now() < nextVersionCheck) return;
  lastVersionCheck = Date.now();
  nextVersionCheck = lastVersionCheck + 5 * 60_000;
  const { version, isLatest } = await fetchVersion({ signal: AbortSignal.timeout(6000) }).catch(() => ({}));
  if (isLatest && Array.isArray(version) && version.length === 3 &&
      version.every(n => Number.isSafeInteger(n) && n > 0)) {
    webVersion = version;
    versionSource = 'whatsapp';
    nextVersionCheck = lastVersionCheck + 6 * 60 * 60_000;
  }
}

// Never log raw socket errors: they can contain credentials or session data.
function recordFailure(error, phase) {
  const message = String(error?.message || '');
  const network = error?.data?.code ?? error?.cause?.code ?? error?.code;
  const code = error?.output?.statusCode;
  const reason = message.startsWith('WebSocket Error') ? 'websocket'
    : message.startsWith('QR refs') ? 'qr_timeout'
    : message === 'Connection Failure' ? 'connection_failure'
    : message.startsWith('Stream Errored') ? 'stream_error' : phase;
  lastDisconnect = {
    at: new Date().toISOString(), reason,
    code: Number.isInteger(code) ? code : null,
    network: ['ENOTFOUND', 'EAI_AGAIN', 'ECONNREFUSED', 'ECONNRESET', 'ETIMEDOUT', 'EPIPE',
      'EHOSTUNREACH', 'ENETUNREACH', 'EACCES', 'EPERM', 'ERR_TLS_CERT_ALTNAME_INVALID',
      'CERT_HAS_EXPIRED', 'UNABLE_TO_VERIFY_LEAF_SIGNATURE'].includes(network) ? network : null,
    http: message.match(/Unexpected server response: (\d{3})/)?.[1] ?? null,
  };
  // Keep repeated failures from filling the shared hosting log.
  failures++;
  if (failures === 1 || failures % 30 === 0) console.warn('WA connection', lastDisconnect);
}

function authorized(req) {
  const actual = Buffer.from(req.headers.authorization || '');
  const expected = Buffer.from(`Bearer ${token}`);
  return actual.length === expected.length && crypto.timingSafeEqual(actual, expected);
}

async function connect() {
  const { default: makeSocket, useMultiFileAuthState, DisconnectReason, fetchLatestWaWebVersion } = await import('@whiskeysockets/baileys');
  const { state, saveCreds } = await useMultiFileAuthState(sessionDir);
  sessionIdentity = await fs.stat(sessionDir, { bigint: true });
  status = 'connecting';
  await refreshWebVersion(fetchLatestWaWebVersion);
  if (stopping) return;
  const active = makeSocket({
    auth: state, version: webVersion, logger: pino({ level: 'silent' }),
    markOnlineOnConnect: false, syncFullHistory: false, emitOwnEvents: false,
  });
  socket = active;
  socket.ev.on('creds.update', () => {
    if (socket === active) return saveCreds();
  });
  socket.ev.on('connection.update', update => {
    if (socket !== active || stopping) return;
    if (update.qr) { qr = update.qr; qrRows = undefined; status = 'pairing'; }
    if (update.connection === 'open') {
      connected = true; qr = qrRows = undefined; status = 'connected';
      failures = 0; lastDisconnect = null;
    }
    if (update.connection === 'close') {
      connected = false;
      qr = qrRows = undefined;
      const error = update.lastDisconnect?.error;
      recordFailure(error, 'closed');
      const versionRejected = lastDisconnect.reason === 'connection_failure' && lastDisconnect.code === 405;
      if (versionRejected) nextVersionCheck = lastVersionCheck + 5 * 60_000;
      const loggedOut = error?.output?.statusCode === DisconnectReason.loggedOut;
      status = loggedOut ? 'logged_out' : 'disconnected';
      if (!loggedOut) {
        clearTimeout(reconnectTimer);
        reconnectTimer = setTimeout(() => connect().catch(err => {
          status = 'connection_failed';
          recordFailure(err, 'reconnect');
        }), versionRejected ? Math.min(300_000, 5000 * 2 ** Math.min(failures, 6)) : 5000);
      }
    }
  });
}

function connectionState() {
  return { instance, uptime: Math.floor(process.uptime()), status, connected, failures, lastDisconnect };
}

// Render locally using the same pinned encoder as pair.cjs. Never send QR data to a QR service.
function pairingRows() {
  if (status !== 'pairing' || !qr || connected || stopping) return null;
  if (!qrRows) {
    const QRCode = require('qrcode-terminal/vendor/QRCode');
    const level = require('qrcode-terminal/vendor/QRCode/QRErrorCorrectLevel');
    const code = new QRCode(-1, level.M);
    code.addData(qr);
    code.make();
    qrRows = code.modules.map(row => row.map(Number).join(''));
  }
  return qrRows;
}

async function relink(res) {
  // Only replace a revoked session, never a live session or a temporary disconnect.
  if (stopping || connected || status !== 'logged_out') return reply(res, 409, { status });
  status = 'starting';
  socket = undefined;
  clearTimeout(reconnectTimer);
  try {
    // A replacement cPanel worker may already have created a new session.
    const current = await fs.stat(sessionDir, { bigint: true });
    if (stopping) return reply(res, 503, { status });
    if (current.dev === sessionIdentity.dev && current.ino === sessionIdentity.ino) {
      await fs.rename(sessionDir, path.join(data, 'revoked-' + crypto.randomUUID()));
    }
    await connect();
    return reply(res, 200, { status });
  } catch (error) {
    if (!stopping) status = 'logged_out';
    recordFailure(error, 'relink');
    return reply(res, 503, { error: 'Relink failed' });
  }
}

function reply(res, code, value) {
  res.writeHead(code, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
  res.end(JSON.stringify(value));
}

async function body(req) {
  let text = '';
  for await (const chunk of req) {
    text += chunk;
    if (Buffer.byteLength(text) > 16384) throw new Error('Body too large');
  }
  return JSON.parse(text);
}

function deliveryFailure(res, stage, error) {
  // Return only known categories. Baileys errors can include JIDs and session data.
  const message = String(error?.message || '');
  const code = error?.code ?? error?.cause?.code;
  const statusCode = error?.output?.statusCode;
  const knownCodes = ['EACCES', 'EPERM', 'EROFS', 'ENOSPC', 'EDQUOT', 'ENOENT', 'EIO', 'EMFILE',
    'ENOTDIR', 'ETIMEDOUT', 'ECONNRESET', 'EPIPE', 'ENOTFOUND', 'EAI_AGAIN', 'ERR_MODULE_NOT_FOUND'];
  const reason = knownCodes.includes(code) ? code
    : /timed? ?out/i.test(message) ? 'timeout'
    : /not authenticated/i.test(message) ? 'not_authenticated'
    : /connection (closed|lost)/i.test(message) ? 'connection_closed'
    : /no sessions|session error|no matching sessions/i.test(message) ? 'session_error'
    : /not.authorized|forbidden/i.test(message) ? 'forbidden'
    : /bad.request/i.test(message) ? 'bad_request'
    : /item.not.found/i.test(message) ? 'item_not_found'
    : /out of memory|allocation failed/i.test(message) ? 'memory'
    : error instanceof TypeError ? 'type_error'
    : error instanceof SyntaxError ? 'invalid_data' : 'unknown';
  const stack = String(error?.stack || '');
  const source = stack.match(/[/\\](messages-send|messages|generics|socket|signal|validate-connection|use-multi-file-auth-state|jid-utils|usync|index|app)\.c?js:\d+:\d+/i);
  // assertNodeErrorFree puts the WhatsApp error number in Boom.data, not output.statusCode.
  const waCode = Number.isInteger(error?.data) ? error.data : null;
  const operation = ['executeUSyncQuery', 'getUSyncDevices', 'assertSessions', 'relayMessage', 'sendMessage']
    .find(name => stack.includes(name)) ?? null;
  const diagnostic = { stage, reason, code: Number.isInteger(statusCode) ? statusCode : null,
    waCode, operation, source: source ? source[0].slice(1) : null };
  console.warn('WA delivery', diagnostic);
  return reply(res, 503, { error: 'Delivery failed', diagnostic });
}

async function send(payload, res, deadline) {
  if (!payload || typeof payload.id !== 'string') return reply(res, 422, { error: 'Invalid id, phone or text' });
  const { id, text } = payload;
  let phone = String(payload.phone || '').replace(/[\s()+-]/g, '');
  if (phone.startsWith('0')) phone = '62' + phone.slice(1);
  if (!/^[a-f0-9]{64}$/.test(id || '') || !/^[1-9][0-9]{7,14}$/.test(phone)
      || typeof text !== 'string' || !text.trim() || text.length > 8000) {
    return reply(res, 422, { error: 'Invalid id, phone or text' });
  }
  const receipt = path.join(data, 'receipts', id + '.json');
  const fingerprint = crypto.createHash('sha256').update(phone + ':' + text).digest('hex');
  const temporary = receipt + '.tmp';
  let stage = 'receipt_read';
  try {
    // A completed temporary receipt means a previous send succeeded before rename failed.
    for (const file of [receipt, temporary]) {
      let previous;
      try {
        previous = JSON.parse(await fs.readFile(file, 'utf8'));
      } catch (error) {
        if (error.code === 'ENOENT') continue;
        throw error;
      }
      if (previous.fingerprint !== fingerprint) return reply(res, 409, { status: 'already_processed' });
      if (file === temporary) {
        stage = 'receipt_rename';
        await fs.rename(temporary, receipt);
      }
      return reply(res, 200, { status: 'already_processed' });
    }
    stage = 'receipt_access';
    await fs.access(path.dirname(receipt), fs.constants.W_OK);
    // A cPanel worker may just have started. Keep the wait inside Laravel's 15s timeout.
    while (!connected && !stopping && !res.destroyed && Date.now() < deadline &&
        ['starting', 'connecting', 'disconnected'].includes(status)) {
      await delay(150);
    }
    if (res.destroyed) return;
    if (stopping) return reply(res, 503, { error: 'Gateway stopping', ...connectionState() });
    if (!connected) {
      return reply(res, 503, { error: 'WhatsApp disconnected', ...connectionState() });
    }
    if (Date.now() >= deadline) return reply(res, 503, { error: 'Gateway busy', ...connectionState() });
    stage = 'whatsapp_send';
    const result = await socket.sendMessage(phone + '@s.whatsapp.net', { text });
    stage = 'whatsapp_result';
    if (!result?.key?.id) throw new Error('Missing message ID');
    stage = 'receipt_write';
    await fs.writeFile(temporary, JSON.stringify({ fingerprint, messageId: result.key.id }), { mode: 0o600 });
    stage = 'receipt_rename';
    await fs.rename(temporary, receipt);
    reply(res, 200, { status: 'sent' });
  } catch (error) {
    return deliveryFailure(res, stage, error);
  }
}

const server = http.createServer(async (req, res) => {
  if (!authorized(req)) return reply(res, 401, { error: 'Unauthorized' });
  try {
    if (req.method === 'GET' && req.url === '/status') return reply(res, 200, {
      ...connectionState(), baileysVersion, webVersion, versionSource, deliveryDiagnostics: true, shutdownGuard: true,
    });
    if (req.method === 'GET' && req.url === '/qr') return reply(res, qr ? 200 : 409, { qr: qr || null, status });
    if (req.method === 'GET' && req.url === '/pairing') return reply(res, 200, { status, rows: pairingRows() });
    if (req.method === 'POST' && req.url === '/pairing') return await relink(res);
    if (req.method === 'POST' && req.url === '/send') {
      const payload = await body(req);
      if (payload?.checkOnly === true && !payload.id) {
        return reply(res, 200, { checkOnly: true, ...connectionState() });
      }
      const deadline = Date.now() + 8000;
      chain = chain.then(() => send(payload, res, deadline)).catch(() => reply(res, 503, { error: 'Delivery failed' }));
      return;
    }
    reply(res, 404, { error: 'Not found' });
  } catch { reply(res, 400, { error: 'Invalid request' }); }
});

async function start() {
  await fs.mkdir(path.join(data, 'receipts'), { recursive: true, mode: 0o700 });
  server.listen(process.env.PORT || 3000);
  await connect();
}
function shutdown() {
  if (stopping) return;
  stopping = true;
  connected = false;
  status = 'stopping';
  qr = qrRows = undefined;
  clearTimeout(reconnectTimer);
  // Hosting adapters may keep the listener open or never invoke close's callback.
  // Drain in-flight sends (including receipt writes), but never leave a stale worker.
  const deadline = setTimeout(() => process.exit(1), 10000);
  deadline.unref();
  const drained = chain.finally(() => {
    try { socket?.end(new Error('Shutdown')); } catch { /* socket already closed */ }
  });
  const closed = new Promise(resolve => {
    try { server.close(resolve); } catch { resolve(); }
    setTimeout(resolve, 1000).unref();
  });
  Promise.allSettled([drained, closed]).then(() => process.exit(0));
}
for (const signal of ['SIGTERM', 'SIGINT']) process.on(signal, shutdown);
start().catch(() => { console.error('Gateway startup failed'); process.exit(1); });
