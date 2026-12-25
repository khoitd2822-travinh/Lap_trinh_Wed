'use strict';

const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const makeQr = require('../assets/js/qrcode.js');
globalThis.jsQR = require('../assets/vendor/jsqr/dist/jsQR.js');
const qrImage = require('../assets/js/qr-image.js');

function qrPixels(value) {
    const qr = makeQr(0, 'M');
    qr.addData(value);
    qr.make();
    const scale = 6;
    const margin = 24;
    const size = qr.getModuleCount() * scale + margin * 2;
    const pixels = new Uint8ClampedArray(size * size * 4);
    for (let y = 0; y < size; y += 1) {
        for (let x = 0; x < size; x += 1) {
            const row = Math.floor((y - margin) / scale);
            const col = Math.floor((x - margin) / scale);
            const inside = row >= 0 && col >= 0 && row < qr.getModuleCount() && col < qr.getModuleCount();
            const color = inside && qr.isDark(row, col) ? 0 : 255;
            const index = (y * size + x) * 4;
            pixels[index] = pixels[index + 1] = pixels[index + 2] = color;
            pixels[index + 3] = 255;
        }
    }
    return { pixels, size, imageUrl: qr.createDataURL(scale, margin) };
}

async function main() {
    const code = '0123456789abcdef'.repeat(3);
    const fixture = qrPixels(code);
    assert.match(fixture.imageUrl, /^data:image\/gif;base64,/);
    assert.equal(qrImage.decodePixels(fixture.pixels, fixture.size, fixture.size), code);
    console.log('PASS: QR created by the app decodes back to the original code');

    // Pillow is optional: when available, decode the actual downloadable GIF too.
    const python = spawnSync('python', ['-c', [
        'import io, struct, sys',
        'from PIL import Image',
        'image = Image.open(io.BytesIO(sys.stdin.buffer.read())).convert("RGBA")',
        'sys.stdout.buffer.write(struct.pack(">II", *image.size) + image.tobytes())',
    ].join('\n')], { input: Buffer.from(fixture.imageUrl.split(',')[1], 'base64'), maxBuffer: 16 * 1024 * 1024 });
    if (!python.error && python.status === 0) {
        const width = python.stdout.readUInt32BE(0);
        const height = python.stdout.readUInt32BE(4);
        assert.equal(qrImage.decodePixels(new Uint8ClampedArray(python.stdout.subarray(8)), width, height), code);
        console.log('PASS: the actual downloadable GIF can be decoded');
    } else {
        console.log('SKIP: downloadable GIF decoding test requires Python with Pillow');
    }

    const inverted = new Uint8ClampedArray(fixture.pixels);
    for (let i = 0; i < inverted.length; i += 4) {
        inverted[i] = 255 - inverted[i];
        inverted[i + 1] = 255 - inverted[i + 1];
        inverted[i + 2] = 255 - inverted[i + 2];
    }
    assert.equal(qrImage.decodePixels(inverted, fixture.size, fixture.size), code);
    assert.throws(() => qrImage.decodePixels(new Uint8ClampedArray(fixture.pixels.length).fill(255), fixture.size, fixture.size), /QR_NOT_FOUND/);
    console.log('PASS: inverted QR is readable and an image without QR is rejected');

    let revoked = 0;
    let created = 0;
    globalThis.URL = {
        createObjectURL() { created += 1; return 'blob:local-test'; },
        revokeObjectURL() { revoked += 1; },
    };
    globalThis.Image = class {
        constructor() { this.naturalWidth = fixture.size; this.naturalHeight = fixture.size; }
        set src(value) { assert.equal(value, 'blob:local-test'); queueMicrotask(() => this.onload()); }
    };
    globalThis.document = {
        createElement(tag) {
            assert.equal(tag, 'canvas');
            return { getContext() { return { drawImage() {}, getImageData() { return { data: fixture.pixels }; } }; } };
        },
    };
    delete globalThis.BarcodeDetector;
    assert.equal(await qrImage.decodeFile({ type: 'image/gif', size: 1024 }), code);
    assert.equal(created, 1);
    assert.equal(revoked, 1);
    console.log('PASS: local image decoding works without BarcodeDetector and releases the object URL');

    await assert.rejects(qrImage.decodeFile({ type: 'text/plain', size: 1 }), /INVALID_IMAGE/);
    await assert.rejects(qrImage.decodeFile({ type: 'image/png', size: 16 * 1024 * 1024 + 1 }), /IMAGE_TOO_LARGE/);
    assert.equal(created, 1);
    console.log('PASS: invalid file types and images larger than 16 MB are rejected locally');

    globalThis.Image = class {
        set src(value) { queueMicrotask(() => this.onerror()); }
    };
    await assert.rejects(qrImage.decodeFile({ type: 'image/png', size: 1024 }), /INVALID_IMAGE/);
    assert.equal(revoked, 2);
    console.log('PASS: unreadable images are rejected and their object URL is released');
}

main().catch(function (error) {
    console.error(error);
    process.exitCode = 1;
});
