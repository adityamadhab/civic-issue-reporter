<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Report an Issue';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container-sm">
    <div style="text-align:center; margin: 2rem 0 1.5rem;">
        <h1 style="font-size:2rem; font-weight:700; color:var(--gray-900);">
            <i class="fas fa-plus-circle" style="color:var(--primary)"></i> Report a Civic Issue
        </h1>
        <p class="text-muted">Fill in the form below. Your complaint will be tracked and grouped with nearby issues.</p>
    </div>

    <!-- Success/Error Banner (shown after submission) -->
    <div id="formAlert" style="display:none;"></div>

    <div class="card" id="reportCard">
        <form id="reportForm" enctype="multipart/form-data" novalidate>
            <!-- Category -->
            <div class="form-group">
                <label class="form-label" for="category">Issue Category <span class="required">*</span></label>
                <select class="form-control" id="category" name="category" required>
                    <option value="">-- Select Category --</option>
                    <option value="pothole">🕳️ Pothole</option>
                    <option value="garbage">🗑️ Garbage / Waste</option>
                    <option value="streetlight">💡 Street Light</option>
                    <option value="water_leak">💧 Water Leak</option>
                    <option value="sewage">🚰 Sewage / Drainage</option>
                    <option value="road_damage">⚠️ Road Damage</option>
                    <option value="encroachment">🏗️ Encroachment</option>
                    <option value="other">❓ Other</option>
                </select>
            </div>

            <!-- Description -->
            <div class="form-group">
                <label class="form-label" for="description">Description</label>
                <textarea class="form-control required" id="description" name="description" rows="4"
                    placeholder="Describe the issue... e.g. Large pothole near bus stop, causing accidents."></textarea>
                <div class="form-hint">Tip: Mention keywords like "urgent" or "danger" to flag higher priority.</div>
            </div>

            <!-- Photo Upload -->
            <div class="form-group">
                <label class="form-label">Photo</label>
                <div class="photo-upload-area" id="photoArea">
                    <input type="file" id="photo" name="photo" accept="image/*">
                    <div class="upload-placeholder">
                        <div class="photo-upload-icon"><i class="fas fa-camera"></i></div>
                        <p style="font-weight:600; color:var(--gray-700);">Click or drag photo here</p>
                        <p class="text-muted">JPG, PNG, WEBP &bull; Max 5MB</p>
                    </div>
                    <img id="photoPreview" class="photo-preview" src="" alt="Preview" style="display:none;">
                </div>
            </div>

            <!-- GPS Location -->
            <div class="form-group">
                <label class="form-label">GPS Location <span class="required">*</span></label>
                <div class="gps-section">
                    <div class="gps-status" id="gpsStatus">
                        <div class="gps-dot" id="gpsDot"></div>
                        <span class="gps-text">Location not set</span>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="gpsBtn">
                        <i class="fas fa-crosshairs"></i> Get My Location
                    </button>
                </div>
                <div class="form-row">
                    <div>
                        <input type="number" class="form-control" id="lat" name="lat" placeholder="Latitude" step="any" required readonly>
                    </div>
                    <div>
                        <input type="number" class="form-control" id="lng" name="lng" placeholder="Longitude" step="any" required readonly>
                    </div>
                </div>
                <div class="form-hint mt-1">Or enter coordinates manually if GPS is unavailable.</div>
                <div style="margin-top:0.5rem;">
                    <input type="text" class="form-control" id="address" name="address" placeholder="Address (auto-filled after GPS)">
                </div>
            </div>

            <!-- Citizen Details (optional) -->
            <div class="card" style="background:var(--gray-50); box-shadow:none; border:1px solid var(--gray-200); padding:1.25rem;">
                <p style="font-weight:600; font-size:0.875rem; margin-bottom:1rem; color:var(--gray-600);">
                    <i class="fas fa-user"></i> Your Details (Optional – for updates)
                </p>
                <div class="form-row">
                    <div class="form-group mb-0">
                        <label class="form-label" for="citizen_name">Name</label>
                        <input type="text" class="form-control" id="citizen_name" name="citizen_name" placeholder="Your name">
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label" for="citizen_phone">Phone</label>
                        <input type="tel" class="form-control" id="citizen_phone" name="citizen_phone" placeholder="+91 98765 43210">
                    </div>
                </div>
                <div class="form-group mb-0" style="margin-top:1rem;">
                    <label class="form-label" for="citizen_email">Email</label>
                    <input type="email" class="form-control" id="citizen_email" name="citizen_email" placeholder="your@email.com">
                </div>
            </div>

            <div style="margin-top:1.5rem;">
                <button type="submit" class="btn btn-primary btn-lg btn-block" id="submitBtn">
                    <i class="fas fa-paper-plane"></i> Submit Complaint
                </button>
            </div>
        </form>
    </div>

    <!-- Success card (hidden by default) -->
    <div class="card" id="successCard" style="display:none; border-left: 5px solid var(--success);">
        <div class="text-center" style="padding:1rem 0;">
            <i class="fas fa-check-circle" style="font-size:4rem; color:var(--success);"></i>
            <h2 style="margin:1rem 0 0.5rem;">Complaint Submitted!</h2>
            <p class="text-muted">Your complaint has been registered. Save your tracking ID below.</p>
            <div style="background:var(--gray-100); border-radius:var(--radius-sm); padding:1rem 2rem; margin:1.5rem auto; display:inline-block;">
                <p style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.1em; color:var(--gray-500);">Tracking ID</p>
                <p id="trackingIdDisplay" style="font-size:2rem; font-weight:700; font-family:monospace; color:var(--primary);"></p>
            </div>
            <div id="clusterAlert" style="display:none;" class="alert alert-warning">
                <i class="fas fa-layer-group"></i>
                <span id="clusterMsg"></span>
            </div>
            <div id="notifyAlert" style="display:none;" class="alert alert-info" style="margin-top:0.5rem;">
                <i class="fas fa-bell"></i>
                <span>Ward officer has been automatically notified about this cluster of reports.</span>
            </div>
            <div style="display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; margin-top:1.5rem;">
                <a href="<?= BASE_URL ?>/track.php" class="btn btn-outline-primary"><i class="fas fa-search"></i> Track Status</a>
                <button onclick="resetForm()" class="btn btn-primary"><i class="fas fa-plus"></i> Report Another</button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    initPhotoUpload('photo', 'photoPreview', 'photoArea');
    initGPSButton('gpsBtn', 'lat', 'lng', 'gpsStatus', 'address');

    // Allow manual lat/lng entry
    document.getElementById('lat').removeAttribute('readonly');
    document.getElementById('lng').removeAttribute('readonly');

    const form = document.getElementById('reportForm');
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('submitBtn');
        const lat = document.getElementById('lat').value;
        const lng = document.getElementById('lng').value;

        if (!document.getElementById('category').value) {
            ToastManager.show('Please select an issue category.', 'error');
            return;
        }
        if (!lat || !lng) {
            ToastManager.show('Please provide your GPS location.', 'error');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

        try {
            const fd = new FormData(form);
            const res = await fetch('<?= BASE_URL ?>/api/submit_complaint.php', { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                document.getElementById('reportCard').style.display = 'none';
                document.getElementById('successCard').style.display = 'block';
                document.getElementById('trackingIdDisplay').textContent = data.tracking_id;

                if (data.cluster_count >= <?= CLUSTER_THRESHOLD ?>) {
                    const ca = document.getElementById('clusterAlert');
                    ca.style.display = 'flex';
                    document.getElementById('clusterMsg').textContent =
                        `This area has ${data.cluster_count} ${data.category ? data.category.replace(/_/g,' ') : ''} reports clustered nearby (${data.severity} severity).`;
                }
                if (data.officer_notified) {
                    document.getElementById('notifyAlert').style.display = 'flex';
                }
            } else {
                ToastManager.show(data.message || 'Submission failed.', 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Complaint';
            }
        } catch (err) {
            ToastManager.show('Network error. Please try again.', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Complaint';
        }
    });
});

function resetForm() {
    document.getElementById('successCard').style.display = 'none';
    document.getElementById('reportCard').style.display = 'block';
    document.getElementById('reportForm').reset();
    document.getElementById('photoPreview').style.display = 'none';
    document.querySelector('.upload-placeholder').style.display = 'block';
    document.getElementById('submitBtn').disabled = false;
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-paper-plane"></i> Submit Complaint';
}
</script>
