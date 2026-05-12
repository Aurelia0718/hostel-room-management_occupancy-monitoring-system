<?php
require('../fPDF/fpdf.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? 'Report';
    $columns = json_decode($_POST['columns'], true) ?? [];
    $data = json_decode($_POST['data'], true) ?? [];

    $pdf = new FPDF();
    $pdf->AddPage('L'); // Landscape for spacious columns
    $pdf->SetFont('Arial', 'B', 16);

    // Title
    $pdf->Cell(0, 10, 'Ho Ho Hostel', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, $title, 0, 1, 'C');
    $pdf->Cell(0, 10, 'Date: ' . date('F j, Y'), 0, 1, 'C');
    $pdf->Ln(10);

    $chartImage = $_POST['chartImage'] ?? null;
    if ($chartImage) {
        $parts = explode(';', $chartImage);
        if (count($parts) > 1) {
            $base64 = explode(',', $parts[1])[1];
            $imgData = base64_decode($base64);

            $tempFile = sys_get_temp_dir() . '/' . uniqid() . '.png';
            file_put_contents($tempFile, $imgData);

            // A4 Landscape is ~297mm wide. Center for 80mm image is ~108.5
            $pdf->Image($tempFile, 108.5, $pdf->GetY(), 80, 80);
            $pdf->Ln(85); // Move Y past the image

            unlink($tempFile);
        }
    }

    $colWidths = isset($_POST['widths']) ? json_decode($_POST['widths'], true) : null;

    // Table Header
    $pdf->SetFont('Arial', 'B', 10);
    $defaultWidth = 277 / count($columns); // 277mm is approx width for A4 Landscape minus margins
    
    foreach ($columns as $i => $col) {
        $w = $colWidths ? ($colWidths[$i] ?? $defaultWidth) : $defaultWidth;
        $pdf->Cell($w, 10, $col, 1);
    }
    $pdf->Ln();

    // Table Rows
    $pdf->SetFont('Arial', '', 10);
    foreach ($data as $row) {
        // Find row max height if using MultiCell, but simple Cell is fine since we have more space now
        $i = 0;
        foreach ($row as $cell) {
            $w = $colWidths ? ($colWidths[$i] ?? $defaultWidth) : $defaultWidth;
            // No strict truncation to allow full names to fit, limit to 60 just in case
            $pdf->Cell($w, 10, substr((string)$cell, 0, 60), 1);
            $i++;
        }
        $pdf->Ln();
    }

    $pdf->Output();
} else {
    echo "Invalid Request";
}
?>
