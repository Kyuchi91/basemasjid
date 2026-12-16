/* One independent reporting request per turn. Chat and recordings live only in the open view. */

let closeAssistant;

function assistantView() {
    return $('#assistant-template').innerHTML;
}

function mountAssistant() {
    const view = $('.assistant');
    const form = view.querySelector('form');
    const input = form.elements.message;
    const log = view.querySelector('.assistant-log');
    const status = form.querySelector('.assistant-status');
    const voice = form.querySelector('[data-voice]');
    const send = form.querySelector('[data-assistant-send]');
    const remove = form.querySelector('[data-voice-remove]');
    const attachment = form.querySelector('.assistant-attachment');
    const audio = attachment.querySelector('audio');
    const suggestions = [...view.querySelectorAll('[data-prompt]')];
    const maxAudioBytes = 1024 * 1024;
    let pending = null;
    let requestingMic = false;
    let recorder = null;
    let recording = null;
    let previewUrl = null;
    let timer;

    function updateControls() {
        const recordingNow = recorder !== null;
        input.disabled = Boolean(pending || recording || recordingNow || requestingMic);
        send.disabled = Boolean(pending || recordingNow || requestingMic || (!recording && !input.value.trim()));
        voice.disabled = Boolean(pending || requestingMic || recording);
        remove.disabled = Boolean(pending);
        voice.textContent = recordingNow ? 'Henti rakam' : 'Rakam suara';
        for (const button of suggestions) button.disabled = input.disabled;
    }

    function showStatus(message) {
        status.textContent = message;
    }

    function removeRecording() {
        recording = null;
        if (previewUrl) {
            audio.removeAttribute('src');
            audio.load();
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
        attachment.hidden = true;
        updateControls();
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
            if (documentInfo.url) {
                const link = document.createElement('a');
                link.href = documentInfo.url;
                link.target = '_blank';
                link.rel = 'noopener';
                link.textContent = documentInfo.label + ' ↗';
                item.append(link);
            } else {
                const unavailable = document.createElement('small');
                unavailable.textContent = 'Tiada rekod';
                item.append(documentInfo.label, unavailable);
            }
            list.append(item);
        }
        turn.append(list);
        log.scrollTop = log.scrollHeight;
    }

    function releaseMic(stream) {
        stream.getTracks().forEach(track => track.stop());
        clearTimeout(timer);
    }

    async function startRecording() {
        const supported = navigator.mediaDevices?.getUserMedia && window.MediaRecorder;
        const formats = [
            ['audio/webm;codecs=opus', 'webm'], ['audio/mp4', 'm4a'], ['audio/ogg;codecs=opus', 'ogg'],
        ];
        const format = supported && formats.find(([mime]) => MediaRecorder.isTypeSupported(mime));
        if (!format) {
            showStatus('Rakaman suara tidak disokong dalam pelayar ini. Anda masih boleh menaip.');
            return;
        }
        let stream;
        requestingMic = true;
        showStatus('Menunggu kebenaran mikrofon…');
        updateControls();
        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            if (!view.isConnected) {
                releaseMic(stream);
                return;
            }
            const [mimeType, extension] = format;
            const session = new MediaRecorder(stream, { mimeType, audioBitsPerSecond: 64000 });
            const chunks = [];
            let failed = false;
            session.addEventListener('dataavailable', event => {
                if (event.data.size) chunks.push(event.data);
            });
            session.addEventListener('error', () => { failed = true; });
            session.addEventListener('stop', () => {
                releaseMic(stream);
                recorder = null;
                if (!view.isConnected) return;
                const blob = new Blob(chunks, { type: mimeType });
                if (failed || blob.size === 0 || blob.size > maxAudioBytes) {
                    showStatus('Rakaman tidak dapat digunakan. Sila rakam semula.');
                } else {
                    recording = new File([blob], 'permintaan.' + extension, { type: mimeType });
                    previewUrl = URL.createObjectURL(blob);
                    audio.src = previewUrl;
                    attachment.hidden = false;
                    showStatus('Rakaman sedia dihantar.');
                }
                updateControls();
            });
            session.start();
            recorder = session;
            timer = setTimeout(() => {
                if (session.state === 'recording') session.stop();
            }, 30000);
            showStatus('Sedang merakam. Had 30 saat.');
        } catch {
            if (stream) releaseMic(stream);
            showStatus('Mikrofon tidak dapat digunakan. Semak kebenaran pelayar atau taip permintaan anda.');
        } finally {
            requestingMic = false;
            updateControls();
        }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (send.disabled) return;
        const text = input.value.trim();
        const request = new FormData();
        if (recording) request.set('audio', recording);
        else request.set('message', text);
        const userTurn = addTurn('user', recording ? 'Rakaman suara' : text);
        pending = new AbortController();
        updateControls();
        showStatus('Menyemak permintaan…');
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: request,
                signal: pending.signal,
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
            if (recording) removeRecording();
            else input.value = '';
        } catch (error) {
            if (error.name !== 'AbortError') {
                addTurn('assistant', error instanceof TypeError ? 'Sambungan terputus. Sila cuba lagi.' : error.message);
            }
        } finally {
            pending = null;
            showStatus('');
            updateControls();
        }
    });

    voice.addEventListener('click', () => {
        if (recorder) {
            if (recorder.state === 'recording') recorder.stop();
        } else {
            startRecording();
        }
    });
    remove.addEventListener('click', () => {
        if (pending) return;
        removeRecording();
        showStatus('');
        input.focus();
    });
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
    updateControls();
    closeAssistant = () => {
        pending?.abort();
        if (recorder) {
            if (recorder.state === 'recording') recorder.stop();
            releaseMic(recorder.stream);
        }
        removeRecording();
        closeAssistant = null;
    };
}
