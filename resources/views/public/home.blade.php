@extends('layouts.app')

@section('title', 'YUNYS SPA | Servicios de estética y belleza')
@section('meta_description', 'Conoce los servicios y precios de YUNYS SPA. Elige un servicio, selecciona profesional y solicita tu cita en línea.')
@section('meta_robots', 'index,follow')

@section('content')
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">YUNYS SPA · BELLEZA Y BIENESTAR</p>
        <h1>Tu momento de<br><em>sentirte bien.</em></h1>
        <p class="hero-text">Conoce nuestros servicios y solicita tu cita en línea. El equipo de YUNYS SPA confirmará el horario después de revisar tu solicitud.</p>
        <a class="button button-primary" href="#reservar">Agendar una cita <span>↓</span></a>
    </div>
    <div class="hero-art" aria-label="YUNYS SPA, belleza y cuidado personal">
        <div class="hero-circle"><span>YUNYS</span><strong>SPA</strong><small>BEAUTY · CARE · YOU</small></div>
        <span class="hero-sparkle sparkle-one">✦</span><span class="hero-sparkle sparkle-two">✧</span>
    </div>
</section>

<section id="servicios" class="section public-services">
    <div class="section-heading">
        <div><p class="eyebrow">NUESTRO MENÚ</p><h2>Servicios &amp; precios</h2></div>
        <p>Precios en pesos colombianos (COP). Los valores “desde” pueden variar según valoración.</p>
    </div>
    @if($categories->isNotEmpty())
        <div class="service-grid">
            @foreach($categories as $category => $items)
                <article class="service-card">
                    <h3>{{ $category }}</h3>
                    @foreach($items as $item)
                        <div class="service-line">
                            <span>{{ $item->name }}</span>
                            <strong>{{ \App\Support\Money::format($item->price) }}</strong>
                            @if($bookableCategories->contains($category))
                                <a class="service-book-button" href="#reservar" data-book-service="{{ $item->id }}" aria-label="Agendar {{ $item->name }}">Agendar</a>
                            @endif
                        </div>
                    @endforeach
                </article>
            @endforeach
        </div>
    @else
        <p class="muted">Pronto publicaremos nuestro catálogo de servicios.</p>
    @endif
</section>

