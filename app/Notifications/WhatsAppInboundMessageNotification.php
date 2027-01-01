<?php

namespace App\Notifications;

use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class WhatsAppInboundMessageNotification extends Notification
{
    public function __construct(
        public WhatsAppConversation $conversation,
        public WhatsAppMessage $message,
        public string $preview,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $senderName = $this->conversation->contact_name ?: ('+' . $this->conversation->phone);
        $phone = '+' . ltrim((string) $this->conversation->phone, '+');
        $inboxUrl = route('admin.whatsapp.inbox', ['conversation_id' => $this->conversation->id]);
        $typeLabel = ucfirst((string) ($this->message->message_type ?: 'text'));
        $store = store_name();

        $subjectPreview = Str::limit(preg_replace('/\s+/', ' ', trim($this->preview)), 50);

        return (new MailMessage)
            ->subject("💬 New WhatsApp from {$senderName}: {$subjectPreview}")
            ->view('emails.whatsapp.inbound-message', [
                'store' => $store,
                'logo' => store_logo_url(),
                'senderName' => $senderName,
                'phone' => $phone,
                'typeLabel' => $typeLabel,
                'messageBody' => $this->message->display_body ?: $this->preview,
                'receivedAt' => ($this->message->created_at ?? now())->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A'),
                'unreadCount' => (int) ($this->conversation->unread_count ?? 1),
                'inboxUrl' => $inboxUrl,
                'supportEmail' => config('mail.from.address'),
            ]);
    }
}
