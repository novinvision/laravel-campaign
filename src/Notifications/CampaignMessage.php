<?php

namespace NovinVision\LaravelCampaign\Notifications;

use App\Channels\Messages\SmsMessage;
use App\Helpers\Storage;
use App\Helpers\Str;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;
use NotificationChannels\Telegram\TelegramMessage;

class CampaignMessage extends Notification implements ShouldQueue
{
    use InteractsWithQueue, SerializesModels, Queueable;

    public function __construct(protected \NovinVision\LaravelCampaign\Models\Campaign $campaign)
    {
        $this->onQueue(config('campaign.queue'));
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param mixed $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        $types = $this->campaign->notification_type ?: [];

        if(in_array('mail', $types) && config('campaign.validate_email_dns')){
            if(!Validator::make([
                'email' => $notifiable->email ?? null,
            ], [
                'email' => 'required|email:dns',
            ])->valid()){
                $types = array_filter($types, function ($value) {return $value != 'mail';});
            }
        }

        return $types;
    }

    public function toMail($notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->campaign->subject)
            ->line(new HtmlString($this->campaign->getMessageTextFor('mail', $notifiable)));

        if (isset($this->campaign->attachments) && count($this->campaign->attachments)) {
            foreach ($this->campaign->attachments as $attachment) {
                $message->attach(Storage::disk($attachment->disk)->path($attachment->path));
            }
        }

        return $message;
    }

    public function toTelegram($notifiable): TelegramMessage
    {
        return TelegramMessage::create((new \App\Channels\Messages\TelegramMessage)->line('')
            ->lineIf($this->campaign->subject, '**' . $this->campaign->subject . '**')
            ->lineIf($this->campaign->subject, '')
            ->line(new HtmlString(strip_tags(html_entity_decode($this->campaign->getMessageTextFor('telegram', $notifiable)))))
            ->render());
    }

    public function toSms($notifiable): SmsMessage
    {
        $message = (new SmsMessage)
            ->line(new HtmlString(strip_tags(html_entity_decode($this->campaign->getMessageTextFor('sms', $notifiable)))));

        return $message->setGateway($this->campaign->getMessageGatewayFor('sms') ?: '');
    }

    public function toArray($notifiable): array
    {
        return [
            'subject' => $this->campaign->subject ?: sprintf("اطلاعیه %s", jdate('Y-m-d')),
            'message' => $this->campaign->getMessageTextFor('database', $notifiable),
        ];
    }

    /**
     * Get the middleware the job should pass through.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new RateLimited('campaign')];
    }

    /**
     * Determine the time at which the job should timeout.
     */
    public function retryUntil(): \DateTime
    {
        return now()->addMinutes(5);
    }

}
