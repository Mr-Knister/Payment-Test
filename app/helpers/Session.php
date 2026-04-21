<?php
class Session
{
    public static function set($key, $value)
    {
        $_SESSION['UPT'][$key] = $value;
    }

    public static function get($key)
    {
        return isset($_SESSION['UPT'][$key]) ? $_SESSION['UPT'][$key] : null;
    }

    public static function isLogged()
    {
        return isset($_SESSION['UPT']['user']);
    }

    public static function destroy()
    {
        session_destroy();
    }
}
?>