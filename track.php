<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Track Complaint';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container-sm">
    <div style="text-align:center; margin: 2rem 0 1.5rem;">
        <h1 style="font-size:2rem; font-weight:700;"><i class="fas fa-search" style="color:var(--primary)"></i> Track Your Complaint</h1>
        <p class="text-muted">Enter your tracking ID to see real-time status of your complaint.</p>
    </div>

    <div class="card">
        <div style="display:flex; gap:0.75rem;">
            <input type="text" class="form-control" id="trackingInput" placeholder="e.g. CMP-4A2B3C1D" style="font-family:monospace; font-size:1rem;" oninput="this.value = this.value.toUpperCase()">
            <button class="btn btn-primary" id="trackBtn" onclick="trackComplaint()">
                <i class="fas fa-search"></i> Track
            </button>
        </div>
        <p class="form-hint mt-1">Your tracking ID was provided when you submitted the complaint.</p>
    </div>

    <div id="trackResult" style="display:none;"></div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
const BASE_URL = '<?= BASE_URL ?>';
const STATUS_ORDER = ['pending', 'acknowledged', 'in_progress', 'resolved'];
const STATUS_LABELS = {
    pending: 'Pending Review',
    acknowledged: 'Acknowledged',
    in_progress: 'In Progress',
    resolved: 'Resolved',
    rejected: 'Rejected'
};
const STATUS_ICONS = {
    pending: 'fa-clock',
    acknowledged: 'fa-eye',
    in_progress: 'fa-tools',
    resolved: 'fa-check-circle',
    rejected: 'fa-times-circle'
};

async function trackComplaint() {
    const tid = document.getElementById('trackingInput').value.trim();
    if (!tid) { ToastManager.show('Please enter a tracking ID.', 'error'); return; }

    const btn = document.getElementById('trackBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    try {
        const res = await fetch(`${BASE_URL}/api/get_complaints.php?action=track&tracking_id=${encodeURIComponent(tid)}`);
        const data = await res.json();
        const el = document.getElementById('trackResult');

        if (data.success) {
            const c = data.data;
            const statusIdx = STATUS_ORDER.indexOf(c.status);
            const mapsLink = `https://www.google.com/maps?q=${c.lat},${c.lng}`;

            let timelineHTML = STATUS_ORDER.map((s, i) => {
                const isDone   = i < statusIdx;
                const isActive = i === statusIdx;
                const cls = isDone ? 'done' : (isActive ? 'active' : '');
                const stepCls = isActive ? 'active' : '';
                return `<div class="timeline-step ${stepCls}">
                    <div class="timeline-dot ${cls}"><i class="fas ${STATUS_ICONS[s]}"></i></div>
                    <span>${STATUS_LABELS[s]}</span>
                </div>`;
            }).join('');

            if (c.status === 'rejected') {
                timelineHTML = `<div class="timeline-step active">
                    <div class="timeline-dot" style="background:var(--danger)"><i class="fas fa-times"></i></div>
                    <span>Rejected</span>
                </div>`;
            }

            el.style.display = 'block';
            el.innerHTML = `
            <div class="card tracking-card">
                <div class="card-header">
                    <span class="card-title"><i class="fas fa-clipboard-check"></i> Complaint Details</span>
                    <span class="badge badge-${c.status}">${STATUS_LABELS[c.status] || c.status}</span>
                </div>

                <div class="tracking-timeline">${timelineHTML}</div>

                ${c.photo_url ? `<img src="${c.photo_url}" class="complaint-photo" alt="Issue Photo" style="margin-top:1.5rem;">` : ''}

                <div class="detail-grid" style="margin-top:1.5rem;">
                    <div class="detail-item"><label>Tracking ID</label><p style="font-family:monospace;">${c.tracking_id}</p></div>
                    <div class="detail-item"><label>Category</label><p><i class="fas ${categoryIcon(c.category)}"></i> ${categoryLabel(c.category)}</p></div>
                    <div class="detail-item"><label>Ward</label><p>${c.ward_name || '—'}</p></div>
                    <div class="detail-item"><label>Priority</label><p><span class="badge badge-${c.priority}">${c.priority}</span></p></div>
                    <div class="detail-item"><label>Submitted</label><p>${formatDate(c.created_at)}</p></div>
                    <div class="detail-item"><label>Last Updated</label><p>${formatDate(c.updated_at)}</p></div>
                    ${c.resolved_at ? `<div class="detail-item"><label>Resolved At</label><p>${formatDate(c.resolved_at)}</p></div>` : ''}
                </div>

                ${c.description ? `<div style="margin-top:1.25rem;"><label class="form-label">Description</label><p style="color:var(--gray-700);">${c.description}</p></div>` : ''}
                ${c.address ? `<div style="margin-top:0.75rem;"><label class="form-label">Address</label><p style="color:var(--gray-700);">${c.address}</p></div>` : ''}
                ${c.resolution_notes ? `<div style="margin-top:0.75rem;" class="alert alert-success"><i class="fas fa-check"></i> <div><strong>Resolution Notes:</strong><p style="margin:0;">${c.resolution_notes}</p></div></div>` : ''}

                <div style="margin-top:1.5rem; padding-top:1rem; border-top:1px solid var(--gray-200);">
                    <a href="${mapsLink}" target="_blank" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-map-marker-alt"></i> View on Google Maps
                    </a>
                </div>
            </div>`;
        } else {
            el.style.display = 'block';
            el.innerHTML = `<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> ${data.message}</div>`;
        }
    } catch {
        ToastManager.show('Network error.', 'error');
    }

    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-search"></i> Track';
}

document.getElementById('trackingInput').addEventListener('keydown', e => {
    if (e.key === 'Enter') trackComplaint();
});
</script>
