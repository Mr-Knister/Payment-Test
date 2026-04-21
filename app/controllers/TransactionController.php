<?php
class TransactionController
{
    public function index()
    {
        AuthMiddleware::handle();

        $params = array();

        if (isset($_POST['data'])) {

            $decrypted = CryptoHelper::decrypt($_POST['data']);

            if ($decrypted) {
                $params = json_decode($decrypted, true);
            }
        }

        $codigoUniversitario = isset($params['CodigoUniversitario']) ? $params['CodigoUniversitario'] : null;

        include '../views/transaction/index.php';
    }
}
?>