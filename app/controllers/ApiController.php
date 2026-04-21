<?php

class ApiController
{
    public function handle($path)
    {
        // Quita prefijo /api
        $route = substr($path, 4);
        if ($route === '') {
            $route = '/';
        }

        $method = $_SERVER['REQUEST_METHOD'];

        if ($route === '/captcha' && $method === 'GET') {
            $this->captchaJson();
            return;
        }

        if ($route === '/auth/login' && $method === 'POST') {
            $this->login();
            return;
        }

        if ($route === '/auth/refresh' && $method === 'POST') {
            $this->refresh();
            return;
        }

        if ($route === '/auth/logout' && $method === 'POST') {
            $this->logout();
            return;
        }

        if ($route === '/me' && $method === 'GET') {
            $this->me();
            return;
        }

        if ($route === '/spa/view' && $method === 'GET') {
            $spa = new SpaController();
            $spa->view();
            return;
        }

        Http::json(array('ok' => false, 'error' => 'not_found', 'path' => $route), 404);
    }

    /**
     * Devuelve JSON: { ok, captcha_id, image } donde image es un data URI (PNG o SVG).
     * Así el front no depende de cabeceras personalizadas ni de blob; funciona sin GD (XAMPP).
     */
    private function captchaJson()
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $captchaId = rtrim(strtr(base64_encode(random_bytes(9)), '+/', '-_'), '=');

        Session::set('captcha_id', $captchaId);
        Session::set('captcha_code', $code);
        Session::set('captcha_expires_at', time() + 180);

        $imageDataUri = $this->buildCaptchaImageDataUri($code);

