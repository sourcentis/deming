<?php

use App\Http\Controllers\Auth\LoginController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use LdapRecord\Models\Entry;

/**
 * Password reset and external logins (LDAP, SSO) must not open another
 * user's account. See the Mercator advisories GHSA-7wc8-3q5c-365f and
 * GHSA-8qfw-78cx-qmcc.
 */
beforeEach(function () {
    config(['app.url' => 'https://deming.example/']);
});

/**
 * Hides the users table behind a temporary one that ignores accents and case,
 * as utf8mb4_unicode_ci does on MySQL/MariaDB.
 */
function ignoreAccentsInUsers(): void
{
    $fold = fn (string $s) => strtolower(strtr($s, ['í' => 'i', 'á' => 'a']));
    DB::connection()->getPdo()->sqliteCreateCollation('ai_ci', fn ($a, $b) => strcmp($fold($a), $fold($b)));

    $columns = array_map(fn (string $name) => match ($name) {
        'id' => 'id integer primary key',
        'login', 'email' => "{$name} text collate ai_ci unique",
        'role' => 'role integer',
        default => "\"{$name}\"",
    }, Schema::getColumnListing('users'));

    DB::statement('create temp table users (' . implode(', ', $columns) . ')');
}

/** The reset routes are closed: opens them, to check that the controllers stay safe if they come back. */
function openResetRoutes(): void
{
    Route::middleware('web')->group(fn () => Auth::routes(['login' => false, 'logout' => false, 'register' => false]));
    Route::getRoutes()->refreshNameLookups();
}

function victim(array $attributes = []): User
{
    return User::factory()->create($attributes + ['login' => 'victim', 'email' => 'victim@acme.example']);
}

function sentMails()
{
    return app('mailer')->getSymfonyTransport()->messages();
}

function resetForm(User $user, string $token): array
{
    return [
        'token' => $token,
        'email' => $user->email,
        'password' => 'New-Passw0rd-1',
        'password_confirmation' => 'New-Passw0rd-1',
    ];
}

function ssoLogin(string $email): void
{
    config(['services.socialite_controller.providers' => ['oidc']]);
    $external = (new SocialiteUser())->setRaw(['sub' => 'x'])->map(['id' => 'x', 'name' => 'External', 'email' => $email]);
    Socialite::shouldReceive('with->user')->andReturn($external);
}

/** The directory accepts any password. */
function fakeLdap(): void
{
    config(['app.ldap_enabled' => true, 'app.ldap_fallback_local' => false]);
    app()->bind(LoginController::class, fn () => new class () extends LoginController {
        protected function ldapBindAndGetUser(string $appUsername, string $password): ?Entry
        {
            return new Entry(['uid' => [$appUsername]]);
        }
    });
}

// --- Reset routes

test('the password reset routes are closed', function () {
    $user = victim();
    $token = Password::broker()->createToken($user);

    $this->get('/password/reset')->assertNotFound();
    $this->get('/password/reset/' . $token)->assertNotFound();
    $this->post('/password/email', ['email' => $user->email])->assertNotFound();
    $this->post('/password/reset', resetForm($user, $token))->assertNotFound();

    expect(sentMails())->toHaveCount(0)
        ->and(Hash::check('New-Passw0rd-1', $user->fresh()->password))->toBeFalse();
});

// --- Reset link

test('the reset link ignores the Host header', function () {
    openResetRoutes();
    victim();

    $this->post('http://evil.example/password/email', ['email' => 'victim@acme.example']);

    expect(sentMails())->toHaveCount(1);
    $mail = sentMails()->first()->getOriginalMessage();
    expect($mail->getTextBody())->toContain('https://deming.example/password/reset/')
        ->and($mail->getTextBody() . $mail->getHtmlBody())->not->toContain('evil.example/password');
});

test('the reset link targets the reset route, with the stored address', function () {
    openResetRoutes();
    victim();
    $this->post('/password/email', ['email' => 'victim@acme.example']);

    preg_match('~https://deming\.example(/password/reset/\S+)~', sentMails()->first()->getOriginalMessage()->getTextBody(), $match);
    $request = Illuminate\Http\Request::create($match[1]);

    expect(app('router')->getRoutes()->match($request)->getName())->toBe('password.reset')
        ->and($request->query('email'))->toBe('victim@acme.example');
});

test('the reset link is not sent without APP_URL', function () {
    openResetRoutes();
    config(['app.url' => '']);
    victim();

    $this->post('/password/email', ['email' => 'victim@acme.example'])->assertSessionHasNoErrors();

    expect(sentMails())->toHaveCount(0);
});

