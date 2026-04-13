<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/auth.php';
requireLogin();

$page_title = 'Dashboard';

// Statistik
$total_buku      = $conn->query("SELECT COUNT(*) FROM buku")->fetch_row()[0];
$total_anggota   = $conn->query("SELECT COUNT(*) FROM anggota WHERE status='aktif'")->fetch_row()[0];
$total_pinjam    = $conn->query("SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam'")->fetch_row()[0];
$total_kategori  = $conn->query("SELECT COUNT(*) FROM kategori")->fetch_row()[0];

// Peminjaman terbaru
$recent = $conn->query("
    SELECT p.kode_pinjam, a.nama, b.judul, p.tanggal_pinjam, p.tanggal_kembali, p.status
    FROM peminjaman p
    JOIN anggota a ON p.anggota_id = a.id
    JOIN buku b ON p.buku_id = b.id
    ORDER BY p.created_at DESC LIMIT 5
");

require_once 'includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">📚</div>
        <div class="stat-value"><?= $total_buku ?></div>
        <div class="stat-label">Total Buku</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-value"><?= $total_anggota ?></div>
        <div class="stat-label">Anggota Aktif</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📋</div>
        <div class="stat-value"><?= $total_pinjam ?></div>
        <div class="stat-label">Sedang Dipinjam</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🏷️</div>
        <div class="stat-value"><?= $total_kategori ?></div>
        <div class="stat-label">Kategori Buku</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-clock" style="color:var(--accent);margin-right:8px;"></i> Peminjaman Terbaru</h3>
        <a href="/perpustakaan/modules/peminjaman/" class="btn btn-outline btn-sm">Lihat Semua</a>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Anggota</th>
                        <th>Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Tgl Kembali</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $recent->fetch_assoc()): ?>
                    <tr>
                        <td><code style="background:var(--surface2);padding:2px 7px;border-radius:4px;font-size:0.78rem;"><?= $row['kode_pinjam'] ?></code></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['judul']) ?></td>
                        <td><?= $row['tanggal_pinjam'] ?></td>
                        <td><?= $row['tanggal_kembali'] ?></td>
                        <td>
                            <?php if ($row['status'] == 'dipinjam'): ?>
                                <span class="badge badge-warning">Dipinjam</span>
                            <?php elseif ($row['status'] == 'dikembalikan'): ?>
                                <span class="badge badge-success">Dikembalikan</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Terlambat</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($recent->num_rows === 0): ?>
                    <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-muted);">Belum ada data peminjaman.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
