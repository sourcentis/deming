<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Send a reset link. The answer is always the same, so that it does not
     * reveal whether an account exists: failures are only logged.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $this->validateEmail($request);

        if (trim((string) config('app.url')) === '') {
            // Without APP_URL, the link could only rely on the Host header
            Log::error('Password reset link not sent: APP_URL is not set.');
        } else {
            try {
                $status = $this->broker()->sendResetLink($this->credentials($request));
                if ($status !== Password::RESET_LINK_SENT) {
                    Log::info('Password reset link not sent.', ['reason' => $status]);
                }
            } catch (\Throwable $e) {
                Log::error('Password reset link not sent: ' . $e->getMessage());
            }
        }

        return $this->sendResetLinkResponse($request, Password::RESET_LINK_SENT);
    }

    protected function credentials(Request $request): array
    {
        return $request->only('email') + ['active' => User::notDisabled()];
    }
}
