/* Report chat lives in the dashboard popup for the current page. */

function mountAssistant() {
    const dialog = $('#assistant-dialog');
    const triggers = document.querySelectorAll('[data-assistant-open]');
    const form = dialog.querySelector('form');
    const input = form.elements.message;
    const log = dialog.querySelector('.assistant-log');
    const status = form.querySelector('.assistant-status');
    const voice = form.querySelector('[data-voice]');
    const voiceLabel = voice.querySelector('span');
    const send = form.querySelector('[data-assistant-send]');
    const cancel = form.querySelector('[data-voice-cancel]');
    const suggestions = dialog.querySelectorAll('[data-prompt]');
    const maxAudioBytes = 1024 * 1024;
    let pending = false;
    let capture = null;

    function updateControls() {
        const recording = Boolean(capture?.recorder);
        input.disabled = Boolean(pending || capture);
        send.disabled = input.disabled || !input.value.trim();
        voice.disabled = pending || Boolean(capture && !recording);
        voice.toggleAttribute('data-recording', recording);
        voiceLabel.textContent = recording ? 'Henti & hantar' : 'Rakam suara';
        cancel.hidden = capture === null;
        for (const button of suggestions) button.disabled = input.disabled;
    }

    function showStatus(message) {
        status.textContent = message;
    }

    function addTurn(who, text) {
        log.querySelector('.assistant-empty')?.remove();
        const container = document.createElement('div');
        container.className = 'assistant-turn assistant-turn--' + who;
        const body = document.createElement('p');
        body.textContent = text;
        body.setAttribute('aria-label', who === 'user' ? 'Anda' : 'Pembantu AI');
        container.append(body);
        log.append(container);
        log.scrollTop = log.scrollHeight;
        return container;
    }

    function addDocuments(turn, documents) {
        if (!documents.length) return;
        const list = document.createElement('ul');
        list.className = 'assistant-documents';
        for (const documentInfo of documents) {
            const item = document.createElement('li');
            const heading = document.createElement('strong');
            heading.textContent = documentInfo.label;
            item.append(heading);
            if (documentInfo.url) {
                const actions = document.createElement('div');
                actions.className = 'assistant-document-actions';
                const view = document.createElement('a');
                view.href = documentInfo.url;
                view.target = '_blank';
                view.rel = 'noopener';
                view.textContent = 'Buka laporan ↗';
                view.setAttribute('aria-label', 'Buka '+documentInfo.label);
                actions.append(view);
                if (documentInfo.pdf_url) {
                    const download = document.createElement('button');
                    download.type = 'button';
                    download.className = 'btn alt sm';
                    download.dataset.statementDownload = '';
                    download.dataset.statementUrl = documentInfo.pdf_url;
                    download.textContent = 'Muat turun PDF';
                    download.setAttribute('aria-label', 'Muat turun PDF '+documentInfo.label);
                    actions.append(download);
                }
                const status = document.createElement('small');
                status.dataset.statementStatus = '';
                status.setAttribute('role', 'status');
                item.dataset.statementResult = '';
                item.append(actions, status);
            } else {
                const unavailable = document.createElement('small');
                unavailable.textContent = 'Tiada rekod';
                item.append(unavailable);
            }
            list.append(item);
        }
        turn.append(list);
        log.scrollTop = log.scrollHeight;
    }

    function releaseMic(session) {
        clearTimeout(session.timeout);
        clearInterval(session.meter);
        session.stream?.getTracks().forEach(track => track.stop());
        const context = session.context;
        session.context = null;
        if (context && context.state !== 'closed') context.close().catch(() => {});
    }

    function cancelCapture() {
        if (!capture) return;
        const session = capture;
        capture = null;
        if (session.recorder?.state === 'recording') session.recorder.stop();
        releaseMic(session);
        showStatus('');
        updateControls();
    }

    function watchVoicePause(session) {
        const context = session.context;
        if (!context) return;
        try {
            const meter = context.createAnalyser();
            meter.fftSize = 1024;
            context.createMediaStreamSource(session.stream).connect(meter);
            const samples = new Float32Array(meter.fftSize);
            let lastSpeech = 0;
            let voicedSamples = 0;
            session.meter = setInterval(() => {
                if (context.state !== 'running' || session.recorder.state !== 'recording') return;
                meter.getFloatTimeDomainData(samples);
                const rms = Math.sqrt(samples.reduce((sum, value) => sum + value * value, 0) / samples.length);
                const now = performance.now();
                if (rms > 0.012) {
                    voicedSamples++;
                    if (voicedSamples >= 2) lastSpeech = now;
                } else {
                    voicedSamples = 0;
                    if (lastSpeech && now - lastSpeech >= 1700) session.recorder.stop();
                }
            }, 80);
        } catch {
            // Recording can still be sent with the stop button if the audio meter is unavailable.
        }
    }

    async function startRecording() {
        const formats = [
            ['audio/webm;codecs=opus', 'webm'], ['audio/mp4', 'm4a'], ['audio/ogg;codecs=opus', 'ogg'],
        ];
        const format = navigator.mediaDevices?.getUserMedia && window.MediaRecorder
            && formats.find(([mime]) => MediaRecorder.isTypeSupported(mime));
        if (!format) {
            showStatus('Rakaman suara tidak disokong dalam pelayar ini. Anda masih boleh menaip.');
            return;
        }

        const session = {};
        capture = session;
        showStatus('Menunggu kebenaran mikrofon…');
        updateControls();
        try {
            const AudioMeter = window.AudioContext || window.webkitAudioContext;
            if (AudioMeter) {
                try {
                    session.context = new AudioMeter();
                    session.context.resume().catch(() => {});
                } catch {
                    // Manual stop still sends the recording if the audio meter cannot start.
                }
            }

            session.stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            if (capture !== session || !dialog.open) {
                releaseMic(session);
                return;
            }

            const [mimeType, extension] = format;
            const recorder = new MediaRecorder(session.stream, { mimeType, audioBitsPerSecond: 64000 });
            const chunks = [];
            let failed = false;
            recorder.addEventListener('dataavailable', event => {
                if (event.data.size) chunks.push(event.data);
            });
            recorder.addEventListener('error', () => { failed = true; });
            recorder.addEventListener('stop', () => {
                releaseMic(session);
                if (capture !== session) return;
                capture = null;
                updateControls();
                if (!dialog.open) return;
                const attempt = new File(chunks, 'permintaan.' + extension, { type: mimeType });
                if (failed || attempt.size === 0 || attempt.size > maxAudioBytes) {
                    showStatus('Rakaman tidak dapat digunakan. Sila rakam semula.');
                } else {
                    sendRequest(attempt);
                }
            });
            recorder.start();
            session.recorder = recorder;
            watchVoicePause(session);
            session.timeout = setTimeout(() => {
                if (recorder.state === 'recording') recorder.stop();
            }, 30000);
            showStatus('Sedang mendengar… Rakaman dihantar selepas anda berhenti bercakap.');
            updateControls();
        } catch {
            releaseMic(session);
            if (capture !== session) return;
            capture = null;
            showStatus('Mikrofon tidak dapat digunakan. Semak kebenaran pelayar atau taip permintaan anda.');
            updateControls();
        }
    }

    async function sendRequest(recording) {
        const text = input.value.trim();
        if (pending || (!recording && !text)) return;
        const request = new FormData();
        if (recording) request.set('audio', recording);
        else request.set('message', text);
        const userTurn = addTurn('user', recording ? 'Rakaman suara' : text);
        pending = true;
        updateControls();
        showStatus('Menyemak permintaan…');
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: request,
                cache: 'no-store',
            });
            if (response.status === 401 || response.status === 419) {
                location.assign(loginUrl);
                return;
            }
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.message || 'Permintaan gagal. Sila cuba lagi.');
            if (result.transcript) userTurn.querySelector('p').textContent = result.transcript;
            addDocuments(addTurn('assistant', result.message), result.documents ?? []);
            if (!recording) input.value = '';
        } catch (error) {
            addTurn('assistant', error instanceof TypeError ? 'Sambungan terputus. Sila cuba lagi.' : error.message);
        } finally {
            pending = false;
            showStatus('');
            updateControls();
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (!send.disabled) sendRequest();
    });
    voice.addEventListener('click', () => {
        if (!capture) startRecording();
        else if (capture.recorder?.state === 'recording') capture.recorder.stop();
    });
    cancel.addEventListener('click', cancelCapture);
    input.addEventListener('input', updateControls);
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            if (!send.disabled) form.requestSubmit(send);
        }
    });
    for (const button of suggestions) {
        button.addEventListener('click', () => {
            input.value = button.dataset.prompt;
            updateControls();
            input.focus();
        });
    }

    function openAssistant() {
        if (!dialog.open) dialog.showModal();
        log.scrollTop = log.scrollHeight;
    }

    function openLegacyLink() {
        if (location.hash === '#assistant') openAssistant();
    }

    dialog.querySelector('[data-assistant-close]').addEventListener('click', () => {
        cancelCapture();
        dialog.close();
    });
    dialog.addEventListener('cancel', cancelCapture);
    dialog.addEventListener('close', () => {
        if (!dialog.open) cancelCapture();
    });
    window.addEventListener('pagehide', cancelCapture);
    for (const trigger of triggers) {
        trigger.addEventListener('click', openAssistant);
        trigger.disabled = false;
    }
    window.addEventListener('hashchange', openLegacyLink);
    openLegacyLink();
    updateControls();
}

mountAssistant();
