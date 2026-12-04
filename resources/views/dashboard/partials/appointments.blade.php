<section class="section appointment-list-section">
    <div class="section-heading">
        <div><p class="eyebrow">ÚLTIMOS 30 DÍAS Y PRÓXIMOS 60 DÍAS</p><h2>{{ $isAdmin ? 'Citas y solicitudes' : 'Agenda de citas' }}</h2></div>
        <button class="button button-outline" onclick="printSection('agenda-list')" type="button">Imprimir agenda</button>
    </div>
    <div class="table-wrap" id="agenda-list">
        <table>
            <thead><tr><th>Fecha y hora</th>@if($isAdmin)<th>Trabajador</th>@endif<th>Cliente</th><th>Teléfono</th><th>Servicio</th><th>Estado</th><th>Acción</th></tr></thead>
            <tbody>
            @forelse($appointments as $appointment)
                @php
                    $specialAppointment = $appointment->starts_at->format('H:i') < '09:00' ||
                        $appointment->ends_at->format('H:i') > '17:00';
                @endphp
                <tr>
                    <td>{{ $appointment->starts_at->format('d/m/Y H:i') }} – {{ $appointment->ends_at->format('H:i') }}</td>
                    @if($isAdmin)<td>{{ $appointment->user->name }}</td>@endif
                    <td>{{ $appointment->client_name }}</td>
                    <td>{{ $appointment->client_phone ?: '—' }}</td>
                    <td>{{ $appointment->service_name }}
                        @if($specialAppointment)
                            <small class="row-note">Horario especial solicitado</small>
                            <small class="row-note">Recargo propuesto: {{ \App\Support\Money::format($appointment->extra_charge) }} · Total: {{ \App\Support\Money::format($appointment->amount) }}</small>
                        @endif
                    </td>
                    <td><span class="status status-{{ $appointment->status }}">{{ ['scheduled' => 'Confirmada', 'pending' => 'Pendiente', 'completed' => 'Realizada', 'cancelled' => 'Cancelada', 'rejected' => 'Rechazada'][$appointment->status] ?? 'Desconocida' }}</span></td>
                    <td>
                        @if($appointment->status === 'pending')
                            <div class="action-stack">
                                @if($isAdmin)
                                    <form method="post" action="{{ route('admin.appointments.review', $appointment) }}">@csrf<input type="hidden" name="decision" value="approve"><button class="text-button" type="submit">Aprobar</button></form>
                                    <form method="post" action="{{ route('admin.appointments.review', $appointment) }}" onsubmit="return confirm('¿Rechazar esta solicitud? El registro se conservará.');">@csrf<input type="hidden" name="decision" value="reject"><button class="text-button text-danger" type="submit">Rechazar</button></form>
                                    @if($appointment->starts_at->lessThanOrEqualTo(now(config('app.timezone'))))
                                        <form method="post" action="{{ route('appointments.complete', $appointment) }}" onsubmit="return confirm('¿Confirmas que la cita se realizó?');">@csrf<button class="text-button" type="submit">Marcar realizada</button></form>
                                    @endif
                                @else
                                    <form method="post" action="{{ route('appointments.review', $appointment) }}" onsubmit="return confirm('¿Confirmas que puedes atender esta cita?');">@csrf<input type="hidden" name="decision" value="approve"><button class="text-button" type="submit">Confirmar cita</button></form>
                                @endif
                            </div>
                        @elseif($appointment->status === 'scheduled')
                            <div class="action-stack">
                                @if($appointment->starts_at->lessThanOrEqualTo(now(config('app.timezone'))))
                                    <form method="post" action="{{ route('appointments.complete', $appointment) }}" onsubmit="return confirm('¿Confirmas que la cita se realizó?');">@csrf<button class="text-button" type="submit">Marcar realizada</button></form>
                                @endif
                                <details class="inline-edit">
                                    <summary>Editar</summary>
                                    <form method="post" action="{{ route('appointments.update', $appointment) }}" class="mini-form" data-worker-filter-form data-appointment-time-form>
                                        @csrf @method('PUT')
                                        @if($isAdmin)
                                            <label>Trabajador<select name="user_id" required data-worker-specialties-select>@foreach($workers as $worker)<option value="{{ $worker->id }}" data-specialties="{{ $worker->specialties->pluck('category')->values()->toJson() }}" @selected($worker->id === $appointment->user_id)>{{ $worker->name }}</option>@endforeach</select></label>
                                        @endif
                                        <label>Cliente<input name="client_name" value="{{ $appointment->client_name }}" required></label>
                                        <label>Servicio<select name="service_id" required data-service-category-select>@foreach($services as $service)<option value="{{ $service->id }}" data-category="{{ $service->category }}" @selected($service->id === $appointment->service_id)>{{ $service->name }}</option>@endforeach</select></label>
                                        @php
                                            $appointmentDate = $appointment->starts_at->format('Y-m-d');
                                            $appointmentStart = $appointment->starts_at->format('H:i');
                                            $appointmentEnd = $appointment->ends_at->format('H:i');
                                        @endphp
                                        <label>Fecha<input type="date" name="appointment_date" data-appointment-date value="{{ $appointmentDate }}" required></label>
                                        <div class="booking-time-grid">
                                            <label>Inicio<select name="start_time" data-appointment-start required>
                                                <option value="">Selecciona</option>
                                                @if(!in_array($appointmentStart, $appointmentStartTimes, true))
                                                    <option value="{{ $appointmentStart }}" selected>{{ $appointmentStart }} · hora actual</option>
                                                @endif
                                                @foreach($appointmentStartTimes as $time)
                                                    <option value="{{ $time }}" @selected($appointmentStart === $time)>{{ $timeLabels[$time] }}</option>
                                                @endforeach
                                            </select></label>
                                            <label>Fin<select name="end_time" data-appointment-end required>
                                                <option value="">Selecciona</option>
                                                @if(!in_array($appointmentEnd, $appointmentEndTimes, true))
                                                    <option value="{{ $appointmentEnd }}" selected>{{ $appointmentEnd }} · hora actual</option>
                                                @endif
                                                @foreach($appointmentEndTimes as $time)
                                                    <option value="{{ $time }}" @selected($appointmentEnd === $time)>{{ $timeLabels[$time] }}</option>
                                                @endforeach
                                            </select></label>
                                        </div>
                                        <label>Monto<input type="number" min="0" step="1000" name="amount" value="{{ $appointment->amount }}" required></label>
                                        <button class="button button-primary" type="submit">Guardar</button>
                                    </form>
                                </details>
                                <form method="post" action="{{ route('appointments.cancel', $appointment) }}" onsubmit="return confirm('¿Cancelar esta cita? El registro se conservará.');">@csrf<button class="text-button text-danger" type="submit">Cancelar</button></form>
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $isAdmin ? 7 : 6 }}" class="empty-state">No hay citas en los próximos 60 días.</td></tr>
            @endforelse
            </tbody>
        </table>
        @include('dashboard.partials.pagination', ['paginator' => $appointments])
    </div>
</section>
