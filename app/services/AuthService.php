<?php
class AuthService
{
    public function login($data)
    {
        return ApiClient::request('/auth/login', 'POST', $data);
    }

    public function refreshToken()
    {
        $refresh = Session::get('refresh_token');

        $res = ApiClient::request('/auth/refresh', 'POST', array(
            'refresh_token' => $refresh
        ));

        if ($res) {
            Session::set('access_token', $res['access']);
        }
    }
}
?>