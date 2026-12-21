<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_a_guest_is_redirected_to_login_from_the_home_route(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }
}
