<?php
header('Content-Type: text/html; charset=utf-8');

function generateTable($data) {
    // Check if data is valid
    if (!is_array($data) || empty($data)) {
        return '<tr><td colspan="6" class="text-center">No data available</td></tr>';
    }

    // Group data by division
    $divisionSums = [];
    foreach ($data as $row) {
        $div = $row['DIVISION'];
        if (!isset($divisionSums[$div])) {
            $divisionSums[$div] = [
                'MCR' => 0,
                'Com' => 0,
                'N-Com' => 0,
                'MC' => 0
            ];
        }
        
        switch($row['CATEGORY']) {
            case 'Com-Rickshaw':
                $divisionSums[$div]['MCR'] += (int)$row['THISYEAR'];
                break;
            case 'Commercial':
                $divisionSums[$div]['Com'] += (int)$row['THISYEAR'];
                break;
            case 'Non-Commercial':
                $divisionSums[$div]['N-Com'] += (int)$row['THISYEAR'];
                break;
            case 'Motorcycles':
                $divisionSums[$div]['MC'] += (int)$row['THISYEAR'];
                break;
        }
    }

    // Calculate grand totals
    $grandTotal = ['MCR' => 0, 'Com' => 0, 'N-Com' => 0, 'MC' => 0];
    
    ob_start();
    foreach ($divisionSums as $division => $counts) {
        $total = array_sum($counts);
        foreach ($counts as $type => $count) {
            $grandTotal[$type] += $count;
        }
        ?>
        <tr>
            <td class="fw-semibold"><?php echo htmlspecialchars($division); ?></td>
            <td class="text-end pe-4"><?php echo number_format($counts['MCR']); ?></td>
            <td class="text-end pe-4"><?php echo number_format($counts['Com']); ?></td>
            <td class="text-end pe-4"><?php echo number_format($counts['N-Com']); ?></td>
            <td class="text-end pe-4"><?php echo number_format($counts['MC']); ?></td>
            <td class="text-end pe-4 fw-bold"><?php echo number_format($total); ?></td>
        </tr>
        <?php
    }
    
    $finalTotal = array_sum($grandTotal);
    ?>
    <tr class="table-secondary">
        <td class="fw-bold">Grand Total</td>
        <td class="text-end pe-4 fw-bold"><?php echo number_format($grandTotal['MCR']); ?></td>
        <td class="text-end pe-4 fw-bold"><?php echo number_format($grandTotal['Com']); ?></td>
        <td class="text-end pe-4 fw-bold"><?php echo number_format($grandTotal['N-Com']); ?></td>
        <td class="text-end pe-4 fw-bold"><?php echo number_format($grandTotal['MC']); ?></td>
        <td class="text-end pe-4 fw-bold"><?php echo number_format($finalTotal); ?></td>
    </tr>
    <?php
    return ob_get_clean();
}
?>