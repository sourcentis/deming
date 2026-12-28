<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords {
        sendResetFailedResponse as private sendFailedResponse;
    }

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/login';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    protected function credentials(Request $request): array
    {
        return $request->only('email', 'password', 'password_confirmation', 'token')
            + ['active' => User::notDisabled()];
    }

    /**
     * Save the new password without opening a session: the user must go through
     * the login page and its checks (disabled account, LDAP).
     */
    protected function resetPassword($user, $password): void
    {
        $this->setUserPassword($user, $password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        event(new PasswordReset($user));
    }

    /**
     * Same message for an unknown account and for an invalid token.
     */
    protected function sendResetFailedResponse(Request $request, $response)
    {
        return $this->sendFailedResponse($request, Password::INVALID_TOKEN);
    }
}
