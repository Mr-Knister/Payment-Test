<?php
class TokenMiddleware
{
    public static function validate()
    {
        $expires = Session::get('expires_at');

        if ($expires && time() >= $expires) {
            $service = new AuthService();
            $service->refreshToken();
        }
    }
}
?>