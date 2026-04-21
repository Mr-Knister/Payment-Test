<?php
class PaymentController
{
    public function index()
    {
        AuthMiddleware::handle();

        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                  $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest';

        $view = ROOT_PATH . '/views/payment/index.php';

        if ($isAjax) {

            $params = array();

            if (isset($_POST['data'])) {

                $decoded = base64_decode($_POST['data'], true);

                if ($decoded) {
                    $params = json_decode($decoded, true);
                }
            }

            include $view;

        } else {

            $user = Session::get('user');

            $menu = array(
                array("title" => "Dashboard", "url" => BASE_URL . "/dashboard"),
                array("title" => "Pagos", "url" => BASE_URL . "/pagos"),
                array("title" => "Cursos", "url" => BASE_URL . "/cursos")
            );

            $data = array(
                'user' => $user,
                'menu' => $menu,
                'title' => 'Pagos'
            );

            include ROOT_PATH . '/views/layouts/main.php';
        }
    }
}
?>