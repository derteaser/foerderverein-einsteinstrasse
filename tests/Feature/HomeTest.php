<?php

it('has home page', function () {
  $page = $this->site()->homePage();
  $response = $this->get($page->url());

  $response->assertStatus(200);
});

it('renders home page with home template', function () {
  $page = $this->site()->homePage();

  expect($page->template()->name())->toBe('home');
});

it('renders writer field HTML unescaped', function () {
  $response = $this->get($this->site()->homePage()->url());

  $response
    ->assertSeeHtml('<a href="https://www.paypal.com/paypalme/fvkitaeinstein"')
    ->assertDontSee('&lt;p&gt;', false)
    ->assertDontSee('&lt;a ', false);
});
