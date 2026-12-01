<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    public function test_administration_requires_sign_in(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/templates')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('Đăng nhập quản trị');
    }
}
