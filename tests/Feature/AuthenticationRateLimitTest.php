<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_endpoint_is_rate_limited_after_five_failed_attempts(): void
    {
        RateLimiter::clear('127.0.0.1');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->post('/login', [
                'username' => 'missing-account',
                'password' => 'incorrect-password',
            ]);

            $response->assertRedirect('/login');
        }

        $this->post('/login', [
            'username' => 'missing-account',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }
}
