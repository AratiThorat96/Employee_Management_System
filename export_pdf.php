<?php

include "auth.php";
include "helpers.php";

require_login();

$employees = fetch_all_employees($conn);

$lines = [
    "Employee Report",
    "Generated: " . date("Y-m-d H:i:s"),
    str_repeat("-", 90),
];

foreach ($employees as $employee) {
    $line = sprintf(
        "#%s | %s | %s | %s | %s",
        $employee["id"],
        $employee["name"],
        $employee["email"],
        $employee["phone"],
        $employee["department"]
    );

    $lines[] = substr($line, 0, 110);
}

if (count($lines) === 3) {
    $lines[] = "No employee records found.";
}

$y = 800;
$content = "BT\n/F1 12 Tf\n";

foreach ($lines as $line) {
    $content .= "1 0 0 1 40 " . $y . " Tm (" . pdf_text_escape($line) . ") Tj\n";
    $y -= 18;

    if ($y < 40) {
        break;
    }
}

$content .= "ET";
$length = strlen($content);

$pdf = "%PDF-1.4\n";
$offsets = [];

$offsets[] = strlen($pdf);
$pdf .= "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n";

$offsets[] = strlen($pdf);
$pdf .= "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n";

$offsets[] = strlen($pdf);
$pdf .= "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n";

$offsets[] = strlen($pdf);
$pdf .= "4 0 obj << /Length " . $length . " >> stream\n" . $content . "\nendstream endobj\n";

$offsets[] = strlen($pdf);
$pdf .= "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";

$xrefOffset = strlen($pdf);
$pdf .= "xref\n0 6\n";
$pdf .= "0000000000 65535 f \n";

foreach ($offsets as $offset) {
    $pdf .= sprintf("%010d 00000 n \n", $offset);
}

$pdf .= "trailer << /Size 6 /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

header("Content-Type: application/pdf");
header("Content-Disposition: attachment; filename=employees-" . date("Y-m-d") . ".pdf");
header("Content-Length: " . strlen($pdf));

echo $pdf;
exit;

?>
