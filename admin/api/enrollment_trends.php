<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

require_once dirname(__DIR__) . '/includes/init.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_super_admin();

$baseDir = dirname(__DIR__, 2); // admin/api -> site root

$response = [
    'status' => 'success',
    'labels' => [],
    'total_enrollees' => [],
    'points' => []
];

$semesterOrder = static function (string $semester): int {
    $s = strtolower(trim($semester));
    if (strpos($s, '1st') !== false || strpos($s, 'first') !== false) {
        return 1;
    }
    if (strpos($s, '2nd') !== false || strpos($s, 'second') !== false) {
        return 2;
    }
    if (strpos($s, 'summer') !== false || strpos($s, 'midyear') !== false || strpos($s, 'mid-year') !== false) {
        return 3;
    }
    return 4;
};

$numeric = static function ($val): float {
    if ($val === null || $val === '') {
        return 0.0;
    }
    $cleaned = str_replace(',', '', (string)$val);
    $num = is_numeric($cleaned) ? (float)$cleaned : 0.0;
    return is_finite($num) ? $num : 0.0;
};

$computeTotal = static function (string $csvPath) use ($numeric): float {
    if (!is_readable($csvPath)) {
        return 0.0;
    }
    $handle = fopen($csvPath, 'r');
    if (!$handle) {
        return 0.0;
    }
    $header = fgetcsv($handle);
    if (!$header) {
        fclose($handle);
        return 0.0;
    }
    $header = array_map(static fn($h) => strtolower(trim((string)$h)), $header);

    $data = [];
    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) !== count($header)) {
            continue;
        }
        $dataRow = [];
        foreach ($header as $i => $colName) {
            $dataRow[$colName] = $row[$i] ?? '';
        }
        $data[] = $dataRow;
    }
    fclose($handle);

    if (empty($data)) {
        return 0.0;
    }

    $courseKey = null;
    foreach (['course', 'coursename', 'program'] as $key) {
        if (in_array($key, $header, true)) {
            $courseKey = $key;
            break;
        }
    }
    $isAggregateRow = static function ($row) use ($courseKey): bool {
        if (!$courseKey || !isset($row[$courseKey])) {
            return false;
        }
        $v = strtolower(trim((string)$row[$courseKey]));
        return $v === 'overall total' || $v === 'overall' || $v === 'total';
    };

    $yearCols = array_values(array_filter($header, static function ($col) {
        return preg_match('/^y\d+_total$/i', $col) || preg_match('/^year\d+$/i', $col);
    }));

    $totalFromYears = 0.0;
    if (!empty($yearCols)) {
        foreach ($data as $row) {
            if ($isAggregateRow($row)) {
                continue;
            }
            foreach ($yearCols as $col) {
                $totalFromYears += $numeric($row[$col] ?? 0);
            }
        }
        return $totalFromYears;
    }

    $totalAllKeys = ['total_all', 'totalall', 'total'];
    $hasTotalAll = false;
    $totalAll = 0.0;
    foreach ($data as $row) {
        if ($isAggregateRow($row)) {
            continue;
        }
        foreach ($totalAllKeys as $key) {
            if (array_key_exists($key, $row)) {
                $hasTotalAll = true;
                $totalAll += $numeric($row[$key]);
                break;
            }
        }
    }
    if ($hasTotalAll) {
        return $totalAll;
    }

    $maleKeys = ['total_male', 'totalmale', 'male'];
    $femaleKeys = ['total_female', 'totalfemale', 'female'];
    $hasGender = false;
    $genderTotal = 0.0;
    foreach ($data as $row) {
        if ($isAggregateRow($row)) {
            continue;
        }
        foreach ($maleKeys as $key) {
            if (array_key_exists($key, $row)) {
                $genderTotal += $numeric($row[$key]);
                $hasGender = true;
                break;
            }
        }
        foreach ($femaleKeys as $key) {
            if (array_key_exists($key, $row)) {
                $genderTotal += $numeric($row[$key]);
                $hasGender = true;
                break;
            }
        }
    }
    return $hasGender ? $genderTotal : 0.0;
};

$query = "SELECT id, school_year, semester, file_path, uploaded_at 
          FROM csv_uploads 
          WHERE status = 'completed' 
            AND school_year IS NOT NULL 
            AND semester IS NOT NULL";
$result = $conn->query($query);

if (!$result) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error' => 'Database error']);
    exit;
}

$points = [];
while ($row = $result->fetch_assoc()) {
    $sy = trim((string)($row['school_year'] ?? ''));
    $sem = trim((string)($row['semester'] ?? ''));
    $filePath = $row['file_path'] ?? '';
    $fullPath = $baseDir . DIRECTORY_SEPARATOR . $filePath;
    if (!is_file($fullPath) || !is_readable($fullPath)) {
        continue;
    }
    $total = $computeTotal($fullPath);

    $startYear = 0;
    if (preg_match('/^(\d{4})-\d{4}$/', $sy, $m)) {
        $startYear = (int)$m[1];
    }

    $points[] = [
        'label' => $sy . ' ' . $sem,
        'school_year' => $sy,
        'semester' => $sem,
        'semester_label' => $sem,
        'semester_order' => $semesterOrder($sem),
        'total_enrollees' => $total,
        'start_year' => $startYear,
        'uploaded_at' => $row['uploaded_at'] ?? null
    ];
}
$result->free();

usort($points, static function ($a, $b) {
    if ($a['start_year'] === $b['start_year']) {
        return $a['semester_order'] <=> $b['semester_order'];
    }
    return $a['start_year'] <=> $b['start_year'];
});

$response['points'] = array_map(static function ($p) {
    return [
        'label' => $p['label'],
        'school_year' => $p['school_year'],
        'semester' => $p['semester'],
        'semester_label' => $p['semester_label'],
        'total_enrollees' => (float)$p['total_enrollees']
    ];
}, $points);
$response['labels'] = array_values(array_map(static fn($p) => $p['label'], $points));
$response['total_enrollees'] = array_values(array_map(static fn($p) => (float)$p['total_enrollees'], $points));

echo json_encode($response, JSON_PRETTY_PRINT);
