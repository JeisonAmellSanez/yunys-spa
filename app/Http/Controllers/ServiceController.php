<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:180'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        DB::transaction(function () use ($data, $auditLogger): void {
            $service = Service::query()->create($data + ['active' => true]);
            $auditLogger->record(auth()->id(), 'service_created', 'service', $service->id);
        });

        return redirect()->route('dashboard')->with('status', 'Servicio agregado.');
    }

    public function toggle(Service $service, AuditLogger $auditLogger): RedirectResponse
    {
        DB::transaction(function () use ($service, $auditLogger): void {
            $service->update(['active' => ! $service->active]);
            $auditLogger->record(auth()->id(), 'service_status_changed', 'service', $service->id);
        });

        return redirect()->route('dashboard')->with('status', 'Estado del servicio actualizado.');
    }
}
