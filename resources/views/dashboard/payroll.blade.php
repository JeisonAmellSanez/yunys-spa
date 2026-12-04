@extends('layouts.app')

@section('title', 'Nómina quincenal | YUNYS SPA')

@section('content')
    <section class="dashboard-intro">
        <div>
            <p class="eyebrow">ADMINISTRACIÓN · PAGOS</p>
            <h1>Nómina quincenal</h1>
            <p>Comisión del 50% sobre servicios registrados manualmente para cada trabajador.</p>
        </div>
        <a class="button button-outline" href="{{ route('dashboard') }}#administracion">Volver al panel</a>
    </section>

    <section class="section payroll-section">
        <form class="payroll-filter" method="get" action="{{ route('admin.payroll.index') }}">
            <label>Mes<input type="month" name="month" value="{{ $monthValue }}" required></label>
            <label>Quincena
                <select name="half">
                    <option value="1" @selected($half === '1')>Del 1 al 15</option>
                    <option value="2" @selected($half === '2')>Del 16 al fin de mes</option>
                </select>
            </label>
            <button class="button button-primary" type="submit">Consultar</button>
        </form>

        <div class="payroll-period">
            <h2>{{ $periodStart->translatedFormat('F Y') }} · {{ $half === '1' ? '1 al 15' : '16 al '.$periodEnd->day }}</h2>
            <p>
                @if($periodClosed)
                    Quincena cerrada; puedes registrar los pagos.
                @else
                    Los pagos estarán disponibles al terminar el periodo.
                @endif
            </p>
        </div>

        <div class="stats-grid payroll-summary">
            <article class="stat-card"><span>Servicios realizados</span><strong>{{ \App\Support\Money::format($totalServices) }}</strong></article>
            <article class="stat-card stat-highlight"><span>Pagado o por pagar</span><strong>{{ \App\Support\Money::formatPrecise($totalPayable) }}</strong></article>
        </div>

        <div class="table-wrap" id="payments">
            <table>
                <thead><tr><th>Trabajador</th><th>Total de servicios</th><th>Comisión 50%</th><th>Estado / acción</th></tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>
                            {{ $row['worker']->name }}
                            @unless($row['worker']->active)<small class="row-note">Cuenta inactiva · historial conservado</small>@endunless
                        </td>
                        <td>{{ \App\Support\Money::format($row['service_total']) }}</td>
                        <td>{{ \App\Support\Money::formatPrecise($row['payment'] ? $row['payment']->amount : $row['commission_due']) }}</td>
                        <td>
                            @if($row['payment'])
                                <span class="payroll-status payroll-status-paid">Pagada</span>
                                <small class="row-note">{{ $row['payment']->paid_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</small>
                            @elseif($row['service_total'] <= 0)
                                <span class="payroll-status">Sin servicios</span>
                            @elseif(!$periodClosed)
                                <span class="payroll-status">Pendiente de cierre</span>
                            @else
                                <form method="post" action="{{ route('admin.payroll.pay', $row['worker']) }}">
                                    @csrf
                                    <input type="hidden" name="month" value="{{ $monthValue }}">
                                    <input type="hidden" name="half" value="{{ $half }}">
                                    <button class="text-button" type="submit">Registrar pago</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="4">No hay trabajadores activos ni servicios registrados en este periodo.</td></tr>
                @endforelse
                </tbody>
            </table>
            @include('dashboard.partials.pagination', ['paginator' => $rows])
        </div>
        <p class="payroll-note">Los servicios del administrador y las citas atendidas no generan comisión automáticamente. Solo cuentan registros manuales no archivados.</p>
    </section>
@endsection