        Http::json(array(
            'ok' => true,
            'captcha_id' => $captchaId,
            'image' => $imageDataUri,
        ));
    }

    /**
     * PNG vía GD si existe; si no, SVG embebido (sin extensiones).
     */
    private function buildCaptchaImageDataUri($code)
    {
        $width = 170;
        $height = 60;

        if (function_exists('imagecreatetruecolor') && extension_loaded('gd')) {
            $img = @imagecreatetruecolor($width, $height);
            if ($img) {
                $bg = imagecolorallocate($img, 10, 33, 82);
                $fg = imagecolorallocate($img, 248, 249, 250);
                $noise = imagecolorallocate($img, 150, 170, 210);

                imagefilledrectangle($img, 0, 0, $width, $height, $bg);

                for ($i = 0; $i < 120; $i++) {
                    imagesetpixel($img, random_int(0, $width - 1), random_int(0, $height - 1), $noise);
                }
                for ($i = 0; $i < 6; $i++) {
                    imageline(
                        $img,
                        random_int(0, $width - 1),
                        random_int(0, $height - 1),
                        random_int(0, $width - 1),
                        random_int(0, $height - 1),
                        $noise
                    );
                }

                $x = 18;
                $y = 20;
                $chars = str_split($code);
                foreach ($chars as $ch) {
                    imagestring($img, 5, $x, $y + random_int(-4, 4), $ch, $fg);
                    $x += 22;
                }

                ob_start();
                imagepng($img);
                $png = ob_get_clean();
                imagedestroy($img);

                return 'data:image/png;base64,' . base64_encode($png);
            }
        }

        $svg = $this->buildCaptchaSvg($code, $width, $height);
        return 'data:image/svg+xml;charset=utf-8;base64,' . base64_encode($svg);
    }

    private function buildCaptchaSvg($code, $width, $height)
    {
        $escaped = htmlspecialchars($code, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $lines = '';
        for ($i = 0; $i < 8; $i++) {
            $x1 = random_int(0, $width);
            $y1 = random_int(0, $height);
            $x2 = random_int(0, $width);
            $y2 = random_int(0, $height);
            $lines .= '<line x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '" stroke="#9ab0d2" stroke-width="1"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '">'
            . '<rect width="100%" height="100%" fill="#0a2152"/>'
            . $lines
            . '<text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-family="monospace" font-size="24" font-weight="bold" fill="#f8f9fa">' . $escaped . '</text>'
            . '</svg>';
    }

    private function login()
    {
        $body = Http::inputJson();

        $type = isset($body['type']) ? (string)$body['type'] : '';
        $identifier = isset($body['identifier']) ? trim((string)$body['identifier']) : '';
        $password = isset($body['password']) ? (string)$body['password'] : '';
        $captcha = isset($body['captcha']) ? strtoupper(trim((string)$body['captcha'])) : '';
        $captchaId = isset($body['captcha_id']) ? (string)$body['captcha_id'] : '';

        if (!$this->validateCaptcha($captcha, $captchaId)) {
            Http::json(array('ok' => false, 'error' => 'captcha_invalid'), 400);
        }

        // Demo users (placeholder). Reemplazar con DB/servicio real.
        $user = $this->validateCredentials($type, $identifier, $password);
        if (!$user) {
            Http::json(array('ok' => false, 'error' => 'invalid_credentials'), 401);
        }

        // Guarda “sesión” base para compatibilidad con lo legacy
        Session::set('user', $user);

        $tokenService = new TokenService();
        $tokens = $tokenService->issueTokens($user);

        Http::json(array(
            'ok' => true,
            'tokens' => $tokens,
            'user' => $user,
        ));
    }

    private function refresh()
    {
        $body = Http::inputJson();
        $refresh = isset($body['refresh_token']) ? (string)$body['refresh_token'] : '';

        if ($refresh === '') {
            Http::json(array('ok' => false, 'error' => 'missing_refresh_token'), 400);
        }

        $tokenService = new TokenService();
        $res = $tokenService->refresh($refresh);
        if (!$res) {
            Http::json(array('ok' => false, 'error' => 'refresh_invalid'), 401);
        }

        Http::json(array('ok' => true, 'tokens' => $res));
    }

    private function me()
    {
        $auth = ApiAuthMiddleware::requireUser();

        Http::json(array(
            'ok' => true,
            'user' => $auth['user'],
        ));
    }

    private function logout()
    {
        $body = Http::inputJson();
        $refresh = isset($body['refresh_token']) ? (string)$body['refresh_token'] : '';

        if ($refresh !== '') {
            $tokenService = new TokenService();
            $tokenService->revokeRefresh($refresh);
        }

        Session::destroy();
        Http::json(array('ok' => true));
    }

    private function validateCaptcha($captcha, $captchaId)
    {
        $expectedId = Session::get('captcha_id');
        $expected = Session::get('captcha_code');
        $expiresAt = Session::get('captcha_expires_at');

        if (!$expectedId || !$expected || !$expiresAt) {
            return false;
        }
        if ($captchaId !== $expectedId) {
            return false;
        }
        if (time() >= (int)$expiresAt) {
            return false;
        }
        return hash_equals((string)$expected, (string)$captcha);
    }

    private function validateCredentials($type, $identifier, $password)
    {
        $type = strtolower($type);
        if (!in_array($type, array('student', 'teacher', 'external'), true)) {
            return null;
        }
        $identifier = trim((string)$identifier);
        if ($identifier === '' || $password === '') {
            return null;
        }

        // Estudiante y docente: clave numérica de exactamente 6 dígitos (teclado virtual en cliente).
        if ($type === 'student' || $type === 'teacher') {
            if (!preg_match('/^\d{6}$/', $password)) {
                return null;
            }
        }

        // admin: estudiante/docente usan PIN 123456; externo sigue con clave libre de demo 123.
        if (strcasecmp($identifier, 'admin') === 0) {
            if ($type === 'external' && $password === '123') {
                return array('role' => 'external', 'name' => 'Administrador', 'email' => 'admin@local');
            }
            if (($type === 'student' || $type === 'teacher') && $password === '123456') {
                if ($type === 'student') {
                    return array('role' => 'student', 'name' => 'Administrador', 'code' => 'admin');
                }
                return array('role' => 'teacher', 'name' => 'Administrador', 'code' => 'admin');
            }
        }

        // Usuarios de demo por rol (PIN de 6 dígitos)
        if ($type === 'student' && $identifier === '202012345' && $password === '123456') {
            return array('role' => 'student', 'name' => 'Estudiante Demo', 'code' => $identifier);
        }
        if ($type === 'teacher' && $identifier === 'DOC1001' && $password === '123456') {
            return array('role' => 'teacher', 'name' => 'Docente Demo', 'code' => $identifier);
        }
        if ($type === 'external' && strcasecmp($identifier, 'demo@correo.com') === 0 && $password === '123') {
            return array('role' => 'external', 'name' => 'Externo Demo', 'email' => 'demo@correo.com');
        }

        return null;
    }
}

