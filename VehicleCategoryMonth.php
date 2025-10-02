<?php
include 'connection_p.php';

// Get parameters from GET
$DIVISION = isset($_GET['DIVISION']) ? $_GET['DIVISION'] : '';
$CATEGORY = isset($_GET['CATEGORY']) ? $_GET['CATEGORY'] : '';
$FYEAR = isset($_GET['FYEAR']) ? $_GET['FYEAR'] : '';

// Build WHERE clause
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
if ($FYEAR !== '') {
    $where[] = "FYEAR = ?";
    $params[] = $FYEAR;
}

$where_sql = '';
if (count($where) > 0) {
    $where_sql = 'WHERE ' . implode(' AND ', $where);
}

$query = "SELECT DIVISION, CATEGORY, FYEAR, THISYEAR, MONTH, TOTAL FROM DASHBOARD.DIVISION_CATEGORY_MONTHFYEAR_YEAR_SUMMARY $where_sql";

// Prepare and execute for first connection
if (count($params) > 0) {
    $stmt1 = db2_prepare($conn, $query);
    foreach ($params as $i => $val) {
        ${"param$i"} = $val;
        db2_bind_param($stmt1, $i + 1, "param$i", DB2_PARAM_IN);
    }
    db2_execute($stmt1);
    $result4w = $stmt1;
} else {
    $result4w = db2_exec($conn, $query);
}

// Prepare and execute for second connection
if (count($params) > 0) {
    $stmt2 = db2_prepare($conn2, $query);
    foreach ($params as $i => $val) {
        ${"param$i"} = $val;
        db2_bind_param($stmt2, $i + 1, "param$i", DB2_PARAM_IN);
    }
    db2_execute($stmt2);
    $result2w = $stmt2;
} else {
    $result2w = db2_exec($conn2, $query);
}

if ($result4w === false) {
    die(json_encode(['error' => db2_stmt_errormsg()]));
}
if ($result2w === false) {
    die(json_encode(['error' => db2_stmt_errormsg()]));
}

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

$output = array_merge($data_conn1, $data_conn2);

header('Content-Type: application/json');
echo json_encode($output, JSON_PRETTY_PRINT);
?>