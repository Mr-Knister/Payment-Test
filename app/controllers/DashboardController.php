<?php
class DashboardController
{
    public function index()
    {
        AuthMiddleware::handle();

        $user = Session::get('user');

        // 🔥 MENÚ DINÁMICO
        $menu = array(
            array("title" => "Dashboard", "url" => "#/dashboard"),
            array("title" => "Payment", "url" => "#/payment"),
            array("title" => "Transactions", "url" => "#/transactions")
        );

        $data = array(
            'user' => $user,
            'menu' => $menu,
            'title' => 'Dashboard'
        );

        $view = '../views/dashboard/index.php';

        include '../views/layouts/main.php';
    }
}
?>