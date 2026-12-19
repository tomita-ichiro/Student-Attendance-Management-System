<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

if (empty($_SESSION['teacherID'])) {
    header('Location: login.php');
    exit();
}

$teacherID = (int) $_SESSION['teacherID'];
$classStmt = $pdo->prepare('SELECT CLASS_ID, CLASS_NAME, CLASS_PLATFORM FROM CLASSES WHERE TEACHER_ID = :tid ORDER BY CLASS_ID ASC');
$classStmt->execute([':tid' => $teacherID]);
$classes = $classStmt->fetchAll();

$selectedClassId = isset($_GET['classId']) ? (int) $_GET['classId'] : (int) ($classes[0]['CLASS_ID'] ?? 0);
$selectedDate = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['date'])
    ? (string) $_GET['date']
    : date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Face Attendance Scanner | AI-SAMS</title>
    <link rel="stylesheet" href="css/face-ai.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php require 'sidebar-teacher.php'; ?>

    <main class="ai-main">
        <div class="ai-topbar">
            <div>
                <div class="eyebrow">Real-Time Biometric Check-In</div>
                <h1>AI Face Recognition Attendance Scanner</h1>
            </div>
            <div id="modelStatus" class="status-pill">
                <i class="fa-solid fa-circle-notch fa-spin"></i>
                <span>Loading face neural models...</span>
            </div>
        </div>

        <div class="ai-grid">
            <!-- Left: Live Scanner -->
            <section class="ai-card">
                <h2>
                    <span><i class="fa-solid fa-video"></i> Live Camera Verification</span>
                    <a href="face-enroll-teacher.php" class="btn btn-secondary" style="padding:6px 12px; font-size:12px; text-decoration:none;">
                        <i class="fa-solid fa-user-plus"></i> Enroll Faces
                    </a>
                </h2>

                <div class="controls-row">
                    <div class="field-group">
                        <label for="classSelect">Class Session</label>
                        <select id="classSelect">
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= (int) $c['CLASS_ID'] ?>" <?= ($selectedClassId === (int) $c['CLASS_ID']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['CLASS_NAME']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group" style="max-width: 190px;">
                        <label for="dateInput">Attendance Date</label>
                        <input type="date" id="dateInput" value="<?= htmlspecialchars($selectedDate) ?>">
                    </div>
                </div>

                <div class="camera-stage">
                    <video id="scanVideo" autoplay muted playsinline></video>
                    <canvas id="scanOverlay"></canvas>
                    <div id="scanPlaceholder" class="camera-placeholder">
                        <i class="fa-solid fa-expand"></i>
                        <div>Click <strong>Start Live Scan</strong> to verify enrolled student faces in real time and mark attendance automatically.</div>
                    </div>
                </div>

                <div id="scanBanner" class="feedback-banner info">
                    Scanner idle. Select a class and date, then start live webcam scanning or upload a test frame.
                </div>

                <div class="controls-row">
                    <button id="btnStartScan" class="btn btn-primary" type="button">
                        <i class="fa-solid fa-play"></i> Start Live Scan
                    </button>
                    <button id="btnStopScan" class="btn btn-danger" type="button" disabled>
                        <i class="fa-solid fa-stop"></i> Stop Scanner
                    </button>
                </div>

                <div class="controls-row" style="margin-top:10px; padding-top:12px; border-top:1px solid #e2e8f0;">
                    <div class="field-group">
                        <label for="frameUpload">Single-Frame Photo Scan (JPG/PNG — no live webcam required)</label>
                        <input type="file" id="frameUpload" accept="image/*">
                    </div>
                    <button id="btnScanPhoto" class="btn btn-success" type="button" disabled>
                        <i class="fa-solid fa-magnifying-glass"></i> Verify Photo
                    </button>
                </div>

                <div class="sim-box">
                    <h3><i class="fa-solid fa-vial"></i> Camera-Free Verification Simulator</h3>
                    <p>Test real Euclidean distance matching, duplicate check-in protection, and audit logging against enrolled demo embeddings.</p>
                    <div class="controls-row" style="margin-bottom:0;">
                        <select id="simTarget" style="padding:8px 10px; border-radius:8px; border:1px solid #cbd5e1; font-size:13px; flex:1;">
                            <option value="unknown">Simulate Unknown / Unenrolled Face</option>
                        </select>
                        <button id="btnRunSim" class="btn btn-secondary" type="button">
                            <i class="fa-solid fa-bolt"></i> Run Verification Test
                        </button>
                    </div>
                </div>
            </section>

            <!-- Right: Live Roster & Recognition Audit Logs -->
            <div>
                <section class="ai-card">
                    <h2>
                        <span><i class="fa-solid fa-clipboard-check"></i> Live Class Attendance Roster</span>
                        <button class="btn btn-secondary" type="button" onclick="refreshRoster()" style="padding:6px 12px; font-size:12px;">
                            <i class="fa-solid fa-rotate"></i> Sync
                        </button>
                    </h2>

                    <div class="kpi-strip">
                        <div class="kpi-box"><div class="val" id="kpiPresent">0</div><div class="lbl">Present</div></div>
                        <div class="kpi-box"><div class="val" id="kpiAbsent">0</div><div class="lbl">Absent</div></div>
                        <div class="kpi-box"><div class="val" id="kpiTotal">0</div><div class="lbl">Enrolled</div></div>
                        <div class="kpi-box"><div class="val" id="kpiFaces">0</div><div class="lbl">Face Ready</div></div>
                    </div>

                    <table class="ai-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Face Profile</th>
                                <th>Status</th>
                                <th>Method / Confidence</th>
                            </tr>
                        </thead>
                        <tbody id="rosterBody">
                            <tr><td colspan="4">Loading class roster...</td></tr>
                        </tbody>
                    </table>
                </section>

                <section class="ai-card">
                    <h2><span><i class="fa-solid fa-shield-halved"></i> Recognition Audit Feed</span></h2>
                    <div id="auditFeed" class="log-feed">
                        <div style="color:#64748b; font-size:12px;">No recognition events recorded yet for this class.</div>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/dist/face-api.js"></script>
    <script>
        const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model';
        let modelsReady = false;
        let stream = null;
        let scanLoopTimer = null;
        let busyFrame = false;
        const lastVerifiedMap = new Map();

        const videoEl = document.getElementById('scanVideo');
        const canvasEl = document.getElementById('scanOverlay');
        const placeholderEl = document.getElementById('scanPlaceholder');
        const statusEl = document.getElementById('modelStatus');
        const bannerEl = document.getElementById('scanBanner');
        const classSelect = document.getElementById('classSelect');
        const dateInput = document.getElementById('dateInput');
        const btnStartScan = document.getElementById('btnStartScan');
        const btnStopScan = document.getElementById('btnStopScan');
        const btnScanPhoto = document.getElementById('btnScanPhoto');
        const btnRunSim = document.getElementById('btnRunSim');

        function setBanner(text, type = 'info') {
            bannerEl.className = 'feedback-banner ' + type;
            bannerEl.textContent = text;
        }

        function buildDeterministicVector(seedId, jitter = 0.004) {
            const vec = [];
            let s = (seedId * 2654435761) >>> 0;
            for (let i = 0; i < 128; i++) {
                s = (1664525 * s + 1013904223) >>> 0;
                const base = ((s / 4294967295) * 0.4) - 0.2;
                const noise = (Math.random() - 0.5) * jitter;
                vec.push(base + noise);
            }
            return vec;
        }

        async function initModels() {
            if (typeof faceapi === 'undefined') {
                statusEl.className = 'status-pill warn';
                statusEl.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i><span>Offline mode (Simulator ready)</span>';
                return;
            }
            try {
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                    faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                    faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
                ]);
                modelsReady = true;
                statusEl.className = 'status-pill ready';
                statusEl.innerHTML = '<i class="fa-solid fa-check-circle"></i><span>Neural Models Ready (128-D ResNet)</span>';
                btnScanPhoto.disabled = false;
            } catch (err) {
                statusEl.className = 'status-pill warn';
                statusEl.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i><span>CDN unreachable (Simulator ready)</span>';
            }
        }

        btnStartScan.addEventListener('click', async () => {
            if (!modelsReady) {
                setBanner('Face neural models are still loading or offline. Use the Verification Simulator below if testing without CDN.', 'error');
                return;
            }
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { width: 640, height: 480, facingMode: 'user' } });
                videoEl.srcObject = stream;
                placeholderEl.style.display = 'none';
                btnStartScan.disabled = true;
                btnStopScan.disabled = false;
                setBanner('Live AI scanning active. Looking for enrolled faces...', 'info');
                scanLoopTimer = setInterval(processVideoFrame, 1100);
            } catch (err) {
                setBanner('Camera access unavailable: ' + err.message + '. Use Photo Scan or Verification Simulator below.', 'error');
            }
        });

        btnStopScan.addEventListener('click', () => {
            if (scanLoopTimer) clearInterval(scanLoopTimer);
            scanLoopTimer = null;
            if (stream) {
                stream.getTracks().forEach(t => t.stop());
                stream = null;
            }
            videoEl.srcObject = null;
            canvasEl.getContext('2d').clearRect(0, 0, canvasEl.width, canvasEl.height);
            placeholderEl.style.display = 'flex';
            btnStartScan.disabled = false;
            btnStopScan.disabled = true;
            setBanner('Scanner stopped.', 'info');
        });

        async function processVideoFrame() {
            if (busyFrame || !modelsReady || !stream || videoEl.readyState < 2) return;
            busyFrame = true;
            try {
                canvasEl.width = videoEl.videoWidth || 640;
                canvasEl.height = videoEl.videoHeight || 480;
                const ctx = canvasEl.getContext('2d');
                ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);

                const detections = await faceapi
                    .detectAllFaces(videoEl, new faceapi.TinyFaceDetectorOptions({ inputSize: 384, scoreThreshold: 0.5 }))
                    .withFaceLandmarks()
                    .withFaceDescriptors();

                for (const det of detections) {
                    const res = await verifyEmbedding(Array.from(det.descriptor), 'web-scanner');
                    drawDetectionBox(ctx, det.detection.box, res);
                }
            } finally {
                busyFrame = false;
            }
        }

        function drawDetectionBox(ctx, box, res) {
            const matched = Boolean(res && res.matched);
            const color = matched ? '#10b981' : '#ef4444';
            const label = matched
                ? `${res.student.name} (${res.confidence}%)`
                : 'Unknown Face';

            ctx.strokeStyle = color;
            ctx.lineWidth = 3;
            ctx.strokeRect(box.x, box.y, box.width, box.height);
            ctx.fillStyle = color;
            const textWidth = Math.max(130, label.length * 7.6);
            ctx.fillRect(box.x, Math.max(0, box.y - 26), textWidth, 26);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 12px Inter, sans-serif';
            ctx.fillText(label, box.x + 8, Math.max(17, box.y - 8));
        }

        btnScanPhoto.addEventListener('click', async () => {
            const input = document.getElementById('frameUpload');
            if (!input.files || !input.files[0]) {
                setBanner('Select a photo first.', 'error');
                return;
            }
            if (!modelsReady) {
                setBanner('Neural models not loaded yet.', 'error');
                return;
            }
            setBanner('Analyzing uploaded photo...', 'info');
            try {
                const img = await faceapi.bufferToImage(input.files[0]);
                const det = await faceapi
                    .detectSingleFace(img, new faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.4 }))
                    .withFaceLandmarks()
                    .withFaceDescriptor();
                if (!det) {
                    setBanner('No clear face detected in uploaded photo.', 'error');
                    return;
                }
                await verifyEmbedding(Array.from(det.descriptor), 'web-scanner', true);
            } catch (err) {
                setBanner('Photo scan failed: ' + err.message, 'error');
            }
        });

        btnRunSim.addEventListener('click', async () => {
            const val = document.getElementById('simTarget').value;
            const seed = val === 'unknown' ? 999999 : parseInt(val, 10);
            const probe = buildDeterministicVector(seed, val === 'unknown' ? 0.1 : 0.008);
            await verifyEmbedding(probe, 'web-scanner', true);
        });

        async function verifyEmbedding(embedding, clientSource = 'web-scanner', bypassCooldown = false) {
            const classId = parseInt(classSelect.value, 10);
            const attendanceDate = dateInput.value;

            const resp = await fetch('api/face-attendance.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    classId: classId,
                    attendanceDate: attendanceDate,
                    model: 'faceapi-128d',
                    embedding: embedding,
                    clientSource: clientSource
                })
            });
            const data = await resp.json();

            if (data.matched) {
                const key = `${classId}:${data.student.studentId}`;
                const nowMs = Date.now();
                if (!bypassCooldown && lastVerifiedMap.has(key) && (nowMs - lastVerifiedMap.get(key) < 8000)) {
                    return data;
                }
                lastVerifiedMap.set(key, nowMs);
                setBanner(
                    `${data.message} Confidence: ${data.confidence}% (distance: ${data.score}, threshold <= ${data.threshold}).`,
                    'success'
                );
                await refreshRoster();
            } else {
                setBanner(data.message || 'Face not recognized.', 'error');
                await refreshRoster();
            }
            return data;
        }

        async function refreshRoster() {
            const classId = parseInt(classSelect.value, 10);
            const date = dateInput.value;
            if (!classId) return;

            const res = await fetch(`api/attendance-live.php?classId=${classId}&date=${encodeURIComponent(date)}&model=faceapi-128d`);
            const data = await res.json();
            if (!res.ok || data.status !== 'ok') return;

            document.getElementById('kpiPresent').textContent = data.summary.present;
            document.getElementById('kpiAbsent').textContent = data.summary.absent;
            document.getElementById('kpiTotal').textContent = data.summary.total;
            document.getElementById('kpiFaces').textContent = data.summary.faceEnrolled;

            // Update simulator student options
            const simSelect = document.getElementById('simTarget');
            const prevVal = simSelect.value;
            simSelect.innerHTML = data.roster.map(r =>
                `<option value="${r.studentId}">Simulate #${r.studentId} — ${escapeHtml(r.name)} (${r.faceEnrolled ? 'Enrolled' : 'Not Enrolled'})</option>`
            ).join('') + '<option value="unknown">Simulate Unknown / Unenrolled Face</option>';
            if ([...simSelect.options].some(o => o.value === prevVal)) {
                simSelect.value = prevVal;
            }

            document.getElementById('rosterBody').innerHTML = data.roster.map(r => `
                <tr>
                    <td><strong>${escapeHtml(r.name)}</strong><br><small style="color:#64748b">#${r.studentId}</small></td>
                    <td>${r.faceEnrolled ? `<span class="badge badge-blue">Ready (${r.sampleCount}x)</span>` : `<a href="face-enroll-teacher.php?studentId=${r.studentId}">Enroll</a>`}</td>
                    <td>${r.attended ? '<span class="badge badge-green">Present</span>' : '<span class="badge badge-red">Absent</span>'}</td>
                    <td>${r.attended ? `${escapeHtml(r.verificationMethod || 'MANUAL')}${r.confidence !== null ? ' · ' + Number(r.confidence).toFixed(1) + '%' : ''}` : '—'}</td>
                </tr>
            `).join('');

            const feed = document.getElementById('auditFeed');
            if (!data.logs.length) {
                feed.innerHTML = '<div style="color:#64748b; font-size:12px;">No recognition events recorded yet for this class.</div>';
            } else {
                feed.innerHTML = data.logs.map(l => `
                    <div class="log-item ${l.matched ? 'matched' : 'unmatched'}">
                        <div>
                            <strong>${escapeHtml(l.studentName)}</strong>
                            <div style="color:#64748b">${escapeHtml(l.note || '')} · ${escapeHtml(l.clientSource)}</div>
                        </div>
                        <div style="text-align:right; white-space:nowrap;">
                            <span class="badge ${l.matched ? 'badge-green' : 'badge-red'}">${l.confidence}%</span>
                            <div style="color:#94a3b8; font-size:11px; margin-top:2px;">${escapeHtml(l.createdAt)}</div>
                        </div>
                    </div>
                `).join('');
            }
        }

        function escapeHtml(str) {
            return String(str).replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
        }

        classSelect.addEventListener('change', refreshRoster);
        dateInput.addEventListener('change', refreshRoster);

        refreshRoster();
        initModels();
    </script>
</body>
</html>
