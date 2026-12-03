@extends('layouts.app')

@section('title', 'Panel de gestión')

@section('content')
@php
    $isAdmin = $user->isAdmin();
    $pendingCount = $appointments->where('status', 'pending')->count();
    $scheduledCount = $appointments->where('status', 'scheduled')->count();
@endphp
<section class="dashboard-intro">
    <div>
        <p class="eyebrow">{{ $isAdmin ? 'PANEL ADMINISTRATIVO' : 'PORTAL DEL EQUIPO' }}</p>
        <h1>Hola, {{ explode(' ', trim($user->name))[0] }} <span class="wave">✦</span></h1>
        <p>{{ $isAdmin ? 'Aquí tienes una vista general del trabajo y la agenda del centro.' : 'Registra tus servicios y revisa las actividades de tu agenda.' }}</p>
    </div>
    <div class="today-chip"><span>HOY</span><strong>{{ $today->format('d') }}</strong><small>{{ $today->locale('es')->translatedFormat('F Y') }}</small></div>
</section>

<section id="resumen" class="section dashboard-section">
    <div class="section-heading">
        <div><p class="eyebrow">ACTIVIDAD REALIZADA</p><h2>Resumen de trabajo</h2></div>
        <nav class="period-tabs" aria-label="Periodo del resumen">
            @foreach(['day' => 'Día', 'week' => 'Semana', 'month' => 'Mes'] as $key => $label)
                <a class="{{ $period === $key ? 'selected' : '' }}" href="{{ route('dashboard', ['period' => $key, 'month' => $monthValue]) }}#resumen">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
    <div class="stats-grid">
        <article class="stat-card"><span>Servicios registrados</span><strong>{{ $summary['total'] }}</strong><small>{{ $rangeStart->format('d/m/Y') }} – {{ $rangeEnd->subDay()->format('d/m/Y') }}</small></article>
        <article class="stat-card stat-highlight"><span>Monto registrado</span><strong>{{ \App\Support\Money::format($summary['revenue']) }}</strong><small>Según actividades no archivadas</small></article>
        <article class="stat-card"><span>Próximas citas confirmadas</span><strong>{{ $scheduledCount }}</strong><small>En los próximos 60 días @if($isAdmin) · {{ $pendingCount }} solicitudes pendientes @endif</small></article>
    </div>
    @include('dashboard.partials.work-logs')
</section>

<section id="registro" class="section two-column-section">
    <div class="section-title">
        <p class="eyebrow">REGISTRO DE SERVICIOS</p><h2>¿Qué hiciste hoy?</h2>
        <p>Registra cada servicio realizado. Solo administración puede editar o archivar estos registros.</p>
    </div>
    <form method="post" action="{{ route('work-logs.store') }}" class="panel-form">
        @csrf
        @if($isAdmin)
            <label>Trabajador<select name="user_id" required><option value="">Seleccionar</option>@foreach($workers as $worker)<option value="{{ $worker->id }}">{{ $worker->name }}</option>@endforeach</select></label>
        @endif
        <label>Servicio<select name="service_id" required><option value="">Seleccionar servicio</option>@foreach($activeServices as $service)<option value="{{ $service->id }}">{{ $service->category }} · {{ $service->name }} — {{ \App\Support\Money::format($service->price) }}</option>@endforeach</select></label>
        <div class="form-row">
            <label>Fecha y hora<input type="datetime-local" name="happened_at" value="{{ old('happened_at', now(config('app.timezone'))->format('Y-m-d\\TH:i')) }}" required></label>
            <label>Monto cobrado (COP)<input type="number" min="0" step="1000" name="amount" value="{{ old('amount') }}" placeholder="0" required></label>
        </div>
        <label>Notas <small>(opcional)</small><input name="notes" maxlength="500" value="{{ old('notes') }}" placeholder="Detalle adicional"></label>
        <button class="button button-primary" type="submit">Guardar actividad</button>
    </form>
</section>

<section id="agenda" class="section two-column-section agenda-section">
    <div class="section-title">
        <p class="eyebrow">AGENDA DE CITAS</p><h2>Reservar un horario</h2>
        <p>El mismo trabajador puede atender servicios distintos a la misma hora, pero no repetir el mismo servicio en horarios cruzados.</p>
    </div>
    <form method="post" action="{{ route('appointments.store') }}" class="panel-form" data-worker-filter-form>
        @csrf
        @if($isAdmin)
            <label>Trabajador<select name="user_id" required data-worker-specialties-select><option value="">Seleccionar</option>@foreach($workers as $worker)<option value="{{ $worker->id }}" data-specialties="{{ $worker->specialties->pluck('category')->values()->toJson() }}">{{ $worker->name }}</option>@endforeach</select></label>
        @endif
        <label>Nombre del cliente<input name="client_name" maxlength="120" value="{{ old('client_name') }}" required></label>
        <label>Servicio<select name="service_id" required data-service-category-select><option value="">Seleccionar servicio</option>@foreach($activeServices as $service)<option value="{{ $service->id }}" data-category="{{ $service->category }}">{{ $service->category }} · {{ $service->name }}</option>@endforeach</select></label>
        <div class="form-row">
            <label>Inicio<input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required></label>
            <label>Fin<input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required></label>
        </div>
        <label>Monto estimado (COP)<input type="number" min="0" step="1000" name="amount" value="{{ old('amount', 0) }}"></label>
        <button class="button button-primary" type="submit">Agendar cita</button>
    </form>
</section>

@include('dashboard.partials.appointments')
@include('dashboard.partials.calendar')
@if($isAdmin)
    @include('dashboard.partials.administration')
@endif
@endsection
