<?php

namespace App\Providers;

use App\Events\RendezVousDeplace;
use App\Events\RendezVousValide;
use App\Listeners\NotifierChangementsRendezVous;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /** @var array<class-string, list<class-string>> */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        RendezVousValide::class => [
            NotifierChangementsRendezVous::class.'@valide',
        ],
        RendezVousDeplace::class => [
            NotifierChangementsRendezVous::class.'@deplace',
        ],
    ];

    public function boot(): void
    {
        //
    }
}
