<?php
class ApiClient
{
    public static function request($url, $method, $data = array())
    {
        TokenMiddleware::validate();

        $token = Session::get('access_token');

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, 'https://api.tuservicio.com' . $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $headers = array(
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token
        );

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if ($method == 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);

        curl_close($ch);

        return json_decode($response, true);
    }
}
?>