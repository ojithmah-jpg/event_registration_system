<?php
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../backend/db.php';

// =====================================
// DATABASE CONNECTION
// =====================================
if (!isset($pdo) || !($pdo instanceof PDO)) {
    die("Database connection failed. Check backend/db.php");
}
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// =====================================
// HELPER FUNCTIONS
// =====================================
/**
 * Safely escape HTML output.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Get event performance label.
 */
function getPerformance(float $rate): string
{
    if ($rate >= 80) {
        return 'Excellent';
    } elseif ($rate >= 60) {
        return 'Good';
    } elseif ($rate >= 40) {
        return 'Average';
    }
    return 'Low';
}

/**
 * Get CSS class according to performance.
 */
function getPerformanceClass(float $rate): string
{
    if ($rate >= 80) {
        return 'excellent';
    } elseif ($rate >= 60) {
        return 'good';
    } elseif ($rate >= 40) {
        return 'average';
    }
    return 'low';
}

// =====================================
// PDF TEXT ENCODING
// =====================================
/**
 * Convert and escape text for PDF output.
 */
function pdfEncode(mixed $text): string
{
    $text = (string)$text;
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }
    return str_replace(
        ['\\', '(', ')', "\r", "\n"],
        ['\\\\', '\\(', '\\)', ' ', ' '],
        $text
    );
}

// =====================================
// NATIVE PDF GENERATOR
// =====================================
/**
 * Generate attendance summary PDF.
 *
 * @param array $rows
 * @param int $totalEvents
 * @param int $totalRegistered
 * @param int $totalAttended
 * @param float $attendanceRate
 * @param string $filterLabel
 * @return string
 */
