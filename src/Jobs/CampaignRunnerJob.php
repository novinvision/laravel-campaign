<?php

namespace NovinVision\LaravelCampaign\Jobs;

use App\Models\Activity;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use NovinVision\LaravelCampaign\Models\Campaign;

class CampaignRunnerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (!config('campaign.enable')) {
            return;
        }

        $items = collect();
        $campaigns = Campaign::pendingCampaigns()->limit(100)->get();

        foreach ($campaigns as $campaign) {
            if($campaign->shouldBeRunCampaign()){
                $items->add(new CampaignSentJob($campaign));
            }
        }

        if ($items->isNotEmpty()) {
            Bus::batch($items)->name('CampaignRunnerJobBatch')->onQueue(config('campaign.queue', 'default'))->dispatch();
        }
    }
}
