<?php

class TokenService
{
    private $storePath;
    private $accessTtlSeconds;
    private $refreshTtlSeconds;

    public function __construct()
    {
        $this->storePath = ROOT_PATH . '/storage/tokens.json';
        $this->accessTtlSeconds = defined('ACCESS_TOKEN_TTL') ? ACCESS_TOKEN_TTL : 300;
        $this->refreshTtlSeconds = defined('REFRESH_TOKEN_TTL') ? REFRESH_TOKEN_TTL : 86400;
    }

    public function issueTokens($user)
    {
        $now = time();
        $access = $this->randomToken(32);
        $refresh = $this->randomToken(48);

        $record = array(
            'refresh' => $refresh,
            'access' => $access,
            'access_expires_at' => $now + $this->accessTtlSeconds,
            'refresh_expires_at' => $now + $this->refreshTtlSeconds,
            'user' => $user
        );

        $store = $this->readStore();
        $store[$refresh] = $record;
        $this->writeStore($store);

        return array(
            'access_token' => $access,
            'refresh_token' => $refresh,
            'expires_in' => $this->accessTtlSeconds,
        );
    }

    public function refresh($refreshToken)
    {
        $now = time();
        $store = $this->readStore();

        if (!isset($store[$refreshToken])) {
            return null;
        }

        $record = $store[$refreshToken];
        if ($now >= (int)$record['refresh_expires_at']) {
            unset($store[$refreshToken]);
            $this->writeStore($store);
            return null;
        }

        $newAccess = $this->randomToken(32);
        $record['access'] = $newAccess;
        $record['access_expires_at'] = $now + $this->accessTtlSeconds;
        $store[$refreshToken] = $record;
        $this->writeStore($store);

        return array(
            'access_token' => $newAccess,
            'expires_in' => $this->accessTtlSeconds,
        );
    }

    public function validateAccess($accessToken)
    {
        $now = time();
        $store = $this->readStore();

        foreach ($store as $refresh => $record) {
            if (!isset($record['access'])) {
                continue;
            }
            if (hash_equals((string)$record['access'], (string)$accessToken)) {
                if ($now >= (int)$record['access_expires_at']) {
                    return array('ok' => false, 'reason' => 'expired');
                }
                return array('ok' => true, 'user' => $record['user'], 'refresh_token' => $refresh);
            }
        }

        return array('ok' => false, 'reason' => 'not_found');
    }

    public function revokeRefresh($refreshToken)
    {
        $store = $this->readStore();
        if (isset($store[$refreshToken])) {
            unset($store[$refreshToken]);
            $this->writeStore($store);
        }
    }

    private function randomToken($bytes)
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    private function readStore()
    {
        if (!file_exists(dirname($this->storePath))) {
            @mkdir(dirname($this->storePath), 0777, true);
        }
        if (!file_exists($this->storePath)) {
            file_put_contents($this->storePath, json_encode(array()));
        }

        $raw = file_get_contents($this->storePath);
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : array();
    }

    private function writeStore($store)
    {
        $fp = fopen($this->storePath, 'c+');
        if (!$fp) {
            return;
        }
        flock($fp, LOCK_EX);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($store));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

