<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WorkerSpecialty;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $categories = DB::table('services')
            ->where('active', true)
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->all();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10'],
            'role' => ['required', Rule::in(['admin', 'worker'])],
            'primary_category' => ['required_if:role,worker', 'nullable', 'string', Rule::in($categories)],
            'additional_categories' => ['sometimes', 'array'],
            'additional_categories.*' => ['string', 'distinct', Rule::in($categories)],
        ]);

        DB::transaction(function () use ($data, $auditLogger): void {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password_hash' => Hash::make($data['password']),
                'role' => $data['role'],
                'active' => true,
            ]);
            $details = ['role' => $user->role];
            if ($user->role === 'worker') {
                $categories = array_values(array_unique(array_merge(
                    [$data['primary_category']],
                    $data['additional_categories'] ?? []
                )));
                foreach ($categories as $category) {
                    WorkerSpecialty::query()->create([
                        'user_id' => $user->id,
                        'category' => $category,
                        'is_primary' => $category === $data['primary_category'],
                    ]);
                }
                $details['specialties'] = $categories;
            }
            $auditLogger->record(auth()->id(), 'user_created', 'user', $user->id, $details);
        });

        return redirect()->route('dashboard')->with('status', 'Usuario creado.');
    }

    public function updateSpecialties(
        Request $request,
        User $user,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless($user->role === 'worker', 404);
        $categories = DB::table('services')
            ->where('active', true)
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->all();
        $data = $request->validate([
            'primary_category' => ['required', 'string', Rule::in($categories)],
            'additional_categories' => ['sometimes', 'array'],
            'additional_categories.*' => ['string', 'distinct', Rule::in($categories)],
        ]);
        $specialties = array_values(array_unique(array_merge(
            [$data['primary_category']],
            $data['additional_categories'] ?? []
        )));

        DB::transaction(function () use ($user, $data, $specialties, $auditLogger): void {
            WorkerSpecialty::query()->where('user_id', $user->id)->delete();
            foreach ($specialties as $category) {
                WorkerSpecialty::query()->create([
                    'user_id' => $user->id,
                    'category' => $category,
                    'is_primary' => $category === $data['primary_category'],
                ]);
            }
            $auditLogger->record(auth()->id(), 'worker_specialties_updated', 'user', $user->id, [
                'specialties' => $specialties,
            ]);
        });

        return redirect()->route('dashboard')->with('status', 'Áreas de atención actualizadas.');
    }
}
