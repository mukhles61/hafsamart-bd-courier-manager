<?php

namespace Khairulkabir\Steadfast\Drivers;

class PathaoDriver extends AbstractDisabledCourierDriver
{
    public function code(): string
    {
        return 'pathao';
    }

    public function name(): string
    {
        return 'Pathao';
    }

    public function logo(): ?string
    {
        return 'https://api.bdcourier.com/c-logo/pathao-logo.png';
    }
}
