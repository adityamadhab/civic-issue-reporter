<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Live Issue Map';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem;">
        <div>
            <h1 style="font-size:1.75rem; font-weight:700; margin-bottom:0.25rem;">
                <i class="fas fa-map-marked-alt" style="color:var(--primary)"></i> Live Issue Map
            </h1>
            <p class="text-muted">Real-time view of reported civic issues and complaint clusters.</p>
        </div>
        <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
            <select class="form-control" id="filterCategory" style="width:auto;" onchange="filterMap()">
                <option value="">All Categories</option>
                <option value="pothole">Pothole</option>
                <option value="garbage">Garbage</option>
                <option value="streetlight">Street Light</option>
                <option value="water_leak">Water Leak</option>
                <option value="sewage">Sewage</option>
                <option value="road_damage">Road Damage</option>
                <option value="other">Other</option>
            </select>
            <button class="btn btn-outline-primary btn-sm" onclick="loadMap()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Map Legend -->
    <div class="map-legend">
        <span><span class="legend-dot" style="background:#dc2626;"></span> Critical Cluster (10+)</span>
        <span><span class="legend-dot" style="background:#f59e0b;"></span> High Cluster (6-9)</span>
        <span><span class="legend-dot" style="background:#3b82f6;"></span> Medium Cluster (3-5)</span>
        <span><span class="legend-dot" style="background:#6b7280;"></span> Single Report</span>
        <span><span class="legend-dot" style="background:#16a34a;"></span> Resolved</span>
    </div>

    <div id="map"></div>

    <!-- Cluster sidebar -->
    <div style="margin-top:1.5rem; display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem;">
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <span class="card-title"><i class="fas fa-layer-group"></i> Active Clusters</span>
                <span id="clusterCountBadge" class="badge badge-high">—</span>
            </div>
            <div id="clusterList" style="max-height:400px; overflow-y:auto;"></div>
        </div>
        <div class="card" style="margin-bottom:0;">
            <div class="card-header">
                <span class="card-title"><i class="fas fa-info-circle"></i> Cluster Detail</span>
            </div>
            <div id="clusterDetail">
                <p class="text-muted" style="text-align:center; padding:2rem;">Click a cluster on the map or list to view details.</p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<!-- Leaflet.js for map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
const BASE_URL = '<?= BASE_URL ?>';
let map, markersLayer = [], allClusters = [];

const SEVERITY_COLORS = {
    critical: '#dc2626',
    high: '#f59e0b',
    medium: '#3b82f6',
    low: '#6b7280',
    resolved: '#16a34a'
};

