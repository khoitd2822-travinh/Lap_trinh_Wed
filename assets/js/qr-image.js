/* Đọc ảnh QR ngay trên thiết bị; không tải ảnh lên server. */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) module.exports = factory(root);
    else root.BookingQrImage = factory(root);
})(typeof window !== 'undefined' ? window : globalThis, function (root) {
    'use strict';

    function decodePixels(pixels, width, height) {
        if (typeof root.jsQR !== 'function') throw new Error('QR_READER_UNAVAILABLE');
        const result = root.jsQR(pixels, width, height, { inversionAttempts: 'attemptBoth' });
        if (!result || !result.data) throw new Error('QR_NOT_FOUND');
        return result.data;
    }

    function decodeFile(file) {
        return new Promise(function (resolve, reject) {
            if (!file || (file.type && !file.type.startsWith('image/'))) {
                reject(new Error('INVALID_IMAGE'));
                return;
            }
            if (file.size > 16 * 1024 * 1024) {
                reject(new Error('IMAGE_TOO_LARGE'));
                return;
            }
            let objectUrl;
            try {
                objectUrl = root.URL.createObjectURL(file);
                const image = new root.Image();
                const cleanup = function () { root.URL.revokeObjectURL(objectUrl); };
                image.onload = function () {
                    try {
                        if (!image.naturalWidth || !image.naturalHeight) throw new Error('INVALID_IMAGE');
                        const scale = Math.min(1, 2560 / Math.max(image.naturalWidth, image.naturalHeight));
                        const width = Math.max(1, Math.round(image.naturalWidth * scale));
                        const height = Math.max(1, Math.round(image.naturalHeight * scale));
                        const canvas = root.document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        const context = canvas.getContext('2d');
                        if (!context) throw new Error('QR_READER_UNAVAILABLE');
                        context.drawImage(image, 0, 0, width, height);
                        const pixels = context.getImageData(0, 0, width, height);
                        resolve(decodePixels(pixels.data, width, height));
                    } catch (error) {
                        reject(error);
                    } finally {
                        cleanup();
                    }
                };
                image.onerror = function () {
                    cleanup();
                    reject(new Error('INVALID_IMAGE'));
                };
                image.src = objectUrl;
            } catch (error) {
                if (objectUrl) root.URL.revokeObjectURL(objectUrl);
                reject(error);
            }
        });
    }

    return { decodePixels: decodePixels, decodeFile: decodeFile };
});
