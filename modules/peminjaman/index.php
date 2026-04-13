<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireLogin();

$page_title = 'Manajemen Peminjaman';
$msg = '';

// Generate kode pinjam
function generateKodePinjam($conn) {
    $last = $conn->query("SELECT kode_pinjam FROM peminjaman ORDER BY id DESC LIMIT 1")->fetch_row();
    if ($last) {
        $num = (int)substr($last[0], 1) + 1;
        return 'P' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }
    return 'P001';
}

// Handle DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Kembalikan stok buku
    $p = $conn->query("SELECT buku_id, status FROM peminjaman WHERE id=$id")->fetch_assoc();
    if ($p && $p['status'] == 'dipinjam') {
        $conn->query("UPDATE buku SET stok = stok + 1 WHERE id = {$p['buku_id']}");
    }
    $conn->query("DELETE FROM peminjaman WHERE id=$id");
    $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Data peminjaman berhasil dihapus.</div>';
}

// Handle KEMBALIKAN
if (isset($_GET['kembali'])) {
    $id = (int)$_GET['kembali'];
    $p = $conn->query("SELECT * FROM peminjaman WHERE id=$id")->fetch_assoc();
    if ($p && $p['status'] == 'dipinjam') {
        $today = date('Y-m-d');
        $denda = 0;
        if ($today > $p['tanggal_kembali']) {
            $diff = (strtotime($today) - strtotime($p['tanggal_kembali'])) / 86400;
            $denda = $diff * 1000; // Rp 1.000/hari
        }
        $stmt = $conn->prepare("UPDATE peminjaman SET status='dikembalikan', tanggal_kembali_aktual=?, denda=? WHERE id=?");
        $stmt->bind_param('sdi', $today, $denda, $id);
        $stmt->execute();
        $conn->query("UPDATE buku SET stok = stok + 1 WHERE id = {$p['buku_id']}");
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Buku berhasil dikembalikan.' . ($denda > 0 ? ' Denda: <strong>Rp ' . number_format($denda,0,',','.') . '</strong>' : '') . '</div>';
    }
}

// Handle CREATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['id'])) {
    $anggota_id     = (int)$_POST['anggota_id'];
    $buku_id        = (int)$_POST['buku_id'];
    $tgl_pinjam     = $_POST['tanggal_pinjam'];
    $tgl_kembali    = $_POST['tanggal_kembali'];
    $keterangan     = trim($_POST['keterangan'] ?? '');

    // Cek stok
    $stok = $conn->query("SELECT stok FROM buku WHERE id=$buku_id")->fetch_row()[0];
    if ($stok < 1) {
        $msg = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Stok buku habis, tidak bisa dipinjam.</div>';
    } else {
        $kode = generateKodePinjam($conn);
        $stmt = $conn->prepare("INSERT INTO peminjaman (kode_pinjam,anggota_id,buku_id,tanggal_pinjam,tanggal_kembali,keterangan) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('siisss', $kode,$anggota_id,$buku_id,$tgl_pinjam,$tgl_kembali,$keterangan);
        $stmt->execute();
        $conn->query("UPDATE buku SET stok = stok - 1 WHERE id = $buku_id");
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Peminjaman berhasil dicatat dengan kode <strong>' . $kode . '</strong>.</div>';
    }
}

// Handle UPDATE keterangan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $keterangan = trim($_POST['keterangan']);
    $stmt = $conn->prepare("UPDATE peminjaman SET keterangan=? WHERE id=?");
    $stmt->bind_param('si', $keterangan, $id);
    $stmt->execute();
    $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Catatan peminjaman diperbarui.</div>';
}

// Filter
$filter = $_GET['filter'] ?? 'semua';
$where = '';
if ($filter == 'dipinjam') $where = "WHERE p.status='dipinjam'";
elseif ($filter == 'dikembalikan') $where = "WHERE p.status='dikembalikan'";
elseif ($filter == 'terlambat') $where = "WHERE p.status='dipinjam' AND p.tanggal_kembali < CURDATE()";

