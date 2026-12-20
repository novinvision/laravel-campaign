<?php

namespace NovinVision\LaravelCampaign\Traits;

use Illuminate\Database\Eloquent\Builder;
use NovinVision\LaravelCampaign\Models\Campaign;
use NovinVision\LaravelCampaign\Models\CampaignSent;

trait HasCampaignUser
{
    abstract public static function queryForCampaign(Campaign $campaign): Builder;

    public function campaignLog()
    {
        return $this->morphMany(CampaignSent::class, 'user');
    }
}
