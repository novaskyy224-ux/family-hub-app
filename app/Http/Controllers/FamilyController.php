<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFamilyRequest;
use App\Models\Family;
use App\Services\FamilyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FamilyController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Family::class);

        return view('families.create');
    }

    public function store(
        StoreFamilyRequest $request,
        FamilyService $familyService
    ): RedirectResponse {
        Gate::authorize('create', Family::class);

        $familyService->create(
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('dashboard')
            ->with('success', 'Workspace keluarga berhasil dibuat.');
    }
}
