<?php

return [
    'temporary_file_upload' => [
        'disk' => 'local',
        'rules' => 'required|file|mimes:jpg,jpeg,png,webp|max:20480',
        'directory' => 'livewire-tmp',
        'middleware' => \App\Http\Middleware\AuthorizeTemporaryUpload::class,
        'preview_mimes' => ['jpg','jpeg','png','webp'],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],
];
