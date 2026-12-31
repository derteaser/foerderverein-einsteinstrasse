<?php

use App\Analytics\Fathom;
use Kirby\Cms\App;
use Kirby\Panel\Site as PanelSite;
use Kirby\Panel\Ui\Button\ViewButtons;

/**
 * The site view's buttons as Kirby renders them, without their random keys.
 *
 * @param list<string>|null $only render just these buttons instead of the configured ones
 * @return list<array<string, mixed>>
 */
function siteViewButtons(App $app, ?array $only = null): array {
    return $app->impersonate('kirby', function () use ($app, $only): array {
        $buttons =
            $only === null
                ? new PanelSite($app->site())->buttons()
                : new ViewButtons(buttons: $only, view: 'site', model: $app->site())->render();

        return array_values(
            array_map(function (array $button): array {
                unset($button['key']);

                return $button;
            }, array_filter($buttons, 'is_array')),
        );
    });
}

it('loads the tracker with the site id', function (bool $debug) {
    // Without debug the HTML is minified (unquoted attributes, bare `defer`),
    // so look at the element, not at its exact markup.
    $app = $this->createApplication(['options' => ['debug' => $debug, 'fathom.siteId' => 'TESTSITE']]);
    $dom = new DOMDocument();
    @$dom->loadHTML((string) $app->page('home')?->render());
    $scripts = array_values(
        array_filter(
            iterator_to_array($dom->getElementsByTagName('script')),
            fn(DOMElement $script): bool => $script->hasAttribute('data-site'),
        ),
    );

    expect($scripts)->toHaveCount(1);
    $script = $scripts[0];
    expect($script->getAttribute('src'))
        ->toBe(Fathom::ORIGIN . '/script.js')
        ->and($script->getAttribute('data-site'))
        ->toBe('TESTSITE')
        ->and($script->hasAttribute('defer'))
        ->toBeTrue();
})->with(['debug' => [true], 'minified' => [false]]);

it('loads no tracker without a site id', function () {
    $app = $this->createApplication(['options' => ['fathom.siteId' => '']]);

    expect($app->page('home')?->render())->not->toContain(Fathom::ORIGIN);
});

it('counts no visits of admins', function (?string $email, bool $tracked) {
    $app = $this->createApplication([
        'options' => ['fathom.siteId' => 'TESTSITE'],
        'users' => [['email' => 'admin@example.test', 'role' => 'admin'], ['email' => 'editor@example.test', 'role' => 'editor']],
    ]);
    $app->impersonate($email);

    expect(Fathom::scriptUrl($app))->toBe($tracked ? Fathom::ORIGIN . '/script.js' : null);
})->with([
    'admin' => ['admin@example.test', false],
    'editor' => ['editor@example.test', true],
    'visitor' => [null, true],
]);

it('reads the session only when tracking is on', function (string $siteId, bool $readsSession) {
    // Reading the user reads the session cookie, which makes Kirby treat the
    // response as private and can keep the page out of the page cache.
    $app = $this->createApplication(['options' => ['fathom.siteId' => $siteId]]);
    // Kirby's user handler keeps `false` in $current until the current user is
    // looked up. The test setup has already looked it up once, so start from scratch.
    $handler = new ReflectionProperty(Kirby\Auth\Auth::class, 'user')->getValue($app->auth());
    $current = new ReflectionProperty(Kirby\Auth\User::class, 'current');
    $current->setValue($handler, false);
    $lookedUp = fn(): bool => $current->getValue($handler) !== false;

    Fathom::scriptUrl($app);

    expect($lookedUp())->toBe($readsSession);
})->with([
    'tracking off' => ['', false],
    'tracking on' => ['TESTSITE', true],
]);

it('signs into the shared dashboard with the hashed password', function () {
    $app = $this->createApplication(['options' => ['fathom.siteId' => 'TESTSITE', 'fathom.sharePassword' => 'geheim']]);

    expect(Fathom::dashboardUrl($app))->toBe('https://app.usefathom.com/share/TESTSITE/kirby?password=' . hash('sha256', 'geheim'));
});

it('links to the shared dashboard without a password', function () {
    $app = $this->createApplication(['options' => ['fathom.siteId' => 'TESTSITE', 'fathom.sharePassword' => '']]);

    expect(Fathom::dashboardUrl($app))->toBe('https://app.usefathom.com/share/TESTSITE/kirby');
});

it('shows a Statistiken button next to the default buttons on the site view', function () {
    $app = $this->createApplication(['options' => ['fathom.siteId' => 'TESTSITE', 'fathom.sharePassword' => '']]);
    $buttons = siteViewButtons($app);

    $fathom = array_values(array_filter($buttons, fn(array $button): bool => ($button['props']['text'] ?? null) === 'Statistiken'));
    expect($fathom)
        ->toHaveCount(1)
        ->and($fathom[0]['props'])
        ->toMatchArray([
            'icon' => 'chart',
            'link' => 'https://app.usefathom.com/share/TESTSITE/kirby',
            'target' => '_blank',
        ]);

    // Setting the option replaces Kirby's defaults (open, preview, languages), so
    // panel.php lists them again: each one has to render as it would on its own.
    $others = array_values(array_filter($buttons, fn(array $button): bool => ($button['props']['text'] ?? null) !== 'Statistiken'));
    expect($others)->toBe(siteViewButtons($app, ['open', 'preview', 'languages']))->not->toBeEmpty();
});

it('shows no Statistiken button without a site id', function () {
    $app = $this->createApplication(['options' => ['fathom.siteId' => '']]);

    expect(array_column(array_column(siteViewButtons($app), 'props'), 'text'))->not->toContain('Statistiken');
});

it('leaves the site view buttons to the Panel config', function () {
    // A `buttons:` list in site.yml would replace panel.viewButtons.site and
    // drop the Statistiken button without any error. Add it there instead.
    expect($this->app->site()->blueprint()->buttons())->toBeNull();
});

it('allows the Fathom origin in the CSP', function (string $directive) {
    $policy = new Bnomei\SecurityHeaders()->csp()->compile();
    preg_match('/(?:^|;\s*)' . preg_quote($directive, '/') . ' ([^;]*)/', $policy, $match);

    expect(explode(' ', $match[1] ?? ''))->toContain(Fathom::ORIGIN);
})->with(['script-src', 'img-src', 'connect-src']);

it('tracks CTA goals without inline handlers', function () {
    $html = (string) $this->app->page('home')?->render();

    expect($html)->not->toContain('onclick=')->toContain('data-fathom-goal=');
});
