<?php
require __DIR__ . '/../config/init.php';
require BASE_PATH . '/controllers/UserAdminController.php';
(new UserAdminController())->index();