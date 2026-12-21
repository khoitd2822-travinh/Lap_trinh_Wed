<?php
require __DIR__ . '/../config/init.php';
$user = require_role('admin');
render('staff/home', ['pageTitle' => 'Trang quản lý', 'heading' => 'Trang quản lý', 'user' => $user]);