<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginCodeAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_authenticate_with_login_code_and_password(): void
    {
        $user = User::query()->create([
            'full_name' => 'Admin User',
            'role' => 'admin',
            'login_code' => '1483',
            'password' => Hash::make('secret-pass'),
        ]);

        $response = $this->postJson('/login', [
            'login_code' => '1483',
            'password' => 'secret-pass',
        ]);

        $response->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_authenticate_with_invalid_password(): void
    {
        User::query()->create([
            'full_name' => 'Admin User',
            'role' => 'admin',
            'login_code' => '1483',
            'password' => Hash::make('secret-pass'),
        ]);

        $response = $this->from('/login')->postJson('/login', [
            'login_code' => '1483',
            'password' => 'wrong-pass',
        ]);

        $response->assertStatus(422);
        $this->assertGuest();
    }
}