<?php

namespace App\Controllers;

use App\Services\welcomeService;
use Core\Server\Attributes\Controller;
use Core\Server\Attributes\GET;
use Core\Container\Attributes\DI;

#[Controller]
class welcomeController
{
    #[DI]
    private welcomeService $welcome_service;

    #[GET("/welcome")]
    public function getWelcome(): array
    {
        return $this->welcome_service->getMessage();
    }
}