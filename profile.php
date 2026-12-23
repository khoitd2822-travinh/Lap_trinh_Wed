<?php
require __DIR__ . '/config/init.php';
require BASE_PATH . '/controllers/AccountController.php';
(new AccountController())->profile();