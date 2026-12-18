<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('config.php');
require_once __DIR__ . '/../mail_log_helper.php';
blfHandleMailLogsAjax($con);

include('header.php');
$selfPage = !empty($url_file_name) ? $url_file_name : 'mail_logs.php';
blfRenderMailLogsPage($con, $selfPage);
include('footer.php');
?>
