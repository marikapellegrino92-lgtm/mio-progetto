<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StatisticsController extends Controller
{
    /** Stato che conta come incassato. */
    private const COMPLETED = 'Completato';

    /** Quanti mesi mostra il grafico dell'andamento. */
    private const TREND_MONTHS = 12;

    public function index(Request $request)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = $request->filled('month')
            ? Carbon::createFromFormat('!Y-m', $request->query('month'))
            : today()->startOfMonth();

        $trendStart = $month->copy()->subMonths(self::TREND_MONTHS - 1)->startOfMonth();

        $completedAppointments = Appointment::with('service')
            ->where('status', self::COMPLETED)
            ->whereDate('date', '>=', $trendStart)
            ->whereDate('date', '<=', $month->copy()->endOfMonth())
            ->get();

        $revenueOf = fn ($appointments) => (float) $appointments->sum(fn ($appointment) => $appointment->chargedAmount() ?? 0);
        $byMonth = $completedAppointments->groupBy(fn ($appointment) => $appointment->date->format('Y-m'));

        $trend = collect(range(0, self::TREND_MONTHS - 1))->map(function (int $offset) use ($trendStart, $byMonth, $revenueOf) {
            $monthStart = $trendStart->copy()->addMonths($offset);
            $appointments = $byMonth->get($monthStart->format('Y-m'), collect());

            return [
                'key' => $monthStart->format('Y-m'),
                'label' => $monthStart->translatedFormat('M'),
                'fullLabel' => ucfirst($monthStart->translatedFormat('F Y')),
                'revenue' => $revenueOf($appointments),
                'count' => $appointments->count(),
            ];
        });

        $monthAppointments = $byMonth->get($month->format('Y-m'), collect());
        $monthRevenue = $revenueOf($monthAppointments);
        $previousRevenue = $trend->firstWhere('key', $month->copy()->subMonth()->format('Y-m'))['revenue'] ?? 0.0;

        $staffRows = Staff::orderBy('name')->get()->map(function (Staff $person) use ($monthAppointments, $monthRevenue, $revenueOf) {
            $appointments = $monthAppointments->where('staff_id', $person->id);
            $revenue = $revenueOf($appointments);

            return [
                'staff' => $person,
                'revenue' => $revenue,
                'count' => $appointments->count(),
                'average' => $appointments->isEmpty() ? null : $revenue / $appointments->count(),
                'share' => $monthRevenue > 0 ? $revenue / $monthRevenue * 100 : 0.0,
            ];
        })->sortByDesc('revenue')->values();

        return view('statistics.index', [
            'month' => $month,
            'monthRevenue' => $monthRevenue,
            'monthCount' => $monthAppointments->count(),
            'averageTicket' => $monthAppointments->isEmpty() ? null : $monthRevenue / $monthAppointments->count(),
            'changeFromPreviousMonth' => $previousRevenue > 0 ? ($monthRevenue - $previousRevenue) / $previousRevenue * 100 : null,
            'trend' => $trend,
            'trendMax' => $this->niceCeiling($trend->max('revenue')),
            'staffRows' => $staffRows,
            'staffMax' => max($staffRows->max('revenue'), 1),
        ]);
    }

    /**
     * Arrotonda verso l'alto a un valore "tondo" (1, 2, 2.5, 5 × 10^n) per la scala del grafico.
     */
    private function niceCeiling(float $value): float
    {
        if ($value <= 0) {
            return 100;
        }

        $magnitude = 10 ** floor(log10($value));

        foreach ([1, 2, 2.5, 5, 10] as $step) {
            if ($value <= $step * $magnitude) {
                return $step * $magnitude;
            }
        }

        return 10 * $magnitude;
    }
}
