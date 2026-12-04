<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateFamilyMemberRoleRequest;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Services\FamilyMemberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class FamilyMemberController extends Controller
{
    public function remove(
        Family $family,
        FamilyMember $member,
        FamilyMemberService $memberService
    ): RedirectResponse {
        Gate::authorize('view', $family);

        $memberService->removeMember(
            $family,
            request()->user(),
            $member
        );

        return redirect()
            ->route('dashboard')
            ->with('success', 'Anggota berhasil dikeluarkan dari workspace keluarga.');
    }

    public function updateRole(
        UpdateFamilyMemberRoleRequest $request,
        Family $family,
        FamilyMember $member,
        FamilyMemberService $memberService
    ): RedirectResponse {
        Gate::authorize('view', $family);

        $memberService->changeRole(
            $family,
            $request->user(),
            $member,
            $request->validated('role')
        );

        return redirect()
            ->route('dashboard')
            ->with('success', 'Role anggota berhasil diperbarui.');
    }
}
