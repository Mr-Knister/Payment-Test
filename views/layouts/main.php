<!DOCTYPE html>
<html>
<head>
    <title><?php echo isset($data['title']) ? $data['title'] : 'Sistema'; ?></title>

    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/main.css">
</head>

<body>

<div class="app">

    <aside class="sidebar">
        <ul class="menu">
        <?php foreach ($data['menu'] as $item): ?>
            <li>
                <a href="#" data-url="<?php echo $item['url']; ?>">
                    <?php echo $item['title']; ?>
                </a>
            </li>
        <?php endforeach; ?>
        </ul>
    </aside>

    <div class="main">

        <header>
            Bienvenido <?php echo $data['user']['name']; ?>
            <a href="<?php echo BASE_URL; ?>/logout">Salir</a>
        </header>

        <!-- 🔥 LOADER -->
        <div id="loader" style="display:none;">Cargando...</div>

        <!-- CONTENIDO -->
        <div id="app-content">
            <?php include $view; ?>
        </div>

    </div>

</div>

<!-- 🔥 VARIABLES GLOBALES -->
<script>
    var BASE_URL = "<?php echo BASE_URL; ?>";
</script>

<!-- 🔥 jQuery -->
<script src="https://code.jquery.com/jquery-1.12.4.min.js"></script>

<!-- SPA -->
<script src="<?php echo BASE_URL; ?>/assets/js/spa.js"></script>

</body>
</html>