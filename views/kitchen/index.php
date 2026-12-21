<?php
require __DIR__ . '/../config/init.php';
$user = require_role('kitchen', 'admin');
render('staff/home', ['pageTitle' => 'Khu vực bếp', 'heading' => 'Khu vực bếp', 'user' => $user]);