const http = require('node:http');
const crypto = require('node:crypto');
const fs = require('node:fs/promises');
const path = require('node:path');
const pino = require('pino');

const token = process.env.GATEWAY_TOKEN || '';
if (token.length < 32) throw new Error('GATEWAY_TOKEN must contain at least 32 characters');
const data = path.resolve(process.env.GATEWAY_DATA_DIR || path.join(__dirname, 'data'));
let socket, qr, connected = false, reconnectTimer, stopping = false;
let status = 'starting';
let chain = Promise.resolve();
let lastDisconnect = null;
let failures = 0;
// Baileys 6.7.24's bundled web revision is rejected before pairing (405).
// Keep the last working revision if the hosting provider cannot fetch sw.js.
let webVersion = [2, 3000, 1061047659];
let versionSource = 'fallback';
let nextVersionCheck = 0;
let lastVersionCheck = 0;

async function refreshWebVersion(fetchVersion) {
  if (Date.now() < nextVersionCheck) return;
  lastVersionCheck = Date.now();
  nextVersionCheck = lastVersionCheck + 5 * 60_000;
  const { version, isLatest } = await fetchVersion({ timeout: 6000 }).catch(() => ({}));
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
  const { state, saveCreds } = await useMultiFileAuthState(path.join(data, 'session'));
  status = 'connecting';
  await refreshWebVersion(fetchLatestWaWebVersion);
  if (stopping) return;
  socket = makeSocket({ auth: state, version: webVersion, logger: pino({ level: 'silent' }), markOnlineOnConnect: false });
  socket.ev.on('creds.update', saveCreds);
  socket.ev.on('connection.update', update => {
    if (update.qr) { qr = update.qr; status = 'pairing'; }
    if (update.connection === 'open') {
      connected = true; qr = undefined; status = 'connected';
      failures = 0; lastDisconnect = null;
    }
    if (update.connection === 'close') {
      connected = false;
      qr = undefined;
      if (stopping) return;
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

async function send(payload, res) {
  const { id, text } = payload;
  let phone = String(payload.phone || '').replace(/[\s()+-]/g, '');
  if (phone.startsWith('0')) phone = '62' + phone.slice(1);
  if (!/^[a-f0-9]{64}$/.test(id || '') || !/^[1-9][0-9]{7,14}$/.test(phone)
      || typeof text !== 'string' || !text.trim() || text.length > 8000) {
    return reply(res, 422, { error: 'Invalid id, phone or text' });
  }
  const receipt = path.join(data, 'receipts', id + '.json');
  const fingerprint = crypto.createHash('sha256').update(phone + ':' + text).digest('hex');
  try {
    const previous = JSON.parse(await fs.readFile(receipt, 'utf8'));
    return reply(res, previous.fingerprint === fingerprint ? 200 : 409, { status: 'already_processed' });
  } catch (error) { if (error.code !== 'ENOENT') throw error; }
  if (!connected) return reply(res, 503, { error: 'WhatsApp disconnected' });
  const result = await socket.sendMessage(phone + '@s.whatsapp.net', { text });
  const temporary = receipt + '.tmp';
  await fs.writeFile(temporary, JSON.stringify({ fingerprint, messageId: result.key.id }), { mode: 0o600 });
  await fs.rename(temporary, receipt);
  reply(res, 200, { status: 'sent' });
}

const server = http.createServer(async (req, res) => {
  if (!authorized(req)) return reply(res, 401, { error: 'Unauthorized' });
  try {
    if (req.method === 'GET' && req.url === '/status') return reply(res, 200, {
      status, connected, failures, lastDisconnect, webVersion, versionSource,
    });
    if (req.method === 'GET' && req.url === '/qr') return reply(res, qr ? 200 : 409, { qr: qr || null, status });
    if (req.method === 'POST' && req.url === '/send') {
      const payload = await body(req);
      chain = chain.then(() => send(payload, res)).catch(() => reply(res, 503, { error: 'Delivery failed' }));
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
for (const signal of ['SIGTERM', 'SIGINT']) {
  process.on(signal, () => {
    stopping = true;
    clearTimeout(reconnectTimer);
    socket?.end(new Error('Shutdown'));
    server.close(() => process.exit(0));
  });
}
start().catch(() => { console.error('Gateway startup failed'); process.exit(1); });
