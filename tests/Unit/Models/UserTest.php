<?php

namespace Tests\Unit\Models;

use PHPUnit\Framework\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserTest extends TestCase
{
    /** @test */
    public function user_has_fillable_attributes()
    {
        $user = new User();
        
        $expected = [
            'firstname',
            'lastname',
            'email',
            'password',
            'phone',
        ];
        
        $this->assertEquals($expected, $user->getFillable());
    }

    /** @test */
    public function user_has_hidden_attributes()
    {
        $user = new User();
        
        $expected = [
            'password',
            'remember_token',
        ];
        
        $this->assertEquals($expected, $user->getHidden());
    }

    /** @test */
    public function user_has_correct_casts()
    {
        $user = new User();
        
        $casts = $user->getCasts();
        
        $this->assertEquals('datetime', $casts['email_verified_at']);
        $this->assertEquals('hashed', $casts['password']);
    }

    /** @test */
    public function user_implements_must_verify_email()
    {
        $user = new User();
        
        $this->assertInstanceOf(
            \Illuminate\Contracts\Auth\MustVerifyEmail::class,
            $user
        );
    }

    /** @test */
    public function user_uses_soft_deletes()
    {
        $user = new User();
        
        $traits = class_uses($user);
        
        $this->assertContains(
            \Illuminate\Database\Eloquent\SoftDeletes::class,
            $traits
        );
    }

    /** @test */
    public function user_uses_has_api_tokens()
    {
        $user = new User();
        
        $traits = class_uses($user);
        
        $this->assertContains(
            \Laravel\Passport\HasApiTokens::class,
            $traits
        );
    }

    /** @test */
    public function user_uses_notifiable()
    {
        $user = new User();
        
        $traits = class_uses($user);
        
        $this->assertContains(
            \Illuminate\Notifications\Notifiable::class,
            $traits
        );
    }

    /** @test */
    public function user_uses_can_reset_password()
    {
        $user = new User();
        
        $traits = class_uses($user);
        
        $this->assertContains(
            \Illuminate\Auth\Passwords\CanResetPassword::class,
            $traits
        );
    }

    /** @test */
    public function user_table_name_is_users()
    {
        $user = new User();
        
        $this->assertEquals('users', $user->getTable());
    }

    /** @test */
    public function user_has_timestamps()
    {
        $user = new User();
        
        $this->assertTrue($user->usesTimestamps());
    }
}