function generateAttendancePdf(
    array $rows,
    int $totalEvents,
    int $totalRegistered,
    int $totalAttended,
    float $attendanceRate,
    string $filterLabel
): string {
    $pages = [];
    $chunks = array_chunk($rows, 14);
    if (empty($chunks)) {
        $chunks = [[]];
    }
    foreach ($chunks as $pageIndex => $pageRows) {
        $content = '';

        // =====================================
        // ADD TEXT TO PDF
        // =====================================
        $addText = function (
            int $x,
            int $y,
            string $text,
            int $size = 10,
            bool $bold = false
        ) use (&$content): void {
            $font = $bold ? 'F2' : 'F1';
            $content .= "BT /$font $size Tf $x $y Td (" . pdfEncode($text) . ") Tj ET\n";
        };

        // =====================================
        // ADD HORIZONTAL LINE
        // =====================================
        $addLine = function (int $x1, int $y1, int $x2, int $y2) use (&$content): void {
            $content .= "$x1 $y1 m $x2 $y2 l S\n";
        };

        // =====================================
        // PDF HEADER
        // =====================================
        $addText(35, 550, 'EventIQ - Attendance Summary Report', 19, true);
        $addText(35, 528, 'Generated: ' . date('d M Y H:i'), 9);
        $addText(35, 510, 'Event Filter: ' . $filterLabel, 9);

        // =====================================
        // SUMMARY
        // =====================================
        $addText(35, 475, 'Overall System Summary', 12, true);
        $addText(35, 450, 'Total Events: ' . $totalEvents, 10);
        $addText(225, 450, 'Registered: ' . $totalRegistered, 10);
        $addText(405, 450, 'Attended: ' . $totalAttended, 10);
        $addText(585, 450, 'Attendance Rate: ' . number_format($attendanceRate, 1) . '%', 10);

        // =====================================
        // TABLE HEADINGS
        // =====================================
        $addText(35, 410, 'Event Name', 9, true);
        $addText(225, 410, 'Event Date', 9, true);
        $addText(335, 410, 'Registered', 9, true);
        $addText(435, 410, 'Attended', 9, true);
        $addText(535, 410, 'Rate', 9, true);
        $addText(635, 410, 'Performance', 9, true);
        $addLine(35, 400, 807, 400);
        $y = 378;

        // =====================================
        // TABLE DATA
        // =====================================
        foreach ($pageRows as $row) {
            $registered = (int)$row['registered'];
            $attended = (int)$row['attended'];
            $rate = $registered > 0 ? ($attended / $registered) * 100 : 0;
            $eventName = (string)$row['title'];
            if (strlen($eventName) > 30) {
                $eventName = substr($eventName, 0, 27) . '...';
            }
            $eventDate = date('d M Y', strtotime($row['event_date']));
            $addText(35, $y, $eventName, 9);
            $addText(225, $y, $eventDate, 9);
            $addText(335, $y, (string)$registered, 9);
            $addText(435, $y, (string)$attended, 9);
            $addText(535, $y, number_format($rate, 1) . '%', 9);
            $addText(635, $y, getPerformance($rate), 9);
            $addLine(35, $y - 9, 807, $y - 9);
            $y -= 24;
        }
        if (empty($pageRows)) {
            $addText(35, 375, 'No report records available.', 10);
        }

        // =====================================
        // PDF FOOTER
        // =====================================
        $addLine(35, 45, 807, 45);
        $addText(35, 28, 'EventIQ Event Registration and Attendance Management System', 8);
        $addText(735, 28, 'Page ' . ($pageIndex + 1), 8);
        $pages[] = $content;
    }

    // =====================================
    // CREATE PDF OBJECTS
    // =====================================
    $objects = [];
    $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $pageIds = [];
    foreach ($pages as $index => $content) {
        $pageId = 5 + ($index * 2);
        $contentId = $pageId + 1;
        $pageIds[] = "$pageId 0 R";
        $objects[$pageId] = '<< /Type /Page /Parent 2 0 R ' .
            '/MediaBox [0 0 842 595] ' .
            '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> ' .
            "/Contents $contentId 0 R >>";
        $objects[$contentId] = '<< /Length ' . strlen($content) . " >>\n" .
            "stream\n$content\nendstream";
    }
    $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageIds) .
        '] /Count ' . count($pages) . ' >>';
    $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
    $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
    ksort($objects);

    // =====================================
    // BUILD PDF DOCUMENT
    // =====================================
    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $id => $object) {
        $offsets[$id] = strlen($pdf);
        $pdf .= "$id 0 obj\n";
        $pdf .= "$object\n";
        $pdf .= "endobj\n";
    }
    $xrefPosition = strlen($pdf);
    $objectCount = max(array_keys($objects)) + 1;
    $pdf .= "xref\n";
    $pdf .= "0 $objectCount\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i < $objectCount; $i++) {
        $offset = isset($offsets[$i]) ? $offsets[$i] : 0;
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }
    $pdf .= "trailer\n";
    $pdf .= "<< /Size $objectCount /Root 1 0 R >>\n";
    $pdf .= "startxref\n";
    $pdf .= "$xrefPosition\n";
    $pdf .= "%%EOF";
    return $pdf;
}

// =====================================
// INITIALIZE VARIABLES
// =====================================
$totalEvents = 0;
$totalRegistered = 0;
$totalAttended = 0;
$attendanceRate = 0.0;
$events = [];
$reportRows = [];
$errorMessage = '';
$selectedEvent = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);
$selectedEvent = ($selectedEvent && $selectedEvent > 0) ? $selectedEvent : 0;

