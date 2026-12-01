<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Staff;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::orderBy('category')->orderBy('price')->orderBy('name')->get();
        $staff = Staff::with('services')->orderBy('name')->get();

        return view('services.index', [
            'servicesByCategory' => $services->groupBy('category'),
            'serviceCount' => $services->count(),
            // Per ogni servizio, i collaboratori che possono eseguirlo.
            'staffByService' => $services->mapWithKeys(fn (Service $service) => [
                $service->id => $staff->filter(fn (Staff $person) => $person->canPerform($service))->values(),
            ]),
        ]);
    }
}
