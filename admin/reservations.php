<?php
require dirname(__DIR__) . '/config/init.php';
require_once BASE_PATH . '/controllers/BookingController.php';

BookingController::admin();
