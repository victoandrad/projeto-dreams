<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    private const MESSAGES = [
        'email.required' => 'Informe o e-mail.',
        'email.email' => 'Informe um e-mail válido.',
        'password.required' => 'Informe a nova senha.',
        'password.min' => 'A senha precisa ter pelo menos :min caracteres.',
        'password.confirmed' => 'As senhas não conferem.',
    ];

    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login', ['status' => session('status')]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    // Login social ainda sem OAuth configurado: apenas avisa o usuário.
    public function redirectToProvider(string $provider): RedirectResponse
    {
        return to_route('login')
            ->with('status', 'O login com '.ucfirst($provider).' ainda não está disponível.');
    }

    public function showForgotPassword(): Response
    {
        return Inertia::render('Auth/ForgotPassword', ['status' => session('status')]);
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], self::MESSAGES);

        Password::sendResetLink($request->only('email'));

        // A resposta é sempre a mesma, para não revelar quais e-mails têm conta.
        return back()->with('status', 'Se o e-mail estiver cadastrado, você receberá o link em instantes.');
    }

    public function showResetPassword(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], self::MESSAGES);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'Link inválido ou expirado. Solicite um novo.',
            ]);
        }

        return to_route('login')->with('status', 'Senha alterada. Entre com a nova senha.');
    }
}
