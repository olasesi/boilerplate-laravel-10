<?php

namespace App\Http\Controllers\auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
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

class AdminAuthController extends Controller
{
    /**
     * Register a new admin
     */
    public function register(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'firstname' => 'required|string|max:100',
                'lastname' => 'required|string|max:100',
                'email' => 'required|string|email|unique:admins',
                'phone' => 'required|string|unique:admins|max:11',
                'password' => 'required|string|min:6|confirmed',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->all(),
                ]);
            }

            $admin = Admin::create([
                'firstname' => $request->firstname,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
            ]);

            // Trigger email verification
            event(new Registered($admin));

            return response()->json([
                'status' => 201,
                'message' => 'Admin registration successful. Please check your email to verify your account.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 422,
                'message' => 'Validation error',
                'errors' => $e->errors()->all(),
            ]);
        } catch (Exception $e) {
            Log::error('Admin Registration Error: '.$e->getMessage());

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
                'email' => 'required|email|exists:admins,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->all(),
                ]);
            }

            $admin = Admin::where('email', $request->email)->first();

            if ($admin->hasVerifiedEmail()) {
                return response()->json([
                    'status' => 200,
                    'message' => 'Email already verified',
                ]);
            }

            $admin->sendEmailVerificationNotification();

            return response()->json([
                'status' => 200,
                'message' => 'Verification email sent successfully',
            ]);
        } catch (Exception $e) {
            Log::error('Admin Resend Verification Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Failed to send verification email',
            ]);
        }
    }


    /**
     * Verify admin email
     */
    public function verifyEmail($id, $hash)
    {
        try {
            $admin = Admin::findOrFail($id);

            if (! hash_equals((string) $hash, sha1($admin->getEmailForVerification()))) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Invalid verification link',
                ]);
            }

            if ($admin->hasVerifiedEmail()) {
                return response()->json([
                    'status' => 200,
                    'message' => 'Email already verified',
                ]);
            }

            $admin->markEmailAsVerified();

            return response()->json([
                'status' => 200,
                'message' => 'Email verified successfully. You can now log in.',
            ]);
        } catch (Exception $e) {
            Log::error('Admin Email Verification Error: '.$e->getMessage());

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
                'email' => 'required|email|exists:admins,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->all(),
                ]);
            }

            $status = Password::broker('admins')->sendResetLink(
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
            Log::error('Admin Forgot Password Error: '.$e->getMessage());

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

            $status = Password::broker('admins')->reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function ($admin, $password) {
                    $admin->forceFill([
                        'password' => Hash::make($password),
                    ])->setRememberToken(Str::random(60));

                    $admin->save();

                    event(new PasswordReset($admin));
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
            Log::error('Admin Reset Password Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Failed to reset password',
            ]);
        }
    }

/**
     * Login admin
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

           
            // Find admin by email
            $admin = Admin::where('email', $request->email)->first();

            // Check if admin exists and password is correct
            if (!$admin || !Hash::check($request->password, $admin->password)) {
                return response()->json([
                    'status' => 401,
                    'message' => 'Invalid credentials'
                ]);
            }

            // Check if email is verified
            if (! $admin->hasVerifiedEmail()) {
                Auth::guard('admin')->logout();

                return response()->json([
                    'status' => 403,
                    'message' => 'Please verify your email address before logging in.',
                ]);
            }

            // Create token with admin scope
            $scopes = ['admin'];
            $tokenResult = $admin->createToken('Admin Access Token', $scopes);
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
                'admin' => $admin,
            ]);
        } catch (Exception $e) {
            Log::error('Admin Login Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Login failed. Please try again.',
            ]);
        }
    }



    /**
     * Change password (for authenticated admins)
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

            $admin = $request->user();

            if (! Hash::check($request->current_password, $admin->password)) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Current password is incorrect',
                ]);
            }

            $admin->update([
                'password' => Hash::make($request->password),
            ]);

            return response()->json([
                'status' => 200,
                'message' => 'Password changed successfully',
            ]);
        } catch (Exception $e) {
            Log::error('Admin Change Password Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Failed to change password',
            ]);
        }
    }


    /**
     * Logout admin
     */
    public function logout(Request $request)
    {
        try {
            $request->user()->token()->revoke();

            return response()->json([
                'status' => 200,
                'message' => 'Successfully logged out',
            ]);
        } catch (Exception $e) {
            Log::error('Admin Logout Error: '.$e->getMessage());

            return response()->json([
                'status' => 500,
                'message' => 'Logout failed',
            ]);
        }
    }

    /**
     * Get authenticated admin details
     */
    public function me(Request $request)
    {
        try {
            return response()->json([
                'status' => 'success',
                'code' => 200,
                'data' => $request->user(),
            ]);
        } catch (Exception $e) {
            Log::error('Admin Details Error: '.$e->getMessage());

            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'Failed to fetch admin details',
            ], 500);
        }
    }
}
