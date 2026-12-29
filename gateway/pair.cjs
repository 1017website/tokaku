const readline = require('node:readline/promises');
const qr = require('qrcode-terminal');

async function main() {
  const input = readline.createInterface({ input: process.stdin, output: process.stdout });
  const url = process.env.GATEWAY_URL || await input.question('Gateway HTTPS URL: ');
  const token = process.env.GATEWAY_TOKEN || await input.question('Gateway token (input terlihat di terminal privat ini): ');
  input.close();
  if (!url.startsWith('https://') && !url.startsWith('http://localhost:')) throw new Error('Use HTTPS');
  const response = await fetch(url.replace(/\/$/, '') + '/qr', {
    headers: { Authorization: `Bearer ${token}` }, signal: AbortSignal.timeout(15000),
  });
  const data = await response.json();
  if (!response.ok || !data.qr) throw new Error(`QR unavailable: ${data.status || response.status}`);
  qr.generate(data.qr, { small: true });
  console.log('Scan melalui WhatsApp > Perangkat tertaut. Jalankan ulang jika QR kedaluwarsa.');
}
main().catch(error => { console.error(error.message); process.exitCode = 1; });
