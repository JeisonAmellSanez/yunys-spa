<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\BookingAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BookingAvailability $bookingAvailability): View
    {
        $user = $request->user();
        $workLogDefault = CarbonImmutable::now(config('app.timezone'));
        $workLogDefaultDate = $workLogDefault->format('Y-m-d');
        $workLogDefaultTime = $workLogDefault->format('H:i');
        $appointmentSchedule = $bookingAvailability->defaultSlot();
        $appointmentStartTimes = $bookingAvailability->startTimes(true);
        $appointmentEndTimes = $bookingAvailability->endTimes(true);
        $workLogTimeSlots = array_values(array_unique(array_merge(
            $appointmentStartTimes,
            $appointmentEndTimes,
            [$workLogDefaultTime]
        )));
        sort($workLogTimeSlots);
        $timeLabels = collect($workLogTimeSlots)
            ->mapWithKeys(fn (string $time): array => [$time => $bookingAvailability->label($time)]);
        $period = in_array($request->query('period'), ['day', 'week', 'month'], true)
            ? $request->query('period')
            : 'month';
        $today = CarbonImmutable::today(config('app.timezone'));
        [$rangeStart, $rangeEnd] = match ($period) {
            'day' => [$today, $today->addDay()],
            'week' => [$today->startOfWeek(), $today->startOfWeek()->addWeek()],
            default => [$today->startOfMonth(), $today->startOfMonth()->addMonth()],
        };

        $workQuery = WorkLog::query()
            ->where('happened_at', '>=', $rangeStart)
            ->where('happened_at', '<', $rangeEnd);
        if (! $user->isAdmin()) {
            $workQuery->where('user_id', $user->id);
        }

        $summary = [
            'total' => (clone $workQuery)->count(),
            'revenue' => (clone $workQuery)->sum('amount'),
        ];
        $workRows = $workQuery
            ->with(['user', 'service'])
            ->orderByDesc('happened_at')
            ->paginate(10, ['*'], 'records_page')
            ->withQueryString()
            ->fragment('records');

        $monthValue = $request->query('month');
        if (! is_string($monthValue)) {
            $monthValue = now(config('app.timezone'))->format('Y-m');
        }
        $monthParts = preg_match('/^(\\d{4})-(\\d{2})$/', (string) $monthValue, $matches)
            ? [(int) $matches[1], (int) $matches[2]]
            : null;
        $monthStart = $monthParts && checkdate($monthParts[1], 1, $monthParts[0])
            ? CarbonImmutable::create($monthParts[0], $monthParts[1], 1, 0, 0, 0, config('app.timezone'))
            : false;
        if (! $monthStart || $monthStart->format('Y-m') !== $monthValue) {
            $monthStart = CarbonImmutable::now(config('app.timezone'))->startOfMonth();
            $monthValue = $monthStart->format('Y-m');
        }
        $monthEnd = $monthStart->addMonth();

        $calendarWorkQuery = WorkLog::query()
            ->with('user')
            ->where('happened_at', '>=', $monthStart)
            ->where('happened_at', '<', $monthEnd);
        $calendarAppointmentQuery = Appointment::query()
            ->with('user')
            ->where('starts_at', '>=', $monthStart)
            ->where('starts_at', '<', $monthEnd);
        if (! $user->isAdmin()) {
            $calendarWorkQuery->where('user_id', $user->id);
            $calendarAppointmentQuery->where('user_id', $user->id);
        }

        $workEvents = $calendarWorkQuery->get()->map(fn (WorkLog $log): array => [
            'event_at' => $log->happened_at,
            'title' => $log->service_name,
            'worker_name' => $log->user->name,
            'event_type' => 'work',
            'client_name' => null,
        ]);
        $appointmentEvents = $calendarAppointmentQuery->get()->map(fn (Appointment $appointment): array => [
            'event_at' => $appointment->starts_at,
            'title' => $appointment->service_name,
            'worker_name' => $appointment->user->name,
            'event_type' => $appointment->status,
            'client_name' => $appointment->client_name,
        ]);
        $eventsByDay = $workEvents
            ->concat($appointmentEvents)
            ->sortBy(fn (array $event) => $event['event_at'])
            ->groupBy(fn (array $event) => $event['event_at']->day);

        $appointmentsQuery = Appointment::query()
            ->with(['user', 'service'])
            ->where('starts_at', '>=', $today->subDays(30))
            ->where(function ($query) use ($today, $user): void {
                $query->where('starts_at', '<', $today->addDays(60));
                if ($user->isAdmin()) {
                    $query->orWhere('status', 'pending');
                }
            });
        if (! $user->isAdmin()) {
            $appointmentsQuery->where('user_id', $user->id);
        }
        $pendingCount = (clone $appointmentsQuery)->where('status', 'pending')->count();
        $scheduledCount = (clone $appointmentsQuery)
            ->where('status', 'scheduled')
            ->where('starts_at', '>', now(config('app.timezone')))
            ->count();
        $appointments = $appointmentsQuery
            ->orderBy('starts_at')
            ->paginate(10, ['*'], 'appointments_page')
            ->withQueryString()
            ->fragment('agenda-list');

        $users = collect();
        $workers = collect();
        $activeWorkers = collect();
        $activeServices = Service::query()
            ->where('active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();
        $services = $activeServices;
        $serviceCategories = collect();
        if ($user->isAdmin()) {
            $users = User::query()->with('specialties')->orderBy('role')->orderBy('name')->get();
            $workers = User::query()->where('role', 'worker')->with('specialties')->orderBy('name')->get();
            $activeWorkers = $workers->where('active', true)->values();
            $services = Service::query()->orderBy('category')->orderBy('name')->get();
            $serviceCategories = Service::query()
                ->where('active', true)
                ->distinct()
                ->orderBy('category')
                ->pluck('category');
        }

        $calendarDays = range(1, $monthStart->daysInMonth);

        return view('dashboard.index', compact(
            'user',
            'period',
            'today',
            'rangeStart',
            'rangeEnd',
            'summary',
            'workRows',
            'pendingCount',
            'scheduledCount',
            'monthStart',
            'monthEnd',
            'monthValue',
            'eventsByDay',
            'calendarDays',
            'appointments',
            'users',
            'workers',
            'activeWorkers',
            'appointmentSchedule',
            'appointmentStartTimes',
            'appointmentEndTimes',
            'workLogTimeSlots',
            'workLogDefaultDate',
            'workLogDefaultTime',
            'timeLabels',
            'services',
            'activeServices',
            'serviceCategories',
        ))->with([
            'calendarFirstWeekday' => $monthStart->dayOfWeekIso,
            'monthPrevious' => $monthStart->subMonth()->format('Y-m'),
            'monthNext' => $monthEnd->format('Y-m'),
        ]);
    }
}
