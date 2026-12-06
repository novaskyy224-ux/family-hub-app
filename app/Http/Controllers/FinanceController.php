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

        $restrictToOwnTransactions =
            $family->finance_visibility === 'admin_only'
            && ! in_array($membership->role, ['owner', 'admin'], true);

        $visibleTransactions = $family->transactions()
            ->when(
                $restrictToOwnTransactions,
                fn ($query) => $query->where('created_by', $user->id)
            );

        // Calculate totals using the same visibility rules as transaction history.
        $financeSummary = (clone $visibleTransactions)
            ->selectRaw(
                '
                    COALESCE(SUM(
                        CASE WHEN type = ? THEN amount ELSE 0 END
                    ), 0) AS total_income,

                    COALESCE(SUM(
                        CASE WHEN type = ? THEN amount ELSE 0 END
                    ), 0) AS total_expense,

                    COALESCE(SUM(
                        CASE
                            WHEN type = ? THEN amount
                            WHEN type = ? THEN -amount
                            ELSE 0
                        END
                    ), 0) AS net_balance
                ',
                ['income', 'expense', 'income', 'expense']
            )
            ->first();

        $transactions = (clone $visibleTransactions)
            ->with(['category', 'creator'])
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
            'categories',
            'financeSummary'
        ));
    }
}
