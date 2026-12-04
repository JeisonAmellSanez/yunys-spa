<div class="table-wrap" id="records">
    <div class="table-heading"><h3>Registros del periodo</h3><button class="button button-outline" onclick="printSection('records')" type="button">Imprimir registros</button></div>
    <table>
        <thead><tr><th>Fecha y hora</th>@if($isAdmin)<th>Trabajador</th>@endif<th>Servicio</th><th>Monto</th>@if($isAdmin)<th>Acciones</th>@endif</tr></thead>
        <tbody>
        @forelse($workRows as $row)
            <tr>
                <td>{{ $row->happened_at->format('d/m/Y H:i') }}</td>
                @if($isAdmin)<td>{{ $row->user->name }}</td>@endif
                <td>{{ $row->service_name }} @if($row->notes)<small class="row-note">{{ $row->notes }}</small>@endif</td>
                <td>{{ \App\Support\Money::format($row->amount) }}</td>
                @if($isAdmin)
                    <td class="actions-cell">
                        <details class="inline-edit">
                            <summary>Editar</summary>
                            <form method="post" action="{{ route('admin.work-logs.update', $row) }}" class="mini-form">
                                @csrf @method('PUT')
                                <label>Realizado por<select name="user_id" required>@foreach($users as $account)<option value="{{ $account->id }}" @selected($account->id === $row->user_id)>{{ $account->name }} · {{ $account->isAdmin() ? 'Administración' : 'Equipo' }}</option>@endforeach</select></label>
                                <label>Servicio<select name="service_id" required>@foreach($services as $service)<option value="{{ $service->id }}" @selected($service->id === $row->service_id)>{{ $service->name }}</option>@endforeach</select></label>
                                @php($loggedTime = $row->happened_at->format('H:i'))
                                <label>Fecha<input type="date" name="happened_date" value="{{ $row->happened_at->format('Y-m-d') }}" required></label>
                                <label>Hora<select name="happened_time" required>
                                    @if(!in_array($loggedTime, $workLogTimeSlots, true))
                                        <option value="{{ $loggedTime }}" selected>{{ $loggedTime }} · hora actual del registro</option>
                                    @endif
                                    @foreach($workLogTimeSlots as $time)
                                        <option value="{{ $time }}" @selected($loggedTime === $time)>{{ $timeLabels[$time] }}</option>
                                    @endforeach
                                </select></label>
                                <label>Monto<input type="number" step="0.01" min="0" name="amount" value="{{ $row->amount }}" required></label>
                                <label>Notas<input name="notes" maxlength="500" value="{{ $row->notes }}"></label>
                                <button class="button button-primary" type="submit">Guardar cambios</button>
                            </form>
                        </details>
                        <form method="post" action="{{ route('admin.work-logs.destroy', $row) }}" onsubmit="return confirm('¿Archivar esta actividad? Su registro de auditoría se conservará.');">
                            @csrf @method('DELETE')
                            <button class="text-button text-danger" type="submit">Archivar</button>
                        </form>
                    </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="{{ $isAdmin ? 5 : 3 }}" class="empty-state">No hay actividades registradas para este periodo.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('dashboard.partials.pagination', ['paginator' => $workRows])
</div>
