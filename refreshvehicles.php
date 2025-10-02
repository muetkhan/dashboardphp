<?php
/**
 * DB2 Materialized View Refresh Script (4W and 2W Databases)
 *
 * This script establishes separate connections to two different DB2 databases
 * (mvrdb4w for 4W and mvrdb2w for 2W) and executes REFRESH TABLE commands
 * for the respective materialized views (MQTs).
 *
 * NOTE: The 'ibm_db2' PHP extension must be installed and enabled.
 */

// Include connection configuration and strings from the separate file
// This line pulls in $database, $database2, $user, $password, $conn_string, and $conn_string2
include_once 'connection_p.php';

// Set the response header to indicate JSON content
header('Content-Type: application/json');

// --- DB2 Connection Setup ---
$conn = false;
$conn2 = false;
$response = ["success" => false, "message" => ""];

try {
    // 1. Connect to 4W database (mvrdb4w) using the connection string defined in connection_p.php
    $conn = db2_connect($conn_string, '', ''); // 4W database connection

    if (!$conn) {
        // If 4W connection fails, capture the error message and exit
        // $database is defined in connection_p.php
        $response["message"] = "DB2 4W Connection Failed to {$database}: " . db2_conn_errormsg();
        throw new Exception("4W Connection Error");
    }

    // 2. Connect to 2W database (mvrdb2w) using the connection string defined in connection_p.php
    $conn2 = db2_connect($conn_string2, '', ''); // 2W database connection

    if (!$conn2) {
        // If 2W connection fails, capture the error message and exit
        // $database2 is defined in connection_p.php
        $response["message"] = "DB2 2W Connection Failed to {$database2}: " . db2_conn_errormsg();
        throw new Exception("2W Connection Error");
    }

    // --- Materialized View Refresh Queries ---

    // Query 1: Refresh 4W (Monthly Summary) on $conn (4W DB)
    $query4w = "REFRESH TABLE DASHBOARD.DIVISION_CATEGORY_MONTH_SUMMARY";
    $stmt4w = db2_exec($conn, $query4w);

    if (!$stmt4w) {
        $error_message = db2_stmt_errormsg();
        $response["message"] = "4W Refresh Failed: " . $error_message . " (Query: " . $query4w . ")";
        throw new Exception("4W Query Execution Error");
    }
    
    // Query 2: Refresh 2W (Category Summary) on $conn2 (2W DB)
    $query2w = "REFRESH TABLE DASHBOARD.DIVISION_CATEGORY_SUMMARY";
    $stmt2w = db2_exec($conn2, $query2w);

    if (!$stmt2w) {
        $error_message = db2_stmt_errormsg();
        $response["message"] = "2W Refresh Failed: " . $error_message . " (Query: " . $query2w . ")";
        throw new Exception("2W Query Execution Error");
    }

    // If we reach this point, all connections and queries were successful
    $response["success"] = true;
    $response["message"] = "4W and 2W materialized views refreshed successfully.";

} catch (Exception $e) {
    // Catch any connection or execution errors
    if (empty($response["message"])) {
        $response["message"] = "General Script Error: " . $e->getMessage();
    }
} finally {
    // Close both DB2 connections if they were successfully opened
    if ($conn) {
        db2_close($conn);
    }
    if ($conn2) {
        db2_close($conn2);
    }
}

// Output the final JSON result
echo json_encode($response);
?>
