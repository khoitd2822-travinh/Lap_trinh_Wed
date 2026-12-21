<?php
require __DIR__ . '/../config/init.php';
$user = require_role('cashier', 'waiter', 'admin');
render('staff/home', ['pageTitle' => 'Thu ngân và phục vụ', 'heading' => 'Thu ngân và phục vụ', 'user' => $user]);