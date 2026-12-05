<?php

namespace App\Http\Controllers;

use App\Models\Family;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FinanceController extends Controller
{
    /**
     * Display the finance page for a family.
     */
    public function index(Request $request, Family $family): View
    {
        Gate::authorize('view', $family);

        $user = $request->user();

        $membership = $user->familyMemberships()
            ->where('family_id', $family->id)
            ->where('status', 'active')
            ->firstOrFail();

        $transactions = $family->transactions()
            ->with(['category', 'creator'])
            ->when(
                $family->finance_visibility === 'admin_only'
                    && ! in_array($membership->role, ['owner', 'admin'], true),
                fn ($query) => $query->where('created_by', $user->id)
            )
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(10);

        $categories = $family->financeCategories()
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('finance.index', compact(
            'family',
            'membership',
            'transactions',
            'categories'
        ));
    }
}
