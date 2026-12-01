<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CashRegisterController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $date = $request->filled('date') ? Carbon::createFromFormat('!Y-m-d', $request->query('date')) : today();

        $appointments = Appointment::with(['customer', 'staff', 'service'])
            ->whereDate('date', $date)
            ->orderBy('time')
            ->get();

        $paid = $appointments->filter->isPaid();
        $totalOf = fn ($appointments) => (float) $appointments->sum(fn ($appointment) => $appointment->chargedAmount() ?? 0);

        $totalsByMethod = collect(Appointment::PAYMENT_METHODS)->map(function (string $label, string $method) use ($paid, $totalOf) {
            $appointments = $paid->where('payment_method', $method);

            return ['label' => $label, 'total' => $totalOf($appointments), 'count' => $appointments->count()];
        });

        $toCollect = $appointments->reject->isPaid();

        return view('cash-register.index', [
            'date' => $date,
            'appointments' => $appointments,
            'totalsByMethod' => $totalsByMethod,
            'paidTotal' => $totalOf($paid),
            'paidCount' => $paid->count(),
            'toCollectTotal' => $totalOf($toCollect),
            'toCollectCount' => $toCollect->count(),
        ]);
    }
}
