<?php
    $uriPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $base = defined('BASE_URL') ? BASE_URL : '';

    // Normaliza cuando está desplegado en subcarpeta (ej: /payment/public)
    if ($base !== '' && strpos($uriPath, $base) === 0) {
        $uriPath = substr($uriPath, strlen($base));
    }

    $path = rtrim($uriPath, '/');
    if ($path === '') {
        $path = '/';
    }

    // Compatibilidad: el viejo SPA mandaba POST route=/algo
    $postRoute = isset($_POST['route']) ? rtrim($_POST['route'], '/') : null;
    if ($postRoute === '') {
        $postRoute = '/';
    }

    // ------------------------------
    // API (JSON)
    // ------------------------------
    if (strpos($path, '/api') === 0) {
        $c = new ApiController();
        $c->handle($path);
        return;
    }

    // ------------------------------
    // SPA (una sola página)
    // ------------------------------
    // Si no es API, siempre devuelve el shell del SPA (JS decide la ruta).
    if ($path === '/' || $path === '/index.php' || $path === '/login' || $path === '/dashboard') {
        $view = '../views/spa/index.php';
        include '../views/layouts/spa.php';
        return;
    }

    // ------------------------------
    // SSR legacy (solo si viene route por POST)
    // ------------------------------
    if ($postRoute) {
        switch ($postRoute) {
            case '/login':
                $c = new AuthController();
                $c->login();
                return;

            case '/do-login':
                $c = new AuthController();
                $c->doLogin();
                return;

            case '/logout':
                $c = new AuthController();
                $c->logout();
                return;

            case '/dashboard':
                $c = new DashboardController();
                $c->index();
                return;

            case '/payment':
                $c = new PaymentController();
                $c->index();
                return;

            case '/transactions':
                $c = new TransactionController();
                $c->index();
                return;
        }
    }

    header("HTTP/1.0 404 Not Found");
    echo "404";
?>