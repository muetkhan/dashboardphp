<?php
include 'connection_p.php';

function getChallanData($conn, $filters) {
    $whereClauses = [];

    // Accept both 'financialyear' and 'FYEAR' as parameter names
    $financialYear = $filters['financialyear'] ?? $filters['FYEAR'] ?? null;
    $currentFY = (date('m') >= 7) 
        ? date('Y') . '-' . (date('Y') + 1)
        : (date('Y') - 1) . '-' . date('Y');

    // Decide table based on financial year
    $table = 'DASHBOARD.CHALLAN_CYEAR';
    if (!empty($financialYear) && $financialYear !== $currentFY) {
        $table = 'DASHBOARD.CHALLAN_5YEARS';
    }

    if (!empty($financialYear)) {
        $fy = addslashes($financialYear);
        $whereClauses[] = "FINANCIALYEAR = '$fy'";
    }

    if (!empty($filters['Division'])) {
        $division = strtoupper(trim($filters['Division']));
        $whereClauses[] = "c.DIVISION = '$division'";
    }

    if (!empty($filters['category'])) {
        $category = strtoupper(trim($filters['category']));
        $whereClauses[] = "cc.CATEGORY = '$category'";
    }

    // Build the WHERE string
    $where = '';
    if (!empty($whereClauses)) {
        $where = ' AND ' . implode(' AND ', $whereClauses);
    }

    // SQL query
    $query = "
        SELECT DESCRIPTIONCODE,
               COUNT(DISTINCT CHALLANID) AS NO_CHALLANS,
               SUM(CAST(AMOUNT AS BIGINT)) AS AMOUNT
        FROM $table c
        WHERE 1=1
          $where
        GROUP BY DESCRIPTIONCODE
    ";
    //die($query);
    $result = db2_exec($conn, $query); 
    if (!$result) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['error' => 'DB2 Query Failed', 'details' => db2_stmt_errormsg()]);
        exit;
    }
    $dataMap = [];

    while ($row = db2_fetch_assoc($result)) {
        $row = array_change_key_case($row, CASE_LOWER);
        $code = $row['descriptioncode'];

        $dataMap[$code] = [
            'NO_CHALLANS' => (int)$row['no_challans'],
            'AMOUNT' => (int)$row['amount']
        ];
    }

    return $dataMap;
}

// Accept both 'financialyear' and 'FYEAR' as parameter names
$filters = [
    'financialyear' => $_GET['financialyear'] ?? $_GET['FYEAR'] ?? null,
    'division' => $_GET['division'] ?? null,
    'category' => $_GET['category'] ?? null
];

$map4w = getChallanData($conn, $filters);
$map2w = getChallanData($conn2, $filters);

$mergedData = [];
$allCodes = array_unique(array_merge(array_keys($map4w), array_keys($map2w)));

foreach ($allCodes as $code) {
    $challans = ($map4w[$code]['NO_CHALLANS'] ?? 0) + ($map2w[$code]['NO_CHALLANS'] ?? 0);
    $amount = ($map4w[$code]['AMOUNT'] ?? 0) + ($map2w[$code]['AMOUNT'] ?? 0);

    $mergedData[] = [
        'DESCRIPTIONCODE' => $code,
        'NO_CHALLANS' => $challans,
        'AMOUNT' => $amount
    ];
}

// Sort $mergedData by amount descending
usort($mergedData, function($a, $b) {
    return $b['AMOUNT'] <=> $a['AMOUNT'];
});

header('Content-Type: application/json');
echo json_encode($mergedData, JSON_PRETTY_PRINT);
?>
