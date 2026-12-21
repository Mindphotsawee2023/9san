<?php

/*
| Only what differs from Livewire's own config. Laravel merges this file over
| vendor/livewire/livewire/config/livewire.php one top-level key at a time, so
| temporary_file_upload is repeated whole here.
*/

return [

    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        // Livewire's own cap is 12 MB. Course PDFs go up to 100 MB; every other
        // upload field keeps its own smaller maxSize.
        'rules' => ['required', 'file', 'max:102400'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 15,
        'cleanup' => true,
    ],

];
