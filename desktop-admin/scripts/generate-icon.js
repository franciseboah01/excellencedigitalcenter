const fs = require('fs');
const path = require('path');
const zlib = require('zlib');

// Generate a crisp 256x256 PNG wrapped in a valid Windows .ico container
// depicting the EDC blue rounded badge with yellow accent ring.
const size = 256;
const raw = Buffer.alloc(size * (size * 4 + 1));

for (let y = 0; y < size; y++) {
  const rowStart = y * (size * 4 + 1);
  raw[rowStart] = 0; // filter byte = None
  for (let x = 0; x < size; x++) {
    const px = rowStart + 1 + x * 4;
    const dx = x - size / 2;
    const dy = y - size / 2;
    const dist = Math.sqrt(dx * dx + dy * dy);
    const inRoundedSquare = Math.abs(dx) < 112 && Math.abs(dy) < 112 &&
      (Math.abs(dx) < 76 || Math.abs(dy) < 76 ||
        Math.hypot(Math.abs(dx) - 76, Math.abs(dy) - 76) <= 36);

    if (!inRoundedSquare) {
      raw[px] = 0; raw[px + 1] = 0; raw[px + 2] = 0; raw[px + 3] = 0;
      continue;
    }

    // Yellow accent ring inside the blue badge
    if (dist >= 68 && dist <= 82) {
      raw[px] = 255; raw[px + 1] = 214; raw[px + 2] = 10; raw[px + 3] = 255; // #FFD60A
    } else if (dist < 40) {
      raw[px] = 255; raw[px + 1] = 255; raw[px + 2] = 255; raw[px + 3] = 255; // White core
    } else {
      const t = (x + y) / (2 * size);
      raw[px] = 0;
      raw[px + 1] = Math.round(82 - 31 * t);
      raw[px + 2] = Math.round(204 - 76 * t);
      raw[px + 3] = 255;
    }
  }
}

function crc32(buf) {
  let c = 0xffffffff;
  for (let i = 0; i < buf.length; i++) {
    c ^= buf[i];
    for (let k = 0; k < 8; k++) c = (c >>> 1) ^ (0xedb88320 & -(c & 1));
  }
  return (c ^ 0xffffffff) >>> 0;
}

function chunk(type, data) {
  const len = Buffer.alloc(4);
  len.writeUInt32BE(data.length, 0);
  const typeBuf = Buffer.from(type, 'ascii');
  const crcBuf = Buffer.alloc(4);
  crcBuf.writeUInt32BE(crc32(Buffer.concat([typeBuf, data])), 0);
  return Buffer.concat([len, typeBuf, data, crcBuf]);
}

const ihdr = Buffer.alloc(13);
ihdr.writeUInt32BE(size, 0);
ihdr.writeUInt32BE(size, 4);
ihdr[8] = 8; // bit depth
ihdr[9] = 6; // RGBA
ihdr[10] = 0; ihdr[11] = 0; ihdr[12] = 0;

const png = Buffer.concat([
  Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]),
  chunk('IHDR', ihdr),
  chunk('IDAT', zlib.deflateSync(raw)),
  chunk('IEND', Buffer.alloc(0)),
]);

// Wrap PNG in Windows ICO header (1 image, 256x256 PNG)
const icoHeader = Buffer.alloc(6);
icoHeader.writeUInt16LE(0, 0); // reserved
icoHeader.writeUInt16LE(1, 2); // type = icon
icoHeader.writeUInt16LE(1, 4); // count = 1

const icoEntry = Buffer.alloc(16);
icoEntry[0] = 0; // 0 means 256px
icoEntry[1] = 0;
icoEntry[2] = 0;
icoEntry[3] = 0;
icoEntry.writeUInt16LE(1, 4); // color planes
icoEntry.writeUInt16LE(32, 6); // bpp
icoEntry.writeUInt32LE(png.length, 8);
icoEntry.writeUInt32LE(22, 12); // offset = 6 + 16

const assetsDir = path.join(__dirname, '..', 'assets');
fs.mkdirSync(assetsDir, { recursive: true });
fs.writeFileSync(path.join(assetsDir, 'icon.ico'), Buffer.concat([icoHeader, icoEntry, png]));
console.log('Generated assets/icon.ico');
