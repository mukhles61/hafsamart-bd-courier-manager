<?php

namespace Khairulkabir\Steadfast\Services;

use Illuminate\Support\Collection;
use Khairulkabir\Steadfast\Contracts\CourierDriverInterface;

class CourierDriverRegistry
{
    /**
     * @param array<string, CourierDriverInterface> $drivers
     */
    public function __construct(protected array $drivers)
    {
    }

    public function get(?string $driver = null): CourierDriverInterface
    {
        $code = $driver ?: 'steadfast';

        if (! isset($this->drivers[$code])) {
            throw new \InvalidArgumentException("Courier driver [{$code}] is not supported.");
        }

        return $this->drivers[$code];
    }

    public function all(): Collection
    {
        return collect($this->drivers);
    }

    public function enabled(): Collection
    {
        return $this->all()->filter(fn (CourierDriverInterface $driver) => $driver->isEnabled());
    }

    public function metadata(): array
    {
        return $this->all()
            ->map(fn (CourierDriverInterface $driver) => [
                'code' => $driver->code(),
                'name' => $driver->name(),
                'badge' => $driver->badge(),
                'logo' => $driver->logo(),
                'enabled' => $driver->isEnabled(),
                'supports_balance' => $driver->supports('balance'),
                'supports_bulk_order' => $driver->supports('bulk_order'),
                'supports_tracking' => $driver->supports('tracking'),
            ])
            ->values()
            ->all();
    }
}
