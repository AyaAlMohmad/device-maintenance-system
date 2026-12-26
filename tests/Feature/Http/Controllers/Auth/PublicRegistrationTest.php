<?php

namespace Tests\Feature\Http\Controllers\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_cannot_register(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Sara',
            'email' => 'sara@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertNotFound();

        $this->assertDatabaseCount('users', 0);
    }
}
