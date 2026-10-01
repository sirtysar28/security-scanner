<?php

namespace App\Notifications;

use App\Models\Scan;
use App\Models\Website;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ThreatsFound extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Scan $scan,
        public Website $website,
        public int $threatCount
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('scans.show', $this->scan->id);

        return (new MailMessage)
            ->subject('[Security Alert] '.$this->threatCount.' ancaman pada '.$this->website->domain)
            ->greeting('Peringatan Keamanan!')
            ->line('Scan **'.$this->scan->code.'** menemukan **'.$this->threatCount.' ancaman** pada website **'.$this->website->domain.'**.')
            ->line('Skor keamanan: **'.$this->scan->score.'/100** ('.strtoupper($this->scan->risk_level ?? '-').')')
            ->action('Lihat Laporan Scan', $url)
            ->line('Tindakan yang disarankan: tinjau ancaman → karantina file → bersihkan → scan ulang.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'scan_id' => $this->scan->id,
            'scan_code' => $this->scan->code,
            'website' => $this->website->domain,
            'threats' => $this->threatCount,
            'score' => $this->scan->score,
            'risk_level' => $this->scan->risk_level,
        ];
    }
}
