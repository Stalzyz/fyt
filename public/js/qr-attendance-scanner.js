(function () {
    'use strict';

    const form = document.getElementById('qrAttendanceScanForm');
    const input = document.getElementById('qrAttendanceInput');
    const startButton = document.getElementById('startCameraScan');
    const stopButton = document.getElementById('stopCameraScan');
    const panel = document.getElementById('qrCameraPanel');
    const video = document.getElementById('qrCameraVideo');
    const status = document.getElementById('qrCameraStatus');

    let stream = null;
    let scanTimer = null;
    let detector = null;
    let scanning = false;

    function stopCamera() {
        scanning = false;
        if (scanTimer) {
            clearInterval(scanTimer);
            scanTimer = null;
        }
        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }
        if (video) video.srcObject = null;
        if (panel) panel.classList.add('d-none');
    }

    async function startCamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (status) status.textContent = 'Camera not available. Use USB/Bluetooth scanner or paste QR token.';
            if (panel) panel.classList.remove('d-none');
            return;
        }
        if (!('BarcodeDetector' in window)) {
            if (status) status.textContent = 'Browser QR detection not supported. Use USB/Bluetooth scanner or paste QR token.';
            if (panel) panel.classList.remove('d-none');
            return;
        }

        try {
            detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = stream;
            await video.play();
            if (panel) panel.classList.remove('d-none');
            if (status) status.textContent = 'Camera started. Point at QR code.';
            scanning = true;

            scanTimer = setInterval(async () => {
                if (!scanning || !detector || !video || video.readyState < 2) return;
                try {
                    const codes = await detector.detect(video);
                    if (codes && codes.length > 0 && codes[0].rawValue) {
                        input.value = codes[0].rawValue;
                        stopCamera();
                        if (form.requestSubmit) form.requestSubmit();
                        else form.submit();
                    }
                } catch (e) {
                    if (status) status.textContent = 'Unable to read QR. Try again or paste token.';
                }
            }, 350);
        } catch (e) {
            stopCamera();
            if (status) status.textContent = 'Unable to start camera. Use USB/Bluetooth scanner or paste QR token.';
            if (panel) panel.classList.remove('d-none');
        }
    }

    if (startButton) startButton.addEventListener('click', startCamera);
    if (stopButton) stopButton.addEventListener('click', stopCamera);
    window.addEventListener('pagehide', stopCamera);

    if (input) {
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (form.requestSubmit) form.requestSubmit();
                else form.submit();
            }
        });
    }
})();
