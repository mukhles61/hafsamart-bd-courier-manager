<?php

namespace Khairulkabir\Steadfast\Drivers;

class ECourierDriver extends AbstractDisabledCourierDriver
{
    public function code(): string
    {
        return 'ecourier';
    }

    public function name(): string
    {
        return 'eCourier';
    }

    public function badge(): string
    {
        return 'e';
    }

    public function logo(): ?string
    {
        return 'https://upload.wikimedia.org/wikipedia/commons/d/d4/Ecourier-logo-01.png';
    }
}
