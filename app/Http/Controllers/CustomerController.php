<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));

        $customers = Customer::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->withCount('appointments')
            ->withMax('appointments', 'date')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    public function create()
    {
        return view('customers.create', ['customer' => new Customer]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validateCustomer($request));

        return redirect()->route('customers.show', $customer)->with('success', 'Cliente aggiunto.');
    }

    public function show(Customer $customer)
    {
        $appointments = $customer->appointments()
            ->with(['staff', 'service'])
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->get();

        $completedAppointments = $appointments->where('status', 'Completato');

        return view('customers.show', [
            'customer' => $customer,
            'appointments' => $appointments,
            'totalSpent' => (float) $completedAppointments->sum(fn ($appointment) => $appointment->chargedAmount() ?? 0),
            'completedCount' => $completedAppointments->count(),
        ]);
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validateCustomer($request));

        return redirect()->route('customers.show', $customer)->with('success', 'Dati del cliente aggiornati.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();

        return redirect()->route('customers.index')->with('success', "{$customer->name} è stato archiviato.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCustomer(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'avatar_color' => ['required', 'hex_color'],
        ], [
            'required' => 'Questo campo è obbligatorio.',
            'max' => 'Il testo è troppo lungo (massimo :max caratteri).',
            'email' => 'Inserisci un indirizzo email valido.',
            'hex_color' => 'Scegli un colore valido.',
        ]);
    }
}
