<?php

namespace NovinVision\LaravelCampaign\Jobs;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use NovinVision\LaravelCampaign\Models\Campaign;

class CampaignSentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels, Queueable, Batchable;

    /**
     * Create a new job instance.
     */
    public function __construct(protected Campaign $campaign)
    {
        $this->onQueue(config('campaign.queue', 'default'));
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (empty($this->campaign->filters)) {
            throw new \Exception("campaign filters is empty");
        }

        $users = $this->campaign
            ->getUsersForRun()
            ->limit(config('campaign.chunk', 1000))
            ->get();

        $message = config('campaign.notification');
        $notification = new $message($this->campaign);
        if (!$message || !is_a($notification, \NovinVision\LaravelCampaign\Notifications\CampaignMessage::class)) {
            throw new \Exception("{$message} Notification message must be a extent of \NovinVision\LaravelCampaign\Notifications\CampaignMessage::class");
        }

        if ($users->isNotEmpty()) {
            foreach ($users as $user) {
                $logData = [
                    'campaign_id' => $this->campaign->id,
                    'user_type' => get_class($user),
                    'user_id' => $user->getKey(),
                ];
                try {
                    $user->notify($notification);

                    $this->campaign->sentLogs()->create([
                        ...$logData,
                        'status' => 'sent',
                    ]);
                } catch (\Exception $exception) {
                    report($exception);
                    $this->campaign->sentLogs()->create([
                        ...$logData,
                        'status' => 'fail',
                        'status_reason' => $exception->getMessage(),
                    ]);
                }
            }
        }

        $this->campaign->forceFill([
            'process_at' => now()
        ])->saveQuietly();
    }

    public function uniqueId(): string
    {
        return 'CampaignSentJob' . $this->campaign->getKey();
    }
}
