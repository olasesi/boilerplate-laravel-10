<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Booking;
use Illuminate\Support\Facades\Hash;

class UserRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function user_has_many_bookings()
    {
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make('password123'),
        ]);

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $user->bookings()
        );
    }

    /** @test */
    public function user_bookings_relationship_returns_collection()
    {
        $user = User::create([
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => Hash::make('password123'),
        ]);

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Collection::class,
            $user->bookings
        );
    }
}