<?php

include "auth.php";
include "helpers.php";

require_login();

$employees = fetch_all_employees($conn);

header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=employees-" . date("Y-m-d") . ".csv");

$output = fopen("php://output", "w");
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ["ID", "Name", "Email", "Phone", "Department", "Photo", "Created At"]);

foreach ($employees as $employee) {
    fputcsv($output, [
        $employee["id"],
        $employee["name"],
        $employee["email"],
        $employee["phone"],
        $employee["department"],
        $employee["photo"],
        $employee["created_at"],
    ]);
}

fclose($output);
exit;

?>
