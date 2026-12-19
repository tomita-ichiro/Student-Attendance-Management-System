<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

if (empty($_SESSION['studentID'])) {
    header('Location: login.php');
    exit();
}

$studentID = (int) $_SESSION['studentID'];

$stmt = $pdo->prepare(
    'SELECT
        a.ATTENDANCE_ID,
        a.CLASS_ID,
        a.ATTENDANCE_TIME,
        a.ATTENDED,
        a.VERIFICATION_METHOD,
        a.CONFIDENCE_SCORE,
        s.STUDENT_ID,
        c.CLASS_NAME,
        c.CLASS_STARTTIME,
        c.CLASS_ENDTIME
     FROM ATTENDANCE a
     JOIN STUDENTS s ON a.STUDENT_ID = s.STUDENT_ID
     JOIN CLASSES c ON a.CLASS_ID = c.CLASS_ID
     WHERE s.STUDENT_ID = :studentID
     ORDER BY a.ATTENDANCE_TIME DESC'
);
$stmt->execute([':studentID' => $studentID]);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance | AI-SAMS</title>
    <link rel="stylesheet" href="css/attendance-student-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php require 'sidebar-student.php'; ?>

    <div class="main-content">
        <div class="header-wrapper">
            <div class="header-title">
                <span>Student</span>
                <h2>Attendance</h2>
            </div>
            <img src="images/student-icon2.jpg" alt="Student">
        </div>

        <div class="tabular-wrapper">
            <h3 class="main-title">Attendance History</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Session Date</th>
                            <th>Status</th>
                            <th>Verification</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $row): ?>
                            <tr id="row-<?= (int) $row['ATTENDANCE_ID'] ?>">
                                <td><?= htmlspecialchars($row['CLASS_NAME']) ?></td>
                                <td><?= htmlspecialchars(date('d M Y H:i', strtotime((string) $row['ATTENDANCE_TIME']))) ?></td>
                                <td class="attendance-status"><?= $row['ATTENDED'] === 'Y' ? 'Present' : 'Absent' ?></td>
                                <td>
                                    <?= htmlspecialchars((string) ($row['VERIFICATION_METHOD'] ?? 'MANUAL')) ?>
                                    <?= $row['CONFIDENCE_SCORE'] !== null ? ' (' . number_format((float) $row['CONFIDENCE_SCORE'], 1) . '%)' : '' ?>
                                </td>
                                <td>
                                    <?php if ($row['ATTENDED'] === 'N'): ?>
                                        <button class="mark-attendance" onclick="markAttendance(<?= (int) $row['ATTENDANCE_ID'] ?>, <?= (int) $row['CLASS_ID'] ?>)">
                                            <i class="fa-solid fa-check-circle"></i> Check In
                                        </button>
                                    <?php else: ?>
                                        <span class="success-icon">
                                            <i class="fa-solid fa-check-circle"></i> Attended
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5">No attendance records found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="attendance-popup" class="popup-container">
        <div class="popup-content">
            <p>Attendance successfully marked.</p>
            <button onclick="closePopup()">Close</button>
        </div>
    </div>

    <script>
        function markAttendance(attendanceID, classID) {
            fetch("update-attendance.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ attendanceID: attendanceID, classID: classID }),
            })
            .then((response) => response.json())
            .then((data) => {
                if (data.status === "success") {
                    const row = document.getElementById(`row-${attendanceID}`);
                    if (row) {
                        row.querySelector(".attendance-status").textContent = "Present";
                        row.querySelector("td:last-child").innerHTML = `<span class="success-icon"><i class="fa-solid fa-check-circle"></i> Attended</span>`;
                    }
                    document.getElementById("attendance-popup").style.display = "flex";
                } else {
                    alert("Failed to mark attendance: " + data.message);
                }
            })
            .catch(() => alert("Error updating attendance."));
        }
        function closePopup() {
            document.getElementById("attendance-popup").style.display = "none";
        }
    </script>
</body>
</html>
