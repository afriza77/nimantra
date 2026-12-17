<?php
/**
 * NIMANTRA STUDIO - Forwarder ke Ruang Editor: Gaya
 */
$id = isset($_GET['id']) ? '?id=' . (int)$_GET['id'] : '';
header('Location: editor/gaya.php' . $id);
exit;
