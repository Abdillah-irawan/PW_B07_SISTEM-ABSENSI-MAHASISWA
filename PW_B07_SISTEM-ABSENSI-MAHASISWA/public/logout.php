<?php
require __DIR__ . '/../bootstrap.php';
App\Auth::logout();
header('Location: index.php');
