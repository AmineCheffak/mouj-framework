<?php 
namespace app\Controllers;

use app\Services\welcomeService;
use Core\Server\Attributes\Controller;
use Core\Server\Attributes\GET;
use Core\Container\Attributes\DI;

#[Controller]
class welcomeController{

    #[DI]
    private welcomeService $welcome_service;

    #[GET("/welcome")]
    public function getWelcome(){
        return $this->welcome_service->getMessage();
    }

}