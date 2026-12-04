<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\PasswordResetLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * "Forgot password?" (4 Dec 2026). The same answer is shown whatever happens, so the form can't be used to find out
 * which emails have an account. What actually happened is in the log.
 */
class ForgotPasswordController extends Controller
{
    public function show()
    {
        return view('auth.forgot-password');
    }

    public function send(Request $request, PasswordResetLinkService $links)
    {
        $request->validate(['email' => ['required', 'email', 'max:191']]);

        try {
            $user = $links->findUser($request->input('email'));
            if ($user && !$links->sentRecently($user)) {
                $links->send($user, 'portal');
            } elseif (!$user) {
                Log::info('Forgot password: no account for the email typed');
            }
        } catch (\Throwable $e) {
            Log::error('Forgot password: link not sent', ['error' => $e->getMessage()]);
        }

        return redirect()->route('password.request')->with('sent', true)->withInput($request->only('email'));
    }
}
