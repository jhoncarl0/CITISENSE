<?php
/*
 * CitiSense admin — current report counts as JSON (GET).
 *
 * Runs the automatic Overdue check first, then returns the same counts as
 * the Dashboard, the Reports tabs and the menu badge
 * (partial/report_counts.php). js/report-live.js asks for this every
 * minute, so the numbers and the Overdue tab stay right without reloading.
 */
session_start();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if (empty($_SESSION["admin_id"]) || empty($_SESSION["barangay_id"])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Your session has ended. Please log in again."]);
    exit;
}

// Do not keep the session locked while the database is queried.
$adminID = (string) $_SESSION["admin_id"];
$barangayID = (string) $_SESSION["barangay_id"];
session_write_close();

try {
    require_once __DIR__ . "/../config/database.php";
    require_once __DIR__ . "/partial/overdue.php";
    require_once __DIR__ . "/partial/report_counts.php";

    $changed = csAutoOverdueCheck($conn, $barangayID, $adminID);

    echo json_encode([
        "success" => true,
        "counts" => csReportCounts($conn, $barangayID),
        "becameOverdue" => $changed,
    ]);
} catch (Throwable $error) {
    error_log("CitiSense report counts failed: " . $error->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "The counts could not be loaded."]);
}
