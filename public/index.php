<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Core\Server\Server;

$server = new Server();

$server->run();