<?php
declare(strict_types=1);
require __DIR__ . '/lib/base.php';
crm_headers();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($u = crm_usuario()) && hash_equals($u['csrf'], (string) ($_POST['c'] ?? ''))) crm_sair();
header('Location: login.php?saiu=1', true, 302);
