<?php

namespace App\Notifications;

use App\Models\Registration;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationSubmittedNotification extends Notification
{
    public function __construct(private readonly Registration $registration) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = $notifiable instanceof User ? $notifiable->name : 'Peserta';

        return (new MailMessage)
            ->subject('Pendaftaran PLAI COLLECTIVA telah diterima')
            ->greeting('Halo '.$name.',')
            ->line('Pendaftaran '.$this->registration->registration_code.' untuk '.$this->registration->competition->name.' telah diterima dan menunggu verifikasi penyelenggara.')
            ->action('Lihat pendaftaran', route('participant.registrations.show', $this->registration));
    }
}
