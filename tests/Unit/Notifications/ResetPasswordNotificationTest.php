<?php

namespace Tests\Unit\Notifications;

use Tests\TestCase;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;

class ResetPasswordNotificationTest extends TestCase
{
    /** @test */
    public function notification_has_correct_channels()
    {
        $notification = new ResetPasswordNotification('test-token');
        $user = new User();

        $channels = $notification->via($user);

        $this->assertEquals(['mail'], $channels);
    }

    /** @test */
    public function notification_has_mail_message()
    {
        $notification = new ResetPasswordNotification('test-token');
        $user = new User([
            'firstname' => 'John',
            'email' => 'john@example.com',
        ]);

        $mailMessage = $notification->toMail($user);

        $this->assertInstanceOf(
            \Illuminate\Notifications\Messages\MailMessage::class,
            $mailMessage
        );
    }

    /** @test */
    public function notification_contains_reset_url()
    {
        $token = 'test-reset-token';
        $notification = new ResetPasswordNotification($token);
        $user = new User([
            'firstname' => 'John',
            'email' => 'john@example.com',
        ]);

        $mailMessage = $notification->toMail($user);
        
        // Access protected method via reflection
        $reflection = new \ReflectionClass($notification);
        $method = $reflection->getMethod('resetUrl');
        $method->setAccessible(true);
        $resetUrl = $method->invoke($notification, $user);

        $this->assertStringContainsString($token, $resetUrl);
        $this->assertStringContainsString('john@example.com', $resetUrl);
    }

    /** @test */
    public function notification_implements_should_queue()
    {
        $notification = new ResetPasswordNotification('test-token');

        $this->assertInstanceOf(
            \Illuminate\Contracts\Queue\ShouldQueue::class,
            $notification
        );
    }
}