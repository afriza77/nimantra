<?php
/**
 * NIMANTRA STUDIO - Forwarder ke Ruang Editor: Terbit
 */
$id = isset($_GET['id']) ? '?id=' . (int)$_GET['id'] : '';
header('Location: editor/terbit.php' . $id);
exit;
