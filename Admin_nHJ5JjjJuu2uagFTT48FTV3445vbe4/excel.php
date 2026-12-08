<?php
include('config.php');
include('PhpXlsxGenerator.php'); // Excel
require 'vendor/autoload.php'; // Dompdf autoload
use Dompdf\Dompdf;

session_start();
date_default_timezone_set("Asia/Calcutta");

function generateExcel($fileName, $excelData) {
    $xlsx = CodexWorld\PhpXlsxGenerator::fromArray($excelData);
    $xlsx->downloadAs($fileName);
    exit;
}

function generatePDF($fileName, $excelData) {
    $html = '<h3>Device Report</h3>';
    $html .= '<table border="1" cellpadding="5" cellspacing="0">';
    $html .= '<tr>';
    foreach($excelData[0] as $header) {
        $html .= "<th style='background:#f2f2f2'>{$header}</th>";
    }
    $html .= '</tr>';

    for($i=1; $i<count($excelData); $i++) {
        $html .= '<tr>';
        foreach($excelData[$i] as $cell) {
            $cell = strip_tags($cell); // remove HTML tags
            $html .= "<td>{$cell}</td>";
        }
        $html .= '</tr>';
    }
    $html .= '</table>';

    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4','landscape');
    $dompdf->render();
    $dompdf->stream($fileName, ["Attachment" => true]);
    exit;
}

if (isset($_GET['device_id'])) {
    $device_id = $_GET['device_id'];
    $date = $_GET['date'];
    $type = $_GET['type'] ?? 'excel'; // excel or pdf

    $fileName = "report_" . $date . ($type=='pdf'?'.pdf':'.xlsx');

    $excelData[] = ['Sno','Device ID','Site Name','ON Time','OFF Time','Status'];

    $cat = mysqli_query($con,"SELECT * FROM alarm_history WHERE device_id='$device_id' AND date='$date' ORDER BY sno DESC");
    if ($cat && mysqli_num_rows($cat) > 0) {
        $i = 1;
        while ($row = mysqli_fetch_assoc($cat)) {
            // Site names
            $site_names = '';
            $sitecat = mysqli_query($con,"SELECT site_name FROM device WHERE device_id='".$row['device_id']."' ORDER BY sno DESC");
            while($srow = mysqli_fetch_assoc($sitecat)) {
                $site_names .= $srow['site_name'].', ';
            }
            $site_names = rtrim($site_names, ', ');

            // Status
            $status_band_hone_ka = $row['status_band_hone_ka'] ?? 2;
            if($status_band_hone_ka==0) $status_text='Not Respond';
            elseif($status_band_hone_ka==1) $status_text='Respond';
            else $status_text='Nill';

            $lineData = [
                $i,
                $row['device_id'],
                $site_names,
                $row['on_time'],
                $row['off_time'],
                $status_text
            ];

            $excelData[] = $lineData;
            $i++;
        }
    }

    if($type=='pdf') {
        generatePDF($fileName, $excelData);
    } else {
        generateExcel($fileName, $excelData);
    }
}
?>
