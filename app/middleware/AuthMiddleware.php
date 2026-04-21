<?php
class AuthMiddleware
{
    public static function handle()
    {
        // El proyecto usa Session::set/get con el namespace $_SESSION['UPT'].
        // No se debe imprimir nada aquí porque el output rompe las vistas HTML.
        if (!Session::isLogged()) {
            echo "NO_AUTH";
            exit;
        }
    }
}
?>