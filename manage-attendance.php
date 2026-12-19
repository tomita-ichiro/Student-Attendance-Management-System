<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

if (empty($_SESSION['teacherID'])) {
    header('Location: login.php');
    exit();
}

$teacherID = (int) $_SESSION['teacherID'];

$classStmt = $pdo->prepare('SELECT CLASS_ID, CLASS_NAME FROM CLASSES WHERE TEACHER_ID = :teacherID ORDER BY CLASS_ID ASC');
$classStmt->execute([':teacherID' => $teacherID]);
$classes = $classStmt->fetchAll();

$selectedClassId = !empty($_GET['classid']) ? (int) $_GET['classid'] : 0;
$selectedDate = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['date'])
    ? (string) $_GET['date']
    : '';

// Handle delete date action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_date']) && $selectedClassId > 0) {
    $dateToDelete = (string) $_POST['delete_date'];
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateToDelete)) {
        $delStmt = $pdo->prepare(
            'DELETE FROM ATTENDANCE
             WHERE CLASS_ID = :classID
               AND SUBSTR(ATTENDANCE_TIME, 1, 10) = :dateToDelete'
        );
        $delStmt->execute([':classID' => $selectedClassId, ':dateToDelete' => $dateToDelete]);
    }
    header('Location: manage-attendance.php?classid=' . $selectedClassId);
    exit();
}

$dates = [];
if ($selectedClassId > 0) {
    $dateStmt = $pdo->prepare(
        'SELECT DISTINCT SUBSTR(ATTENDANCE_TIME, 1, 10) AS ATTENDANCE_DATE
         FROM ATTENDANCE
         WHERE CLASS_ID = :classID
         ORDER BY ATTENDANCE_DATE DESC'
    );
    $dateStmt->execute([':classID' => $selectedClassId]);
    $dates = $dateStmt->fetchAll(PDO::FETCH_COLUMN);
}

