<?php
/**
 * Layout del área autenticada (shell dashboard + secciones).
 * Variable: $content (HTML generado por dashboard/shell.php u otra vista).
 */
if (!isset($content)) {
    $content = '';
}
?>
<div class="spa-dashboard">
    <?php echo $content; ?>
</div>
