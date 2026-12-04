<?php

namespace App\Analytics;

use Kirby\Cms\App;

/**
 * Fathom Analytics: the tracking script on public pages and the link to the
 * shared dashboard in the Panel. Replaces the paulmorel/fathom-analytics
 * plugin (unmaintained since 2021; its Vue 2 Panel view won't run on Kirby 6).
 * Ported from the blaue-funken-neuss site.
 *
 * Options: `fathom.siteId` (no script and no link without one) and
 * `fathom.sharePassword` (unlocks the shared dashboard; from the environment).
 */
final class Fathom {
    /** Where the tracker is loaded from; the CSP allows this origin (site/config/securityheaders.php). */
    public const string ORIGIN = 'https://cdn.usefathom.com';

    /** Roles whose visits aren't counted, as with the plugin's default. */
    private const array UNTRACKED_ROLES = ['admin'];

    public static function siteId(App $kirby): ?string {
        $siteId = $kirby->option('fathom.siteId');

        return is_string($siteId) && trim($siteId) !== '' ? trim($siteId) : null;
    }

    /**
     * The tracker's URL for the current visitor, or null when they shouldn't be
     * counted. The user is only looked up when tracking is on: reading it touches
     * the session, which can keep a page out of Kirby's page cache.
     */
    public static function scriptUrl(App $kirby): ?string {
        if (self::siteId($kirby) === null) {
            return null;
        }

        $user = $kirby->user();
        if ($user !== null && in_array($user->role()->id(), self::UNTRACKED_ROLES, true)) {
            return null;
        }

        return self::ORIGIN . '/script.js';
    }

    /**
     * The shared dashboard. Fathom accepts the share password as its SHA-256
     * hash in the URL, so editors get in without typing it; without the
     * password Fathom asks for it.
     */
    public static function dashboardUrl(App $kirby): ?string {
        $siteId = self::siteId($kirby);
        if ($siteId === null) {
            return null;
        }

        // "/kirby" is the path the Fathom plugin used and that is known to work.
        $url = 'https://app.usefathom.com/share/' . rawurlencode($siteId) . '/kirby';
        $password = $kirby->option('fathom.sharePassword');

        if (is_string($password) && $password !== '') {
            $url .= '?password=' . hash('sha256', $password);
        }

        return $url;
    }
}