$attendances = [];
if ($selectedClassId > 0 && $selectedDate !== '') {
    $attStmt = $pdo->prepare(
        "SELECT
            s.STUDENT_ID,
            s.STUDENT_NAME,
            COALESCE(a.ATTENDANCE_TIME, 'N/A') AS ATTENDANCE_TIME,
            CASE WHEN a.ATTENDED = 'Y' THEN 'Present' ELSE 'Absent' END AS ATTENDED,
            COALESCE(a.VERIFICATION_METHOD, 'MANUAL') AS VERIFICATION_METHOD,
            a.CONFIDENCE_SCORE
         FROM ENROLLS e
         JOIN STUDENTS s ON e.STUDENT_ID = s.STUDENT_ID
         LEFT JOIN ATTENDANCE a
            ON s.STUDENT_ID = a.STUDENT_ID
            AND a.CLASS_ID = e.CLASS_ID
            AND SUBSTR(a.ATTENDANCE_TIME, 1, 10) = :attendanceDate
         WHERE e.CLASS_ID = :classID
         ORDER BY s.STUDENT_ID ASC"
    );
    $attStmt->execute([
        ':classID' => $selectedClassId,
        ':attendanceDate' => $selectedDate,
    ]);
    $attendances = $attStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Attendance | AI-SAMS</title>
    <link rel="stylesheet" href="css/manage-attendance.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .red-button {
            background-color: #dc2626;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            margin-bottom: 12px;
        }
        .red-button:hover { background-color: #b91c1c; }
        .ai-cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #2563eb;
            color: #fff;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 6px;
            font-weight: 600;
            margin-left: 10px;
        }
        .ai-cta-btn:hover { background: #1d4ed8; }
        .badge-present { background: #dcfce7; color: #166534; padding: 3px 10px; border-radius: 999px; font-weight: 600; font-size: 12px; }
        .badge-absent { background: #fee2e2; color: #991b1b; padding: 3px 10px; border-radius: 999px; font-weight: 600; font-size: 12px; }
        .badge-ai { background: #dbeafe; color: #1e40af; padding: 3px 10px; border-radius: 999px; font-weight: 600; font-size: 12px; }
    </style>
</head>
<body>
    <?php require 'sidebar-teacher.php'; ?>
    <div class="main-content">
        <div class="header-wrapper">
            <div class="header-title-container">
                <span>Teacher</span>
                <h2>Manage Attendance</h2>
            </div>
            <img src="images/teacher.png" alt="Teacher">
        </div>

        <div class="add-course-container">
            <a href="add-attendance-teacher.php" class="add-attendance-button">Add Attendance Session</a>
            <a href="face-attendance-teacher.php<?= $selectedClassId > 0 ? '?classId=' . $selectedClassId . ($selectedDate !== '' ? '&date=' . urlencode($selectedDate) : '') : '' ?>" class="ai-cta-btn">
                <i class="fa-solid fa-camera"></i> Launch AI Face Scanner
            </a>
        </div>

        <form method="GET" action="manage-attendance.php">
            <label for="classid">Class:</label>
            <select id="classid" name="classid" required>
                <option value="" disabled <?= $selectedClassId === 0 ? 'selected' : '' ?>>Select Class</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?= (int) $class['CLASS_ID'] ?>" <?= ($selectedClassId === (int) $class['CLASS_ID']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($class['CLASS_NAME']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">View Dates</button>
        </form>

        <?php if (!empty($dates) && $selectedDate === ''): ?>
            <h3>Session Dates</h3>
            <ul>
                <?php foreach ($dates as $date): ?>
                    <li>
                        <a href="manage-attendance.php?classid=<?= $selectedClassId ?>&date=<?= urlencode((string) $date) ?>">
                            <?= htmlspecialchars((string) $date) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php elseif ($selectedClassId > 0 && empty($dates)): ?>
            <p>No attendance dates found for the selected class yet. Create a session or start the AI Face Scanner.</p>
        <?php endif; ?>

        <?php if (!empty($attendances)): ?>
            <button onclick="window.location.href='manage-attendance.php?classid=<?= $selectedClassId ?>';">Back to Dates</button>
            <h3>Attendance Records (<?= htmlspecialchars($selectedDate) ?>)</h3>
            <form method="POST" action="manage-attendance.php?classid=<?= $selectedClassId ?>">
                <input type="hidden" name="delete_date" value="<?= htmlspecialchars($selectedDate) ?>">
                <button type="submit" class="red-button" onclick="return confirm('Delete all attendance records for this date?');">Delete Session</button>
            </form>
            <table>
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Attendance Time</th>
                        <th>Status</th>
                        <th>Verification Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendances as $att): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $att['STUDENT_ID']) ?></td>
                            <td><?= htmlspecialchars($att['STUDENT_NAME']) ?></td>
                            <td><?= htmlspecialchars($att['ATTENDANCE_TIME']) ?></td>
                            <td>
                                <span class="<?= $att['ATTENDED'] === 'Present' ? 'badge-present' : 'badge-absent' ?>">
                                    <?= htmlspecialchars($att['ATTENDED']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (str_starts_with((string) $att['VERIFICATION_METHOD'], 'FACE_')): ?>
                                    <span class="badge-ai">
                                        <?= htmlspecialchars((string) $att['VERIFICATION_METHOD']) ?>
                                        <?= $att['CONFIDENCE_SCORE'] !== null ? ' (' . number_format((float) $att['CONFIDENCE_SCORE'], 1) . '%)' : '' ?>
                                    </span>
                                <?php else: ?>
                                    <?= htmlspecialchars((string) $att['VERIFICATION_METHOD']) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($selectedDate !== ''): ?>
            <button onclick="window.location.href='manage-attendance.php?classid=<?= $selectedClassId ?>';">Back to Dates</button>
            <p>No attendance records found for the selected date.</p>
        <?php endif; ?>
    </div>
</body>
</html>
