<?php
include('header.php');
require_once __DIR__ . '/../support_helper.php';

$selfPage = !empty($url_file_name) ? $url_file_name : 'support.php';
$filters = blfNormalizeSupportFilters($_GET);

$flash = blfHandleSupportPageActions($con, $selfPage, $filters);
blfRenderSupportPage($con, $selfPage, $filters, $flash);

include('footer.php');
?>
