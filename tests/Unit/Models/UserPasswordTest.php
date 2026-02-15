<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserPasswordTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function password_is_hashed_when_creating_user()
    {
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make('password123'),
        ]);

        $this->assertNotEquals('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    /** @test */
    public function password_attribute_is_hidden_in_json()
    {
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make('password123'),
        ]);

        $json = $user->toArray();

        $this->assertArrayNotHasKey('password', $json);
    }

    /** @test */
    public function remember_token_is_hidden_in_json()
    {
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make('password123'),
        ]);

        $json = $user->toArray();

        $this->assertArrayNotHasKey('remember_token', $json);
    }

    /** @test */
    public function can_verify_correct_password()
    {
        $password = 'password123';
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make($password),
        ]);

        $this->assertTrue(Hash::check($password, $user->password));
    }

    /** @test */
    public function can_detect_incorrect_password()
    {
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make('password123'),
        ]);

        $this->assertFalse(Hash::check('wrongpassword', $user->password));
    }
}