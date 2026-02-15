<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class UserRegistrationTest extends TestCase
{
    use RefreshDatabase; // Resets database after each test

    /** @test */
    public function user_can_register_with_valid_data()
    {
        // Arrange: Set up test data
        $userData = [
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // Act: Make the API request
        $response = $this->postJson('/api/v1/register', $userData);

        // Assert: Check the results
        $response->assertStatus(201)
                 ->assertJson([
                     'status' => 201,
                     'message' => 'Registration successful',
                 ]);

        // Verify user was created in database
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'firstname' => 'John',
            'lastname' => 'Doe',
        ]);
    }

    /** @test */
    public function registration_fails_without_required_fields()
    {
        // Act: Send empty data
        $response = $this->postJson('/api/v1/register', []);

        // Assert: Should fail validation
        $response->assertStatus(422)
                 ->assertJsonStructure([
                     'status',
                     'message',
                     'errors'
                 ]);
    }

    /** @test */
    public function registration_fails_with_duplicate_email()
    {
        // Arrange: Create a user first
        User::factory()->create(['email' => 'john@example.com']);

        // Act: Try to register with same email
        $response = $this->postJson('/api/v1/register', [
            'firstname' => 'Jane',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08087654321',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        // Assert: Should fail
        $response->assertStatus(422);
    }

    /** @test */
    public function password_must_be_at_least_6_characters()
    {
        $response = $this->postJson('/api/v1/register', [
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => '12345', // Too short
            'password_confirmation' => '12345',
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function password_confirmation_must_match()
    {
        $response = $this->postJson('/api/v1/register', [
            'firstname' => 'John',
            'lastname' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'password_confirmation' => 'different', // Doesn't match
        ]);

        $response->assertStatus(422);
    }
}