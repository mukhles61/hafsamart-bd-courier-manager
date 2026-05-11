<?php

namespace Khairulkabir\Steadfast\Drivers;

class RedXDriver extends AbstractDisabledCourierDriver
{
    public function code(): string
    {
        return 'redx';
    }

    public function name(): string
    {
        return 'RedX';
    }

    public function logo(): ?string
    {
        return route('steadfast.couriers.logo', ['driver' => $this->code()]);
    }
}
