<?php

class ApiAuthMiddleware
{
    public static function requireUser()
    {
        $access = Http::bearerToken();
        if (!$access) {
            Http::json(array('ok' => false, 'error' => 'missing_token'), 401);
        }

        $tokenService = new TokenService();
        $res = $tokenService->validateAccess($access);
        if (!$res['ok']) {
            Http::json(array('ok' => false, 'error' => 'invalid_token', 'reason' => $res['reason']), 401);
        }

        return $res;
    }
}

