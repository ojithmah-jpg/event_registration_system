
document.addEventListener("DOMContentLoaded", function () {

    "use strict";

    // ==========================================
    // 1. HTML ELEMENTS
    // ==========================================

    const video = document.getElementById("cameraPreview");
    const startButton = document.getElementById("startCamera");
    const stopButton = document.getElementById("stopCamera");
    const cameraStatus = document.getElementById("cameraStatus");

    const scannerForm = document.getElementById("scannerForm");
    const qrStringInput = document.getElementById("qrStringInput");
    const statusOutput = document.getElementById("statusOutput");
    const verifyButton = document.getElementById("verifyButton");

    if (
        !video ||
        !startButton ||
        !stopButton ||
        !cameraStatus ||
        !scannerForm ||
        !qrStringInput ||
        !statusOutput
    ) {
        console.error("EventiQ scanner HTML elements are missing.");
        return;
    }

    // ==========================================
    // 2. CONFIGURATION
    // ==========================================

    const VERIFY_URL =
        "/event-registration-system/admin/admin_verify_qr.php";

    const QR_SIZE = 25;

    const ALPHABET =
        "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:";

    const canvas = document.createElement("canvas");

    const context = canvas.getContext("2d", {
        willReadFrequently: true
    });

    let cameraStream = null;
    let scanning = false;
    let verificationInProgress = false;
    let animationFrame = null;
    let lastScanTime = 0;

    // ==========================================
    // 3. STATUS MESSAGES
    // ==========================================

    function showCameraStatus(message, type = "info") {

        cameraStatus.textContent = message;
        cameraStatus.dataset.type = type;
    }

    function showVerificationStatus(message, type = "info") {

        statusOutput.textContent = message;
        statusOutput.dataset.type = type;
    }

    // ==========================================
    // 4. TOKEN VALIDATION
    // ==========================================

    function validateQRContent(value) {

        const token = String(value || "")
            .trim()
            .toUpperCase();

        if (!/^REG-\d{4}-\d{3}$/.test(token)) {

            return {
                valid: false,
                message: "Invalid QR token. Expected REG-2026-483."
            };
        }

        return {
            valid: true,
            value: token
        };
    }

    // ==========================================
    // 5. VERIFY TOKEN WITH PHP
    // ==========================================

    async function verifyQRCode(qrValue) {

        if (verificationInProgress) {
            return;
        }

        const validation = validateQRContent(qrValue);

        if (!validation.valid) {

            showVerificationStatus(
                validation.message,
                "error"
            );

            return;
        }

        verificationInProgress = true;

        stopScanningLoop();

        if (verifyButton) {

            verifyButton.disabled = true;
            verifyButton.textContent = "Verifying...";
        }

        showVerificationStatus(
            "Verifying registration token...",
            "info"
        );

        try {

            const formData = new FormData();

            formData.append(
                "qr_code",
                validation.value
            );

            const response = await fetch(VERIFY_URL, {

                method: "POST",

                body: formData,

                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                }
            });

            if (!response.ok) {

                throw new Error(
                    "Server returned HTTP " + response.status
                );
            }

            const result = await response.json();

            if (result.success) {

                showVerificationStatus(
                    result.message ||
                    "Attendance verified successfully.",
                    "success"
                );

                qrStringInput.value = "";

                stopCamera();

            } else {

                showVerificationStatus(
                    result.message ||
                    "Registration verification failed.",
                    "error"
                );

                if (cameraStream) {
                    startScanningLoop();
                }
            }

        } catch (error) {

            console.error("Verification error:", error);

            showVerificationStatus(
                "Unable to verify the QR code. Please try again.",
                "error"
            );

            if (cameraStream) {
                startScanningLoop();
            }

        } finally {

            verificationInProgress = false;

            if (verifyButton) {

                verifyButton.disabled = false;

                verifyButton.textContent =
                    "Verify & Record Attendance";
            }
        }
    }

    // ==========================================
    // 6. IMAGE PROCESSING
    // ==========================================

    function getImageData() {

        if (
            video.readyState <
            HTMLMediaElement.HAVE_CURRENT_DATA
        ) {
            return null;
        }

        const sourceWidth = video.videoWidth;
        const sourceHeight = video.videoHeight;

        if (!sourceWidth || !sourceHeight) {
            return null;
        }

        const scale = Math.min(1, 640 / sourceWidth);

        canvas.width = Math.floor(sourceWidth * scale);
        canvas.height = Math.floor(sourceHeight * scale);

        context.drawImage(
            video,
            0,
            0,
            canvas.width,
            canvas.height
        );

        return context.getImageData(
            0,
            0,
            canvas.width,
            canvas.height
        );
    }

    function createBinaryImage(imageData) {

        const data = imageData.data;
        const width = imageData.width;
        const height = imageData.height;

        const gray = new Uint8Array(width * height);

        let total = 0;

        for (let i = 0; i < gray.length; i++) {

            const offset = i * 4;

            const value = Math.round(
                data[offset] * 0.299 +
                data[offset + 1] * 0.587 +
                data[offset + 2] * 0.114
            );

            gray[i] = value;
            total += value;
        }

        const threshold = total / gray.length;

        const binary = new Uint8Array(gray.length);

        for (let i = 0; i < gray.length; i++) {

            binary[i] = gray[i] < threshold ? 1 : 0;
        }

        return {
            binary,
            width,
            height
        };
    }

    // ==========================================
    // 7. FINDER PATTERN DETECTION
    // ==========================================

    function matchesFinder(runs) {

        if (runs.length < 5) {
            return false;
        }

        const total = runs.reduce(
            (a, b) => a + b,
            0
        );

        if (total < 7) {
            return false;
        }

        const moduleSize = total / 7;
        const tolerance = moduleSize * 0.8;

        return (

            Math.abs(runs[0] - moduleSize) < tolerance &&

            Math.abs(runs[1] - moduleSize) < tolerance &&

            Math.abs(runs[2] - moduleSize * 3) <
                tolerance * 2 &&

            Math.abs(runs[3] - moduleSize) < tolerance &&

            Math.abs(runs[4] - moduleSize) < tolerance
        );
    }

    function findFinderPatterns(image) {

        const { binary, width, height } = image;

        const candidates = [];

        for (let y = 2; y < height - 2; y += 2) {

            const runs = [];
            const colors = [];

            let currentColor = binary[y * width];
            let runLength = 0;

            for (let x = 0; x < width; x++) {

                const color = binary[y * width + x];

                if (color === currentColor) {

                    runLength++;

                } else {

                    runs.push(runLength);
                    colors.push(currentColor);

                    if (runs.length > 5) {

                        runs.shift();
                        colors.shift();
                    }

                    if (

                        runs.length === 5 &&

                        colors[0] === 1 &&
                        colors[1] === 0 &&
                        colors[2] === 1 &&
                        colors[3] === 0 &&
                        colors[4] === 1 &&

                        matchesFinder(runs)

                    ) {

                        const total = runs.reduce(
                            (a, b) => a + b,
                            0
                        );

                        const centerX =
                            x -
                            runs[4] -
                            runs[3] -
                            runs[2] / 2;

                        candidates.push({

                            x: centerX,

                            y: y,

                            module: total / 7
                        });
                    }

                    currentColor = color;
                    runLength = 1;
                }
            }
        }

        return mergeCandidates(candidates);
    }

    function mergeCandidates(candidates) {

        const groups = [];

        candidates.forEach(function (candidate) {

            let group = groups.find(function (item) {

                return (

                    Math.abs(item.x - candidate.x) < 8 &&

                    Math.abs(item.y - candidate.y) < 12
                );
            });

            if (!group) {

                group = {

                    x: candidate.x,

                    y: candidate.y,

                    module: candidate.module,

                    count: 0
                };

                groups.push(group);
            }

            group.x =
                (group.x * group.count + candidate.x) /
                (group.count + 1);

            group.y =
                (group.y * group.count + candidate.y) /
                (group.count + 1);

            group.module =
                (group.module * group.count + candidate.module) /
                (group.count + 1);

            group.count++;
        });

        return groups

            .filter(item => item.count >= 2)

            .sort((a, b) => b.count - a.count)

            .slice(0, 20);
    }

    // ==========================================
    // 8. FIND THREE QR CORNERS
    // ==========================================

    function findQRCorners(patterns) {

        if (patterns.length < 3) {
            return null;
        }

        let best = null;
        let bestScore = Infinity;

        for (let a = 0; a < patterns.length; a++) {

            for (let b = a + 1; b < patterns.length; b++) {

                for (let c = b + 1; c < patterns.length; c++) {

                    const points = [
                        patterns[a],
                        patterns[b],
                        patterns[c]
                    ];

                    for (let corner = 0; corner < 3; corner++) {

                        const origin = points[corner];

                        const others = points.filter(
                            (_, index) => index !== corner
                        );

                        const p = others[0];
                        const q = others[1];

                        const vx = p.x - origin.x;
                        const vy = p.y - origin.y;

                        const wx = q.x - origin.x;
                        const wy = q.y - origin.y;

                        const len1 = Math.hypot(vx, vy);
                        const len2 = Math.hypot(wx, wy);

                        if (len1 < 30 || len2 < 30) {
                            continue;
                        }

                        const cosine = Math.abs(
                            (vx * wx + vy * wy) /
                            (len1 * len2)
                        );

                        const ratio =
                            Math.min(len1, len2) /
                            Math.max(len1, len2);

                        if (cosine > 0.35 || ratio < 0.65) {
                            continue;
                        }

                        const score =

                            cosine * 5 +

                            Math.abs(1 - ratio) +

                            1 / (origin.count + 1);

                        if (score < bestScore) {

                            bestScore = score;

                            const right =
                                p.x > q.x ? p : q;

                            const bottom =
                                p.x > q.x ? q : p;

                            best = {

                                topLeft: origin,

                                topRight: right,

                                bottomLeft: bottom
                            };
                        }
                    }
                }
            }
        }

        return best;
    }

    // ==========================================
    // 9. CREATE QR FUNCTION PATTERN MASK
    // ==========================================

    function createFunctionMask() {

        const mask = Array.from(

            { length: QR_SIZE },

            () => Array(QR_SIZE).fill(false)
        );

        function markFinder(row, col) {

            for (let r = -1; r <= 7; r++) {

                for (let c = -1; c <= 7; c++) {

                    const y = row + r;
                    const x = col + c;

                    if (

                        y >= 0 && y < QR_SIZE &&

                        x >= 0 && x < QR_SIZE

                    ) {
                        mask[y][x] = true;
                    }
                }
            }
        }

        markFinder(0, 0);
        markFinder(0, 18);
        markFinder(18, 0);

        for (let i = 8; i < 17; i++) {

            mask[6][i] = true;
            mask[i][6] = true;
        }

        for (let r = -2; r <= 2; r++) {

            for (let c = -2; c <= 2; c++) {

                mask[18 + r][18 + c] = true;
            }
        }

        for (let i = 0; i <= 5; i++) {
            mask[i][8] = true;
        }

        mask[7][8] = true;
        mask[8][8] = true;
        mask[8][7] = true;

        for (let i = 9; i < 15; i++) {
            mask[8][14 - i] = true;
        }

        for (let i = 0; i < 8; i++) {
            mask[8][24 - i] = true;
        }

        for (let i = 8; i < 15; i++) {
            mask[10 + i][8] = true;
        }

        mask[17][8] = true;

        return mask;
    }

    // ==========================================
    // 10. SAMPLE QR MODULES
    // ==========================================

    function sampleQRMatrix(image, corners) {

        const { binary, width } = image;

        const tl = corners.topLeft;
        const tr = corners.topRight;
        const bl = corners.bottomLeft;

        const matrix = [];

        for (let row = 0; row < QR_SIZE; row++) {

            const currentRow = [];

            for (let col = 0; col < QR_SIZE; col++) {

                const horizontal = (col - 3) / 18;
                const vertical = (row - 3) / 18;

                const x =

                    tl.x +

                    horizontal * (tr.x - tl.x) +

                    vertical * (bl.x - tl.x);

                const y =

                    tl.y +

                    horizontal * (tr.y - tl.y) +

                    vertical * (bl.y - tl.y);

                const px = Math.round(x);
                const py = Math.round(y);

                if (

                    px < 0 || px >= image.width ||

                    py < 0 || py >= image.height

                ) {
                    return null;
                }

                // FIXED: Store each module in the current row.
                currentRow.push(
                    binary[py * width + px] === 1
                );
            }

            // FIXED: Store each completed row.
            matrix.push(currentRow);
        }

        if (

            matrix.length !== QR_SIZE ||

            matrix.some(row => row.length !== QR_SIZE)

        ) {
            return null;
        }

        return matrix;
    }

    // ==========================================
    // 11. DECODE ALPHANUMERIC DATA
    // ==========================================

    function decodeQRMatrix(matrix) {

        if (!matrix || matrix.length !== QR_SIZE) {
            return null;
        }

        const functionMask = createFunctionMask();

        const stream = [];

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

                    if (functionMask[row][col]) {
                        continue;
                    }

                    let bit = matrix[row][col] ? 1 : 0;

                    // EventiQ QR generator uses mask pattern 0.
                    if ((row + col) % 2 === 0) {
                        bit ^= 1;
                    }

                    stream.push(bit);
                }
            }

            upward = !upward;
        }

        let position = 0;

        function readBits(count) {

            if (position + count > stream.length) {

                throw new Error("Incomplete QR data.");
            }

            let value = 0;

            for (let i = 0; i < count; i++) {

                value = (value << 1) | stream[position++];
            }

            return value;
        }

        try {

            const mode = readBits(4);

            if (mode !== 0b0010) {
                return null;
            }

            const characterCount = readBits(9);

            if (
                characterCount < 1 ||
                characterCount > 47
            ) {
                return null;
            }

            let result = "";

            for (
                let i = 0;
                i + 1 < characterCount;
                i += 2
            ) {

                const value = readBits(11);

                const first = Math.floor(value / 45);
                const second = value % 45;

                if (

                    first >= ALPHABET.length ||

                    second >= ALPHABET.length

                ) {
                    return null;
                }

                result +=
                    ALPHABET[first] +
                    ALPHABET[second];
            }

            if (characterCount % 2 !== 0) {

                const last = readBits(6);

                if (last >= ALPHABET.length) {
                    return null;
                }

                result += ALPHABET[last];
            }

            return result;

        } catch (error) {

            console.warn("QR data decoding failed:", error);

            return null;
        }
    }

    // ==========================================
    // 12. COMPLETE QR DECODER
    // ==========================================

    function decodeEventiQ(imageData) {

        const binaryImage = createBinaryImage(imageData);

        const patterns = findFinderPatterns(binaryImage);

        const corners = findQRCorners(patterns);

        if (!corners) {
            return null;
        }

        const matrix = sampleQRMatrix(
            binaryImage,
            corners
        );

        if (!matrix) {
            return null;
        }

        const decoded = decodeQRMatrix(matrix);

        if (!decoded) {
            return null;
        }

        const validation = validateQRContent(decoded);

        return validation.valid
            ? validation.value
            : null;
    }

    // ==========================================
    // 13. SCAN CAMERA FRAMES
    // ==========================================

    function stopScanningLoop() {

        scanning = false;

        if (animationFrame !== null) {

            cancelAnimationFrame(animationFrame);

            animationFrame = null;
        }
    }

    function startScanningLoop() {

        if (!cameraStream || scanning) {
            return;
        }

        scanning = true;

        function scanFrame(timestamp) {

            if (!scanning || verificationInProgress) {
                return;
            }

            if (timestamp - lastScanTime >= 250) {

                lastScanTime = timestamp;

                try {

                    const imageData = getImageData();

                    if (imageData) {

                        const token = decodeEventiQ(imageData);

                        if (token) {

                            stopScanningLoop();

                            qrStringInput.value = token;

                            showCameraStatus(
                                "QR token detected. Verifying attendance...",
                                "success"
                            );

                            verifyQRCode(token);

                            return;
                        }
                    }

                } catch (error) {

                    console.error(
                        "QR decoding error:",
                        error
                    );
                }
            }

            if (scanning) {

                animationFrame =
                    requestAnimationFrame(scanFrame);
            }
        }

        animationFrame = requestAnimationFrame(scanFrame);
    }

    // ==========================================
    // 14. START CAMERA
    // ==========================================

    async function startCamera() {

        if (
            !navigator.mediaDevices ||
            !navigator.mediaDevices.getUserMedia
        ) {

            showCameraStatus(
                "Camera access is unavailable. Use HTTPS or localhost.",
                "error"
            );

            return;
        }

        try {

            showCameraStatus(
                "Starting camera...",
                "info"
            );

            cameraStream =
                await navigator.mediaDevices.getUserMedia({

                    video: {

                        facingMode: "environment",

                        width: {
                            ideal: 1280
                        },

                        height: {
                            ideal: 720
                        }
                    },

                    audio: false
                });

            video.srcObject = cameraStream;

            await video.play();

            startButton.disabled = true;
            stopButton.disabled = false;

            showCameraStatus(
                "Camera active. Hold the EventiQ QR code inside the camera view.",
                "success"
            );

            startScanningLoop();

        } catch (error) {

            console.error("Camera error:", error);

            stopCamera();

            if (error.name === "NotAllowedError") {

                showCameraStatus(
                    "Camera permission denied. Allow camera access in Chrome.",
                    "error"
                );

            } else if (error.name === "NotFoundError") {

                showCameraStatus(
                    "No camera was found.",
                    "error"
                );

            } else {

                showCameraStatus(
                    "Unable to start the camera. Please try again.",
                    "error"
                );
            }
        }
    }

    // ==========================================
    // 15. STOP CAMERA
    // ==========================================

    function stopCamera() {

        stopScanningLoop();

        if (cameraStream) {

            cameraStream.getTracks().forEach(function (track) {
                track.stop();
            });

            cameraStream = null;
        }

        video.pause();
        video.srcObject = null;

        startButton.disabled = false;
        stopButton.disabled = true;

        showCameraStatus(
            "Camera stopped.",
            "info"
        );
    }

    // ==========================================
    // 16. CAMERA BUTTONS
    // ==========================================

    startButton.addEventListener(
        "click",
        startCamera
    );

    stopButton.addEventListener(
        "click",
        stopCamera
    );

    stopButton.disabled = true;

    // ==========================================
    // 17. MANUAL TOKEN VERIFICATION
    // ==========================================

    scannerForm.addEventListener(
        "submit",
        function (event) {

            event.preventDefault();

            verifyQRCode(qrStringInput.value);
        }
    );

    // ==========================================
    // 18. INITIAL STATUS
    // ==========================================

    showCameraStatus(
        "Click Start Camera to begin scanning.",
        "info"
    );

    showVerificationStatus(
        "Waiting for QR scan or manual entry.",
        "info"
    );

});