<section id="reservar" class="section two-column-section public-booking-section">
    <div class="section-title">
        <p class="eyebrow">RESERVA TU CITA</p>
        <h2>Un espacio para ti</h2>
        <p>Elige tu servicio y profesional. La cita quedará pendiente hasta que el centro confirme el horario.</p>
    </div>

    <div class="booking-content">
    @if(session('booking_confirmation'))
        @php($confirmation = session('booking_confirmation'))
        <div class="booking-confirmation" role="status">
            <span class="confirmation-check" aria-hidden="true">✓</span>
            <div>
                <p class="eyebrow">SOLICITUD RECIBIDA</p>
                <h3>Tu horario quedó apartado</h3>
                <p><strong>{{ $confirmation['service_name'] }}</strong> con {{ $confirmation['worker_name'] }}</p>
                <p>{{ \Carbon\CarbonImmutable::parse($confirmation['starts_at'])->format('d/m/Y') }} · {{ \Carbon\CarbonImmutable::parse($confirmation['starts_at'])->format('H:i') }}–{{ \Carbon\CarbonImmutable::parse($confirmation['ends_at'])->format('H:i') }}</p>
                @if($confirmation['special_hours'])
                    <p>Horario especial solicitado · Servicio: {{ \App\Support\Money::format($confirmation['base_price']) }} · Recargo propuesto: {{ \App\Support\Money::format($confirmation['extra_charge']) }}</p>
                    <p><strong>Total estimado, sujeto a confirmación: {{ \App\Support\Money::format($confirmation['total_amount']) }}</strong></p>
                @endif
                <span class="status status-pending">Pendiente de confirmación</span>
                <p class="confirmation-note">El equipo de YUNYS SPA revisará la solicitud y confirmará la cita{{ $confirmation['special_hours'] ? ' y el recargo propuesto' : '' }}.</p>
                <a class="button button-outline" href="{{ route('home') }}#reservar">Solicitar otra cita</a>
            </div>
        </div>
    @endif

    @unless(session()->has('booking_confirmation'))
        @if($workers->isNotEmpty())
            @php($specialHoursSelected = (string) old('special_hours', '') === '1')
            <form method="post" action="{{ route('bookings.store') }}" class="panel-form" data-worker-filter-form data-public-booking-form>
                @csrf
                <div class="booking-step"><span>1</span><strong>Elige servicio y profesional</strong></div>
                <label>Servicio
                    <select name="service_id" required data-service-category-select>
                        <option value="">Seleccionar servicio</option>
                        @foreach($services as $service)
                            <option value="{{ $service->id }}" data-category="{{ $service->category }}" @selected((string) old('service_id') === (string) $service->id)>
                                {{ $service->category }} · {{ $service->name }} — {{ \App\Support\Money::format($service->price) }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Profesional
                    <select name="user_id" required data-worker-specialties-select>
                        <option value="">Seleccionar profesional</option>
                        @foreach($workers as $worker)
                            <option value="{{ $worker->id }}" data-specialties="{{ $worker->specialties->pluck('category')->values()->toJson() }}" @selected((string) old('user_id') === (string) $worker->id)>
                                {{ $worker->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <div class="booking-step"><span>2</span><strong>Tus datos de contacto</strong></div>
                <label>Nombre completo<input name="client_name" required maxlength="120" autocomplete="name" value="{{ old('client_name') }}"></label>
                <label>Teléfono de contacto<input name="client_phone" type="tel" required maxlength="30" autocomplete="tel" placeholder="+57 300 000 0000" value="{{ old('client_phone') }}"></label>
                <div class="booking-step"><span>3</span><strong>Fecha y horario</strong></div>
                <label>Fecha de la cita
                    <input type="date" name="appointment_date" data-booking-date min="{{ $schedule['date'] }}" data-minimum-time="{{ $schedule['start'] }}" value="{{ old('appointment_date', $schedule['date']) }}" required>
                </label>
                <label class="booking-checkbox">
                    <input type="checkbox" name="special_hours" value="1" data-special-hours-toggle aria-controls="special-hours-details" @checked($specialHoursSelected)>
                    Solicitar horario especial antes de 9:00 a. m. o después de 5:00 p. m.
                </label>
                <div class="special-hours-fields" id="special-hours-details" data-special-hours-fields {{ $specialHoursSelected ? '' : 'hidden' }}>
                    <p>La disponibilidad y el horario deben ser confirmados por el profesional. Puedes proponer un recargo opcional; no se realiza un cobro en línea.</p>
                    <label>Recargo adicional propuesto (COP)
                        <input type="number" name="extra_charge" data-extra-charge min="0" max="9999999999.99" step="1000" value="{{ old('extra_charge', 0) }}" {{ $specialHoursSelected ? '' : 'disabled' }}>
                    </label>
                </div>
                <div class="booking-time-grid">
                    <label>Hora de inicio
                        <select name="start_time" data-booking-start-time required>
                            <option value="">Selecciona</option>
                            @foreach($allStartTimes as $time)
                                @php($specialOnly = !in_array($time, $startTimes, true))
                                <option value="{{ $time }}" data-special-only="{{ $specialOnly ? '1' : '0' }}"
                                    @disabled((!$specialHoursSelected && $specialOnly) || (old('appointment_date', $schedule['date']) === $schedule['date'] && $time < $schedule['start']))
                                    @selected(old('start_time', $schedule['start']) === $time)>
                                    {{ $timeLabels[$time] }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label>Hora de fin
                        <select name="end_time" data-booking-end-time required>
                            <option value="">Selecciona</option>
                            @foreach($allEndTimes as $time)
                                @php($specialOnly = !in_array($time, $endTimes, true))
                                <option value="{{ $time }}" data-special-only="{{ $specialOnly ? '1' : '0' }}"
                                    @disabled((!$specialHoursSelected && $specialOnly) || $time <= old('start_time', $schedule['start']))
                                    @selected(old('end_time', $schedule['end']) === $time)>
                                    {{ $timeLabels[$time] }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <small class="muted">Horario regular: turnos cada 30 minutos, de 9:00 a. m. a 5:00 p. m. Los horarios especiales quedan sujetos a confirmación.</small>
                <button class="button button-primary" type="submit">Solicitar cita</button>
            </form>
        @else
            <div class="login-card">
                <h3>Estamos preparando la agenda</h3>
                <p>En este momento no hay profesionales configurados para reservar en línea. Inténtalo más tarde.</p>
                @if($setupRequired)<a class="button button-primary" href="{{ route('setup') }}">Configurar el centro</a>@endif
            </div>
        @endif
    @endif
    </div>
</section>

<section id="acceso" class="section access-section">
    <div class="access-copy">
        <p class="eyebrow">PORTAL DEL EQUIPO</p>
        <h2>Organización sencilla,<br><em>cuidado excepcional.</em></h2>
        <p>Inicia sesión para registrar servicios realizados y consultar tu agenda. Administración puede gestionar el equipo, los servicios y los informes.</p>
    </div>
    <div class="login-card">
        <h2>{{ $setupRequired ? 'Crear administrador' : 'Iniciar sesión' }}</h2>
        <p>{{ $setupRequired ? 'La configuración inicial estará disponible hasta crear la primera cuenta.' : 'Acceso para administradores y trabajadores.' }}</p>
        <a class="button button-primary" href="{{ $setupRequired ? route('setup') : route('login') }}">
            {{ $setupRequired ? 'Configurar cuenta principal' : 'Ingresar al portal' }}
        </a>
    </div>
</section>
@endsection
