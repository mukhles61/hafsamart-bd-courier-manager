<?php

namespace Khairulkabir\Steadfast\Drivers;

class CarryBeeDriver extends AbstractDisabledCourierDriver
{
    public function code(): string
    {
        return 'carrybee';
    }

    public function name(): string
    {
        return 'CarryBee';
    }

    public function badge(): string
    {
        return 'C';
    }
}
