/* Fortress CMS — live studio (MediaRecorder → chunked upload) */
(() => {
    'use strict';

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const studioRoot = document.querySelector('[data-studio]');
    const strings = (name, fallback) => (studioRoot && studioRoot.getAttribute('data-msg-' + name)) || fallback;

    const jsonPost = async (url, payload) => {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': token,
            },
            body: JSON.stringify(payload ?? {}),
        });
        try {
            return await response.json();
        } catch (error) {
            return { ok: false, error: strings('net_failed', 'Unexpected server response.') };
        }
    };

    const mimeFor = (kind) => {
        const candidates = kind === 'video'
            ? ['video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm']
            : ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus'];
        for (const candidate of candidates) {
            if (typeof MediaRecorder !== 'undefined' && MediaRecorder.isTypeSupported(candidate)) {
                return candidate;
            }
        }
        return '';
    };

    const formatTime = (seconds) => {
        const total = Math.max(0, Math.floor(seconds));
        return String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0');
    };

    document.querySelectorAll('[data-studio]').forEach((root) => {
        const startButton = root.querySelector('[data-studio-start]');
        const stopButton = root.querySelector('[data-studio-stop]');
        const preview = root.querySelector('[data-studio-preview]');
        const placeholder = root.querySelector('[data-studio-placeholder]');
        const kindSelect = root.querySelector('[data-studio-kind]');
        const titleInput = root.querySelector('[data-studio-title]');
        const contentSelect = root.querySelector('[data-studio-content]');
        const timerEl = root.querySelector('[data-studio-timer]');
        const publishInput = root.querySelector('[data-studio-publish]');
        const statusEl = root.querySelector('[data-studio-status]');
        const levelEl = root.querySelector('[data-studio-level]');
        const startUrl = root.getAttribute('data-start-url') || '/admin/live/start';
        const maxMinutes = Number(root.getAttribute('data-max-minutes') || 30);
        const fixedContentId = Number(root.getAttribute('data-content-id') || 0);
        /* Bitrates come from the server (Live::VIDEO_BPS / AUDIO_BPS) so the size
           cap advertised in the panel matches what the encoder really writes. */
        const videoBps = Number(root.getAttribute('data-video-bps') || 1200000);
        const audioBps = Number(root.getAttribute('data-audio-bps') || 128000);

        if (!startButton) return;

        const msg = (name, fallback) => root.getAttribute('data-msg-' + name) || fallback;

        let stream = null;
        let recorder = null;
        let sessionId = null;
        let chunkEndpoint = '';
        let finishEndpoint = '';
        let queue = [];
        let pumping = null;
        let startedAt = 0;
        let timerHandle = null;
        let autoStopHandle = null;
        let audioContext = null;
        let analyser = null;
        let meterHandle = null;
        let stopping = false;
        let finalizing = false;

        const say = (message, isError) => {
            if (!statusEl) return;
            statusEl.textContent = message;
            statusEl.classList.toggle('is-error', Boolean(isError));
        };

        /* Every queued fragment must reach the server before the take is
           finalized, so callers await the pump. Returning the in-flight
           promise (instead of bailing out) is what makes that true when a
           chunk lands while the previous one is still uploading. */
        const drain = async () => {
            while (queue.length > 0) {
                const blob = queue.shift();
                const response = await fetch(chunkEndpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-Token': token,
                        'X-Media-Type': recorder?.mimeType || 'application/octet-stream',
                        'Content-Type': 'application/octet-stream',
                    },
                    body: blob,
                });
                if (!response.ok) {
                    let message = msg('upload_failed', 'Upload interrupted: :status').replace(':status', String(response.status));
                    try {
                        const data = await response.json();
                        if (data && data.error) message = data.error;
                    } catch (error) {
                        /* ignore */
                    }
                    queue = [];
                    say(message, true);
                    throw new Error(message);
                }
            }
        };

        const pump = () => {
            if (!sessionId) return Promise.resolve();
            if (pumping) return pumping;
            pumping = drain().finally(() => {
                pumping = null;
                /* A fragment that arrived as the loop exited still needs a ride. */
                if (queue.length > 0) pump().catch(() => {});
            });
            return pumping;
        };

        const startMeter = () => {
            if (!levelEl || !window.AudioContext) return;
            try {
                audioContext = new AudioContext();
                const source = audioContext.createMediaStreamSource(stream);
                analyser = audioContext.createAnalyser();
                analyser.fftSize = 512;
                source.connect(analyser);
                const data = new Uint8Array(analyser.frequencyBinCount);
                const tick = () => {
                    if (!analyser) return;
                    analyser.getByteTimeDomainData(data);
                    let peak = 0;
                    for (let i = 0; i < data.length; i++) {
                        peak = Math.max(peak, Math.abs(data[i] - 128) / 128);
                    }
                    levelEl.style.width = Math.min(100, Math.round(peak * 180)) + '%';
                    meterHandle = window.requestAnimationFrame(tick);
                };
                tick();
            } catch (error) {
                /* meter is cosmetic */
            }
        };

        const stopMeter = () => {
            if (meterHandle) window.cancelAnimationFrame(meterHandle);
            meterHandle = null;
            analyser = null;
            if (audioContext) {
                audioContext.close().catch(() => {});
                audioContext = null;
            }
            if (levelEl) levelEl.style.width = '0%';
        };

        const cleanup = () => {
            if (timerHandle) window.clearInterval(timerHandle);
            if (autoStopHandle) window.clearTimeout(autoStopHandle);
            timerHandle = null;
            autoStopHandle = null;
            stopMeter();
            if (stream) {
                stream.getTracks().forEach((track) => track.stop());
                stream = null;
            }
            if (preview) {
                preview.srcObject = null;
                preview.hidden = true;
            }
            if (placeholder) placeholder.hidden = false;
            if (startButton) startButton.hidden = false;
            if (stopButton) stopButton.hidden = true;
            if (kindSelect) kindSelect.disabled = false;
            if (titleInput) titleInput.disabled = false;
            sessionId = null;
            recorder = null;
            stopping = false;
            finalizing = false;
        };

        const stopRecording = async () => {
            if (stopping || !recorder) return;
            stopping = true;
            say(msg('working', '…'));
            if (stopButton) stopButton.disabled = true;

            const duration = Math.max(1, Math.round((Date.now() - startedAt) / 1000));

            await new Promise((resolve) => {
                recorder.addEventListener('stop', resolve, { once: true });
                try {
                    recorder.stop();
                } catch (error) {
                    resolve();
                }
            });

            try {
                await pump();
            } catch (error) {
                say(String(error.message || error), true);
            }

            finalizing = true;
            const publish = publishInput ? publishInput.checked : false;

            if (stream) {
                stream.getTracks().forEach((track) => track.stop());
            }

            try {
                const response = await jsonPost(finishEndpoint, { duration, publish });
                if (response.ok) {
                    say(publish ? msg('published', 'Published.') : msg('saved_draft', 'Saved as draft.'));
                    if (response.page_url) {
                        /* One link per page, refreshed after each take, instead of
                           a new button piling up under the status line. */
                        let link = root.querySelector('[data-studio-open]');
                        if (!link) {
                            link = document.createElement('a');
                            link.className = 'btn btn-secondary btn-sm';
                            link.target = '_blank';
                            link.rel = 'noopener';
                            link.setAttribute('data-studio-open', '');
                            statusEl?.parentNode?.insertBefore(link, statusEl.nextSibling);
                        }
                        link.href = response.page_url;
                        link.textContent = msg('open', 'Open ↗');
                    }
                } else {
                    say(response.error || msg('finalize_failed', 'The recording could not be finalized.'), true);
                }
            } catch (error) {
                say(msg('finalize_failed', 'The recording could not be finalized.'), true);
            }

            cleanup();
            if (stopButton) stopButton.disabled = false;
        };
        startButton.addEventListener('click', async () => {
            if (!navigator.mediaDevices || typeof MediaRecorder === 'undefined') {
                say(msg('unsupported', 'This browser does not support recording.'), true);
                return;
            }
            if (!window.isSecureContext) {
                say(msg('insecure', 'Recording requires HTTPS or localhost.'), true);
                return;
            }

            const kind = kindSelect ? kindSelect.value : 'video';
            startButton.disabled = true;
            say(msg('permission_request', 'Requesting permission…'));

            try {
                stream = await Promise.race([
                    navigator.mediaDevices.getUserMedia({
                        audio: true,
                        video: kind === 'video' ? { width: { ideal: 1280 }, height: { ideal: 720 }, frameRate: { ideal: 30 } } : false,
                    }),
                    new Promise((_, reject) => {
                        window.setTimeout(() => reject(new Error('timeout')), 20000);
                    }),
                ]);
            } catch (error) {
                say(
                    error && error.message === 'timeout'
                        ? msg('permission_timeout', 'No answer from the camera or microphone.')
                        : msg('permission_denied', 'Permission denied or no device available.'),
                    true,
                );
                startButton.disabled = false;
                return;
            }

            const payload = {
                kind,
                title: titleInput ? titleInput.value : '',
                content_id: fixedContentId || (contentSelect ? Number(contentSelect.value) : 0),
            };
            const session = await jsonPost(startUrl, payload);
            if (!session.ok || !session.id) {
                say(session.error || msg('start_failed', 'The session could not be started.'), true);
                cleanup();
                startButton.disabled = false;
                return;
            }

            sessionId = session.id;
            chunkEndpoint = session.chunk_endpoint || ('/admin/live/' + session.id + '/chunk');
            finishEndpoint = session.finish_endpoint || ('/admin/live/' + session.id + '/finish');
            queue = [];
            const mimeType = mimeFor(kind);

            try {
                recorder = new MediaRecorder(stream, {
                    ...(mimeType ? { mimeType } : {}),
                    audioBitsPerSecond: audioBps,
                    ...(kind === 'video' ? { videoBitsPerSecond: videoBps } : {}),
                });
            } catch (error) {
                say(msg('encode_failed', 'This browser cannot encode the selected format.'), true);
                cleanup();
                startButton.disabled = false;
                return;
            }

            recorder.addEventListener('dataavailable', (event) => {
                /* After the stop, the take is being finalized: a late fragment
                   would 404 and replace the success message with an error. */
                if (finalizing) return;
                if (event.data && event.data.size > 0) {
                    queue.push(event.data);
                    pump().catch((error) => say(String(error.message || error), true));
                }
            });

            if (preview) {
                preview.srcObject = stream;
                preview.hidden = kind !== 'video';
                preview.muted = true;
                preview.play().catch(() => {});
            }
            if (placeholder) placeholder.hidden = kind === 'video';
            if (kindSelect) kindSelect.disabled = true;
            if (titleInput) titleInput.disabled = true;

            /* The previous take's link no longer points at what is being recorded. */
            root.querySelector('[data-studio-open]')?.remove();

            /* The session row already exists on the server: if the encoder
               refuses to start, discard it instead of leaving an orphan. */
            try {
                recorder.start(4000);
            } catch (error) {
                say(msg('encode_failed', 'This browser cannot encode the selected format.'), true);
                jsonPost('/admin/live/' + sessionId + '/delete', {}).catch(() => {});
                cleanup();
                startButton.disabled = false;
                return;
            }
            startedAt = Date.now();
            startButton.hidden = true;
            startButton.disabled = false;
            if (stopButton) {
                stopButton.hidden = false;
                stopButton.disabled = false;
            }
            say(msg('recording', '● Recording'));

            startMeter();
            timerHandle = window.setInterval(() => {
                const elapsed = (Date.now() - startedAt) / 1000;
                if (timerEl) timerEl.textContent = formatTime(elapsed);
            }, 500);

            autoStopHandle = window.setTimeout(() => {
                stopRecording();
            }, maxMinutes * 60 * 1000);
        });

        if (stopButton) {
            stopButton.addEventListener('click', stopRecording);
        }

        window.addEventListener('beforeunload', (event) => {
            if (recorder && recorder.state === 'recording') {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    });
})();
