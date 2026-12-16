<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    private const DISK = 'local';

    private const MESSAGES = [
        'name.required' => 'Informe o nome.',
        'name.max' => 'O nome pode ter no máximo :max caracteres.',
        'email.required' => 'Informe o e-mail.',
        'email.email' => 'Informe um e-mail válido.',
        'email.unique' => 'Este e-mail já está em uso.',
        'current_password.required' => 'Informe a senha atual.',
        'current_password.required_unless' => 'Informe a senha atual para trocar o e-mail.',
        'current_password.current_password' => 'A senha atual está incorreta.',
        'password.required' => 'Informe a nova senha.',
        'password.min' => 'A senha precisa ter pelo menos :min caracteres.',
        'password.confirmed' => 'As senhas não conferem.',
        'photo.required' => 'Escolha uma foto.',
        'photo.uploaded' => 'Não foi possível enviar a foto. O limite é 2 MB.',
        'photo.image' => 'Envie uma imagem.',
        'photo.mimes' => 'Use uma foto JPG, PNG ou WebP.',
        'photo.max' => 'A foto pode ter no máximo 2 MB.',
    ];

    public function showProfile(): Response
    {
        return Inertia::render('Profile/Edit', [
            'sessions' => $this->activeSessions(request()),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        // O e-mail é o login: trocá-lo exige a senha atual.
        $emailChanged = $request->input('email') !== $user->email;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'current_password' => $emailChanged ? ['required', 'current_password'] : ['exclude'],
        ], self::MESSAGES);

        $user->update(['name' => $data['name'], 'email' => $data['email']]);

        return back()->with('success', 'Dados atualizados.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], self::MESSAGES);

        $user = $request->user();
        $user->forceFill(['password' => $data['password']]);
        $this->endOtherSessions($request);

        return back()->with('success', 'Senha alterada.');
    }

    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']], self::MESSAGES);

        $this->endOtherSessions($request);

        return back()->with('success', 'Os outros aparelhos foram desconectados.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], self::MESSAGES);

        $user = $request->user();
        $previous = $user->avatar_path;

        $user->forceFill(['avatar_path' => $request->file('photo')->store('avatars', self::DISK)])->save();

        if ($previous) {
            Storage::disk(self::DISK)->delete($previous);
        }

        return back()->with('success', 'Foto atualizada.');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk(self::DISK)->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        return back()->with('success', 'Foto removida.');
    }

    // Cada pessoa só recebe a própria foto: a rota não aceita ID de usuário.
    public function photo(Request $request): StreamedResponse
    {
        $path = $request->user()->avatar_path;

        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->response($path);
    }

    /**
     * Os IDs das sessões não saem do servidor: com eles daria para assumir o acesso.
     *
     * @return array<int, array{device: string, ip: ?string, last_activity: int, current: bool}>
     */
    private function activeSessions(Request $request): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        return DB::table(config('session.table'))
            ->where('user_id', $request->user()->id)
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $session) => [
                'device' => $this->deviceName((string) $session->user_agent),
                'ip' => $session->ip_address,
                'last_activity' => (int) $session->last_activity,
                'current' => $session->id === $request->session()->getId(),
            ])
            ->sortByDesc('current')
            ->values()
            ->all();
    }

    // A ordem importa: o Edge também se anuncia como Chrome, e o Chrome como Safari.
    private function deviceName(string $agent): string
    {
        $find = fn (array $names) => collect($names)->first(fn (string $name, string $token) => str_contains($agent, $token));

        $browser = $find(['Edg' => 'Edge', 'OPR/' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari']);
        $system = $find(['Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Windows' => 'Windows', 'Mac OS' => 'macOS', 'Linux' => 'Linux']);

        return ($browser ?? 'Navegador desconhecido').($system ? " no {$system}" : '');
    }

    // Trocar o remember_token impede que o "Manter conectado" recrie as sessões apagadas.
    private function endOtherSessions(Request $request): void
    {
        $user = $request->user();
        $remembered = $request->hasCookie(Auth::guard()->getRecallerName());

        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        if ($remembered) {
            Auth::login($user, true);
        }
    }
}
