<?php
// Fathom Analytics, see App\Analytics\Fathom
return [
    // Without a site id there's no tracker and no "Statistiken" button.
    'siteId' => env('FATHOM_SITE_ID'),
    // Unlocks the shared Fathom dashboard the "Statistiken" button on the
    // site view links to; without it Fathom asks for the password.
    'sharePassword' => env('FATHOM_SHARE_PASSWORD'),
];
