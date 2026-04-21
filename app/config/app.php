<?php
// URL base del front (Apache/XAMPP): http://localhost/Payment/public/
// Debe coincidir con la carpeta real y con RewriteBase en public/.htaccess
define('BASE_URL', '/Payment/public');
define('ACCESS_TOKEN_TTL', 300);      // 5 min
define('REFRESH_TOKEN_TTL', 86400);   // 24 h
define('CRYPTO_KEY', 'CHANGE_ME_32+_chars_secret_key_here!');
?>