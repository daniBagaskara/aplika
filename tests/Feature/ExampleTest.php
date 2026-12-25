<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_visiting_root_is_redirected_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_login_page_renders_aplika_branding(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Aplika');
        $response->assertSee('Email / NIS');
    }
}
