<?php
require_once __DIR__ . '/_lib.php';
aff_logout();
header('Location: /login?out=1');
