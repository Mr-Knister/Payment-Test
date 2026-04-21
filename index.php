<?php
/**
 * Entrada cómoda: http://localhost/Payment/
 * Redirige al front real en /public/ (donde está el router y el SPA).
 */
header('Location: public/', true, 302);
exit;
