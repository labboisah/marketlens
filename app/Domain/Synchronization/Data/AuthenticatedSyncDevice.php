<?php

namespace App\Domain\Synchronization\Data;

use App\Domain\Devices\Models\Device;

readonly class AuthenticatedSyncDevice
{
    public function __construct(
        public Device $device,
        public string $credential,
    ) {}
}
