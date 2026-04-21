<?php
class AuthController
{
    public function login()
    {
        // 🔥 NO redirigir en SPA
        if (Session::isLogged()) {
            // echo "LOGGED"; // opcional
            // return;
        }

        $view = '../views/auth/login.php';
        include '../views/layouts/auth.php';
    }

    public function doLogin()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo "INVALID_METHOD";
            return;
        }

        $user = isset($_POST['user']) ? $_POST['user'] : '';
        $pass = isset($_POST['pass']) ? $_POST['pass'] : '';

        if ($user == 'admin' && $pass == '123') {

            session_regenerate_id(true);

            // $_SESSION['user'] = array(
            //     'name' => 'Administrador'
            // );
            Session::set('user', array(
                'name' => 'Administrador'
            ));
            // 🔥 SOLO RESPONDE
            echo "OK";

        } else {
            echo "Credenciales incorrectas";
        }
    }

    public function logout()
    {
        Session::destroy();

        // 🔥 NO redirigir
        echo "LOGOUT";
    }
}
?>