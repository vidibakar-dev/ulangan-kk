// tunnel-cloudflare-http2.mjs
// Ambil kredensial "quick tunnel" Cloudflare lewat HTTP/2.
//
// Kenapa perlu ini:
//   cloudflared meminta quick tunnel dengan POST ke https://api.trycloudflare.com/tunnel.
//   Di sebagian jaringan (mis. Internet Positif / DPI yang merusak negosiasi ALPN),
//   request itu di-drop sehingga cloudflared gagal dengan pesan:
//     "context deadline exceeded" atau "failed to parse quick Tunnel ID: invalid UUID length: 0".
//   Lewat HTTP/2 langsung (prior knowledge, tanpa negosiasi ALPN) request yang sama jalan.
//
// Output: satu baris JSON { id, hostname, account_tag, secret }
// Dipakai oleh jalankan-publik.ps1 untuk menjalankan cloudflared dengan --token.
//
// Pakai manual:
//   node tunnel-cloudflare-http2.mjs

import http2 from 'node:http2';

const API_HOST = 'https://api.trycloudflare.com';
const API_PATH = '/tunnel';
const TIMEOUT_MS = 20000;
const MAX_PERCOBAAN = 5;

function minta() {
  return new Promise((resolve, reject) => {
    const client = http2.connect(API_HOST);
    const selesai = (fn, arg) => {
      try { client.close(); } catch {}
      fn(arg);
    };

    const timer = setTimeout(
      () => selesai(reject, new Error('timeout menunggu balasan api.trycloudflare.com')),
      TIMEOUT_MS
    );

    client.on('error', (e) => {
      clearTimeout(timer);
      selesai(reject, e);
    });

    const req = client.request({
      ':method': 'POST',
      ':path': API_PATH,
      'content-type': 'application/json',
      'user-agent': 'cloudflared/2026.8.3',
    });

    let status = 0;
    let body = '';

    req.setEncoding('utf8');
    req.on('response', (headers) => { status = Number(headers[':status']); });
    req.on('data', (chunk) => { body += chunk; });
    req.on('end', () => {
      clearTimeout(timer);
      if (status !== 200) {
        selesai(reject, new Error(`api balas HTTP ${status}: ${body.slice(0, 200)}`));
        return;
      }
      let data;
      try {
        data = JSON.parse(body);
      } catch {
        selesai(reject, new Error(`balasan bukan JSON: ${body.slice(0, 200)}`));
        return;
      }
      const hasil = data?.result;
      if (!hasil?.id || !hasil?.hostname) {
        selesai(reject, new Error(`balasan tidak lengkap: ${body.slice(0, 200)}`));
        return;
      }
      selesai(resolve, {
        id: hasil.id,
        hostname: hasil.hostname,
        account_tag: hasil.account_tag,
        secret: hasil.secret,
      });
    });
    req.on('error', (e) => {
      clearTimeout(timer);
      selesai(reject, e);
    });

    req.end();
  });
}

let terakhir;
for (let i = 1; i <= MAX_PERCOBAAN; i++) {
  try {
    const hasil = await minta();
    process.stdout.write(JSON.stringify(hasil));
    process.exit(0);
  } catch (e) {
    terakhir = e;
    if (i < MAX_PERCOBAAN) {
      await new Promise((r) => setTimeout(r, 1500 * i));
    }
  }
}

process.stderr.write(`gagal minta quick tunnel: ${terakhir?.message ?? terakhir}\n`);
process.exit(1);
