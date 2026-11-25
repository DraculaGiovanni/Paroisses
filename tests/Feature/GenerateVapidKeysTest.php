<?php

namespace Tests\Feature;

use Tests\TestCase;

class GenerateVapidKeysTest extends TestCase
{
    public function test_generates_a_vapid_key_pair_for_configuration(): void
    {
        $this->artisan('webpush:keys')
            ->expectsOutputToContain('WEBPUSH_VAPID_PUBLIC_KEY=')
            ->expectsOutputToContain('WEBPUSH_VAPID_PRIVATE_KEY=')
            ->assertSuccessful();
    }
}
