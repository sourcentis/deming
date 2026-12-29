<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LdapRecord\Auth\BindException;
use LdapRecord\Container;
use LdapRecord\Models\Entry as LdapEntry;
use LdapRecord\Query\Builder as LdapQueryBuilder;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected string $redirectTo = '/home';

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function username(): string
    {
        return 'login';
    }

    /**
     * Construit la requête LDAP de recherche de l'utilisateur : restriction
     * de base DN et de groupe optionnelles (AND), combinées à un filtre OR
     * isolé sur les attributs de login configurés.
     */
    protected function buildLdapUserQuery(string $appUsername, array $attrs): LdapQueryBuilder
    {
        $query = LdapEntry::query();

        // Optionnel : restreindre à une OU si configuré
        $base = trim((string) config('app.ldap_users_base_dn'));
        if ($base !== '') {
            $query->in($base);
        }

        // Optionel : resteindre à un group si configuré
        $group = trim((string) config('app.ldap_group'));
        if ($group !== '') {
            $query->where('memberOf', $group);
        }

        // Filtre OR sur les attributs configurés, isolé dans son propre
        // groupe LDAP pour ne pas "déborder" sur la restriction memberOf
        $query->orFilter(function ($q) use ($attrs, $appUsername) {
            foreach ($attrs as $attr) {
                $q->orWhereEquals($attr, $appUsername);
            }
        });

        return $query;
    }

    /**
     * LDAP bind (LDAPRecord v2)
     */
    protected function ldapBindAndGetUser(string $appUsername, string $password): ?LdapEntry
    {
        if ($appUsername === '' || $password === '') {
            Log::debug('LDAP skipped: empty identifier or password.');
            return null;
        }

        try {
            // Attributs de login à tester côté LDAP (uid, sAMAccountName, etc.)
            $attrs = array_values(array_filter(array_map('trim', explode(',', (string) config('app.ldap_login_attributes')))));
            if (empty($attrs)) {
                Log::warning('LDAP login aborted: app.ldap_login_attributes is empty.');
                return null;
            }

            $query = $this->buildLdapUserQuery($appUsername, $attrs);

            // Collision guard
            $results = $query->limit(2)->get();
            if ($results->count() === 0) {
                Log::debug('LDAP user not found for identifier.', ['identifier' => $appUsername]);
                return null;
            }
            if ($results->count() > 1) {
                Log::warning('LDAP identifier collision: multiple entries match.', [
                    'identifier' => $appUsername,
                    'attributes' => $attrs,
                ]);
                return null;
            }

            /** @var LdapEntry $ldapUser */
            $ldapUser = $results->first();

            // L'annuaire peut ignorer les accents : on exige une valeur identique
            if (! $this->ldapEntryMatches($ldapUser, $appUsername, $attrs)) {
                Log::warning('LDAP login refused: look-alike identifier.', ['identifier' => $appUsername]);
                return null;
            }

            $connection = Container::getConnection();
            $dn = $ldapUser->getDn();

            if ($dn && $connection->auth()->attempt($dn, $password, true)) {
                return $ldapUser;
            }

            return null;
        } catch (BindException $e) {
            Log::warning('LDAP bind failed', [
                'error' => $e->getMessage(),
                'diagnostic' => $e->getDetailedError()?->getDiagnosticMessage(),
            ]);
            return null;
        } catch (\Throwable $e) {
            Log::error('LDAP error: '.$e->getMessage());
            return null;
        }
    }

    /**
     * Vérifie que l'identifiant saisi est bien celui de l'entrée LDAP (à la casse près).
     */
    protected function ldapEntryMatches(LdapEntry $entry, string $identifier, array $attrs): bool
    {
        foreach ($attrs as $attr) {
            foreach ((array) $entry->getAttribute($attr) as $value) {
                if (is_string($value) && User::sameIdentifier($value, $identifier)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Login avec LDAP optionnel + fallback local (UNIQUEMENT via 'login').
     */
    protected function attemptLogin(Request $request): bool
    {
        $useLdap       = (bool) config('app.ldap_enabled');
        $fallbackLocal = (bool) config('app.ldap_fallback_local');
        $autoProvision = (bool) config('app.ldap_auto_provision');

        $credentials = $request->only($this->username(), 'password'); // ['login' => ..., 'password' => ...]
        $identifier  = (string) ($credentials[$this->username()] ?? '');
        $password    = (string) ($credentials['password'] ?? '');
        $remember    = $request->boolean('remember');

        if ($useLdap) {
            $ldapUser = $this->ldapBindAndGetUser($identifier, $password);

            if ($ldapUser) {
                // Mapping local UNIQUEMENT par 'login'
                $local = User::where('login', $identifier)->first();

                // La base peut ignorer les accents : refuser les logins sosies
                if ($local && ! User::sameIdentifier($local->login, $identifier)) {
                    Log::warning('LDAP login refused: look-alike local login.', [
                        'identifier' => $identifier,
                        'login' => $local->login,
                    ]);
                    return false;
                }

                if (!$local && $autoProvision) {
                    $local = User::create([
                        'name'     => $ldapUser->getFirstAttribute('cn')   ?: $identifier,
                        'email'    => $ldapUser->getFirstAttribute('mail') ?: $identifier.'@localhost.local',
                        'login'    => $identifier,
                        'role'     => 5,
                        'password' => Hash::make(Str::random(32)), // inutilisable en local par défaut
                    ]);
                }

                if ($local) {
                    $this->rejectIfDisabled($local);
                    $this->guard()->login($local, $remember);
                    return true;
                }

                // LDAP OK mais pas d'utilisateur local et pas d’auto-provision
                return false;
            }

            // LDAP KO → éventuel fallback local (toujours via 'login')
            if (!$fallbackLocal) {
                return false;
            }
        }

        // Auth locale (Laravel) — utilisera ['login' => ..., 'password' => ...]
        if ($this->guard()->attempt(
            $this->credentials($request), // credentials() retournera login + password car username() = 'login'
            $remember
        )) {
            $this->rejectIfDisabled($this->guard()->user());
            return true;
        }

        return false;
    }

    /**
     * Refuse la connexion des comptes désactivés (role = 0), y compris
     * si l'utilisateur vient d'être authentifié par le guard.
     */
    protected function rejectIfDisabled(?User $user): void
    {
        if ($user && $user->isDisabled()) {
            if ($this->guard()->check()) {
                $this->guard()->logout();
            }

            Log::warning('Login refused: account disabled.', ['login' => $user->login]);

            throw ValidationException::withMessages([
                $this->username() => [trans('cruds.login.error.account_disabled')],
            ]);
        }
    }


    /**
     * Hook appelé APRES un login réussi (LDAP ou local).
     *
     * Crée une entrée dans le journal d'audit pour tracer la connexion.
     */
    protected function authenticated(Request $request, User $user): void
    {
        try {
            AuditLog::query()->create([
                'description' => 'Login',
                'subject_id' => $user->id,
                'subject_type' => User::class,
                'user_id' => $user->id,
                'properties' => [
                    'user_agent' => $request->userAgent(),
                    'method' => $request->method(),
                    'url' => $request->fullUrl(),
                ],
                'host' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to create login audit log', ['error' => $e->getMessage()]);
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        $userId = auth()->id();

        $this->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        try {
            AuditLog::query()->create([
                'description'  => 'Logout',
                'subject_id'   => $userId,
                'subject_type' => User::class,
                'user_id'      => $userId,
                'properties'   => [
                    'user_agent' => $request->userAgent(),
                    'method'     => $request->method(),
                    'url'        => $request->fullUrl(),
                ],
                'host'         => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to create logout audit log', ['error' => $e->getMessage()]);
        }

        return $this->loggedOut($request) ?: redirect('/');
    }


}