function initLeafletMap() {
    map = L.map('map').setView([28.6139, 77.2090], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
}

function getColor(cluster) {
    if (cluster.status === 'resolved') return SEVERITY_COLORS.resolved;
    return SEVERITY_COLORS[cluster.severity] || SEVERITY_COLORS.low;
}

function filterMap() {
    const cat = document.getElementById('filterCategory').value;
    markersLayer.forEach(({ marker, cluster }) => {
        if (!cat || cluster.category === cat) {
            marker.addTo(map);
        } else {
            map.removeLayer(marker);
        }
    });
    renderClusterList(cat ? allClusters.filter(c => c.category === cat) : allClusters);
}

async function loadMap() {
    if (!map) initLeafletMap();

    // Clear existing markers
    markersLayer.forEach(({ marker }) => map.removeLayer(marker));
    markersLayer = [];

    try {
        const res = await fetch(`${BASE_URL}/api/get_complaints.php?action=clusters`);
        const data = await res.json();
        if (!data.success) return;

        allClusters = data.data;
        document.getElementById('clusterCountBadge').textContent = allClusters.filter(c => c.status !== 'resolved').length;

        allClusters.forEach(cluster => {
            const color = getColor(cluster);
            const radius = Math.min(20 + cluster.complaint_count * 3, 55);

            const marker = L.circleMarker([cluster.center_lat, cluster.center_lng], {
                radius,
                fillColor: color,
                color: '#fff',
                weight: 2.5,
                opacity: 1,
                fillOpacity: 0.82
            }).addTo(map);

            marker.bindTooltip(
                `<strong>${categoryLabel(cluster.category)}</strong><br>
                 ${cluster.complaint_count} report(s) &bull; ${cluster.severity}<br>
                 ${cluster.ward_name || 'Unknown Ward'}`,
                { sticky: true }
            );

            marker.on('click', () => showClusterDetail(cluster.id));
            markersLayer.push({ marker, cluster });
        });

        renderClusterList(allClusters);
        if (allClusters.length > 0) {
            const group = L.featureGroup(markersLayer.map(m => m.marker));
            map.fitBounds(group.getBounds().pad(0.1));
        }
    } catch (e) {
        console.error('Map load error:', e);
    }
}

function renderClusterList(clusters) {
    const el = document.getElementById('clusterList');
    if (!clusters.length) {
        el.innerHTML = '<p class="text-muted" style="padding:1rem;">No clusters found.</p>';
        return;
    }

    el.innerHTML = clusters.map(c => `
        <div onclick="showClusterDetail(${c.id})" style="padding:0.9rem 1rem; border-bottom:1px solid var(--gray-100); cursor:pointer; transition:background 0.15s;" onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background=''">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.35rem;">
                <span style="font-weight:600; font-size:0.9rem;"><i class="fas ${categoryIcon(c.category)}"></i> ${categoryLabel(c.category)}</span>
                <span class="badge badge-${c.severity}">${c.severity}</span>
            </div>
            <div style="font-size:0.8rem; color:var(--gray-500);">
                <i class="fas fa-map-marker-alt"></i> ${c.ward_name || 'Unknown'} &bull;
                <i class="fas fa-clipboard-list"></i> ${c.complaint_count} reports &bull;
                <span class="badge badge-${c.status}" style="font-size:0.7rem;">${c.status}</span>
            </div>
        </div>
    `).join('');
}

async function showClusterDetail(clusterId) {
    const el = document.getElementById('clusterDetail');
    el.innerHTML = '<p class="text-muted" style="text-align:center; padding:1rem;"><i class="fas fa-spinner fa-spin"></i> Loading...</p>';

    const cluster = allClusters.find(c => c.id == clusterId);
    if (!cluster) return;

    try {
        const res = await fetch(`${BASE_URL}/api/get_complaints.php?action=cluster_detail&cluster_id=${clusterId}`);
        const data = await res.json();

        const mapsLink = `https://www.google.com/maps?q=${cluster.center_lat},${cluster.center_lng}`;
        let complaintsHTML = data.data.map(c => `
            <div style="display:flex; align-items:flex-start; gap:0.75rem; padding:0.75rem 0; border-bottom:1px solid var(--gray-100);">
                ${c.photo_url ? `<img src="${c.photo_url}" style="width:60px;height:60px;object-fit:cover;border-radius:8px;flex-shrink:0;" alt="">` : ''}
                <div>
                    <div style="font-size:0.8rem; font-family:monospace; color:var(--primary);">${c.tracking_id}</div>
                    <div style="font-size:0.82rem; color:var(--gray-600); margin-top:0.2rem;">${c.description || 'No description'}</div>
                    <div style="font-size:0.75rem; color:var(--gray-400); margin-top:0.2rem;">${c.address || ''}</div>
                    <span class="badge badge-${c.status}" style="margin-top:0.3rem;">${c.status}</span>
                </div>
            </div>
        `).join('');

        el.innerHTML = `
            <div style="border-left:4px solid ${getColor(cluster)}; padding-left:1rem; margin-bottom:1rem;">
                <h3 style="font-size:1rem; font-weight:700;">${categoryLabel(cluster.category)} Cluster</h3>
                <p style="font-size:0.82rem; color:var(--gray-500);">${cluster.complaint_count} reports &bull; ${cluster.severity} severity &bull; ${cluster.ward_name || 'Unknown Ward'}</p>
            </div>
            <div style="font-size:0.82rem; color:var(--gray-600); margin-bottom:0.75rem;">
                Officer: <strong>${cluster.officer_name || '—'}</strong><br>
                Center: ${parseFloat(cluster.center_lat).toFixed(5)}, ${parseFloat(cluster.center_lng).toFixed(5)}
                <a href="${mapsLink}" target="_blank" style="margin-left:0.5rem; font-size:0.78rem;"><i class="fas fa-external-link-alt"></i> Maps</a>
            </div>
            <div style="font-weight:600; font-size:0.8rem; margin-bottom:0.5rem; color:var(--gray-600);">REPORTS IN THIS CLUSTER</div>
            <div style="max-height:300px; overflow-y:auto;">${complaintsHTML || '<p class="text-muted" style="padding:0.5rem;">No complaints found.</p>'}</div>
        `;

        // Pan map to cluster
        if (map) {
            map.setView([cluster.center_lat, cluster.center_lng], 15);
        }
    } catch {
        el.innerHTML = '<p class="text-muted" style="padding:1rem;">Error loading details.</p>';
    }
}

document.addEventListener('DOMContentLoaded', loadMap);
</script>
