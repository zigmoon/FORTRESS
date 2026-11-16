<?php
/**
 * Attributes for the recorder element: status lines for assets/studio.js and
 * the encoder bitrates, both emitted from PHP so the script carries no copy of
 * its own and the advertised size limit matches the real bitrate.
 * Included inside the opening tag, right before the closing angle bracket.
 */
echo ' data-video-bps="' . \Fortress\Core\Live::VIDEO_BPS . '"';
echo ' data-audio-bps="' . \Fortress\Core\Live::AUDIO_BPS . '"';
foreach ([
    'working',
    'recording',
    'upload_failed',
    'saved_draft',
    'published',
    'open',
    'finalize_failed',
    'unsupported',
    'insecure',
    'permission_request',
    'permission_timeout',
    'permission_denied',
    'start_failed',
    'encode_failed',
    'net_failed',
] as $studioKey) {
    echo ' data-msg-' . $studioKey . '="' . e(t('admin.live.js_' . $studioKey)) . '"';
}
