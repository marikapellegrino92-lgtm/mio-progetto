<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentPaymentController extends Controller
{
    /**
     * Registra il pagamento: l'appuntamento diventa "Completato".
     */
    public function update(Request $request, Appointment $appointment)
    {
        $isPricedPerGram = $appointment->service->isPricedPerGram();

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Appointment::PAYMENT_METHODS))],
            'grams' => [Rule::requiredIf($isPricedPerGram), 'nullable', 'numeric', 'gt:0', 'max:10000'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ], [
            'payment_method.required' => 'Scegli contanti o bancomat.',
            'payment_method.in' => 'Scegli contanti o bancomat.',
            'grams.required' => 'Indica quanti grammi sono stati usati.',
            'grams.*' => 'Indica un numero di grammi valido.',
            'amount.*' => 'Indica un importo valido.',
        ]);

        $amount = $isPricedPerGram
            ? round((float) $validated['grams'] * (float) $appointment->service->price, 2)
            : (float) ($validated['amount'] ?? $appointment->service->price);

        $appointment->update([
            'payment_method' => $validated['payment_method'],
            'paid_at' => now(),
            'amount' => $amount,
            'status' => Appointment::STATUS_COMPLETED,
        ]);

        $formattedAmount = '€ '.number_format($amount, 2, ',', '.');

        return back()->with('success', "Pagamento di {$appointment->customer->name} registrato: {$formattedAmount} in {$appointment->paymentMethodLabel()}.");
    }

    /**
     * Annulla un pagamento registrato per errore: l'appuntamento torna "Confermato".
     */
    public function destroy(Appointment $appointment)
    {
        $appointment->update([
            'payment_method' => null,
            'paid_at' => null,
            'amount' => null,
            'status' => Appointment::STATUS_CONFIRMED,
        ]);

        return back()->with('success', "Pagamento di {$appointment->customer->name} annullato.");
    }
}
