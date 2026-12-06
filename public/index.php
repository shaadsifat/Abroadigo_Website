<?php

declare(strict_types=1);

/**
 * Front controller for the public site and the admin panel.
 * Apache sends every request that is not a real file here (see .htaccess).
 */

require dirname(__DIR__) . '/app/bootstrap.php';

App\Core\App::handle(App\Core\Request::capture())->send();
