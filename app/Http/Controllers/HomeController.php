<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\User;
use App\Services\BookingAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(BookingAvailability $bookingAvailability): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $services = Service::query()
            ->where('active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();
        $workers = User::query()
            ->where('role', 'worker')
            ->where('active', true)
            ->with('specialties')
            ->orderBy('name')
            ->get();
        $bookableCategories = $workers
            ->flatMap(fn (User $worker) => $worker->specialties->pluck('category'))
            ->unique()
            ->values();

        $allStartTimes = $bookingAvailability->startTimes(true);
        $allEndTimes = $bookingAvailability->endTimes(true);
        $timeLabels = collect(array_unique(array_merge($allStartTimes, $allEndTimes)))
            ->mapWithKeys(fn (string $time): array => [$time => $bookingAvailability->label($time)]);

        return view('public.home', [
            'categories' => $services->groupBy('category'),
            'services' => $services,
            'workers' => $workers,
            'bookableCategories' => $bookableCategories,
            'schedule' => $bookingAvailability->defaultSlot(),
            'startTimes' => $bookingAvailability->startTimes(),
            'endTimes' => $bookingAvailability->endTimes(),
            'allStartTimes' => $allStartTimes,
            'allEndTimes' => $allEndTimes,
            'timeLabels' => $timeLabels,
            'setupRequired' => User::query()->doesntExist(),
        ]);
    }
}
