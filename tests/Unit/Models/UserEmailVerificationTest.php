<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function user_can_check_if_email_is_verified()
    {
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make('password123'),
            'email_verified_at' => null,
        ]);

        $this->assertFalse($user->hasVerifiedEmail());

        $user->email_verified_at = now();
        $user->save();

        $this->assertTrue($user->hasVerifiedEmail());
    }

    /** @test */
    public function user_can_mark_email_as_verified()
    {
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make('password123'),
            'email_verified_at' => null,
        ]);

        $this->assertNull($user->email_verified_at);

        $user->markEmailAsVerified();

        $this->assertNotNull($user->email_verified_at);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $user->email_verified_at);
    }

    /** @test */
    public function user_can_get_email_for_verification()
    {
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make('password123'),
        ]);

        $this->assertEquals('john@example.com', $user->getEmailForVerification());
    }

    /** @test */
    public function email_verified_at_is_cast_to_datetime()
    {
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make('password123'),
            'email_verified_at' => '2026-01-31 12:00:00',
        ]);

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $user->email_verified_at);
    }
}