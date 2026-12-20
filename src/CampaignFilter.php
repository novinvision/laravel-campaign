<?php

namespace NovinVision\LaravelCampaign;

use App\Helpers\Jalalian;
use Illuminate\Contracts\Support\Arrayable;

class CampaignFilter implements Arrayable
{
    public function __construct(protected array $filters)
    {
    }

    public function value($key)
    {
        return $this->filters[$key] ?? null;
    }

    public function jdate($key, $format = 'Y-m-d')
    {
        return $this->value($key) ? Jalalian::fromFormat($format, $this->value($key)) : null;
    }

    public function toArray(): array
    {
        return $this->filters;
    }

    public function __invoke(): array
    {
        return $this->filters;
    }

    public function __toString(): string
    {
        return json_encode($this->filters);
    }

    public function getFilters(): array
    {
        return $this->filters;
    }

    public function setFilters(array $filters): static
    {
        $this->filters = $filters;
        return $this;
    }
}
