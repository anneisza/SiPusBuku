<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireLogin();

$page_title = 'Manajemen Kategori';
$msg = '';

// Handle DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $check = $conn->query("SELECT COUNT(*) FROM buku WHERE kategori_id = $id")->fetch_row()[0];
    if ($check > 0) {
        $msg = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Kategori tidak bisa dihapus karena masih digunakan oleh ' . $check . ' buku.</div>';
    } else {
        $conn->query("DELETE FROM kategori WHERE id = $id");
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Kategori berhasil dihapus.</div>';
    }
}

// Handle CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama_kategori']);
    $deskripsi = trim($_POST['deskripsi']);
    $id        = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE kategori SET nama_kategori=?, deskripsi=? WHERE id=?");
        $stmt->bind_param('ssi', $nama, $deskripsi, $id);
        $stmt->execute();
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Kategori berhasil diperbarui.</div>';
    } else {
        $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
        $stmt->bind_param('ss', $nama, $deskripsi);
        $stmt->execute();
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Kategori berhasil ditambahkan.</div>';
    }
}

// Edit mode
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $r = $conn->query("SELECT * FROM kategori WHERE id = $id");
    $edit_data = $r->fetch_assoc();
}

$list = $conn->query("SELECT k.*, COUNT(b.id) AS jumlah_buku FROM kategori k LEFT JOIN buku b ON b.kategori_id = k.id GROUP BY k.id ORDER BY k.created_at DESC");

require_once '../../includes/header.php';
?>

<?= $msg ?>

<div style="display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start;">

    <!-- Tabel List -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-tags" style="color:var(--accent);margin-right:8px;"></i> Daftar Kategori</h3>
            <span style="font-size:0.8rem;color:var(--text-muted);"><?= $list->num_rows ?> kategori</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th>Jml Buku</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no=1; while ($row = $list->fetch_assoc()): ?>
                    <tr>
                        <td style="color:var(--text-muted);"><?= $no++ ?></td>
                        <td><strong><?= htmlspecialchars($row['nama_kategori']) ?></strong></td>
                        <td style="color:var(--text-muted);font-size:0.83rem;"><?= htmlspecialchars($row['deskripsi'] ?: '-') ?></td>
                        <td><span class="badge badge-info"><?= $row['jumlah_buku'] ?> buku</span></td>
                        <td>
                            <a href="?edit=<?= $row['id'] ?>" class="btn btn-edit btn-sm"><i class="fas fa-pencil"></i></a>
                            <a href="?delete=<?= $row['id'] ?>" class="btn btn-delete btn-sm"
                               onclick="return confirm('Hapus kategori ini?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($list->num_rows === 0): ?>
                    <tr><td colspan="5" class="empty-state"><i class="fas fa-tags"></i><p>Belum ada kategori.</p></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Form Tambah/Edit -->
    <div class="card" style="position:sticky;top:80px;">
        <div class="card-header">
            <h3><?= $edit_data ? '<i class="fas fa-pencil"></i> Edit Kategori' : '<i class="fas fa-plus"></i> Tambah Kategori' ?></h3>
            <?php if ($edit_data): ?><a href="?" class="btn btn-outline btn-sm">Batal</a><?php endif; ?>
        </div>
        <div class="card-body">
            <form method="POST">
                <?php if ($edit_data): ?>
                <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Nama Kategori</label>
                    <input type="text" name="nama_kategori" class="form-control"
                           placeholder="Contoh: Fiksi Ilmiah"
                           value="<?= htmlspecialchars($edit_data['nama_kategori'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" class="form-control"
                              placeholder="Deskripsi singkat kategori..."><?= htmlspecialchars($edit_data['deskripsi'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">
                    <i class="fas fa-save"></i> <?= $edit_data ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
