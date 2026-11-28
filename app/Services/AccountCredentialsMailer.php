<?php

namespace App\Services;

use App\Mail\AccountCredentialsMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** يرسل بيانات الدخول مباشرة حتى لا يحتاج Wasmer إلى عامل Queue مستقل. */
class AccountCredentialsMailer
{
    /** يعيد true عند تسليم الرسالة للمزود، وfalse دون إلغاء العملية الإدارية الأصلية. */
    public function send(User $user, string $temporaryPassword, string $purpose): bool
    {
        try {
            Mail::to($user->email)->send(new AccountCredentialsMail($user, $temporaryPassword, $purpose));

            return true;
        } catch (Throwable $exception) {
            Log::warning('Could not send account credentials email.', [
                'user_id' => $user->id,
                'recipient' => $user->email,
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
