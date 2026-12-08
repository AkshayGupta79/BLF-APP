<?php
include_once(__DIR__ . '/../config.php');
if (file_exists(__DIR__ . '/../config.php')) {
    include_once(__DIR__ . '/../config.php');
} elseif (file_exists(__DIR__ . '/config.php')) {
    include_once(__DIR__ . '/config.php');
} else {
    include_once('../config.php');
}