$list = $conn->query("
    SELECT p.*, a.nama as nama_anggota, a.nomor_anggota, b.judul as judul_buku
    FROM peminjaman p
    JOIN anggota a ON p.anggota_id=a.id
    JOIN buku b ON p.buku_id=b.id
    $where
    ORDER BY p.created_at DESC
");

$anggota_list = $conn->query("SELECT id,nomor_anggota,nama FROM anggota WHERE status='aktif' ORDER BY nama");
$buku_list    = $conn->query("SELECT id,judul,stok FROM buku WHERE stok > 0 ORDER BY judul");

require_once '../../includes/header.php';
?>

<?= $msg ?>

<div style="display:flex;gap:12px;margin-bottom:20px;align-items:center;flex-wrap:wrap;">
    <div style="display:flex;gap:8px;flex:1;">
        <a href="?" class="btn btn-sm <?= $filter=='semua'?'btn-primary':'btn-outline' ?>">Semua</a>
        <a href="?filter=dipinjam" class="btn btn-sm <?= $filter=='dipinjam'?'btn-primary':'btn-outline' ?>">Dipinjam</a>
        <a href="?filter=dikembalikan" class="btn btn-sm <?= $filter=='dikembalikan'?'btn-primary':'btn-outline' ?>">Dikembalikan</a>
        <a href="?filter=terlambat" class="btn btn-sm <?= $filter=='terlambat'?'btn-primary':'btn-outline' ?>" style="<?= $filter=='terlambat'?'':'color:var(--danger);border-color:rgba(231,76,60,0.4);' ?>">Terlambat</a>
    </div>
    <button onclick="document.getElementById('modal-tambah').classList.add('show')" class="btn btn-primary">
        <i class="fas fa-plus"></i> Catat Peminjaman
    </button>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-clipboard-list" style="color:var(--accent);margin-right:8px;"></i> Daftar Peminjaman</h3>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= $list->num_rows ?> data</span>
    </div>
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
                    <th>Denda</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $list->fetch_assoc()):
                    $terlambat = ($row['status']=='dipinjam' && $row['tanggal_kembali'] < date('Y-m-d'));
                ?>
                <tr <?= $terlambat ? 'style="background:rgba(231,76,60,0.04);"' : '' ?>>
                    <td><code style="background:var(--surface2);padding:2px 8px;border-radius:4px;font-size:0.78rem;"><?= $row['kode_pinjam'] ?></code></td>
                    <td>
                        <strong><?= htmlspecialchars($row['nama_anggota']) ?></strong>
                        <br><small style="color:var(--text-muted);"><?= $row['nomor_anggota'] ?></small>
                    </td>
                    <td style="font-size:0.85rem;"><?= htmlspecialchars($row['judul_buku']) ?></td>
                    <td style="font-size:0.83rem;"><?= $row['tanggal_pinjam'] ?></td>
                    <td style="font-size:0.83rem;<?= $terlambat?'color:var(--danger);font-weight:600;':'' ?>">
                        <?= $row['tanggal_kembali'] ?>
                        <?php if($terlambat): ?> <i class="fas fa-exclamation-triangle" style="font-size:0.75rem;"></i><?php endif; ?>
                    </td>
                    <td>
                        <?php if ($terlambat): ?>
                            <span class="badge badge-danger">Terlambat</span>
                        <?php elseif ($row['status']=='dipinjam'): ?>
                            <span class="badge badge-warning">Dipinjam</span>
                        <?php else: ?>
                            <span class="badge badge-success">Dikembalikan</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:0.83rem;">
                        <?= $row['denda'] > 0 ? '<span style="color:var(--danger);">Rp '.number_format($row['denda'],0,',','.').'</span>' : '-' ?>
                    </td>
                    <td>
                        <?php if ($row['status']=='dipinjam'): ?>
                        <a href="?kembali=<?= $row['id'] ?>&filter=<?= $filter ?>" class="btn btn-success btn-sm"
                           onclick="return confirm('Konfirmasi pengembalian buku ini?')">
                            <i class="fas fa-undo"></i> Kembalikan
                        </a>
                        <?php endif; ?>
                        <a href="?delete=<?= $row['id'] ?>&filter=<?= $filter ?>" class="btn btn-delete btn-sm"
                           onclick="return confirm('Hapus data peminjaman ini?')"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($list->num_rows === 0): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="fas fa-clipboard-list"></i><p>Tidak ada data peminjaman.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Peminjaman -->
<div class="modal-backdrop" id="modal-tambah">
    <div class="modal">
        <div class="modal-header">
            <h4><i class="fas fa-plus"></i> Catat Peminjaman Baru</h4>
            <button class="btn-close" onclick="document.getElementById('modal-tambah').classList.remove('show')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <form method="POST">
                <div class="form-group">
                    <label>Anggota</label>
                    <select name="anggota_id" class="form-control" required>
                        <option value="">-- Pilih Anggota --</option>
                        <?php while($a=$anggota_list->fetch_assoc()): ?>
                        <option value="<?= $a['id'] ?>"><?= $a['nomor_anggota'] ?> — <?= htmlspecialchars($a['nama']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Buku</label>
                    <select name="buku_id" class="form-control" required>
                        <option value="">-- Pilih Buku (stok tersedia) --</option>
                        <?php while($b=$buku_list->fetch_assoc()): ?>
                        <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['judul']) ?> (stok: <?= $b['stok'] ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tanggal Pinjam</label>
                        <input type="date" name="tanggal_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Kembali</label>
                        <input type="date" name="tanggal_kembali" class="form-control"
                               value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea name="keterangan" class="form-control" placeholder="Catatan tambahan..."></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-tambah').classList.remove('show')">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
