<?php

use App\Analytics\Fathom;
use Kirby\Cms\App;

return [
    'language' => 'de',
    'css' => 'custom-panel/styles.css',
    'viewButtons' => [
        // Kirby's defaults for the site view, plus a link to the Fathom dashboard
        // (replaces the Fathom plugin's Panel area). No button without a site id.
        'site' => [
            'open' => true,
            'preview' => true,
            'fathom' => fn(App $kirby): ?array => ($url = Fathom::dashboardUrl($kirby))
                ? [
                    'icon' => 'chart',
                    'text' => 'Statistiken',
                    'link' => $url,
                    'target' => '_blank',
                ]
                : null,
            'languages' => true,
        ],
    ],
];
