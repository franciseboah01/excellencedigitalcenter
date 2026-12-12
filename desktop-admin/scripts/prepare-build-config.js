const fs = require('fs');
const path = require('path');

const DEFAULT_ORIGIN = 'https://excellencedc.alwaysdata.net';

function sanitizePathSegment(raw) {
  let cleaned = String(raw || '').trim();
  if (!cleaned) return '';

  // Strip surrounding quotes if present
  cleaned = cleaned.replace(/^["']+|["']+$/g, '').trim();

  if (/^https?:\/\//i.test(cleaned)) {
    try {
      const parsed = new URL(cleaned);
      if (parsed.origin.toLowerCase() !== DEFAULT_ORIGIN.toLowerCase()) {
        return '';
      }
      cleaned = parsed.pathname;
    } catch (_) {
      return '';
    }
  }

  cleaned = cleaned.replace(/^\/+|\/+$/g, '');
  cleaned = cleaned.replace(/\/login$/i, '');
  cleaned = cleaned.replace(/[^a-zA-Z0-9\-_\/]/g, '');
  return cleaned.replace(/^\/+|\/+$/g, '');
}

function readLocalAdminPathFile() {
  const candidates = [
    path.join(__dirname, '..', '..', '.admin-path.local'),
    path.join(__dirname, '..', '.admin-path.local'),
  ];

  for (const filePath of candidates) {
    if (!fs.existsSync(filePath)) continue;
    const lines = fs.readFileSync(filePath, 'utf8').split(/\r?\n/);
    for (const rawLine of lines) {
      const line = rawLine.trim();
      if (!line || line.startsWith('#')) continue;
      const value = line.includes('=') ? line.slice(line.indexOf('=') + 1).trim() : line;
      const sanitized = sanitizePathSegment(value);
      if (sanitized) {
        return sanitized;
      }
    }
  }
  return '';
}

const fromEnv = sanitizePathSegment(process.env.EDC_ADMIN_PATH || process.env.EDC_ADMIN_URL || '');
const defaultAdminPath = fromEnv || readLocalAdminPathFile();

const outFile = path.join(__dirname, '..', 'build-config.json');
fs.writeFileSync(
  outFile,
  JSON.stringify({ defaultAdminPath }, null, 2) + '\n',
  { encoding: 'utf8', mode: 0o600 }
);

if (defaultAdminPath) {
  console.log('Prepared desktop-admin/build-config.json with private local ADMIN_PATH (not committed to Git).');
} else {
  console.log('Prepared desktop-admin/build-config.json (empty: app will ask for ADMIN_PATH on first launch).');
}
