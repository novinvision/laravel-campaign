<?php

namespace NovinVision\LaravelCampaign\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use NovinVision\LaravelCampaign\CampaignFilter;
use NovinVision\LaravelCampaign\HasCampaignUser;

/**
 * @property mixed $status
 * @property array|null $filters
 * @property mixed $notification_type
 * @property int $id
 * @property mixed $subject
 */
class Campaign extends Model
{
    protected $fillable = [
        'name',
        'notification_type',
        'subject',
        'message',
        'model',
        'filters',
        'status',
        'started_at',
        'finished_at',
        'process_at',
    ];

    protected $hidden = [
        'model',
        'filters',
        'process_at',
    ];

    protected $casts = [
        'name' => 'string',
        'notification_type' => 'array',
        'subject' => 'string',
        'message' => 'array',
        'model' => 'string',
        'filters' => 'array',
        'status' => 'string',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'process_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function pendingCampaigns(): Builder
    {
        return self::query()->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('started_at');
                $query->orWhere('started_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('finished_at');
                $query->orWhere('finished_at', '>=', now());
            })
            ->orderBy('process_at', 'asc');
    }

    public function shouldBeRunCampaign(): bool
    {
        return $this->getUsersForRun()->count() > 0;
    }

    public function filters(): CampaignFilter
    {
        return new CampaignFilter($this->filters ?: []);
    }

    public function hasNotificationType($type): bool
    {
        return in_array($type, $this->notification_type);
    }

    public function sentLogs()
    {
        return $this->hasMany(CampaignSent::class, 'campaign_id');
    }

    public function users(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(CampaignSent::class, 'user');
    }

    public function usersBuilder(): Builder
    {
        if (!$this->model || !method_exists($this->model, 'queryForCampaign')) {
            throw new \Exception($this->model . ' is not HasCampaignUser trait');
        }

        return $this->model::queryForCampaign($this);
    }

    public function getUsersForRun()
    {
        return $this->usersBuilder()->whereDoesntHave('campaignLog', function ($query) {
            $query->where('campaign_id', $this->id);
        });
    }

    public function countFilteredUsers(): int
    {
        try {
            return $this->usersBuilder()->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getTotalUsersCountAttribute(): int
    {
        return $this->countFilteredUsers();
    }

    public function getTotalUsersAttribute(): int
    {
        return $this->countFilteredUsers();
    }

    public function getPendingUsersCountAttribute(): int
    {
        return $this->getUsersForRun()->count();
    }

    public function getMessageTextFor($type, Model|Collection|array $parseData = []): string
    {
        if ($parseData instanceof Model) {
            $parseData = $parseData->toArray();
        }

        $template = $this->message[$type]['text'] ?? ($this->message[$type] ?? null);

        if (!$template) {
            return '';
        }

        // تبدیل %key% به {{ $key }} فقط اگر key داخل $parseData موجود باشه
        $template = preg_replace_callback('/%([a-zA-Z_][a-zA-Z0-9_]*)%/', function ($matches) use ($parseData) {
            $key = $matches[1];
            if (!array_key_exists($key, $parseData)) {
                return $matches[0];
            }
            return '{{ $' . $key . ' }}';
        }, $template);

        return \Blade::render($template, $parseData);
    }
    public function getMessageGatewayFor($type)
    {
        return $this->message[$type]['gateway'] ?? null;
    }
}
