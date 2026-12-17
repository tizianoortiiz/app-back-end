<?php

return [
    'disk' => env('MEDIA_DISK', 'media'),

    // En kilobytes. 102400 = 100 MB. Revisar también upload_max_filesize y post_max_size en php.ini.
    'max_kilobytes' => (int) env('MEDIA_MAX_KB', 102400),

    // Extensión => tipos MIME (detectados por contenido) que se aceptan para ella.
    'types' => [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'heic' => ['image/heic', 'image/heif'],
        'mp4' => ['video/mp4', 'video/x-m4v'],
        'mov' => ['video/quicktime'],
        'webm' => ['video/webm'],
    ],
];
