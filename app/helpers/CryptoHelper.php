<?php

class CryptoHelper
{
    // AES-256-GCM. Output: base64url(iv|tag|ciphertext)
    public static function encrypt($plainText)
    {
        $key = self::key();
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plainText, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            return null;
        }
        $blob = $iv . $tag . $cipher;
        return rtrim(strtr(base64_encode($blob), '+/', '-_'), '=');
    }

    public static function decrypt($payload)
    {
        $key = self::key();
        $raw = base64_decode(strtr($payload, '-_', '+/'), true);
        if ($raw === false || strlen($raw) < 12 + 16 + 1) {
            return null;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return ($plain === false) ? null : $plain;
    }

    private static function key()
    {
        $key = defined('CRYPTO_KEY') ? (string)CRYPTO_KEY : '';
        // Deriva a 32 bytes de forma estable
        return hash('sha256', $key, true);
    }
}

