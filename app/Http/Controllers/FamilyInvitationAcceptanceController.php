<?php

namespace App\Http\Controllers;

use App\Services\FamilyInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FamilyInvitationAcceptanceController extends Controller
{
    public function show(
        string $token,
        Request $request,
        FamilyInvitationService $invitationService
    ): View {
        $invitation = $invitationService->findValidInvitation($token);

        abort_unless($invitation, 404);

        abort_unless(
            strtolower($request->user()->email) === strtolower($invitation->email),
            403,
            'Email akun Anda tidak sesuai dengan email undangan.'
        );

        return view('invitations.show', compact('invitation', 'token'));
    }

    public function accept(
        string $token,
        Request $request,
        FamilyInvitationService $invitationService
    ): RedirectResponse {
        $invitation = $invitationService->accept(
            $token,
            $request->user()
        );

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                "Berhasil bergabung dengan {$invitation->family->name}."
            );
    }
}
