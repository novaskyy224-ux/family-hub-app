<?php

namespace App\Services;

use App\Models\Family;
use App\Models\FamilyInvitation;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FamilyInvitationService
{
    /**
     * Create a new family invitation.
     *
     * @return array{invitation: FamilyInvitation, token: string}
     */
    public function invite(
        Family $family,
        User $inviter,
        string $email
    ): array {
        Gate::forUser($inviter)->authorize('invite', $family);

        $email = Str::lower(trim($email));

        return DB::transaction(function () use (
            $family,
            $inviter,
            $email
        ) {
            Family::query()
                ->whereKey($family->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existingMember = FamilyMember::query()
                ->where('family_id', $family->id)
                ->whereHas('user', function ($query) use ($email) {
                    $query->whereRaw('LOWER(email) = ?', [$email]);
                })
                ->exists();

            if ($existingMember) {
                throw ValidationException::withMessages([
                    'email' => 'Pengguna tersebut sudah menjadi anggota keluarga ini.',
                ]);
            }

            FamilyInvitation::query()
                ->where('family_id', $family->id)
                ->whereRaw('LOWER(email) = ?', [$email])
                ->where('status', 'pending')
                ->lockForUpdate()
                ->update([
                    'status' => 'revoked',
                ]);

            $plainToken = Str::random(64);

            $invitation = FamilyInvitation::create([
                'family_id' => $family->id,
                'invited_by' => $inviter->id,
                'email' => $email,
                'token_hash' => Hash::make($plainToken),
                'status' => 'pending',
                'expires_at' => now()->addDays(7),
            ]);

            return [
                'invitation' => $invitation,
                'token' => $plainToken,
            ];
        });
    }

    /**
     * Accept a family invitation.
     */
    public function accept(string $token, User $user): FamilyInvitation
    {
        return DB::transaction(function () use ($token, $user) {
            $invitations = FamilyInvitation::query()
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->get();

            $invitation = $invitations->first(
                fn (FamilyInvitation $candidate) => Hash::check($token, $candidate->token_hash)
            );

            if (! $invitation) {
                throw ValidationException::withMessages([
                    'invitation' => 'Undangan tidak valid, sudah kedaluwarsa, atau telah digunakan.',
                ]);
            }

            if (Str::lower($user->email) !== Str::lower($invitation->email)) {
                throw new AuthorizationException(
                    'Email akun Anda tidak sesuai dengan email undangan.'
                );
            }

            $existingMember = FamilyMember::query()
                ->where('family_id', $invitation->family_id)
                ->where('user_id', $user->id)
                ->exists();

            if ($existingMember) {
                throw ValidationException::withMessages([
                    'invitation' => 'Anda sudah menjadi anggota keluarga ini.',
                ]);
            }

            FamilyMember::create([
                'family_id' => $invitation->family_id,
                'user_id' => $user->id,
                'role' => 'member',
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $invitation->update([
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            return $invitation->load('family');
        });
    }

    /**
     * Find a valid pending invitation using its plain token.
     */
    public function findValidInvitation(string $token): ?FamilyInvitation
    {
        $invitations = FamilyInvitation::query()
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->with(['family', 'inviter'])
            ->get();

        return $invitations->first(
            fn (FamilyInvitation $invitation) => Hash::check($token, $invitation->token_hash)
        );
    }
}
