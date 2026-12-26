<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_visiting_root_sees_landing_page(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Aplika');
        $response->assertSee('Portal Sekolah');
        $response->assertSee('wa.me/6288980043860');
    }

    public function test_login_page_renders_aplika_branding(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Aplika');
        $response->assertSee('Email / NIS');
        $response->assertSee('noindex, nofollow', false);
    }
}
