<?php

namespace App\Services\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    /**
     * Send a password reset link to the given e-mail address.
     *
     * The outcome is intentionally not reported to the caller, so that the API
     * cannot be used to find out which e-mail addresses are registered.
     */
    public function sendResetLink(string $email): void
    {
        $this->broker()->sendResetLink(['email' => $email]);
    }

    /**
     * Reset the password using a token received by e-mail.
     *
     * @param  array{email: string, token: string, password: string}  $data
     *
     * @throws ValidationException
     */
    public function reset(array $data): void
    {
        $status = $this->broker()->reset(
            [
                'email' => $data['email'],
                'token' => $data['token'],
                'password' => $data['password'],
            ],
            function (CanResetPassword $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages([
                'email' => ['This password reset link is invalid or has expired.'],
            ]);
        }
    }

    private function broker(): PasswordBroker
    {
        return Password::broker();
    }
}
