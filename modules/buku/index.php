<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
requireLogin();

$page_title = 'Manajemen Buku';
$msg = '';

// Handle DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $check = $conn->query("SELECT COUNT(*) FROM peminjaman WHERE buku_id=$id AND status='dipinjam'")->fetch_row()[0];
    if ($check > 0) {
        $msg = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Buku tidak bisa dihapus, masih dalam status dipinjam.</div>';
    } else {
        $conn->query("DELETE FROM buku WHERE id=$id");
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Buku berhasil dihapus.</div>';
    }
}

// Handle CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul       = trim($_POST['judul']);
    $pengarang   = trim($_POST['pengarang']);
    $penerbit    = trim($_POST['penerbit']);
    $tahun       = (int)$_POST['tahun_terbit'];
    $isbn        = trim($_POST['isbn']);
    $stok        = (int)$_POST['stok'];
    $kategori_id = (int)$_POST['kategori_id'] ?: null;
    $deskripsi   = trim($_POST['deskripsi']);
    $id          = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE buku SET judul=?,pengarang=?,penerbit=?,tahun_terbit=?,isbn=?,stok=?,kategori_id=?,deskripsi=? WHERE id=?");
        $stmt->bind_param('ssssisssi', $judul,$pengarang,$penerbit,$tahun,$isbn,$stok,$kategori_id,$deskripsi,$id);
        $stmt->execute();
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Data buku berhasil diperbarui.</div>';
    } else {
        $stmt = $conn->prepare("INSERT INTO buku (judul,pengarang,penerbit,tahun_terbit,isbn,stok,kategori_id,deskripsi) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param('ssssisss', $judul,$pengarang,$penerbit,$tahun,$isbn,$stok,$kategori_id,$deskripsi);
        $stmt->execute();
        $msg = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Buku baru berhasil ditambahkan.</div>';
    }
}

// Edit mode
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $edit_data = $conn->query("SELECT * FROM buku WHERE id=$id")->fetch_assoc();
}

// Search
$search = trim($_GET['search'] ?? '');
$where = $search ? "WHERE b.judul LIKE '%$search%' OR b.pengarang LIKE '%$search%'" : '';

$list = $conn->query("SELECT b.*, k.nama_kategori FROM buku b LEFT JOIN kategori k ON b.kategori_id=k.id $where ORDER BY b.created_at DESC");
$kategori_list = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");

require_once '../../includes/header.php';
?>

<?= $msg ?>

<!-- Search + Tombol Tambah -->
<div style="display:flex;gap:12px;margin-bottom:20px;align-items:center;">
    <form method="GET" style="flex:1;display:flex;gap:10px;">
        <input type="text" name="search" class="form-control" placeholder="Cari judul atau pengarang..."
               value="<?= htmlspecialchars($search) ?>" style="max-width:380px;">
        <button type="submit" class="btn btn-outline"><i class="fas fa-search"></i> Cari</button>
        <?php if($search): ?><a href="?" class="btn btn-outline"><i class="fas fa-times"></i></a><?php endif; ?>
    </form>
    <button onclick="document.getElementById('modal-tambah').classList.add('show')" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tambah Buku
    </button>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-book" style="color:var(--accent);margin-right:8px;"></i> Daftar Buku</h3>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= $list->num_rows ?> buku</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Judul</th>
                    <th>Pengarang</th>
                    <th>Kategori</th>
                    <th>Tahun</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no=1; while ($row = $list->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--text-muted);"><?= $no++ ?></td>
                    <td>
                        <strong><?= htmlspecialchars($row['judul']) ?></strong>
                        <?php if($row['isbn']): ?><br><small style="color:var(--text-muted);">ISBN: <?= $row['isbn'] ?></small><?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($row['pengarang']) ?></td>
                    <td><?php if($row['nama_kategori']): ?><span class="badge badge-info"><?= htmlspecialchars($row['nama_kategori']) ?></span><?php else: ?>-<?php endif; ?></td>
                    <td><?= $row['tahun_terbit'] ?: '-' ?></td>
                    <td>
                        <span class="badge <?= $row['stok'] > 0 ? 'badge-success' : 'badge-danger' ?>">
                            <?= $row['stok'] ?> pcs
                        </span>
                    </td>
                    <td>
                        <a href="?edit=<?= $row['id'] ?>" class="btn btn-edit btn-sm"><i class="fas fa-pencil"></i></a>
                        <a href="?delete=<?= $row['id'] ?>" class="btn btn-delete btn-sm"
                           onclick="return confirm('Hapus buku ini?')"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($list->num_rows === 0): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fas fa-book"></i><p>Tidak ada buku ditemukan.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Buku -->
<div class="modal-backdrop" id="modal-tambah">
    <div class="modal">
        <div class="modal-header">
            <h4><i class="fas fa-plus"></i> Tambah Buku Baru</h4>
            <button class="btn-close" onclick="document.getElementById('modal-tambah').classList.remove('show')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <form method="POST">
                <div class="form-group">
                    <label>Judul Buku</label>
                    <input type="text" name="judul" class="form-control" placeholder="Judul buku" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Pengarang</label>
                        <input type="text" name="pengarang" class="form-control" placeholder="Nama pengarang" required>
                    </div>
                    <div class="form-group">
                        <label>Penerbit</label>
                        <input type="text" name="penerbit" class="form-control" placeholder="Nama penerbit">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" class="form-control" placeholder="2024" min="1900" max="2099">
                    </div>
                    <div class="form-group">
                        <label>ISBN</label>
                        <input type="text" name="isbn" class="form-control" placeholder="978-...">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Stok</label>
                        <input type="number" name="stok" class="form-control" value="1" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="kategori_id" class="form-control">
                            <option value="">-- Pilih Kategori --</option>
                            <?php $kategori_list->data_seek(0); while($k=$kategori_list->fetch_assoc()): ?>
                            <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" placeholder="Deskripsi singkat buku..."></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('modal-tambah').classList.remove('show')">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Buku -->
<?php if ($edit_data): ?>
<div class="modal-backdrop show" id="modal-edit">
    <div class="modal">
        <div class="modal-header">
            <h4><i class="fas fa-pencil"></i> Edit Buku</h4>
            <a href="?" class="btn-close"><i class="fas fa-times"></i></a>
        </div>
        <div class="modal-body">
            <form method="POST">
                <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                <div class="form-group">
                    <label>Judul Buku</label>
                    <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($edit_data['judul']) ?>" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Pengarang</label>
                        <input type="text" name="pengarang" class="form-control" value="<?= htmlspecialchars($edit_data['pengarang']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Penerbit</label>
                        <input type="text" name="penerbit" class="form-control" value="<?= htmlspecialchars($edit_data['penerbit'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" class="form-control" value="<?= $edit_data['tahun_terbit'] ?>">
                    </div>
                    <div class="form-group">
                        <label>ISBN</label>
                        <input type="text" name="isbn" class="form-control" value="<?= htmlspecialchars($edit_data['isbn'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Stok</label>
                        <input type="number" name="stok" class="form-control" value="<?= $edit_data['stok'] ?>" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="kategori_id" class="form-control">
                            <option value="">-- Pilih Kategori --</option>
                            <?php $kategori_list->data_seek(0); while($k=$kategori_list->fetch_assoc()): ?>
                            <option value="<?= $k['id'] ?>" <?= $edit_data['kategori_id']==$k['id']?'selected':'' ?>>
                                <?= htmlspecialchars($k['nama_kategori']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" class="form-control"><?= htmlspecialchars($edit_data['deskripsi'] ?? '') ?></textarea>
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
