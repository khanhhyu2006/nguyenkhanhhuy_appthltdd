<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_administration_requires_sign_in(): void
    {
        $this->get('/')->assertRedirect(route('rentals.index'));
        $this->get('/rentals')->assertRedirect(route('login'));
        $this->get('/templates')->assertNotFound();
        $this->get('/login')->assertOk()->assertSee('Đăng nhập quản trị');
    }
}
