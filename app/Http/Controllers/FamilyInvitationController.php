<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFamilyInvitationRequest;
use App\Models\Family;
use App\Notifications\FamilyInvitationNotification;
use App\Services\FamilyInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;

class FamilyInvitationController extends Controller
{
    public function store(
        StoreFamilyInvitationRequest $request,
        Family $family,
        FamilyInvitationService $invitationService
    ): RedirectResponse {
        $result = $invitationService->invite(
            $family,
            $request->user(),
            $request->validated('email')
        );

        Notification::route('mail', $result['invitation']->email)
            ->notify(
                new FamilyInvitationNotification(
                    $result['invitation']->load(['family', 'inviter']),
                    $result['token']
                )
            );

        return back()->with(
            'success',
            'Undangan berhasil dibuat dan notifikasi email telah diproses.'
        );
    }
}
