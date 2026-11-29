<?php

use App\Actions\Photos\CreateThumbnail;

return [

    'custom' => [
        'files.*' => [
            'max' => 'The photo can be up to ' . (CreateThumbnail::MAX_KILOBYTES / 1024) . ' MB.',
        ],
    ],

];
