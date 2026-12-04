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
                ->where('status', '!=', 'removed')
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
        // Find the invitation candidate using its hashed token.
        $invitations = FamilyInvitation::query()
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->get();

        $candidate = $invitations->first(
            fn (FamilyInvitation $invitation) => Hash::check(
                $token,
                $invitation->token_hash
            )
        );

        if (! $candidate) {
            throw ValidationException::withMessages([
                'invitation' => 'Undangan tidak valid, sudah kedaluwarsa, atau telah digunakan.',
            ]);
        }

        return DB::transaction(function () use ($candidate, $token, $user) {
            // Lock family first to keep invitation operations consistent.
            Family::query()
                ->whereKey($candidate->family_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Reload and lock the invitation to prevent reuse.
            $invitation = FamilyInvitation::query()
                ->whereKey($candidate->id)
                ->lockForUpdate()
                ->first();

            if (
                ! $invitation
                || $invitation->status !== 'pending'
                || $invitation->expires_at->lte(now())
                || ! Hash::check($token, $invitation->token_hash)
            ) {
                throw ValidationException::withMessages([
                    'invitation' => 'Undangan tidak valid, sudah kedaluwarsa, atau telah digunakan.',
                ]);
            }

            if (Str::lower($user->email) !== Str::lower($invitation->email)) {
                throw new AuthorizationException(
                    'Email akun Anda tidak sesuai dengan email undangan.'
                );
            }

            // Find and lock the user's existing membership.
            $existingMember = FamilyMember::query()
                ->where('family_id', $invitation->family_id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existingMember && $existingMember->status !== 'removed') {
                throw ValidationException::withMessages([
                    'invitation' => 'Anda sudah menjadi anggota keluarga ini.',
                ]);
            }

            if ($existingMember) {
                // Reactivate the previous membership.
                $existingMember->update([
                    'role' => 'member',
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            } else {
                // Create a new membership for a first-time member.
                FamilyMember::create([
                    'family_id' => $invitation->family_id,
                    'user_id' => $user->id,
                    'role' => 'member',
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            }

            // Mark the invitation as accepted.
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
            fn (FamilyInvitation $invitation) => Hash::check(
                $token,
                $invitation->token_hash
            )
        );
    }
}
