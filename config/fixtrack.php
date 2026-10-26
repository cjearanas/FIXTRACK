<?php

// FixTrack settings (can be changed in the .env file; the numbers below are the normal values)
return [
    // biggest photo / video a person may upload, in MB. Free hosts allow less (InfinityFree: about 8 MB)
    'upload_max_mb' => (int) env('UPLOAD_MAX_MB', 50),

    // how often an open page asks for new notifications, in seconds. A longer time means fewer visits to the server
    'notif_poll_seconds' => (int) env('NOTIF_POLL_SECONDS', 15),
];
