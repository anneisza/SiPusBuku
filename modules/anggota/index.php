<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireLogin();

$page_title = 'Manajemen Anggota';
$msg = '';

// Generate nomor anggota otomatis
function generateNomorAnggota($conn) {
    $last = $conn->query("SELECT nomor_anggota FROM anggota ORDER BY id DESC LIMIT 1")->fetch_row();
    if ($last) {
        $num = (int)substr($last[0], 1) + 1;
        return 'A' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }
    return 'A001';
}

// Handle DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $check = $conn->query("SELECT COUNT(*) FROM peminjaman WHERE anggota_id=$id AND status='dipinjam'")->fetch_row()[0];
    if ($check > 0) {
        $msg = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Anggota tidak bisa dihapus, masih memiliki buku yang dipinjam.</div>';
    } else {
        $conn->query("DELETE FROM anggota WHERE id=$id");
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Anggota berhasil dihapus.</div>';
    }
}

// Handle CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama']);
    $email    = trim($_POST['email']);
    $telepon  = trim($_POST['telepon']);
    $alamat   = trim($_POST['alamat']);
    $status   = $_POST['status'];
    $id       = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE anggota SET nama=?,email=?,telepon=?,alamat=?,status=? WHERE id=?");
        $stmt->bind_param('sssssi', $nama,$email,$telepon,$alamat,$status,$id);
        $stmt->execute();
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Data anggota berhasil diperbarui.</div>';
    } else {
        $nomor = generateNomorAnggota($conn);
        $stmt = $conn->prepare("INSERT INTO anggota (nomor_anggota,nama,email,telepon,alamat,status) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('ssssss', $nomor,$nama,$email,$telepon,$alamat,$status);
        $stmt->execute();
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Anggota baru berhasil ditambahkan dengan nomor <strong>' . $nomor . '</strong>.</div>';
    }
}

// Edit mode
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $edit_data = $conn->query("SELECT * FROM anggota WHERE id=$id")->fetch_assoc();
}

// Search
$search = trim($_GET['search'] ?? '');
$where = $search ? "WHERE nama LIKE '%$search%' OR nomor_anggota LIKE '%$search%' OR email LIKE '%$search%'" : '';

$list = $conn->query("SELECT a.*, COUNT(p.id) as total_pinjam FROM anggota a LEFT JOIN peminjaman p ON p.anggota_id=a.id $where GROUP BY a.id ORDER BY a.created_at DESC");

require_once '../../includes/header.php';
?>

<?= $msg ?>

<div style="display:flex;gap:12px;margin-bottom:20px;align-items:center;">
    <form method="GET" style="flex:1;display:flex;gap:10px;">
        <input type="text" name="search" class="form-control" placeholder="Cari nama, nomor, atau email..."
               value="<?= htmlspecialchars($search) ?>" style="max-width:380px;">
        <button type="submit" class="btn btn-outline"><i class="fas fa-search"></i> Cari</button>
        <?php if($search): ?><a href="?" class="btn btn-outline"><i class="fas fa-times"></i></a><?php endif; ?>
    </form>
    <button onclick="document.getElementById('modal-tambah').classList.add('show')" class="btn btn-primary">
        <i class="fas fa-user-plus"></i> Tambah Anggota
    </button>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-users" style="color:var(--accent);margin-right:8px;"></i> Daftar Anggota</h3>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= $list->num_rows ?> anggota</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. Anggota</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Tgl Daftar</th>
                    <th>Riwayat Pinjam</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $list->fetch_assoc()): ?>
                <tr>
                    <td><code style="background:var(--surface2);padding:2px 8px;border-radius:4px;font-size:0.78rem;"><?= $row['nomor_anggota'] ?></code></td>
                    <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                    <td style="color:var(--text-muted);font-size:0.83rem;"><?= htmlspecialchars($row['email'] ?: '-') ?></td>
                    <td style="font-size:0.85rem;"><?= htmlspecialchars($row['telepon'] ?: '-') ?></td>
                    <td style="font-size:0.83rem;color:var(--text-muted);"><?= $row['tanggal_daftar'] ?></td>
                    <td><span class="badge badge-info"><?= $row['total_pinjam'] ?> kali</span></td>
                    <td>
                        <span class="badge <?= $row['status']=='aktif' ? 'badge-success' : 'badge-danger' ?>">
                            <?= ucfirst($row['status']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="?edit=<?= $row['id'] ?>" class="btn btn-edit btn-sm"><i class="fas fa-pencil"></i></a>
                        <a href="?delete=<?= $row['id'] ?>" class="btn btn-delete btn-sm"
                           onclick="return confirm('Hapus anggota ini?')"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($list->num_rows === 0): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="fas fa-users"></i><p>Tidak ada anggota ditemukan.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal-backdrop" id="modal-tambah">
    <div class="modal">
        <div class="modal-header">
            <h4><i class="fas fa-user-plus"></i> Tambah Anggota Baru</h4>
            <button class="btn-close" onclick="document.getElementById('modal-tambah').classList.remove('show')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="alert alert-info" style="margin-bottom:16px;font-size:0.82rem;">
                <i class="fas fa-info-circle"></i> Nomor anggota akan digenerate otomatis.
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" placeholder="Nama lengkap anggota" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email@example.com">
                    </div>
                    <div class="form-group">
                        <label>Telepon</label>
                        <input type="text" name="telepon" class="form-control" placeholder="08xx-xxxx-xxxx">
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" class="form-control" placeholder="Alamat lengkap..."></textarea>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Non-aktif</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-tambah').classList.remove('show')">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<?php if ($edit_data): ?>
<div class="modal-backdrop show">
    <div class="modal">
        <div class="modal-header">
            <h4><i class="fas fa-pencil"></i> Edit Anggota — <?= $edit_data['nomor_anggota'] ?></h4>
            <a href="?" class="btn-close"><i class="fas fa-times"></i></a>
        </div>
        <div class="modal-body">
            <form method="POST">
                <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($edit_data['nama']) ?>" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Telepon</label>
                        <input type="text" name="telepon" class="form-control" value="<?= htmlspecialchars($edit_data['telepon'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" class="form-control"><?= htmlspecialchars($edit_data['alamat'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="aktif" <?= $edit_data['status']=='aktif'?'selected':'' ?>>Aktif</option>
                        <option value="nonaktif" <?= $edit_data['status']=='nonaktif'?'selected':'' ?>>Non-aktif</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                    <a href="?" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
