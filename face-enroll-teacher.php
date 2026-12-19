<?php
declare(strict_types=1);

require_once 'db_config.php';
session_start();

$isTeacher = !empty($_SESSION['teacherID']);
$isAdmin = !empty($_SESSION['AdminID']);

if (!$isTeacher && !$isAdmin) {
    header('Location: login.php');
    exit();
}

$preselectStudentId = isset($_GET['studentId']) ? (int) $_GET['studentId'] : 0;
$studentsStmt = $pdo->query('SELECT STUDENT_ID, STUDENT_NAME, STUDENT_EMAIL FROM STUDENTS ORDER BY STUDENT_ID ASC');
$students = $studentsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Enrollment | AI-SAMS</title>
    <link rel="stylesheet" href="css/face-ai.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php require $isTeacher ? 'sidebar-teacher.php' : 'sidebar-admin.php'; ?>

    <main class="ai-main">
        <div class="ai-topbar">
            <div>
                <div class="eyebrow">AI Biometric Onboarding</div>
                <h1>Student Face Profile Enrollment</h1>
            </div>
            <div id="modelStatus" class="status-pill">
                <i class="fa-solid fa-circle-notch fa-spin"></i>
                <span>Loading face neural models...</span>
            </div>
        </div>

        <div class="ai-grid">
            <!-- Left: Capture & Enrollment -->
            <section class="ai-card">
                <h2>
                    <span><i class="fa-solid fa-camera"></i> Capture 128-D Face Descriptor</span>
                    <span class="badge badge-blue">Model: faceapi-128d</span>
                </h2>

                <div class="controls-row">
                    <div class="field-group">
                        <label for="studentSelect">Select Student</label>
                        <select id="studentSelect">
                            <?php foreach ($students as $s): ?>
                                <option value="<?= (int) $s['STUDENT_ID'] ?>" <?= ($preselectStudentId === (int) $s['STUDENT_ID']) ? 'selected' : '' ?>>
                                    #<?= (int) $s['STUDENT_ID'] ?> — <?= htmlspecialchars($s['STUDENT_NAME']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="camera-stage">
                    <video id="enrollVideo" autoplay muted playsinline></video>
                    <canvas id="enrollOverlay"></canvas>
                    <div id="cameraPlaceholder" class="camera-placeholder">
                        <i class="fa-solid fa-user-check"></i>
                        <div>Start the webcam or upload a clear frontal photo to generate a 128-D face embedding.</div>
                    </div>
                </div>

                <div id="feedbackBox" class="feedback-banner info">
                    Ready. For highest accuracy, capture 3 live webcam samples (averaged automatically) or upload a photo.
                </div>

                <div class="controls-row">
                    <button id="btnStartCam" class="btn btn-primary" type="button">
                        <i class="fa-solid fa-video"></i> Start Webcam
                    </button>
                    <button id="btnCapture" class="btn btn-success" type="button" disabled>
                        <i class="fa-solid fa-fingerprint"></i> Capture &amp; Enroll (3 Samples)
                    </button>
                    <button id="btnStopCam" class="btn btn-secondary" type="button" disabled>
                        <i class="fa-solid fa-stop"></i> Stop
                    </button>
                </div>

                <div class="controls-row" style="margin-top:10px; padding-top:12px; border-top:1px solid #e2e8f0;">
                    <div class="field-group">
                        <label for="photoUpload">Or Enroll from Portrait Photo (JPG/PNG — processed locally in browser)</label>
                        <input type="file" id="photoUpload" accept="image/*">
                    </div>
                    <button id="btnUploadEnroll" class="btn btn-primary" type="button" disabled>
                        <i class="fa-solid fa-upload"></i> Extract &amp; Enroll Photo
                    </button>
                </div>

                <div class="sim-box">
                    <h3><i class="fa-solid fa-flask"></i> Camera-Free Verification Mode (Demo / Headless Test)</h3>
                    <p>No webcam attached? Generate a deterministic synthetic 128-D embedding for the selected student to test the live AI matching pipeline end-to-end.</p>
                    <button id="btnSimEnroll" class="btn btn-secondary" type="button">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> Enroll Synthetic Demo Vector
                    </button>
                </div>
            </section>

            <!-- Right: Registered Biometric Profiles -->
            <section class="ai-card">
                <h2>
                    <span><i class="fa-solid fa-database"></i> Enrolled Face Profiles</span>
                    <button class="btn btn-secondary" type="button" onclick="loadProfiles()" style="padding:6px 12px; font-size:12px;">
                        <i class="fa-solid fa-rotate"></i> Refresh
                    </button>
                </h2>

                <table class="ai-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Web (faceapi-128d)</th>
                            <th>Python (sface-128d)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="profilesBody">
                        <tr><td colspan="5">Loading profiles...</td></tr>
                    </tbody>
                </table>
            </section>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/dist/face-api.js"></script>
    <script>
        const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model';
        let modelsReady = false;
        let mediaStream = null;
        let previewTimer = null;

        const videoEl = document.getElementById('enrollVideo');
        const canvasEl = document.getElementById('enrollOverlay');
        const placeholderEl = document.getElementById('cameraPlaceholder');
        const statusEl = document.getElementById('modelStatus');
        const feedbackEl = document.getElementById('feedbackBox');
        const btnStartCam = document.getElementById('btnStartCam');
        const btnCapture = document.getElementById('btnCapture');
        const btnStopCam = document.getElementById('btnStopCam');
        const btnUploadEnroll = document.getElementById('btnUploadEnroll');
        const btnSimEnroll = document.getElementById('btnSimEnroll');

        function setFeedback(msg, type = 'info') {
            feedbackEl.className = 'feedback-banner ' + type;
            feedbackEl.textContent = msg;
        }

        function buildDeterministicVector(seedId) {
            const vec = [];
            let s = (seedId * 2654435761) >>> 0;
            for (let i = 0; i < 128; i++) {
                s = (1664525 * s + 1013904223) >>> 0;
                vec.push(((s / 4294967295) * 0.4) - 0.2);
            }
            return vec;
        }

        async function initModels() {
            if (typeof faceapi === 'undefined') {
                statusEl.className = 'status-pill warn';
                statusEl.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i><span>Offline mode (Synthetic demo ready)</span>';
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
                btnUploadEnroll.disabled = false;
                if (mediaStream) btnCapture.disabled = false;
            } catch (err) {
                statusEl.className = 'status-pill warn';
                statusEl.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i><span>CDN unreachable (Synthetic mode available)</span>';
                console.error(err);
            }
        }

        btnStartCam.addEventListener('click', async () => {
            try {
                mediaStream = await navigator.mediaDevices.getUserMedia({ video: { width: 640, height: 480, facingMode: 'user' } });
                videoEl.srcObject = mediaStream;
                placeholderEl.style.display = 'none';
                btnStartCam.disabled = true;
                btnStopCam.disabled = false;
                btnCapture.disabled = !modelsReady;
                setFeedback('Webcam active. Align the student face clearly in frame, then click Capture & Enroll.', 'info');
                startPreviewOverlay();
            } catch (err) {
                setFeedback('Unable to access webcam: ' + err.message + '. You can still use Photo Upload or Synthetic Demo Mode.', 'error');
            }
        });

        btnStopCam.addEventListener('click', stopCamera);

        function stopCamera() {
            if (previewTimer) clearInterval(previewTimer);
            previewTimer = null;
            if (mediaStream) {
                mediaStream.getTracks().forEach(t => t.stop());
                mediaStream = null;
            }
            videoEl.srcObject = null;
            const ctx = canvasEl.getContext('2d');
            ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);
            placeholderEl.style.display = 'flex';
            btnStartCam.disabled = false;
            btnStopCam.disabled = true;
            btnCapture.disabled = true;
        }

        function startPreviewOverlay() {
            if (previewTimer) clearInterval(previewTimer);
            previewTimer = setInterval(async () => {
                if (!modelsReady || !mediaStream || videoEl.readyState < 2) return;
                canvasEl.width = videoEl.videoWidth || 640;
                canvasEl.height = videoEl.videoHeight || 480;
                const ctx = canvasEl.getContext('2d');
                ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);
                const det = await faceapi.detectSingleFace(videoEl, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }));
                if (det) {
                    const b = det.box;
                    ctx.strokeStyle = '#10b981';
                    ctx.lineWidth = 3;
                    ctx.strokeRect(b.x, b.y, b.width, b.height);
                    ctx.fillStyle = '#10b981';
                    ctx.fillRect(b.x, Math.max(0, b.y - 24), 130, 24);
                    ctx.fillStyle = '#ffffff';
                    ctx.font = 'bold 12px Inter, sans-serif';
                    ctx.fillText('Face Detected', b.x + 8, Math.max(16, b.y - 8));
                }
            }, 260);
        }

        btnCapture.addEventListener('click', async () => {
            if (!modelsReady || !mediaStream) return;
            const studentId = parseInt(document.getElementById('studentSelect').value, 10);
            btnCapture.disabled = true;
            const samples = [];

            for (let i = 1; i <= 3; i++) {
                setFeedback(`Capturing sample ${i} of 3... Hold steady.`, 'info');
                const det = await faceapi
                    .detectSingleFace(videoEl, new faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.5 }))
                    .withFaceLandmarks()
                    .withFaceDescriptor();
                if (!det) {
                    setFeedback(`No face detected on sample ${i}. Ensure good lighting and retry.`, 'error');
                    btnCapture.disabled = false;
                    return;
                }
                samples.push(Array.from(det.descriptor));
                await new Promise(r => setTimeout(r, 350));
            }

            await submitEnrollment(studentId, samples);
            btnCapture.disabled = false;
        });

        btnUploadEnroll.addEventListener('click', async () => {
            const fileInput = document.getElementById('photoUpload');
            if (!fileInput.files || !fileInput.files[0]) {
                setFeedback('Please choose an image file first.', 'error');
                return;
            }
            if (!modelsReady) {
                setFeedback('Neural models are still loading.', 'error');
                return;
            }
            const studentId = parseInt(document.getElementById('studentSelect').value, 10);
            setFeedback('Extracting 128-D face descriptor from uploaded photo...', 'info');
            try {
                const img = await faceapi.bufferToImage(fileInput.files[0]);
                const det = await faceapi
                    .detectSingleFace(img, new faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.4 }))
                    .withFaceLandmarks()
                    .withFaceDescriptor();
                if (!det) {
                    setFeedback('No clear face detected in that photo. Try a frontal portrait image.', 'error');
                    return;
                }
                await submitEnrollment(studentId, [Array.from(det.descriptor)]);
            } catch (err) {
                setFeedback('Failed to process image: ' + err.message, 'error');
            }
        });

        btnSimEnroll.addEventListener('click', async () => {
            const studentId = parseInt(document.getElementById('studentSelect').value, 10);
            const vector = buildDeterministicVector(studentId);
            await submitEnrollment(studentId, [vector]);
        });

        async function submitEnrollment(studentId, samples) {
            const res = await fetch('api/face-enroll.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    studentId: studentId,
                    model: 'faceapi-128d',
                    samples: samples
                })
            });
            const data = await res.json();
            if (res.ok && data.status === 'ok') {
                setFeedback(`Enrolled ${data.student.name} (#${data.student.studentId}) with ${data.profile.sampleCount} sample(s). Ready for live attendance scanning.`, 'success');
                await loadProfiles();
            } else {
                setFeedback(data.message || 'Enrollment failed.', 'error');
            }
        }

        async function deleteProfile(studentId) {
            if (!confirm('Remove face profile for student #' + studentId + '?')) return;
            const res = await fetch('api/face-enroll.php', {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ studentId: studentId })
            });
            if (res.ok) {
                setFeedback('Face profile deleted for student #' + studentId + '.', 'info');
                await loadProfiles();
            }
        }

        async function loadProfiles() {
            const tbody = document.getElementById('profilesBody');
            const res = await fetch('api/face-enroll.php');
            const data = await res.json();
            if (!res.ok || data.status !== 'ok') {
                tbody.innerHTML = '<tr><td colspan="5">Unable to load profiles.</td></tr>';
                return;
            }
            tbody.innerHTML = data.students.map(s => {
                const web = s.profiles['faceapi-128d'];
                const py = s.profiles['sface-128d'];
                const hasAny = Boolean(web || py);
                return `
                    <tr>
                        <td>#${s.studentId}</td>
                        <td><strong>${escapeHtml(s.name)}</strong><br><small style="color:#64748b">${escapeHtml(s.email)}</small></td>
                        <td>${web ? `<span class="badge badge-green">Enrolled (${web.sampleCount}x)</span>` : '<span class="badge badge-slate">Not enrolled</span>'}</td>
                        <td>${py ? `<span class="badge badge-blue">Enrolled (${py.sampleCount}x)</span>` : '<span class="badge badge-slate">Not enrolled</span>'}</td>
                        <td>${hasAny ? `<button class="btn btn-danger" style="padding:5px 10px; font-size:11px;" onclick="deleteProfile(${s.studentId})">Remove</button>` : '—'}</td>
                    </tr>
                `;
            }).join('');
        }

        function escapeHtml(str) {
            return String(str).replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
        }

        loadProfiles();
        initModels();
    </script>
</body>
</html>
