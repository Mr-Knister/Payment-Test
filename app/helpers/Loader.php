<?php
    class Loader
    {
        public static function load($class)
        {
            $paths = array(
                '../app/controllers/',
                '../app/services/',
                '../app/layer/',
                '../app/middleware/',
                '../app/helpers/'
            );

            foreach ($paths as $path) {
                $file = $path . $class . '.php';
                if (file_exists($file)) {
                    require_once $file;
                    return;
                }
            }
        }
    }

    spl_autoload_register(array('Loader', 'load'));
?>