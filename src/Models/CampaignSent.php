<?php

namespace NovinVision\LaravelCampaign\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * @property mixed $status
 * @property mixed $notification_type
 * @property Campaign $campaign
 * @property mixed|User $user
 */
class CampaignSent extends Model
{
    protected $table = 'campaign_sent';

    protected $fillable = [
        'campaign_id',
        'user_type',
        'user_id',
        'status',
        'status_reason',
    ];

    protected $hidden = [
        'campaign_id',
        'user_type',
        'user_id',
    ];

    protected $casts = [
        'status' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->morphTo('user');
    }
}
