<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Staff;

class StaffController extends Controller
{
    public function index()
    {
        $staff = Staff::query()
            ->with('services')
            ->withCount([
                'appointments',
                'appointments as today_appointments_count' => fn ($query) => $query->whereDate('date', today()),
            ])
            ->orderBy('name')
            ->get();

        return view('staff.index', [
            'staff' => $staff,
            'allServices' => Service::orderBy('category')->orderBy('name')->get(),
        ]);
    }
}
