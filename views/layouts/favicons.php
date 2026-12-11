<?php

/**
 * Íconos de la pestaña, de iOS y del manifiesto. Lo incluyen header.php y login.php
 * (el login no usa el layout). Requiere `$URL`, definido por session.php.
 */
?>
<link rel="icon" type="image/svg+xml" href="<?= $URL; ?>public/img/brand/favicon.svg">
<link rel="icon" href="<?= $URL; ?>public/img/brand/favicon.ico" sizes="any">
<link rel="apple-touch-icon" href="<?= $URL; ?>public/img/brand/apple-touch-icon.png">
<link rel="manifest" href="<?= $URL; ?>public/img/brand/site.webmanifest">
<meta name="theme-color" content="#0B2A4A">