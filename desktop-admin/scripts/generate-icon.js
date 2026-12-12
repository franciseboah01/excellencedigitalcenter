const fs = require('fs');
const path = require('path');
const zlib = require('zlib');

// Generates the official EDC logo icon (blue rounded badge + crisp bold white
// "EDC" lettering + EDC yellow accent bar) as:
// - assets/icon.png (256x256)
// - assets/icon.ico (multi-size 16, 32, 48, 64, 128 DIB + 256 PNG for Windows & NSIS)

function clamp(v, min, max) {
  return Math.max(min, Math.min(max, v));
}

function insideRoundedRect(x, y, x0, y0, x1, y1, r) {
  if (x < x0 || x > x1 || y < y0 || y > y1) return false;
  const cx = clamp(x, x0 + r, x1 - r);
  const cy = clamp(y, y0 + r, y1 - r);
  const dx = x - cx;
  const dy = y - cy;
  return dx * dx + dy * dy <= r * r;
}

function insideEllipse(x, y, cx, cy, rx, ry) {
  const dx = (x - cx) / rx;
  const dy = (y - cy) / ry;
  return dx * dx + dy * dy <= 1.0;
}

// Evaluate color at normalized coordinate (u, v) in [0, 256] x [0, 256]
function samplePixel(u, v) {
  // 1. Rounded square outer badge
  if (!insideRoundedRect(u, v, 10, 10, 246, 246, 54)) {
    return [0, 0, 0, 0];
  }

  // Background gradient: EDC royal blue (#0066FF -> #002F7A)
  const t = clamp((u * 0.45 + v * 0.55) / 256, 0, 1);
  let r = Math.round(0 + (0 - 0) * t);
  let g = Math.round(104 * (1 - t) + 46 * t);
  let b = Math.round(255 * (1 - t) + 128 * t);

  // Subtle inner glossy highlight ring near top edge
  if (!insideRoundedRect(u, v, 15, 15, 241, 241, 50)) {
    r = Math.min(255, r + 28);
    g = Math.min(255, g + 38);
    b = Math.min(255, b + 52);
  }

  // 2. Crisp white geometric "EDC" typography (y = 74 .. 154, height = 80, balanced padding)
  let inLetter = false;

  // --- Letter E (x = 44 .. 92) ---
  if (
    (u >= 44 && u <= 59 && v >= 74 && v <= 154) || // vertical stem
    (u >= 44 && u <= 92 && v >= 74 && v <= 89) || // top bar
    (u >= 44 && u <= 86 && v >= 106 && v <= 121) || // middle bar
    (u >= 44 && u <= 92 && v >= 139 && v <= 154) // bottom bar
  ) {
    inLetter = true;
  }

  // --- Letter D (x = 103 .. 155) ---
  if (!inLetter && u >= 103 && u <= 156 && v >= 74 && v <= 154) {
    if (u <= 118) {
      inLetter = true; // vertical stem
    } else {
      const inOuter =
        (u <= 122 && v >= 74 && v <= 154) ||
        insideEllipse(u, v, 122, 114, 33, 40);
      const inInner =
        (u <= 122 && v >= 89 && v <= 139) ||
        insideEllipse(u, v, 122, 114, 18, 25);
      if (inOuter && !inInner) {
        inLetter = true;
      }
    }
  }

  // --- Letter C (x = 163 .. 213) ---
  if (!inLetter && u >= 162 && u <= 215 && v >= 73 && v <= 155) {
    const cx = 191.5;
    const cy = 114;
    const inOuter = insideEllipse(u, v, cx, cy, 28.5, 40.5);
    const inInner = insideEllipse(u, v, cx, cy, 13.5, 25.5);
    if (inOuter && !inInner) {
      const dx = u - cx;
      const dy = v - cy;
      const isOpening = dx > 0 && Math.abs(dy) < dx * 0.85 + 5.5;
      if (!isOpening) {
        inLetter = true;
      }
    }
  }

  if (inLetter) {
    return [255, 255, 255, 255];
  }

  // 3. Signature EDC yellow accent bar beneath "EDC"
  if (insideRoundedRect(u, v, 50, 176, 206, 191, 7.5)) {
    return [255, 214, 10, 255]; // #FFD60A
  }

  return [r, g, b, 255];
}

// Render RGBA buffer of size x size using 4x4 supersampling (anti-aliased)
function renderRgba(size) {
  const rgba = Buffer.alloc(size * size * 4);
  const ss = size <= 48 ? 6 : 4;
  const invSs = 1 / ss;
  const totalSamples = ss * ss;

  for (let y = 0; y < size; y++) {
    for (let x = 0; x < size; x++) {
      let rSum = 0;
      let gSum = 0;
      let bSum = 0;
      let aSum = 0;

      for (let sy = 0; sy < ss; sy++) {
        for (let sx = 0; sx < ss; sx++) {
          const u = ((x + (sx + 0.5) * invSs) / size) * 256;
          const v = ((y + (sy + 0.5) * invSs) / size) * 256;
          const [sr, sg, sb, sa] = samplePixel(u, v);
          rSum += sr * sa;
          gSum += sg * sa;
          bSum += sb * sa;
          aSum += sa;
        }
      }

      const idx = (y * size + x) * 4;
      if (aSum > 0) {
        rgba[idx] = Math.round(rSum / aSum);
        rgba[idx + 1] = Math.round(gSum / aSum);
        rgba[idx + 2] = Math.round(bSum / aSum);
        rgba[idx + 3] = Math.round(aSum / totalSamples);
      } else {
        rgba[idx] = 0;
        rgba[idx + 1] = 0;
        rgba[idx + 2] = 0;
        rgba[idx + 3] = 0;
      }
    }
  }
  return rgba;
}

