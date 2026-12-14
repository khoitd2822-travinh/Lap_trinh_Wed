<?php
require_once BASE_PATH . '/models/MenuItem.php';
require_once BASE_PATH . '/models/Promotion.php';

class HomeController
{
    public function index(): void
    {
        render('customer/home', [
            'pageTitle'  => config('app.name') . ' - Trang chủ',
            'featured'   => MenuItem::featured(6),
            'promotions' => Promotion::active(),
        ]);
    }
}