test('the reset link is sent to the stored address, not to a look-alike', function () {
    openResetRoutes();
    ignoreAccentsInUsers();
    victim();

    $this->post('/password/email', ['email' => 'victim@ácme.example']);

    expect(sentMails())->toHaveCount(1)
        ->and(sentMails()->first()->getEnvelope()->getRecipients()[0]->getAddress())->toBe('victim@acme.example');
});

test('the answer does not reveal whether the account exists', function (string $email) {
    openResetRoutes();
    victim();
    victim(['login' => 'disabled', 'email' => 'disabled@acme.example', 'role' => User::ROLE_DISABLED]);

    // Twice: the second request is throttled for an existing account
    foreach (range(1, 2) as $_) {
        $this->post('/password/email', ['email' => $email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', trans('passwords.sent'));
    }
})->with(['victim@acme.example', 'disabled@acme.example', 'nobody@acme.example']);

test('no reset link is sent to a disabled account', function () {
    openResetRoutes();
    victim(['role' => User::ROLE_DISABLED]);

    $this->post('/password/email', ['email' => 'victim@acme.example']);

    expect(sentMails())->toHaveCount(0);
});

// --- Password reset

test('a reset changes the password without opening a session', function () {
    openResetRoutes();
    $user = victim();

    $this->post('/password/reset', resetForm($user, Password::broker()->createToken($user)))
        ->assertRedirect('/login');

    $this->assertGuest();
    expect(Hash::check('New-Passw0rd-1', $user->fresh()->password))->toBeTrue();
    $this->get('/login')->assertSee(trans('passwords.reset'));
});

test('a disabled account cannot reset its password', function () {
    openResetRoutes();
    $user = victim(['role' => User::ROLE_DISABLED]);

    $this->post('/password/reset', resetForm($user, Password::broker()->createToken($user)))
        ->assertSessionHasErrors(['email' => trans('passwords.token')]);

    $this->assertGuest();
    expect(Hash::check('New-Passw0rd-1', $user->fresh()->password))->toBeFalse();
});

test('a failed reset does not reveal whether the account exists', function () {
    openResetRoutes();
    $known = victim();
    $unknown = User::factory()->make(['email' => 'nobody@acme.example']);

    foreach ([$known, $unknown] as $user) {
        $this->post('/password/reset', resetForm($user, 'wrong'))
            ->assertSessionHasErrors(['email' => trans('passwords.token')]);
    }
});

// --- SSO

test('SSO refuses a look-alike email', function (bool $createUser) {
    ignoreAccentsInUsers();
    victim();
    ssoLogin('victim@ácme.example');
    config(['services.socialite_controller.oidc.allow_create_user' => $createUser]);

    $this->get('/auth/callback/oidc')->assertRedirect('/login')->assertSessionHasErrors('socialite');

    $this->assertGuest();
    expect(User::count())->toBe(1);
})->with([false, true]);

test('SSO accepts the same email in another case', function () {
    ignoreAccentsInUsers();
    $user = victim();
    ssoLogin('Victim@ACME.example');

    $this->get('/auth/callback/oidc')->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
});

test('SSO creates accounts with a hashed password', function () {
    ssoLogin('new.user@acme.example');
    config(['services.socialite_controller.oidc' => ['allow_create_user' => true, 'default_role' => 'auditee']]);

    $this->get('/auth/callback/oidc')->assertRedirect('/');

    $user = User::where('email', 'new.user@acme.example')->sole();
    $this->assertAuthenticatedAs($user);
    expect(Hash::isHashed($user->password))->toBeTrue();
});

// --- LDAP

test('LDAP refuses a login that looks like a local one', function (bool $autoProvision) {
    ignoreAccentsInUsers();
    victim();
    fakeLdap();
    config(['app.ldap_auto_provision' => $autoProvision]);

    $this->post('/login', ['login' => 'víctim', 'password' => 'x'])->assertSessionHasErrors('login');

    $this->assertGuest();
    expect(User::count())->toBe(1);
})->with([false, true]);

test('LDAP accepts the same login in another case', function () {
    ignoreAccentsInUsers();
    $user = victim();
    fakeLdap();

    $this->post('/login', ['login' => 'Victim', 'password' => 'x']);

    $this->assertAuthenticatedAs($user);
});

test('an LDAP entry must hold the typed identifier', function (string $uid, bool $expected) {
    $method = new ReflectionMethod(LoginController::class, 'ldapEntryMatches');

    expect($method->invoke(new LoginController(), new Entry(['uid' => [$uid]]), 'victim', ['uid', 'mail']))->toBe($expected);
})->with([['victim', true], ['VICTIM', true], ['víctim', false]]);
