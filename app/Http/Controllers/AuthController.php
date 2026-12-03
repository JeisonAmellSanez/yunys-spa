<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use RuntimeException;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->route('dashboard')
            : view('auth.login');
    }

    public function login(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string'],
        ]);
        $credentials['active'] = true;

        if (! Auth::attempt($credentials)) {
            return back()->withErrors([
                'email' => 'Correo o contraseña incorrectos.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();
        $auditLogger->record($user->id, 'login', 'user', $user->id);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        $auditLogger->record($user->id, 'logout', 'user', $user->id);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showSetup(): View|RedirectResponse
    {
        return User::query()->exists()
            ? redirect()->route('login')
            : view('auth.setup');
    }

    public function setup(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);

        $admin = DB::transaction(function () use ($data, $auditLogger): User {
            if (User::query()->lockForUpdate()->exists()) {
                throw new RuntimeException('La configuración inicial ya fue completada.');
            }

            $user = User::query()->create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password_hash' => Hash::make($data['password']),
                'role' => 'admin',
                'active' => true,
            ]);
            $auditLogger->record($user->id, 'admin_created', 'user', $user->id);

            return $user;
        });

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Administrador creado. Ya puedes usar el portal.');
    }
}
