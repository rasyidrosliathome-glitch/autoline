'use strict';
const {spawn} = require('node:child_process');
const {timingSafeEqual, createHash} = require('node:crypto');
const routes = require('./routes.json');
const root = __dirname;
const cap = 4 * 1024 * 1024;

function reject(res, code) {
  res.statusCode = code;
  res.setHeader('Content-Type', 'text/plain; charset=utf-8');
  res.end(code === 503 ? 'Autoline is not ready. Check the private deployment settings.' :
    code === 413 ? 'File too large. Try a file under 3 MB.' : 'Request unavailable.');
}

function admitted(header, key) {
  if (!header || !header.startsWith('Basic ')) return false;
  const digest = s => createHash('sha256').update(s).digest();
  return timingSafeEqual(digest(Buffer.from(header.slice(6), 'base64')), digest('demo:' + key));
}

function execute(env, body) {
  return new Promise((resolve, reject) => {
    const proc = spawn(root + '/php/php-cgi', ['-c', root + '/php.ini', '-d', 'extension_dir=' + root + '/modules'], {
      cwd: root + '/app', env, timeout: 25000, killSignal: 'SIGKILL',
      stdio: ['pipe', 'pipe', 'ignore']
    });
    const chunks = [];
    let size = 0;
    proc.stdout.on('data', buf => {
      size += buf.length;
      if (size > cap) proc.kill('SIGKILL');
      else chunks.push(buf);
    });
    proc.on('error', reject);
    proc.stdin.on('error', () => {});
    proc.on('close', code => {
      if (code !== 0 || size > cap) return reject(new Error('Worker unavailable'));
      resolve(Buffer.concat(chunks));
    });
    proc.stdin.end(body);
  });
}

function respond(res, raw, head) {
  const end = raw.indexOf('\r\n\r\n');
  if (end < 0 || end > 32768) return reject(res, 503);
  const headers = new Map();
  let status = 200;
  for (const line of raw.toString('latin1', 0, end).split('\r\n')) {
    const i = line.indexOf(':');
    if (i < 1) return reject(res, 503);
    const name = line.slice(0,i).toLowerCase();
    const value = line.slice(i+1).trim();
    if (name === 'status') status = Number(value.split(' ')[0]);
    if (name === 'location' && !/^\/(?![\\/])/.test(value)) return reject(res, 503);
    if (name === 'set-cookie') headers.set(name, [...(headers.get(name) || []), value]);
    if (['location','content-type','content-disposition','allow'].includes(name)) headers.set(name, value);
  }
  if (!Number.isInteger(status) || status < 200 || status >= 500) return reject(res, 503);
  for (const [k,v] of headers) res.setHeader(k,v);
  res.statusCode = status;
  res.end(head ? undefined : raw.subarray(end + 4));
}

module.exports = async function gateway(req, res) {
  res.setHeader('Cache-Control','private, no-store');
  res.setHeader('Referrer-Policy','no-referrer');
  res.setHeader('X-Content-Type-Options','nosniff');
  res.setHeader('X-Frame-Options','DENY');
  res.setHeader('X-Robots-Tag','noindex, nofollow, noarchive');
  try {
    const cfg = process.env;
    const keys = ['DB_HOST','DB_PORT','DB_NAME','DB_USER','DB_PASSWORD'];
    if (cfg.AUTOLINE_ENABLED !== '1' || cfg.VERCEL_ENV !== 'production' ||
        !cfg.AUTOLINE_DEMO_KEY || cfg.AUTOLINE_DEMO_KEY.length < 20 ||
        !keys.every(k => cfg[k]) || process.arch !== 'x64') return reject(res, 503);
    const split = req.url.indexOf('?');
    const path = split < 0 ? req.url : req.url.slice(0, split);
    const query = split < 0 ? '' : req.url.slice(split + 1);
    if (!Object.hasOwn(routes,path) || /[\x00-\x1f\x7f]/.test(query)) return reject(res, 404);
    if (!['GET','POST','HEAD'].includes(req.method)) return reject(res, 405);
    if (!admitted(req.headers.authorization, cfg.AUTOLINE_DEMO_KEY)) {
      res.setHeader('WWW-Authenticate','Basic realm="Autoline capstone", charset="UTF-8"');
      return reject(res, 401);
    }
    const host = req.headers.host;
    if (!/^[a-z0-9.-]+$/i.test(host || '') ||
        (req.method === 'POST' && req.headers.origin && req.headers.origin !== 'https://' + host))
      return reject(res, 403);
    if (Number(req.headers['content-length']) > cap) return reject(res, 413);
    const chunks = [];
    let length = 0;
    for await (const chunk of req) {
      length += chunk.length;
      if (length > cap) return reject(res, 413);
      chunks.push(chunk);
    }
    const script = '/' + routes[path];
    // Do not forward Authorization, Vercel tokens, loader options, or user-defined headers.
    const env = {
      ...Object.fromEntries(keys.map(k => [k,cfg[k]])),
      LD_LIBRARY_PATH: root + '/lib', PHP_INI_SCAN_DIR: '', REDIRECT_STATUS: '200',
      AUTOLINE_PUBLIC_FORMS: cfg.AUTOLINE_PUBLIC_FORMS === '1' ? '1' : '0',
      GATEWAY_INTERFACE:'CGI/1.1', SERVER_PROTOCOL:'HTTP/1.1', SERVER_PORT:'443',
      SERVER_NAME:host, HTTP_HOST:host, HTTPS:'on', DOCUMENT_ROOT:root+'/app',
      SCRIPT_NAME:script, SCRIPT_FILENAME:root+'/app'+script, REQUEST_URI:req.url,
      REQUEST_METHOD:req.method, QUERY_STRING:query, CONTENT_LENGTH:String(length),
      CONTENT_TYPE:req.headers['content-type'] || '', HTTP_COOKIE:req.headers.cookie || '',
      HTTP_USER_AGENT:req.headers['user-agent'] || '', TMPDIR:'/tmp'
    };
    respond(res, await execute(env, Buffer.concat(chunks)), req.method === 'HEAD');
  } catch {
    if (!res.headersSent) reject(res, 503);
    else res.end();
  }
};
