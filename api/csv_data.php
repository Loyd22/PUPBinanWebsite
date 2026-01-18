<?php
/**
 * CSV Data API Endpoint
 * Reads CSV file and returns JSON data for Chart.js visualization
 */

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

// Get CSV file path from query parameter
$csvId = $_GET['id'] ?? null;
if (!$csvId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing CSV ID parameter']);
    exit;
}

// Database connection
require_once __DIR__ . '/../DATAANALYTICS/db.php';

// Get CSV file path from database
$stmt = $conn->prepare("SELECT file_path, school_year, semester FROM csv_uploads WHERE id = ? AND status = 'completed'");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
    exit;
}

$stmt->bind_param('i', $csvId);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row || empty($row['file_path'])) {
    http_response_code(404);
    echo json_encode(['error' => 'CSV file not found']);
    exit;
}

$baseDir = dirname(__DIR__);
$csvPath = $baseDir . DIRECTORY_SEPARATOR . $row['file_path'];
$schoolYear = $row['school_year'] ?? null;
$semester = $row['semester'] ?? null;

if (!file_exists($csvPath)) {
    http_response_code(404);
    echo json_encode(['error' => 'CSV file not found on disk']);
    exit;
}

// Read and parse CSV
$data = [];
$header = [];
$handle = fopen($csvPath, 'r');

if (!$handle) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not read CSV file']);
    exit;
}

// Read header
$header = fgetcsv($handle);
if (!$header) {
    fclose($handle);
    http_response_code(400);
    echo json_encode(['error' => 'Invalid CSV file']);
    exit;
}

// Normalize header names (trim and lowercase)
$header = array_map(function($h) {
    return trim(strtolower($h));
}, $header);

// Read data rows
while (($row = fgetcsv($handle)) !== false) {
    if (count($row) !== count($header)) {
        continue; // Skip malformed rows
    }
    $dataRow = [];
    foreach ($header as $i => $colName) {
        $dataRow[$colName] = isset($row[$i]) ? trim($row[$i]) : '';
    }
    $data[] = $dataRow;
}
fclose($handle);

if (empty($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'CSV file contains no data']);
    exit;
}

// Process data for charts
$result = [
    'status' => 'success',
    'data' => $data,
    'columns' => $header,
    'stats' => [],
    'meta' => [
        'school_year' => $schoolYear,
        'semester' => $semester
    ]
];

// Helpers for stats
$numeric = static function ($val): float {
    if ($val === null || $val === '') {
        return 0.0;
    }
    $cleaned = str_replace(',', '', (string)$val);
    $num = is_numeric($cleaned) ? (float)$cleaned : 0.0;
    return is_finite($num) ? $num : 0.0;
};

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

$totalEnrollment = 0.0;
$totalMale = 0.0;
$totalFemale = 0.0;
$yearTotals = [];
$hasTotalAllColumn = false;
$totalEnrollmentFromTotalAll = 0.0;
$hasGenderColumns = false;

foreach ($data as $row) {
    if ($isAggregateRow($row)) {
        continue;
    }
    
    // Year-level totals (priority calculation)
    foreach ($yearCols as $yearCol) {
        if (!isset($yearTotals[$yearCol])) {
            $yearTotals[$yearCol] = 0.0;
        }
        if (isset($row[$yearCol])) {
            $yearTotals[$yearCol] += $numeric($row[$yearCol]);
        }
    }
    
    // Find total_all column (case-insensitive)
    foreach (['total_all', 'totalall', 'total'] as $key) {
        if (array_key_exists($key, $row)) {
            $hasTotalAllColumn = true;
            $totalEnrollmentFromTotalAll += $numeric($row[$key]);
            break;
        }
    }
    
    // Find gender columns
    foreach (['total_male', 'totalmale', 'male'] as $key) {
        if (array_key_exists($key, $row)) {
            $totalMale += $numeric($row[$key]);
            $hasGenderColumns = true;
            break;
        }
    }
    
    foreach (['total_female', 'totalfemale', 'female'] as $key) {
        if (array_key_exists($key, $row)) {
            $totalFemale += $numeric($row[$key]);
            $hasGenderColumns = true;
            break;
        }
    }
}

if (!empty($yearCols)) {
    $totalEnrollment = array_sum($yearTotals);
} elseif ($hasTotalAllColumn) {
    $totalEnrollment = $totalEnrollmentFromTotalAll;
} elseif ($hasGenderColumns) {
    $totalEnrollment = $totalMale + $totalFemale;
}

$result['stats'] = [
    'total_enrollment' => $totalEnrollment,
    'total_male' => $totalMale,
    'total_female' => $totalFemale,
    'num_courses' => count($data),
    'year_totals' => $yearTotals
];

echo json_encode($result, JSON_PRETTY_PRINT);

