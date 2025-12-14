<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Request;

class LogAuthenticationActivity
{
    public function handle(object $event): void
    {
        $activity = activity();

        $properties = [
            'ip' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ];

        if ($event instanceof Login) {
            $activity->causedBy($event->user)
                ->withProperties($properties)
                ->event('login')
                ->log('User logged in');
        } elseif ($event instanceof Registered) {
            $activity->causedBy($event->user)
                ->withProperties($properties)
                ->event('registered')
                ->log('User registered');
        } elseif ($event instanceof Logout) {
            if ($event->user) {
                $activity->causedBy($event->user)
                    ->withProperties($properties)
                    ->event('logout')
                    ->log('User logged out');
            }
        } elseif ($event instanceof Failed) {
            // Log failed login using email provided
            $properties['email'] = $event->credentials['email'] ?? 'unknown';
            
            $activity->withProperties($properties)
                ->event('login_failed')
                ->log('Failed login attempt for ' . $properties['email']);
        }
    }
}
