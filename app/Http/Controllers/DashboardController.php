<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $memberships = auth()->user()
            ->familyMemberships()
            ->with([
                'family.members' => fn ($query) => $query
                    ->where('status', 'active')
                    ->with('user'),
            ])
            ->where('status', 'active')
            ->latest()
            ->get();

        return view('dashboard', compact('memberships'));
    }
}
