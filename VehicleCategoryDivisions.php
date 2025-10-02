<?php
include 'connection_p.php';

if (!$conn) {
    die(json_encode(['error' => 'DB2 connection failed: ' . db2_conn_errormsg()]));
}
if (!$conn2) {
    die(json_encode(['error' => 'DB2 connection 2 failed: ' . db2_conn_errormsg()]));
}

// Get parameters from GET
$DIVISION = isset($_GET['DIVISION']) ? $_GET['DIVISION'] : '';
$CATEGORY = isset($_GET['CATEGORY']) ? $_GET['CATEGORY'] : '';
$FYEAR = isset($_GET['FYEAR']) ? $_GET['FYEAR'] : '';

// Build WHERE clause dynamically
$where = [];
$params = [];
if ($DIVISION !== '') {
    $where[] = "DIVISION = ?";
    $params[] = $DIVISION;
}
if ($CATEGORY !== '') {
    $where[] = "CATEGORY = ?";
    $params[] = $CATEGORY;
}
// Only add FYEAR filter if table is not DIVISION_CATEGORY_SUMMARY
if ($FYEAR !== '' && !($FYEAR === '2025-2026' || $FYEAR === '') ) {
    $where[] = "FYEAR = ?";
    $params[] = $FYEAR;
}

$where_sql = '';
if (count($where) > 0) {
    $where_sql = 'WHERE ' . implode(' AND ', $where);
}



// Choose table based on FYEAR
if ($FYEAR === '2025-2026' || $FYEAR === '') {
    $table = 'DASHBOARD.DIVISION_CATEGORY_SUMMARY';
} else {
    $table = 'DASHBOARD.DIVISION_FYEAR_CATEGORY_SUMMARY';
}

$query = "SELECT * FROM $table $where_sql ORDER BY TOTAL DESC";

// Debug: Output the query and stop execution
//die($query . "\n" . json_encode($params));

// Send header before any output
header('Content-Type: application/json');

// Print the query and parameters to error log for debugging
error_log("Running query: $query");
error_log("Parameters: " . json_encode($params));

// Count placeholders
$numPlaceholders = substr_count($query, '?');
if ($numPlaceholders !== count($params)) {
    die(json_encode([
        'error' => 'Parameter count does not match placeholders',
        'query' => $query,
        'params' => $params,
        'numPlaceholders' => $numPlaceholders,
        'numParams' => count($params)
    ]));
}

// Prepare and execute for first connection
$stmt1 = db2_prepare($conn, $query);
if ($stmt1 === false) {
    die(json_encode(['error' => db2_stmt_errormsg()]));
}
if ($numPlaceholders > 0) {
    foreach ($params as $i => $val) {
        ${"param$i"} = $val;
        db2_bind_param($stmt1, $i + 1, "param$i", DB2_PARAM_IN);
    }
}
db2_execute($stmt1);
$result4w = $stmt1;

// Prepare and execute for second connection
$stmt2 = db2_prepare($conn2, $query);
if ($stmt2 === false) {
    die(json_encode(['error' => db2_stmt_errormsg()]));
}
if ($numPlaceholders > 0 && count($params) === $numPlaceholders) {
    foreach ($params as $i => $val) {
        ${"param$i"} = $val;
        db2_bind_param($stmt2, $i + 1, "param$i", DB2_PARAM_IN);
    }
}
db2_execute($stmt2);
$result2w = $stmt2;

function fetchResultsAsArray($result) {
    $data = array();
    if ($result) {
        while ($row = db2_fetch_assoc($result)) {
            $data[] = $row;
        }
    }
    return $data;
}

$data_conn1 = fetchResultsAsArray($result4w);
$data_conn2 = fetchResultsAsArray($result2w);

// Merge both arrays into one flat array
$output = array_merge($data_conn1, $data_conn2);

echo json_encode($output, JSON_PRETTY_PRINT);
?>
