<?php
/**
 * NIMANTRA STUDIO - Forwarder ke Ruang Editor: Isi
 */
$id = isset($_GET['id']) ? '?id=' . (int)$_GET['id'] : '';
header('Location: editor/isi.php' . $id);
exit;
