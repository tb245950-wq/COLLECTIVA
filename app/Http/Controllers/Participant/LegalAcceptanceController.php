<?php

namespace App\Http\Controllers\Participant;

use App\Models\ParticipantConsent;
use App\Models\TermsAcceptance;
use App\Support\ApplicableLegalDocuments;
use App\Support\AuthenticatedDestination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class LegalAcceptanceController
{
    public function show(Request $request, ApplicableLegalDocuments $documents): Response|SymfonyResponse
    {
        $missing = $documents->missing($request->user());
        if (! $missing['privacy'] && ! $missing['terms']) {
            return AuthenticatedDestination::navigate($request, AuthenticatedDestination::pathFor($request->user()));
        }

        $current = $documents->current();

        return Inertia::render('participant/LegalAcceptance', [
            'missing' => $missing,
            'versions' => [
                'privacy' => $current['privacy']['version'] ?? null,
                'terms' => $current['terms']['version'] ?? null,
            ],
            'hashes' => [
                'privacy' => $current['privacy']['hash'] ?? null,
                'terms' => $current['terms']['hash'] ?? null,
            ],
        ]);
    }

    public function store(Request $request, ApplicableLegalDocuments $documents): SymfonyResponse
    {
        $user = $request->user();
        $missing = $documents->missing($user);
        if (! $missing['privacy'] && ! $missing['terms']) {
            return AuthenticatedDestination::navigate($request, AuthenticatedDestination::pathFor($request->user()));
        }

        $current = $documents->current();
        Validator::make($request->all(), [
            'privacy_acknowledged' => [$missing['privacy'] ? 'accepted' : 'prohibited'],
            'terms_accepted' => [$missing['terms'] ? 'accepted' : 'prohibited'],
            'privacy_version' => $missing['privacy'] ? ['required', Rule::in([$current['privacy']['version']])] : ['prohibited'],
            'privacy_hash' => $missing['privacy'] ? ['required', Rule::in([$current['privacy']['hash']])] : ['prohibited'],
            'terms_version' => $missing['terms'] ? ['required', Rule::in([$current['terms']['version']])] : ['prohibited'],
            'terms_hash' => $missing['terms'] ? ['required', Rule::in([$current['terms']['hash']])] : ['prohibited'],
        ])->validate();

        DB::transaction(function () use ($user, $missing, $current): void {
            if ($missing['privacy'] && $current['privacy'] !== null) {
                ParticipantConsent::query()->insertOrIgnore([
                    'user_id' => $user->id,
                    'privacy_policy_version' => $current['privacy']['version'],
                    'content_sha256' => $current['privacy']['hash'],
                    'accepted_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            if ($missing['terms'] && $current['terms'] !== null) {
                TermsAcceptance::query()->insertOrIgnore([
                    'user_id' => $user->id,
                    'terms_version' => $current['terms']['version'],
                    'content_sha256' => $current['terms']['hash'],
                    'accepted_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return AuthenticatedDestination::navigate($request, AuthenticatedDestination::pathFor($user));
    }
}
