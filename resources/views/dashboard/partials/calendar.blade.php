<section id="calendario" class="section calendar-section">
    <div class="section-heading">
        <div><p class="eyebrow">CALENDARIO DE ACTIVIDADES</p><h2>{{ $monthStart->locale('es')->translatedFormat('F Y') }}</h2></div>
        <div class="month-nav">
            <a class="button button-outline" href="{{ route('dashboard', ['period' => $period, 'month' => $monthPrevious]) }}#calendario">← Anterior</a>
            <a class="button button-outline" href="{{ route('dashboard', ['period' => $period, 'month' => $monthNext]) }}#calendario">Siguiente →</a>
        </div>
    </div>
    <div class="calendar-grid">
        @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $weekday)<div class="calendar-weekday">{{ $weekday }}</div>@endforeach
        @for($blank = 1; $blank < $calendarFirstWeekday; $blank++)<div class="calendar-day calendar-blank"></div>@endfor
        @foreach($calendarDays as $day)
            <div class="calendar-day">
                <span class="day-number">{{ $day }}</span>
                @foreach($eventsByDay->get($day, collect()) as $event)
                    <div class="calendar-event event-{{ $event['event_type'] }}">
                        <strong>{{ $event['event_at']->format('H:i') }} {{ $event['event_type'] === 'work' ? '· Realizado' : (['scheduled' => '· Confirmada', 'pending' => '· Pendiente', 'completed' => '· Realizada', 'cancelled' => '· Cancelada', 'rejected' => '· Rechazada'][$event['event_type']] ?? '') }}</strong>
                        <span>{{ $event['title'] }}</span>
                        @if($event['client_name'])<small>{{ $event['client_name'] }}</small>@endif
                        @if($isAdmin)<small>{{ $event['worker_name'] }}</small>@endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
    <div class="calendar-legend"><span><i class="legend-work"></i> Actividad realizada</span><span><i class="legend-appointment"></i> Cita confirmada</span><span><i class="legend-completed"></i> Cita realizada</span><span><i class="legend-pending"></i> Solicitud pendiente</span><span><i class="legend-cancelled"></i> Cancelada o rechazada</span></div>
</section>
