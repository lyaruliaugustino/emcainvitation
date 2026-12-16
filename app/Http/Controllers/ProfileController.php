<?php

namespace App\Http\Controllers;

use App\Actions\ContinueHostRegistration;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Requests\CustomizePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use App\Support\ChosenInvitationTemplate;
use App\Support\ChosenSubscriptionPlan;
use App\Support\WorldLocations;
use App\UserContactDetailKind;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        if ($user->isLead()) {
            return view('profile.edit', [
                'user' => $user,
                'profileRequired' => ! $user->hasCompletedProfile(),
            ]);
        }

        if ($user->isSuperAdmin()) {
            $user->load('contactDetails');

            return view('profile.edit', [
                'user' => $user,
                'profileRequired' => false,
            ]);
        }

        $user->loadCount('events');
        $user->load('contactDetails');

        return view('profile.edit', [
            'user' => $user,
            'profileRequired' => ! $user->hasCompletedProfile(),
            'events' => $user->events()->with('package:id,name')->withCount('guests')->latest('event_date')->limit(10)->get(),
            'transactions' => $user->walletTransactions()->with(['event:id,public_id,title', 'recorder:id,name'])->latest()->paginate(10, ['*'], 'statement')->withQueryString(),
            'topUps' => $user->topUpRequests()->latest()->limit(8)->get(),
            'spent' => (int) -$user->walletTransactions()->where('amount', '<', 0)->sum('amount'),
            'toppedUp' => (int) $user->walletTransactions()->where('amount', '>', 0)->sum('amount'),
        ]);
    }

    public function update(
        UpdateProfileRequest $request,
        ContinueHostRegistration $continueHostRegistration,
        ChosenInvitationTemplate $chosenInvitationTemplate,
        ChosenSubscriptionPlan $chosenSubscriptionPlan,
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        if ($request->isAccountEdit()) {
            $validated = $request->safe()->only([
                'first_name',
                'last_name',
                'phone',
                'email',
            ]);
            $phoneChanged = $validated['phone'] !== $user->phone;
            $attributes = [
                ...$validated,
                'name' => trim($validated['first_name'].' '.$validated['last_name']),
            ];

            if ($request->filled('password')) {
                $attributes['password'] = $request->validated('password');
            }

            DB::transaction(function () use ($user, $request, $attributes, $phoneChanged): void {
                $user->update($attributes);

                if ($phoneChanged) {
                    $user->forceFill(['phone_verified_at' => null])->save();
                }

                $this->syncExtraContactDetails($user, $request);
            });

            return redirect()
                ->route('profile.edit')
                ->with('status', __('Your profile details have been saved.'));
        }

        $user->update([
            ...WorldLocations::normalize($request->validated()),
            'profile_completed_at' => now(),
        ]);

        if ($request->session()->get(ContinueHostRegistration::PendingSignIn)) {
            return $continueHostRegistration->afterProfile($request);
        }

        $next = $chosenSubscriptionPlan->subscriptionUrl($request)
            ?? $chosenInvitationTemplate->eventUrl($request);

        if ($next === null && $request->session()->pull(SessionController::OpenTemplatesAfterAuth)) {
            $next = route('template-library.index');
        }

        return redirect()
            ->to($next ?? route('dashboard'))
            ->with('status', __('Your profile details have been saved.'));
    }

    public function updatePassword(CustomizePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $user->forceFill([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ])->save();

        return redirect()
            ->route('dashboard')
            ->with('status', __('Your password is saved.'));
    }

    private function syncExtraContactDetails(User $user, UpdateProfileRequest $request): void
    {
        $remove = array_map(intval(...), $request->validated('remove_contact_details') ?? []);

        if ($remove !== []) {
            $user->contactDetails()->whereIn('id', $remove)->delete();
        }

        foreach ($request->validated('extra_phones') ?? [] as $phone) {
            if (! is_string($phone) || $phone === '' || $phone === $user->phone) {
                continue;
            }

            $user->contactDetails()->firstOrCreate([
                'kind' => UserContactDetailKind::Phone,
                'value' => $phone,
            ]);
        }

        $primaryEmail = mb_strtolower($user->email);

        foreach ($request->validated('extra_emails') ?? [] as $email) {
            if (! is_string($email) || $email === '' || $email === $primaryEmail) {
                continue;
            }

            $user->contactDetails()->firstOrCreate([
                'kind' => UserContactDetailKind::Email,
                'value' => $email,
            ]);
        }
    }
}
