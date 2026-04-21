<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment SPA</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/main.css">
</head>
<body>
    <!-- Loader global -->
    <div id="loader" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.25); z-index:9999;">
        <div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); background:#fff; padding:12px 16px; border-radius:6px;">
            Cargando...
        </div>
    </div>

    <!-- Modal global -->
    <div id="modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.35); z-index:10000;">
        <div style="position:absolute; top:18%; left:50%; transform:translateX(-50%); background:#fff; padding:16px; border-radius:6px; min-width:280px; max-width:520px;">
            <div id="modal-title" style="font-weight:bold; margin-bottom:8px;">Mensaje</div>
            <div id="modal-body" style="margin-bottom:12px;"></div>
            <button id="modal-close" type="button">Cerrar</button>
        </div>
    </div>

    <?php include $view; ?>

    <script>
        var BASE_URL = "<?php echo BASE_URL; ?>";
    </script>
    <script src="https://code.jquery.com/jquery-1.12.4.min.js"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/spa.js"></script>
</body>
</html>

