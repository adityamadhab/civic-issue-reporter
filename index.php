<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Complaint.php';

$pageTitle = 'Home';
$complaint = new Complaint();
$stats = $complaint->getStats();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<!-- Hero -->
<section class="hero">
    <h1><i class="fas fa-city"></i> Civic Issue Reporter</h1>
    <p>Report potholes, garbage, broken streetlights, and more. Your complaints are grouped, tracked, and sent directly to your ward officer.</p>
    <div class="hero-buttons">
        <a href="<?= BASE_URL ?>/report.php" class="btn btn-outline btn-lg"><i class="fas fa-plus-circle"></i> Report an Issue</a>
        <a href="<?= BASE_URL ?>/track.php" class="btn btn-outline btn-lg"><i class="fas fa-search"></i> Track Complaint</a>
        <a href="<?= BASE_URL ?>/map.php" class="btn btn-outline btn-lg"><i class="fas fa-map-marked-alt"></i> View Live Map</a>
    </div>
</section>

<!-- Stats Bar -->
<div style="background: var(--white); border-bottom: 1px solid var(--gray-200); padding: 0.5rem 0;">
    <div class="container" style="padding-top:0; padding-bottom:0;">
        <div class="stats-grid" style="margin-bottom:0;">
            <div class="stat-card">
                <div class="stat-icon" style="color:var(--primary)"><i class="fas fa-clipboard-list"></i></div>
                <div class="stat-number"><?= number_format($stats['total']) ?></div>
                <div class="stat-label">Total Complaints</div>
            </div>
            <div class="stat-card stat-danger">
                <div class="stat-icon" style="color:var(--danger)"><i class="fas fa-layer-group"></i></div>
                <div class="stat-number"><?= number_format($stats['active_clusters']) ?></div>
                <div class="stat-label">Active Clusters</div>
            </div>
            <div class="stat-card stat-success">
                <div class="stat-icon" style="color:var(--success)"><i class="fas fa-check-circle"></i></div>
                <div class="stat-number"><?= number_format($stats['by_status']['resolved'] ?? 0) ?></div>
                <div class="stat-label">Resolved</div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-icon" style="color:var(--warning)"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-number"><?= number_format($stats['critical_clusters']) ?></div>
                <div class="stat-label">Critical Clusters</div>
            </div>
            <div class="stat-card stat-info">
                <div class="stat-icon" style="color:var(--info)"><i class="fas fa-bell"></i></div>
                <div class="stat-number"><?= number_format($stats['notifications_today']) ?></div>
                <div class="stat-label">Alerts Today</div>
            </div>
        </div>
    </div>
</div>

<!-- Features -->
<div class="container">
    <div class="section-header">
        <h2>How It Works</h2>
        <p>A smart system that clusters nearby complaints and auto-notifies your ward officer.</p>
        <div class="divider"></div>
    </div>
    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-camera"></i></div>
            <h3>Photo & GPS Upload</h3>
            <p>Capture the issue with a photo and your precise GPS location for accurate reporting.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-layer-group"></i></div>
            <h3>Smart Clustering</h3>
            <p>Nearby complaints of the same type are automatically grouped into clusters using the Haversine formula.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-bell"></i></div>
            <h3>Auto Notifications</h3>
            <p>When <?= CLUSTER_THRESHOLD ?> or more complaints cluster in one area, the responsible ward officer is automatically notified.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon"><i class="fas fa-search"></i></div>
            <h3>Real-time Tracking</h3>
            <p>Track your complaint's status from pending to resolved with your unique tracking ID.</p>
        </div>
    </div>

    <!-- Category summary -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-chart-pie"></i> Complaints by Category</span>
        </div>
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));">
            <?php
            $catIcons = [
                'pothole'      => ['fa-road', '#f59e0b'],
                'garbage'      => ['fa-trash', '#10b981'],
                'streetlight'  => ['fa-lightbulb', '#f59e0b'],
                'water_leak'   => ['fa-tint', '#3b82f6'],
                'sewage'       => ['fa-water', '#8b5cf6'],
                'road_damage'  => ['fa-exclamation-triangle', '#ef4444'],
                'encroachment' => ['fa-building', '#6b7280'],
                'other'        => ['fa-question-circle', '#9ca3af'],
            ];
            foreach ($catIcons as $cat => [$icon, $color]):
                $count = $stats['by_category'][$cat] ?? 0;
            ?>
            <div class="stat-card" style="border-top-color: <?= $color ?>">
                <div class="stat-icon" style="color:<?= $color ?>; font-size:1.5rem;"><i class="fas <?= $icon ?>"></i></div>
                <div class="stat-number" style="font-size:1.5rem;"><?= $count ?></div>
                <div class="stat-label"><?= ucfirst(str_replace('_', ' ', $cat)) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- CTA -->
    <div class="card text-center" style="background: linear-gradient(135deg, var(--primary-light), #ede9fe); border: none;">
        <h2 style="font-size:1.6rem; margin-bottom:0.75rem;">See an issue in your area?</h2>
        <p class="text-muted mb-2">It takes less than 2 minutes to report. Your report makes a difference.</p>
        <a href="<?= BASE_URL ?>/report.php" class="btn btn-primary btn-lg"><i class="fas fa-plus-circle"></i> Report Now</a>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
