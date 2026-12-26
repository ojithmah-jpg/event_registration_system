
/*
    EventiQ Native JavaScript QR Generator

    QR Version: 2
    Error Correction: L
    Encoding: Alphanumeric
    Mask: 0

    QR content:
    REG-2026-483

    No external QR libraries.
*/

(function () {

    "use strict";

    const ALPHABET =
        "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:";

    const QR_SIZE = 25;
    const DATA_CODEWORDS = 34;
    const ECC_CODEWORDS = 10;
    const MAX_LENGTH = 47;

    // =====================================
    // CONVERT NUMBER TO BITS
    // =====================================

    function bits(value, length) {

        const result = [];

        for (let i = length - 1; i >= 0; i--) {
            result.push((value >> i) & 1);
        }

        return result;
    }

    // =====================================
    // GALOIS FIELD MULTIPLICATION
    // =====================================

    function gfMultiply(x, y) {

        let result = 0;

        for (let i = 0; i < 8; i++) {

            if (y & 1) {
                result ^= x;
            }

            const high = x & 0x80;

            x = (x << 1) & 0xFF;

            if (high) {
                x ^= 0x1D;
            }

            y >>= 1;
        }

        return result;
    }

    // =====================================
    // REED-SOLOMON ERROR CORRECTION
    // =====================================

    function errorCorrection(data, degree) {

        const generator = [1];

        let root = 1;

        for (let i = 0; i < degree; i++) {

            const next = new Array(
                generator.length + 1
            ).fill(0);

            for (let j = 0; j < generator.length; j++) {

                next[j] ^= generator[j];

                next[j + 1] ^= gfMultiply(
                    generator[j],
                    root
                );
            }

            generator.splice(
                0,
                generator.length,
                ...next
            );

            root = gfMultiply(root, 2);
        }

        const result = data.concat(
            new Array(degree).fill(0)
        );

        for (let i = 0; i < data.length; i++) {

            const factor = result[i];

            if (factor !== 0) {

                for (let j = 0; j < generator.length; j++) {

                    result[i + j] ^= gfMultiply(
                        generator[j],
                        factor
                    );
                }
            }
        }

        return result.slice(data.length);
    }

    // =====================================
    // ENCODE QR DATA
    // =====================================

    function encodeData(text) {

        if (!/^[0-9A-Z $%*+\-./:]+$/.test(text)) {

            throw new Error(
                "Invalid QR data characters."
            );
        }

        if (text.length > MAX_LENGTH) {

            throw new Error(
                "QR content exceeds 47 characters."
            );
        }

        const data = [];

        // Alphanumeric mode.
        data.push(...bits(0b0010, 4));

        // Character count.
        data.push(...bits(text.length, 9));

        // Encode character pairs.
        for (let i = 0; i + 1 < text.length; i += 2) {

            const first = ALPHABET.indexOf(text[i]);
            const second = ALPHABET.indexOf(text[i + 1]);

            data.push(
                ...bits(first * 45 + second, 11)
            );
        }

        // Encode final character.
        if (text.length % 2 !== 0) {

            const last = ALPHABET.indexOf(
                text[text.length - 1]
            );

            data.push(...bits(last, 6));
        }

        const capacity = DATA_CODEWORDS * 8;

        if (data.length > capacity) {

            throw new Error(
                "QR data exceeds available capacity."
            );
        }

        // Terminator.
        for (
            let i = 0;
            i < 4 && data.length < capacity;
            i++
        ) {
            data.push(0);
        }

        // Byte alignment.
        while (data.length % 8 !== 0) {
            data.push(0);
        }

        // Convert bits into codewords.
        const codewords = [];

        for (let i = 0; i < data.length; i += 8) {

            let value = 0;

            for (let j = 0; j < 8; j++) {
                value = (value << 1) | data[i + j];
            }

            codewords.push(value);
        }

        // Padding codewords.
        let pad = 0;

        while (codewords.length < DATA_CODEWORDS) {

            codewords.push(
                pad === 0 ? 0xEC : 0x11
            );

            pad ^= 1;
        }

        return codewords;
    }

    // =====================================
    // FORMAT INFORMATION POSITIONS
    // =====================================

    function getFormatPositions() {

        const first = [];
        const second = [];

        for (let i = 0; i <= 5; i++) {
            first.push([i, 8]);
        }

        first.push([7, 8]);
        first.push([8, 8]);
        first.push([8, 7]);

        for (let i = 9; i < 15; i++) {
            first.push([8, 14 - i]);
        }

        for (let i = 0; i < 8; i++) {
            second.push([8, QR_SIZE - 1 - i]);
        }

        for (let i = 8; i < 15; i++) {
            second.push([QR_SIZE - 15 + i, 8]);
        }

        return {
            first: first,
            second: second
        };
    }

    // =====================================
    // CREATE QR MATRIX
    // =====================================

    function createMatrix(text) {

        const matrix = Array.from(
            { length: QR_SIZE },
            () => Array(QR_SIZE).fill(null)
        );

        // FINDER PATTERNS

        function finder(row, col) {

            for (let r = -1; r <= 7; r++) {

                for (let c = -1; c <= 7; c++) {

                    const y = row + r;
                    const x = col + c;

                    if (
                        y < 0 || y >= QR_SIZE ||
                        x < 0 || x >= QR_SIZE
                    ) {
                        continue;
                    }

                    const inside =
                        r >= 0 && r <= 6 &&
                        c >= 0 && c <= 6;

                    const dark =
                        inside &&
                        (
                            r === 0 ||
                            r === 6 ||
                            c === 0 ||
                            c === 6 ||
                            (
                                r >= 2 &&
                                r <= 4 &&
                                c >= 2 &&
                                c <= 4
                            )
                        );

                    matrix[y][x] = dark;
                }
            }
        }

        finder(0, 0);
        finder(0, 18);
        finder(18, 0);

        // TIMING PATTERNS

        for (let i = 8; i < 17; i++) {

            matrix[6][i] = i % 2 === 0;
            matrix[i][6] = i % 2 === 0;
        }

        // ALIGNMENT PATTERN

        for (let r = -2; r <= 2; r++) {

            for (let c = -2; c <= 2; c++) {

                matrix[18 + r][18 + c] =
                    Math.max(
                        Math.abs(r),
                        Math.abs(c)
                    ) !== 1;
            }
        }

        // FORMAT INFORMATION POSITIONS

        const formatPositions = getFormatPositions();

        formatPositions.first.forEach(([r, c]) => {
            matrix[r][c] = false;
        });

        formatPositions.second.forEach(([r, c]) => {
            matrix[r][c] = false;
        });

        // Dark module.
        matrix[17][8] = true;

        // DATA AND ERROR CORRECTION

        const data = encodeData(text);

        const ecc = errorCorrection(
            data,
            ECC_CODEWORDS
        );

        const allCodewords = data.concat(ecc);

        const stream = [];

        allCodewords.forEach(byte => {
            stream.push(...bits(byte, 8));
        });

        // PLACE DATA BITS

        let index = 0;
        let upward = true;

        for (
            let right = QR_SIZE - 1;
            right >= 1;
            right -= 2
        ) {

            if (right === 6) {
                right--;
            }

            for (let step = 0; step < QR_SIZE; step++) {

                const row = upward
                    ? QR_SIZE - 1 - step
                    : step;

                for (let offset = 0; offset < 2; offset++) {

                    const col = right - offset;

                    if (matrix[row][col] !== null) {
                        continue;
                    }

                    let bit = index < stream.length
                        ? stream[index++]
                        : 0;

                    // Mask pattern 0.
                    if ((row + col) % 2 === 0) {
                        bit ^= 1;
                    }

                    matrix[row][col] = bit === 1;
                }
            }

            upward = !upward;
        }

        // FORMAT INFORMATION

        // Error correction L + Mask pattern 0.
        const formatData = 8;

        let remainder = formatData;

        for (let i = 0; i < 10; i++) {

            remainder = (remainder << 1) ^
                (
                    ((remainder >>> 9) & 1) * 0x537
                );
        }

        const formatBits =
            ((formatData << 10) | remainder) ^ 0x5412;

        const format = bits(formatBits, 15).reverse();

        formatPositions.first.forEach(([r, c], i) => {
            matrix[r][c] = format[i] === 1;
        });

        formatPositions.second.forEach(([r, c], i) => {
            matrix[r][c] = format[i] === 1;
        });

        return matrix;
    }

    // =====================================
    // GENERATE QR PNG IMAGE
    // =====================================

    function generateQR(text) {

        if (typeof text !== "string") {
            throw new Error("Invalid QR data.");
        }

        text = text.trim().toUpperCase();

        if (!text) {
            throw new Error("QR content cannot be empty.");
        }

        if (!/^[0-9A-Z $%*+\-./:]+$/.test(text)) {

            throw new Error(
                "QR supports English letters, numbers and selected symbols only."
            );
        }

        if (text.length > MAX_LENGTH) {

            throw new Error(
                "QR content is too long. Maximum 47 characters allowed."
            );
        }

        const matrix = createMatrix(text);

        const scale = 8;
        const quietZone = 4;

        const total = QR_SIZE + quietZone * 2;

        const canvas = document.createElement("canvas");

        canvas.width = total * scale;
        canvas.height = total * scale;

        const context = canvas.getContext("2d");

        if (!context) {
            throw new Error("Unable to create QR canvas.");
        }

        // White background.
        context.fillStyle = "#FFFFFF";

        context.fillRect(
            0,
            0,
            canvas.width,
            canvas.height
        );

        // Black QR modules.
        context.fillStyle = "#000000";

        for (let row = 0; row < QR_SIZE; row++) {

            for (let col = 0; col < QR_SIZE; col++) {

                if (matrix[row][col]) {

                    context.fillRect(
                        (col + quietZone) * scale,
                        (row + quietZone) * scale,
                        scale,
                        scale
                    );
                }
            }
        }

        const imageData = canvas.toDataURL("image/png");

        if (!imageData.startsWith("data:image/png;base64,")) {
            throw new Error("Unable to generate QR PNG.");
        }

        return imageData;
    }

    // =====================================
    // GENERATE INDIVIDUAL PARTICIPANT QR
    // =====================================

    function generateParticipantQR(qrToken) {

        if (typeof qrToken !== "string") {
            throw new Error("Invalid registration QR token.");
        }

        qrToken = qrToken.trim().toUpperCase();

        if (!/^REG-[0-9]{4}-[0-9]{3}$/.test(qrToken)) {

            throw new Error(
                "Invalid registration token. Expected REG-2026-001."
            );
        }

        return generateQR(qrToken);
    }

    // =====================================
    // MAKE FUNCTIONS AVAILABLE GLOBALLY
    // =====================================

    window.generateQR = generateQR;
    window.generateParticipantQR = generateParticipantQR;

})();
