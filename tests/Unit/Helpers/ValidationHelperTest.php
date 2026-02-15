<?php

namespace Tests\Unit\Helpers;

use PHPUnit\Framework\TestCase;
use App\Helpers\ValidationHelper;

class ValidationHelperTest extends TestCase
{
    /** @test */
    public function it_validates_correct_email_format()
    {
        $this->assertTrue(ValidationHelper::isValidEmail('john@example.com'));
        $this->assertTrue(ValidationHelper::isValidEmail('test.user+tag@domain.co.uk'));
    }

    /** @test */
    public function it_rejects_invalid_email_format()
    {
        $this->assertFalse(ValidationHelper::isValidEmail('invalid-email'));
        $this->assertFalse(ValidationHelper::isValidEmail('missing@domain'));
        $this->assertFalse(ValidationHelper::isValidEmail('@nodomain.com'));
    }

    /** @test */
    public function it_validates_nigerian_phone_numbers()
    {
        $this->assertTrue(ValidationHelper::isValidNigerianPhone('08012345678'));
        $this->assertTrue(ValidationHelper::isValidNigerianPhone('09087654321'));
        $this->assertTrue(ValidationHelper::isValidNigerianPhone('07011223344'));
    }

    /** @test */
    public function it_rejects_invalid_nigerian_phone_numbers()
    {
        $this->assertFalse(ValidationHelper::isValidNigerianPhone('12345678901')); // Doesn't start with 0
        $this->assertFalse(ValidationHelper::isValidNigerianPhone('080123456')); // Too short
        $this->assertFalse(ValidationHelper::isValidNigerianPhone('080123456789')); // Too long
        $this->assertFalse(ValidationHelper::isValidNigerianPhone('06012345678')); // Invalid prefix
    }

    /** @test */
    public function it_validates_strong_passwords()
    {
        $this->assertTrue(ValidationHelper::isStrongPassword('password123'));
        $this->assertTrue(ValidationHelper::isStrongPassword('StrongP@ss'));
    }

    /** @test */
    public function it_rejects_weak_passwords()
    {
        $this->assertFalse(ValidationHelper::isStrongPassword('12345')); // Too short
        $this->assertFalse(ValidationHelper::isStrongPassword('weak')); // Too short
    }

    /** @test */
    public function it_sanitizes_names_correctly()
    {
        $this->assertEquals('John Doe', ValidationHelper::sanitizeName('John Doe'));
        $this->assertEquals('John-Doe', ValidationHelper::sanitizeName('John-Doe'));
        $this->assertEquals('John Doe', ValidationHelper::sanitizeName('John123 Doe'));
        $this->assertEquals('John Doe', ValidationHelper::sanitizeName('John@#$ Doe'));
    }
}