<?php
require __DIR__ . '/config/init.php';
require BASE_PATH . '/controllers/HomeController.php';

(new HomeController())->index();