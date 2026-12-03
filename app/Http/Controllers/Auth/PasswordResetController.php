<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Walidacja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class PasswordResetController extends Controller
{
    public function showRequestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', 'Link do resetu hasła został wysłany na podany adres email.')
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetForm(string $token, Request $request)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Walidacja::haslo()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();

                if (!$user->hasVerifiedEmail()) {
                    $user->markEmailAsVerified();
                }
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Hasło zostało zmienione. Możesz się teraz zalogować.')
            : back()->withErrors(['email' => __($status)]);
    }
}
