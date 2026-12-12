<?php

namespace App\Controllers;

use App\Services\WelcomeService;
use Core\Server\Attributes\Controller;
use Core\Server\Attributes\GET;
use Core\Container\Attributes\DI;

#[Controller]
class WelcomeController
{
    #[DI]
    private WelcomeService $welcomeService;

    #[GET("/welcome")]
    public function getWelcome(): array
    {
        return $this->welcomeService->getMessage();
    }
}