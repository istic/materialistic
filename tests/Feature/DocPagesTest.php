<?php

use App\Models\User;

use function Pest\Laravel\be;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

test('it shows each doc page to a guest with its heading', function () {
    get('/docs/about')->assertOk()->assertSee('This is Material.Istic');
    get('/docs/colophon')->assertOk()->assertSee('Colophon')
        ->assertSee('https://thenounproject.com/creator/sunrise-pj/', false);
    get('/docs/cookies')->assertOk()->assertSee('Cookies');
    get('/docs/terms')->assertOk()->assertSee('Terms &amp; Conditions', false);
});

test('it titles the terms page Terms & Privacy', function () {
    get('/docs/terms')->assertOk()->assertSee('<title>Terms &amp; Privacy - ', false);
});

test('it shows doc pages to a signed in user too', function () {
    $user = User::factory()->create();

    be($user)->get('/docs/about')->assertOk()->assertSee('This is Material.Istic');
    be($user)->get('/docs/terms')->assertOk()->assertSee('Terms &amp; Conditions', false);
});

test('it returns 404 for unknown and path traversal doc pages', function () {
    get('/docs/nope')->assertNotFound();
    get('/docs/..%2Fterms')->assertNotFound();
    get('/docs/admin.users')->assertNotFound();
});

test('it shows guests the about text with sign in and register links on the front page', function () {
    get('/')
        ->assertOk()
        ->assertSee('This is Material.Istic')
        ->assertSee('href="'.url('/login').'"', false)
        ->assertSee('href="'.url('/register').'"', false);
});

test('it redirects a signed in verified user from the front page to the dashboard', function () {
    $user = User::factory()->create();

    be($user)->get('/')->assertRedirect('/dashboard');
});

test('it no longer names CodeIgniter or Bootstrap on the about page', function () {
    get('/docs/about')
        ->assertOk()
        ->assertSee('PHP, Laravel, MySQL, Tailwind')
        ->assertSee('Chart.js')
        ->assertDontSee('CodeIgniter')
        ->assertDontSee('Bootstrap');
});

test('it describes the Laravel cookies and not the old ones', function () {
    get('/docs/cookies')
        ->assertOk()
        ->assertSee('materialistic-session')
        ->assertSee('XSRF-TOKEN')
        ->assertSee('remember_web_')
        ->assertDontSee('ci_sesssion')
        ->assertDontSee('Google Analytics');
});

test('it mentions Matomo on the cookies page only when analytics is enabled', function () {
    config(['services.matomo.url' => 'https://stat.example.test']);
    get('/docs/cookies')->assertOk()->assertSee('Matomo');

    config(['services.matomo.url' => null]);
    get('/docs/cookies')->assertOk()->assertDontSee('Matomo');
});

test('it shows the footer links and year range on public, app and auth pages', function () {
    $user = User::factory()->create();
    $range = '2013-'.now()->year;

    $public = get('/docs/about');
    $login = get('/login');
    $app = be($user)->get('/campaigns/create');

    foreach ([$public, $login, $app] as $response) {
        $response
            ->assertOk()
            ->assertSee('href="'.url('/docs/about').'"', false)
            ->assertSee('href="'.url('/docs/terms').'"', false)
            ->assertSee('href="'.url('/docs/cookies').'"', false)
            ->assertSee('href="'.url('/docs/colophon').'"', false)
            ->assertSee('© Istic '.$range, false);
    }
});

test('it still serves the version endpoint as json', function () {
    getJson('/version')->assertOk()->assertJsonStructure(['version', 'pr_number', 'branch']);
});
