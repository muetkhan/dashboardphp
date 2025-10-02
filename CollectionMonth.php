<?php
include 'connection_p.php';

if (!$conn || !$conn2) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Accept both 'financialyear' and 'FYEAR' as parameter names
$financialYear = $_GET['financialyear'] ?? $_GET['FYEAR'] ?? null;
$division = isset($_GET['Division']) ? $_GET['Division'] : null;
$category = isset($_GET['Category']) ? $_GET['Category'] : null;

// Determine current financial year (e.g., 2024-2025)
$currentFY = (date('m') >= 7)
    ? date('Y') . '-' . (date('Y') + 1)
    : (date('Y') - 1) . '-' . date('Y');

// Decide table based on financial year
$table = 'DASHBOARD.CHALLAN_CYEAR';
if (!empty($financialYear) && $financialYear !== $currentFY) {
    $table = 'DASHBOARD.CHALLAN_5YEARS';
}

$whereClauses = [];

if (!empty($financialYear)) {
    $fy = addslashes($financialYear);
    $whereClauses[] = "FINANCIALYEAR = '$fy'";
}

if ($division !== null) {
    $division_escaped = str_replace("'", "''", $division);
    $whereClauses[] = "cc.DIVISION = '$division_escaped'";
}

if ($category !== null) {
    $category_escaped = str_replace("'", "''", $category);
    $whereClauses[] = "c.CATEGORY = '$category_escaped'";
}

$whereSQL = "";
if (!empty($whereClauses)) {
    $whereSQL = " WHERE " . implode(" AND ", $whereClauses);
}

$query = "SELECT 
    MONTHNAME(cc.CHALLANDATE) AS Month,
    CASE MONTH(cc.CHALLANDATE)
        WHEN 7 THEN 1 WHEN 8 THEN 2 WHEN 9 THEN 3 WHEN 10 THEN 4
        WHEN 11 THEN 5 WHEN 12 THEN 6 WHEN 1 THEN 7 WHEN 2 THEN 8
        WHEN 3 THEN 9 WHEN 4 THEN 10 WHEN 5 THEN 11 WHEN 6 THEN 12
    END AS FiscalMonthOrder, 
    SUM(cc.AMOUNT) AS TotalAmount,  
    SUM(SUM(cc.AMOUNT)) OVER (
        ORDER BY
            CASE MONTH(cc.CHALLANDATE)
                WHEN 7 THEN 1 WHEN 8 THEN 2 WHEN 9 THEN 3 WHEN 10 THEN 4
                WHEN 11 THEN 5 WHEN 12 THEN 6 WHEN 1 THEN 7 WHEN 2 THEN 8
                WHEN 3 THEN 9 WHEN 4 THEN 10 WHEN 5 THEN 11 WHEN 6 THEN 12
            END
        ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
    ) AS CumulativeAmount
FROM $table cc
$whereSQL
GROUP BY 
    MONTHNAME(cc.CHALLANDATE), 
    MONTH(cc.CHALLANDATE)
ORDER BY 2";

$result4w = db2_exec($conn, $query); 
$result2w = db2_exec($conn2, $query); 

$map4w = [];
while ($row = db2_fetch_assoc($result4w)) {
    $row = array_change_key_case($row, CASE_LOWER);
    $map4w[$row['fiscalmonthorder']] = $row;
}

$map2w = [];
while ($row = db2_fetch_assoc($result2w)) {
    $row = array_change_key_case($row, CASE_LOWER);
    $map2w[$row['fiscalmonthorder']] = $row;
}

$data = [];
$cumulative = 0;

for ($i = 1; $i <= 12; $i++) {
    $monthName = $map4w[$i]['month'] ?? $map2w[$i]['month'] ?? 'Unknown';
    $amount4w = $map4w[$i]['totalamount'] ?? 0;
    $amount2w = $map2w[$i]['totalamount'] ?? 0;

    $total = $amount4w + $amount2w;
    $cumulative += $total;

    $data[] = [
        'Month' => $monthName,
        'FiscalMonthOrder' => $i,
        'TotalAmount' => $total,
        'CumulativeAmount' => $cumulative
    ];
}

header('Content-Type: application/json');
echo json_encode($data, JSON_PRETTY_PRINT);
?>
