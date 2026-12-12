<?php

namespace App\Services;

use Core\Container\Attributes\Service;

#[Service]
class WelcomeService
{
    public function getMessage(): array
    {
        return [
            "message" => "Welcome to MOUJ Framework v1.0.0"
        ];
    }
}   