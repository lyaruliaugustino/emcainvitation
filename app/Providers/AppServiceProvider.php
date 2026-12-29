<?php

namespace App\Providers;

use App\Contracts\ContentModerator;
use App\Jobs\SendGuestSms;
use App\Models\DemoRequest;
use App\Models\EventCategory;
use App\Models\InvitationTemplate;
use App\Models\Package;
use App\Models\TopUpRequest;
use App\Payments\ManualPaymentGateway;
use App\Payments\PaymentGateway;
use App\Payments\SimulatedPaymentGateway;
use App\Rules\ContainsUppercaseLetter;
use App\Support\ChosenInvitationTemplate;
use App\Support\EventCategoryRegistry;
use App\Support\WordListContentModerator;
use App\TopUpStatus;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(EventCategoryRegistry::class);

        $this->app->bind(PaymentGateway::class, function (): PaymentGateway {
            return match ((string) config('emca.payments.provider', 'manual')) {
                'simulated' => new SimulatedPaymentGateway,
                default => new ManualPaymentGateway,
            };
        });

        $this->app->bind(ContentModerator::class, WordListContentModerator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        if ($this->app->environment('local') && ! $this->app->runningInConsole()) {
            $root = request()->getSchemeAndHttpHost();

            if (str_starts_with((string) request()->header('x-forwarded-proto'), 'https')) {
                $root = preg_replace('#^http:#', 'https:', $root) ?? $root;
            }

            URL::forceRootUrl($root);
        }

        Password::defaults(fn (): Password => Password::min(9)
            ->numbers()
            ->symbols()
            ->rules([new ContainsUppercaseLetter]));

        Paginator::useTailwind();

        RateLimiter::for(SendGuestSms::RateLimiter, fn (): Limit => Limit::perMinute(max(1, (int) config('services.sms.per_minute'))));

        RateLimiter::for('invitations-rsvp', function ($request): Limit {
            return Limit::perMinute(max(1, (int) config('events.public_rate_limits.rsvp_per_minute', 20)))
                ->by($request->ip());
        });

        RateLimiter::for('invitations-guestbook', function ($request): Limit {
            return Limit::perMinute(max(1, (int) config('events.public_rate_limits.guestbook_per_minute', 10)))
                ->by($request->ip().'|'.(string) $request->route('token'));
        });

        View::composer('events.partials.create-modal', function ($view): void {
            $user = request()->user();
            $selectedTemplate = (int) (request()->old('invitation_template_id')
                ?: app(ChosenInvitationTemplate::class)->id(request())
                ?: 0);
            $templates = collect();

            if ($selectedTemplate > 0) {
                $template = InvitationTemplate::query()
                    ->when(
                        $user && ! $user->isSuperAdmin(),
                        fn ($query) => $query->visibleToHost($user),
                        fn ($query) => $query->catalog(),
                    )
                    ->find($selectedTemplate);

                if ($template instanceof InvitationTemplate) {
                    $templates = collect([$template]);
                }
            }

            $view->with([
                'templates' => $templates,
                'types' => EventCategory::options(),
                'selectedTemplate' => $templates->first()?->id,
                'packages' => Package::query()->active()->orderBy('price')->get(),
            ]);
        });

        View::composer('layouts.admin', function ($view): void {
            $pending = TopUpRequest::query()->where('status', TopUpStatus::Pending);

            $view->with([
                'adminPendingTopUpCount' => (clone $pending)->count(),
                'adminPendingTopUps' => (clone $pending)->with('user:id,public_id,name')->latest()->limit(6)->get(),
                'adminNewDemos' => DemoRequest::query()->where('created_at', '>=', now()->subDays(7))->count(),
            ]);
        });
    }
}
