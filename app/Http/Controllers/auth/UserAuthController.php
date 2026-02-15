<?php

namespace App\Http\Controllers\auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Passport;

class UserAuthController extends Controller
{
    public function register(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'firstname' => 'required|string|max:100',
                'lastname' => 'required|string|max:100',
                'email' => 'required|string|email|unique:users',
                'phone' => 'required|string|unique:users|max:11',
                'password' => 'required|string|min:6|confirmed',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->all(),
                ]);
            }

            $user = User::create([
                'firstname' => $request->firstname,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
            ]);

            event(new Registered($user));

            return response()->json([
                'status' => 201,
                'message' => 'Registration successful',
            ]);
        } catch (ValidationException $e) {
            // This will catch validation exceptions specifically
            return response()->json([
                'status' => 422,
                'message' => 'Validation error',
                'errors' => $e->errors()->all(),
            ]);
        } catch (Exception $e) {
            Log::error('Registration Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Registration failed. Please try again.',
                'system_error' => config('app.debug') ? $e->getMessage() : null,
            ]);
        }
    }

/**
     * Resend verification email
     */
    public function resendVerificationEmail(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->all(),
                ]);
            }

            $user = User::where('email', $request->email)->first();

            if ($user->hasVerifiedEmail()) {
                return response()->json([
                    'status' => 200,
                    'message' => 'Email already verified',
                ]);
            }

            $user->sendEmailVerificationNotification();

            return response()->json([
                'status' => 200,
                'message' => 'Verification email sent successfully',
            ]);
        } catch (Exception $e) {
            Log::error('Resend Verification Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Failed to send verification email',
            ]);
        }
    }

    /**
     * Verify user email
     */
    public function verifyEmail($id, $hash)
    {
        try {
            $user = User::findOrFail($id);

            // Verify the hash matches
            if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Invalid verification link',
                ]);
            }

            // Check if already verified
            if ($user->hasVerifiedEmail()) {
                return response()->json([
                    'status' => 200,
                    'message' => 'Email already verified',
                ]);
            }

            // Mark as verified
            $user->markEmailAsVerified();

            return response()->json([
                'status' => 200,
                'message' => 'Email verified successfully. You can now log in.',
            ]);
        } catch (Exception $e) {
            Log::error('Email Verification Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Email verification failed',
            ]);
        }
    }


    /**
     * Send password reset link
     */
    public function forgotPassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->all(),
                ]);
            }

            $status = Password::sendResetLink(
                $request->only('email')
            );

            if ($status === Password::RESET_LINK_SENT) {
                return response()->json([
                    'status' => 200,
                    'message' => 'Password reset link sent to your email',
                ]);
            }

            return response()->json([
                'status' => 400,
                'message' => 'Unable to send password reset link',
            ]);
        } catch (Exception $e) {
            Log::error('Forgot Password Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Failed to send password reset link',
            ]);
        }
    }

    /**
     * Reset password
     */
    public function resetPassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'token' => 'required',
                'email' => 'required|email',
                'password' => 'required|string|min:6|confirmed',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->all(),
                ]);
            }

            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function ($user, $password) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                    ])->setRememberToken(Str::random(60));

                    $user->save();

                    event(new PasswordReset($user));
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return response()->json([
                    'status' => 200,
                    'message' => 'Password reset successfully',
                ]);
            }

            return response()->json([
                'status' => 400,
                'message' => 'Invalid or expired reset token',
            ]);
        } catch (Exception $e) {
            Log::error('Reset Password Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Failed to reset password',
            ]);
        }
    }

  /**
     * Login user
     */
    public function login(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'password' => 'required',
                'remember_me' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->all(),
                ]);
            }

            $credentials = $request->only('email', 'password');

            if (! Auth::attempt($credentials)) {
                return response()->json([
                    'status' => 401,
                    'message' => 'Invalid credentials',
                ]);
            }

            $user = $request->user();

            // Check if email is verified
            if (! $user->hasVerifiedEmail()) {
                Auth::logout();

                return response()->json([
                    'status' => 403,
                    'message' => 'Please verify your email address before logging in.',
                ]);
            }

            $scopes = ['user']; // Default scope

            // Create token with expiration based on remember_me
            $tokenResult = $user->createToken('Personal Access Token', $scopes);
            $token = $tokenResult->accessToken;

            if ($request->remember_me) {
                Passport::personalAccessTokensExpireIn(Carbon::now()->addDays(30));
            } else {
                Passport::personalAccessTokensExpireIn(Carbon::now()->addDay());
            }

            return response()->json([
                'status' => 200,
                'message' => 'Login successful',
                'token_type' => 'Bearer',
                'expires_at' => Carbon::parse($tokenResult->token->expires_at)->toDateTimeString(),
                'access_token' => $token,
                'user' => $user,
            ]);
        } catch (Exception $e) {
            Log::error('Login Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Login failed. Please try again.',
            ]);
        }
    }

    /**
     * Change password (for authenticated users)
     */
    public function changePassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'current_password' => 'required',
                'password' => 'required|string|min:6|confirmed|different:current_password',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->all(),
                ]);
            }

            $user = $request->user();

            // Check if current password is correct
            if (! Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Current password is incorrect',
                ]);
            }

            // Update password
            $user->update([
                'password' => Hash::make($request->password),
            ]);

            return response()->json([
                'status' => 200,
                'message' => 'Password changed successfully',
            ]);
        } catch (Exception $e) {
            Log::error('Change Password Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Failed to change password',
            ]);
        }
    }

  

    /**
     * Secure logout with token revocation
     */
    public function logout(Request $request)
    {
        try {
            // Get all tokens for the user and revoke them
            $tokens = $request->user()->tokens;

            foreach ($tokens as $token) {
                $token->revoke();
            }

            return response()->json([
                'status' => 200,
                'message' => 'Successfully logged out from all devices',
            ]);
        } catch (Exception $e) {
            Log::error('Logout Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Logout failed',
            ]);
        }
    }
}