// =====================================
// LOAD REPORT DATA
// =====================================
try {
    // Get events for dropdown
    $events = $pdo->query("
        SELECT event_id, title
        FROM events
        ORDER BY event_date DESC
    ")->fetchAll();

    // =====================================
    // TOTAL EVENTS
    // =====================================
    $totalEvents = (int)$pdo->query("
        SELECT COUNT(*)
        FROM events
    ")->fetchColumn();

    // =====================================
    // TOTAL REGISTERED PARTICIPANTS
    // =====================================
    $totalRegistered = (int)$pdo->query("
        SELECT COALESCE(SUM(ticket_count), 0)
        FROM registrations
        WHERE status <> 'Cancelled'
    ")->fetchColumn();

    // =====================================
    // TOTAL ATTENDED PARTICIPANTS
    // =====================================
    $totalAttended = (int)$pdo->query("
        SELECT COUNT(*)
        FROM attendance
    ")->fetchColumn();

    // =====================================
    // OVERALL ATTENDANCE RATE
    // =====================================
    if ($totalRegistered > 0) {
        $attendanceRate = ($totalAttended / $totalRegistered) * 100;
    }

    // =====================================
    // EVENT REPORT QUERY
    // =====================================
    $reportQuery = "
        SELECT
            e.event_id,
            e.title,
            e.event_date,
            COALESCE(r.registered_count, 0) AS registered,
            COALESCE(a.attended_count, 0) AS attended
        FROM events e
        LEFT JOIN (
            SELECT
                event_id,
                SUM(ticket_count) AS registered_count
            FROM registrations
            WHERE status <> 'Cancelled'
            GROUP BY event_id
        ) r ON e.event_id = r.event_id
        LEFT JOIN (
            SELECT
                event_id,
                COUNT(attendance_id) AS attended_count
            FROM attendance
            GROUP BY event_id
        ) a ON e.event_id = a.event_id
    ";
    if ($selectedEvent > 0) {
        $reportQuery .= " WHERE e.event_id = :event_id";
    }
    $reportQuery .= " ORDER BY e.event_date DESC";
    $reportStmt = $pdo->prepare($reportQuery);
    if ($selectedEvent > 0) {
        $reportStmt->bindValue(':event_id', $selectedEvent, PDO::PARAM_INT);
    }
    $reportStmt->execute();
    $reportRows = $reportStmt->fetchAll();

    // =====================================
    // SELECTED EVENT LABEL
    // =====================================
    $filterLabel = 'All Events';
    if ($selectedEvent > 0) {
        foreach ($events as $event) {
            if ((int)$event['event_id'] === $selectedEvent) {
                $filterLabel = $event['title'];
                break;
            }
        }
    }

    // =====================================
    // EXPORT PDF
    // =====================================
    if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
        $pdfContent = generateAttendancePdf(
            $reportRows,
            $totalEvents,
            $totalRegistered,
            $totalAttended,
            (float)$attendanceRate,
            $filterLabel
        );
        $filename = 'eventiq_attendance_report_' . date('Y-m-d') . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdfContent));
        header('Cache-Control: no-store, no-cache');
        echo $pdfContent;
        exit;
    }

    // =====================================
    // EXPORT CSV
    // =====================================
    if (isset($_GET['export']) && $_GET['export'] === 'csv') {
        $filename = 'eventiq_attendance_report_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache');
        $output = fopen('php://output', 'w');

        // Excel UTF-8 support
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, [
            'Event Name',
            'Event Date',
            'Registered Participants',
            'Attended Participants',
            'Attendance Rate',
            'Performance'
        ]);
        foreach ($reportRows as $row) {
            $registered = (int)$row['registered'];
            $attended = (int)$row['attended'];
            $rate = $registered > 0 ? ($attended / $registered) * 100 : 0;
            fputcsv($output, [
                $row['title'],
                $row['event_date'],
                $registered,
                $attended,
                number_format($rate, 2) . '%',
                getPerformance((float)$rate)
            ]);
        }
        fclose($output);
        exit;
    }
} catch (PDOException $exception) {
    error_log('Summary Reports Error: ' . $exception->getMessage());
    $errorMessage = 'Unable to load summary reports. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Summary Reports | Admin | EVENTIQ</title>
    <link rel="stylesheet" href="/event-registration-system/assets/css/admin_summery.css?v=6">
</head>

<body>
    <?php include '../includes/admin_sidenavbar.php'; ?>
    <main class="main-content">
        <!-- PAGE HEADER -->
        <div class="page-header">
            <div class="page-title">
                <span class="page-label">EVENTIQ ADMIN PANEL</span>
                <h2>Summary Reports</h2>
                <p>View and analyze event registration and attendance reports.</p>
            </div>
            <!-- EXPORT BUTTONS -->
            <div class="export-buttons">
                <a class="btn-export" href="?export=csv<?php echo $selectedEvent > 0 ? '&event_id=' . $selectedEvent : ''; ?>">
                    <span class="export-icon">↓</span>
                    Export CSV
                </a>
                <a class="btn-export" href="?export=pdf<?php echo $selectedEvent > 0 ? '&event_id=' . $selectedEvent : ''; ?>">
                    <span class="export-icon">▤</span>
                    Export PDF
                </a>
            </div>
        </div>
        <?php if ($errorMessage !== ''): ?>
            <div class="error-message">
                <?php echo e($errorMessage); ?>
            </div>
        <?php else: ?>
            <!-- SUMMARY CARDS -->
            <div class="summary-cards">
                <div class="summary-card">
                    <div class="card-icon purple">
                        <span>▦</span>
                    </div>
                    <div class="card-content">
                        <p>Total Events</p>
                        <h3><?php echo number_format($totalEvents); ?></h3>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="card-icon blue">
                        <span>♙</span>
                    </div>
                    <div class="card-content">
                        <p>Total Registered</p>
                        <h3><?php echo number_format($totalRegistered); ?></h3>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="card-icon green">
                        <span>✓</span>
                    </div>
                    <div class="card-content">
                        <p>Total Attended</p>
                        <h3><?php echo number_format($totalAttended); ?></h3>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="card-icon orange">
                        <span>%</span>
                    </div>
                    <div class="card-content">
                        <p>Attendance Rate</p>
                        <h3><?php echo number_format($attendanceRate, 1); ?>%</h3>
                    </div>
                </div>
            </div>

            <!-- EVENT ATTENDANCE REPORT -->
            <section class="report-container">
                <div class="report-heading">
                    <div class="report-title">
                        <h4>Event Attendance Report</h4>
                        <p>View registration and attendance information for events.</p>
                    </div>
                    <!-- EVENT FILTER -->
                    <form method="GET" action="" class="filter-form">
                        <div class="filter-box">
                            <span class="filter-icon">☰</span>
                            <select name="event_id" aria-label="Filter by event">
                                <option value="">All Events</option>
                                <?php foreach ($events as $event): ?>
                                    <option value="<?php echo (int)$event['event_id']; ?>" <?php echo $selectedEvent === (int)$event['event_id'] ? 'selected' : ''; ?>>
                                        <?php echo e($event['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="filter-button">Filter</button>
                        <?php if ($selectedEvent > 0): ?>
                            <a href="<?php echo e(basename($_SERVER['PHP_SELF'])); ?>" class="reset-filter">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- REPORT TABLE -->
                <div class="table-responsive">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th>Event Name</th>
                                <th>Event Date</th>
                                <th>Registered</th>
                                <th>Attended</th>
                                <th>Attendance Rate</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($reportRows)): ?>
                                <?php foreach ($reportRows as $row): ?>
                                    <?php
                                    $registered = (int)$row['registered'];
                                    $attended = (int)$row['attended'];
                                    $rate = $registered > 0 ? ($attended / $registered) * 100 : 0.0;
                                    $performance = getPerformance((float)$rate);
                                    $performanceClass = getPerformanceClass((float)$rate);
                                    ?>
                                    <tr>
                                        <td class="event-name"><?php echo e($row['title']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($row['event_date'])); ?></td>
                                        <td><?php echo number_format($registered); ?></td>
                                        <td><?php echo number_format($attended); ?></td>
                                        <td class="attendance-percentage"><?php echo number_format($rate, 1); ?>%</td>
                                        <td>
                                            <span class="performance-badge <?php echo e($performanceClass); ?>">
                                                <?php echo e($performance); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="empty-message">No report records available.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- REPORT FOOTER -->
                <div class="report-footer">
                    <span><?php echo count($reportRows); ?> event(s) displayed</span>
                    <span>
                        <span class="info-symbol">ⓘ</span>
                        Attendance summary
                    </span>
                </div>
            </section>

            <!-- REPORT INFORMATION -->
            <section class="info-card">
                <div class="info-icon">
                    <span>▤</span>
                </div>
                <div class="info-content">
                    <h5>Report Information</h5>
                    <p>This section provides an overview of event registrations, participant attendance, and event performance.</p>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <!--JAVASCRIPT -->
    <script src="/event-registration-system/assets/js/admin_summery.js"></script>
</body>

</html>