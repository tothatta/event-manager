<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\ClientRepository;

trait SetsUpPassport
{
    protected function setUpPassport(): void
    {
        Artisan::call('passport:keys');

        $client = app(ClientRepository::class)->createPasswordGrantClient('Test', 'users');

        config(['auth.passport.password_client_id' => $client->getKey()]);
    }
}
