<?php
if (!isset($_POST['identity']) && isset($_POST['email'])) {
    $_POST['identity'] = $_POST['email'];
}

require __DIR__ . '/login.php';
