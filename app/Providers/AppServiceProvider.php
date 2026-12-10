<?php

namespace App\Providers;

use App\Events\DocumentApproved;
use App\Events\DocumentUploaded;
use App\Events\DocumentRejected;
use App\Events\LeadCreated;
use App\Events\OrderDecisionRecorded;
use App\Events\OrderSubmitted;
use App\Listeners\NotifyDocumentActivity;
use App\Listeners\NotifyLeadAssigned;
use App\Listeners\NotifyOrderDecision;
use App\Listeners\NotifyOrderSubmitted;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(OrderSubmitted::class, NotifyOrderSubmitted::class);
        Event::listen(LeadCreated::class, NotifyLeadAssigned::class);
        Event::listen(OrderDecisionRecorded::class, NotifyOrderDecision::class);
        Event::listen(DocumentUploaded::class, NotifyDocumentActivity::class);
        Event::listen(DocumentApproved::class, NotifyDocumentActivity::class);
        Event::listen(DocumentRejected::class, NotifyDocumentActivity::class);

        RateLimiter::for('login', function (Request $request) {
            $key = Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip());

            return Limit::perMinute(5)->by($key);
        });
    }
}
