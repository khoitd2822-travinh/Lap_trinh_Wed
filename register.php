<?php
require __DIR__ . '/config/init.php';
require BASE_PATH . '/controllers/AuthController.php';
(new AuthController())->register();