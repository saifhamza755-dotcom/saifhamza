<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** رسالة بيانات الدخول المؤقتة التي ترسل عند إنشاء الحساب أو إعادة تعيين كلمة المرور. */
class AccountCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $temporaryPassword,
        public readonly string $purpose,
    ) {}

    /** يحدد عنوان الرسالة الذي يظهر لصاحب الحساب. */
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'بيانات الدخول إلى منصة اليمن للجودة والاعتماد');
    }

    /** يحدد قالب الرسالة والبيانات التي يحتاجها القالب. */
    public function content(): Content
    {
        return new Content(view: 'emails.account-credentials');
    }
}