function crc32(buf) {
  let c = 0xffffffff;
  for (let i = 0; i < buf.length; i++) {
    c ^= buf[i];
    for (let k = 0; k < 8; k++) c = (c >>> 1) ^ (0xedb88320 & -(c & 1));
  }
  return (c ^ 0xffffffff) >>> 0;
}

function pngChunk(type, data) {
  const len = Buffer.alloc(4);
  len.writeUInt32BE(data.length, 0);
  const typeBuf = Buffer.from(type, 'ascii');
  const crcBuf = Buffer.alloc(4);
  crcBuf.writeUInt32BE(crc32(Buffer.concat([typeBuf, data])), 0);
  return Buffer.concat([len, typeBuf, data, crcBuf]);
}

function encodePng(size, rgba) {
  const raw = Buffer.alloc(size * (size * 4 + 1));
  for (let y = 0; y < size; y++) {
    const rowStart = y * (size * 4 + 1);
    raw[rowStart] = 0; // filter None
    rgba.copy(raw, rowStart + 1, y * size * 4, (y + 1) * size * 4);
  }

  const ihdr = Buffer.alloc(13);
  ihdr.writeUInt32BE(size, 0);
  ihdr.writeUInt32BE(size, 4);
  ihdr[8] = 8; // bit depth
  ihdr[9] = 6; // RGBA
  ihdr[10] = 0;
  ihdr[11] = 0;
  ihdr[12] = 0;

  return Buffer.concat([
    Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]),
    pngChunk('IHDR', ihdr),
    pngChunk('IDAT', zlib.deflateSync(raw, { level: 9 })),
    pngChunk('IEND', Buffer.alloc(0)),
  ]);
}

// Encode a 32-bit BGRA DIB + AND mask entry for maximum NSIS & Windows compatibility
function encodeBmpDib(size, rgba) {
  const header = Buffer.alloc(40);
  header.writeUInt32LE(40, 0); // biSize
  header.writeInt32LE(size, 4); // biWidth
  header.writeInt32LE(size * 2, 8); // biHeight (XOR + AND)
  header.writeUInt16LE(1, 12); // biPlanes
  header.writeUInt16LE(32, 14); // biBitCount
  header.writeUInt32LE(0, 16); // BI_RGB

  const xorBytes = Buffer.alloc(size * size * 4);
  const andRowStride = Math.ceil(size / 32) * 4;
  const andBytes = Buffer.alloc(andRowStride * size);

  for (let y = 0; y < size; y++) {
    const srcY = size - 1 - y; // BMP is bottom-up
    for (let x = 0; x < size; x++) {
      const srcIdx = (srcY * size + x) * 4;
      const dstIdx = (y * size + x) * 4;
      const r = rgba[srcIdx];
      const g = rgba[srcIdx + 1];
      const b = rgba[srcIdx + 2];
      const a = rgba[srcIdx + 3];

      xorBytes[dstIdx] = b;
      xorBytes[dstIdx + 1] = g;
      xorBytes[dstIdx + 2] = r;
      xorBytes[dstIdx + 3] = a;

      if (a < 128) {
        andBytes[y * andRowStride + (x >> 3)] |= 0x80 >> (x & 7);
      }
    }
  }

  header.writeUInt32LE(xorBytes.length + andBytes.length, 20);
  return Buffer.concat([header, xorBytes, andBytes]);
}

function buildIco(entries) {
  const icoHeader = Buffer.alloc(6);
  icoHeader.writeUInt16LE(0, 0); // reserved
  icoHeader.writeUInt16LE(1, 2); // type = icon
  icoHeader.writeUInt16LE(entries.length, 4);

  const dirBuffers = [];
  let offset = 6 + entries.length * 16;

  for (const entry of entries) {
    const dir = Buffer.alloc(16);
    dir[0] = entry.size >= 256 ? 0 : entry.size;
    dir[1] = entry.size >= 256 ? 0 : entry.size;
    dir[2] = 0;
    dir[3] = 0;
    dir.writeUInt16LE(1, 4); // planes
    dir.writeUInt16LE(32, 6); // bpp
    dir.writeUInt32LE(entry.data.length, 8);
    dir.writeUInt32LE(offset, 12);
    dirBuffers.push(dir);
    offset += entry.data.length;
  }

  return Buffer.concat([icoHeader, ...dirBuffers, ...entries.map((e) => e.data)]);
}

const sizes = [16, 32, 48, 64, 128, 256];
const icoEntries = [];
let png256 = null;

for (const size of sizes) {
  const rgba = renderRgba(size);
  if (size === 256) {
    png256 = encodePng(size, rgba);
    icoEntries.push({ size, data: png256 });
  } else {
    icoEntries.push({ size, data: encodeBmpDib(size, rgba) });
  }
}

const assetsDir = path.join(__dirname, '..', 'assets');
fs.mkdirSync(assetsDir, { recursive: true });
fs.writeFileSync(path.join(assetsDir, 'icon.ico'), buildIco(icoEntries));
fs.writeFileSync(path.join(assetsDir, 'icon.png'), png256);
console.log('Generated assets/icon.ico (multi-size EDC logo) & assets/icon.png');
