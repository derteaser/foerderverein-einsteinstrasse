<?php

use App\Analytics\Fathom;
use Bnomei\SecurityHeaders;

return [
    // Adds to the plugin's default CSP (its own setter is empty).
    // https://github.com/paragonie/csp-builder#build-a-content-security-policy-programmatically
    'setter' => function (SecurityHeaders $instance): void {
        $csp = $instance->csp();

        // fathom: the origin the tracker is loaded from (App\Analytics\Fathom)
        $csp->addSource('script', Fathom::ORIGIN);
        $csp->addSource('img', Fathom::ORIGIN);
        // the tracker sends its pageview beacons with fetch()/sendBeacon()
        $csp->addSource('connect', Fathom::ORIGIN);
    },
];
