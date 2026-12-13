import { BrowserMultiFormatReader } from '@zxing/browser';

let activeRoot = null;
let activeControls = null;

export function initTicketScanner() {
    const root = document.querySelector('[data-ticket-scanner]');
    if (!root || root.dataset.bound) return;

    root.dataset.bound = '1';
    activeRoot = root;

    const video = root.querySelector('[data-ticket-video]');
    const videoWrap = root.querySelector('.gate-video-wrap');
    const startButton = root.querySelector('[data-ticket-start]');
    const scannerStatus = root.querySelector('[data-ticket-scanner-status]');
    const form = root.querySelector('[data-ticket-manual-form]');
    const codeInput = form.querySelector('[name="ticket_code"]');
    const submitButton = root.querySelector('[data-ticket-submit]');
    const result = root.querySelector('[data-ticket-result]');
    const resultTitle = root.querySelector('[data-ticket-result-title]');
    const resultMessage = root.querySelector('[data-ticket-result-message]');
    const resultDetails = root.querySelector('[data-ticket-result-details]');
    const reader = new BrowserMultiFormatReader();
    let verifying = false;

    function stopCamera() {
        if (activeControls) {
            activeControls.stop();
            activeControls = null;
        }
        video.srcObject = null;
        videoWrap.classList.remove('is-camera-active');
        startButton.innerHTML = '<i class="bi bi-camera me-2" aria-hidden="true"></i>Start camera';
    }

    function showResult(data) {
        const statusClasses = {
            checked_in: 'alert-success',
            already_checked_in: 'alert-warning',
            invalid: 'alert-danger',
        };
        result.className = 'gate-verification-result alert ' + (statusClasses[data.status] || 'alert-danger');
        resultTitle.textContent = data.status === 'checked_in'
            ? 'Ticket checked in'
            : data.status === 'already_checked_in' ? 'Already checked in' : 'Ticket not valid';
        resultMessage.textContent = data.message || 'The ticket could not be verified.';
        resultDetails.textContent = data.reservation_ref
            ? [data.event, 'Reference: ' + data.reservation_ref, data.quantity + ' ticket(s)', data.checked_in_by ? 'Checked in by ' + data.checked_in_by : '']
                .filter(Boolean)
                .join(' · ')
            : '';
    }

    async function verifyCode(code) {
        if (verifying) return;
        verifying = true;
        submitButton.disabled = true;
        scannerStatus.textContent = 'Verifying ticket...';
        try {
            const response = await fetch(root.dataset.verifyUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': root.dataset.csrfToken,
                },
                body: JSON.stringify({ ticket_code: code }),
            });
            const data = await response.json();
            showResult(data);
            scannerStatus.textContent = data.status === 'checked_in'
                ? 'Check-in successful.'
                : data.status === 'already_checked_in' ? 'Duplicate scan rejected.' : 'Ticket could not be verified.';
            if (data.status === 'checked_in' || data.status === 'already_checked_in') {
                codeInput.value = '';
            }
        } catch (error) {
            scannerStatus.textContent = 'Verification failed. Check your connection and try again.';
            console.error('Ticket verification request failed.', error);
        } finally {
            verifying = false;
            submitButton.disabled = false;
        }
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        const code = codeInput.value.trim();
        if (code) verifyCode(code);
    });

    startButton.addEventListener('click', async function () {
        if (activeControls) {
            stopCamera();
            scannerStatus.textContent = 'Camera stopped.';
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            scannerStatus.textContent = 'Camera scanning requires HTTPS or localhost. Use manual entry instead.';
            return;
        }

        startButton.disabled = true;
        scannerStatus.textContent = 'Starting camera...';
        try {
            const devices = await BrowserMultiFormatReader.listVideoInputDevices();
            const rearCamera = devices.find(function (device) {
                return /back|rear|environment/i.test(device.label);
            });
            activeControls = await reader.decodeFromVideoDevice(
                rearCamera ? rearCamera.deviceId : undefined,
                video,
                function (decoded) {
                    if (!decoded || verifying) return;
                    const text = decoded.getText();
                    stopCamera();
                    codeInput.value = text;
                    verifyCode(text);
                },
            );
            videoWrap.classList.add('is-camera-active');
            startButton.innerHTML = '<i class="bi bi-camera-video-off me-2" aria-hidden="true"></i>Stop camera';
            scannerStatus.textContent = 'Camera active. Hold the ticket QR inside the frame.';
        } catch (error) {
            scannerStatus.textContent = 'Camera could not start. Check camera permission or use manual entry.';
            console.error('Ticket camera could not start.', error);
            stopCamera();
        } finally {
            startButton.disabled = false;
        }
    });

    document.addEventListener('livewire:navigated', function stopScannerAfterNavigation() {
        if (activeRoot && !activeRoot.isConnected) {
            stopCamera();
            activeRoot = null;
            document.removeEventListener('livewire:navigated', stopScannerAfterNavigation);
        }
    });
}
