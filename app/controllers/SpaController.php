<?php

/**
 * Fragmentos HTML para el SPA (montados en #app).
 * GET /api/spa/view?name=...
 */
class SpaController
{
    public function view()
    {
        $name = isset($_GET['name']) ? trim($_GET['name']) : '';
        $section = isset($_GET['section']) ? trim($_GET['section']) : '';

        switch ($name) {
            case 'login':
                $this->renderAuth('auth/login');
                return;
            case 'registro':
                $this->renderAuth('auth/register');
                return;
            case 'recuperar':
                $this->renderAuth('auth/recovery');
                return;
            case 'dashboard_shell':
                $this->renderDashboard('dashboard/shell');
                return;
            case 'dashboard_section':
                $this->renderDashboardSection($section);
                return;
            case 'error_not_found':
                $this->renderAuth('errors/not_found');
                return;
        }

        header('HTTP/1.0 404 Not Found');
        echo 'Not found';
        exit;
    }

    private function renderAuth($partial)
    {
        $path = ROOT_PATH . '/views/' . $partial . '.php';
        if (!file_exists($path)) {
            header('HTTP/1.0 404 Not Found');
            echo 'Missing view';
            exit;
        }
        ob_start();
        include $path;
        $content = ob_get_clean();
        include ROOT_PATH . '/views/layouts/spa_auth.php';
        exit;
    }

    private function renderDashboard($partial)
    {
        $path = ROOT_PATH . '/views/' . $partial . '.php';
        if (!file_exists($path)) {
            header('HTTP/1.0 404 Not Found');
            echo 'Missing view';
            exit;
        }
        ob_start();
        include $path;
        $content = ob_get_clean();
        include ROOT_PATH . '/views/layouts/spa_dashboard.php';
        exit;
    }

    private function renderDashboardSection($section)
    {
        $section = preg_replace('/[^a-z0-9_-]/i', '', $section);
        $allowed = array('dashboard', 'deudas', 'tasas', 'cursos', 'pagos', 'contactos');
        if ($section === '' || !in_array($section, $allowed, true)) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<p>Contenido no disponible.</p>';
            exit;
        }
        $file = ROOT_PATH . '/views/dashboard/sections/' . $section . '.php';
        if (!file_exists($file)) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<p>Contenido no disponible.</p>';
            exit;
        }
        header('Content-Type: text/html; charset=utf-8');
        include $file;
        exit;
    }
}
