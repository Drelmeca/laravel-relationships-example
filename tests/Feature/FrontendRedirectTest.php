<?php

namespace Tests\Feature;

use Tests\TestCase;

class FrontendRedirectTest extends TestCase
{
    public function test_guest_can_view_the_react_native_welcome_page(): void
    {
        $response = $this->get('/welcome');

        $response->assertOk();
        $response->assertSee('id="react-native-app"', false);
        $response->assertSee('data-login-url="'.route('login').'"', false);
        $response->assertSee('data-register-url="'.route('register').'"', false);
    }

    public function test_guest_is_redirected_to_the_login_route(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }
}
