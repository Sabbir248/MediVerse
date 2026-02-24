<?php
include_once('../includes/db_config.php');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['admin_user_role']) || $_SESSION['admin_user_role'] !== 'SystemAdmin') {
    header("Location: index.php");
    exit("Permission Denied.");
}
// Fetch stats
$stat_sql = "SELECT 
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected,
    SUM(CASE WHEN status = 'Suspended' THEN 1 ELSE 0 END) as suspended
    FROM ambulance_drivers WHERE deleted_at IS NULL";
$stats = $conn->query($stat_sql)->fetch_assoc();
$tab = $_GET['tab'] ?? 'pending';
if ($tab === 'suspended') {
    $sql = "SELECT ad.id, ad.status, u.full_name, u.phone, u.email FROM ambulance_drivers ad LEFT JOIN users u ON ad.user_id = u.id WHERE ad.status = 'Suspended' AND ad.deleted_at IS NULL ORDER BY u.full_name ASC";
} else {
    $sql = "SELECT ad.id, ad.status, u.full_name, u.phone, u.email FROM ambulance_drivers ad LEFT JOIN users u ON ad.user_id = u.id WHERE ad.status = 'Pending' AND ad.deleted_at IS NULL ORDER BY u.full_name ASC";
}
$list = $conn->query($sql);
?>
<style>
.tech-stat-cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 25px; }
.tech-stat-card { color: white; padding: 20px; border-radius: 10px; text-align: center; }
.tech-stat-card .number { font-size: 28px; font-weight: bold; }
.tech-stat-card.pending { background: linear-gradient(135deg, #f39c12, #e67e22); }
.tech-stat-card.rejected { background: linear-gradient(135deg, #e74c3c, #c0392b); }
.tech-stat-card.suspended { background: linear-gradient(135deg, #95a5a6, #7f8c8d); }
.tech-tabs { display: flex; gap: 10px; margin-bottom: 20px; }
.tech-tabs a { padding: 10px 20px; background: #ecf0f1; color: #333; text-decoration: none; border-radius: 5px; font-weight: 500; }
.tech-tabs a.active { background: #667eea; color: white; }
.tech-status { padding: 4px 10px; border-radius: 5px; font-size: 12px; display: inline-block; color: white; }
.tech-status.pending { background: #f39c12; }
.tech-status.rejected { background: #e74c3c; }
.tech-status.suspended { background: #95a5a6; }
.tech-icon { font-size: 32px; margin-bottom: 8px; display: block; }
@media (max-width: 1024px) { .tech-stat-cards { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 768px) { .tech-stat-cards { grid-template-columns: 1fr; gap: 10px; } .tech-stat-card { padding: 15px; } .tech-stat-card .number { font-size: 22px; } .tech-tabs { flex-wrap: wrap; } .tech-tabs a { flex: 1; text-align: center; min-width: 100px; font-size: 13px; padding: 8px 12px; } }
</style>
<div class="admin-main-content">
    <?php include_once('includes/sidebar.php'); ?>
    <section class="admin-content">
        <div class="tech-stat-cards">
            <div class="tech-stat-card pending"><span class="tech-icon">📝</span>Pending<br><span class="number"><?= $stats['pending'] ?></span></div>
            <div class="tech-stat-card rejected"><span class="tech-icon">❌</span>Rejected<br><span class="number"><?= $stats['rejected'] ?></span></div>
            <div class="tech-stat-card suspended"><span class="tech-icon">⏸️</span>Suspended<br><span class="number"><?= $stats['suspended'] ?></span></div>
        </div>
        <div class="tech-tabs">
            <a href="?tab=pending" class="<?= $tab==='pending'?'active':'' ?>">Pending Requests</a>
            <a href="?tab=suspended" class="<?= $tab==='suspended'?'active':'' ?>">Suspended Drivers</a>
        </div>
        <div class="table-container">
            <table class="data-table" style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($list && $list->num_rows > 0): ?>
                        <?php while($driver = $list->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($driver['full_name']) ?></td>
                            <td><?= htmlspecialchars($driver['phone']) ?></td>
                            <td><?= htmlspecialchars($driver['email']) ?></td>
                            <td><span class="tech-status <?= strtolower($driver['status']) ?>"><?= $driver['status'] ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;padding:30px;">No data found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include_once('includes/footer.php'); ?>
