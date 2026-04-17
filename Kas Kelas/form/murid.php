<?php
session_start();
if (!isset($_SESSION['login']))
    header("location:login.php");
include '../config/app.php';

/* =================
   SIMPAN DATA (CREATE)
================= */
if (isset($_POST['simpan'])) {
    query("INSERT INTO murid VALUES(
        NULL,
        '$_POST[nama]',
        '$_POST[kelas]',
        'Aktif'
    )");
}

/* =================
   UPDATE DATA
================= */
if (isset($_POST['update'])) {
    query("UPDATE murid SET
        nama='$_POST[nama]',
        kelas='$_POST[kelas]',
        status='$_POST[status]'
        WHERE id_murid='$_POST[id_murid]'
    ");

    header("Location: murid.php");
    exit;
}

/* =================
   HAPUS DATA
================= */
if (isset($_GET['hapus'])) {
    query("DELETE FROM murid WHERE id_murid='$_GET[hapus]'");
}

/* =================
   AMBIL DATA EDIT
================= */
$edit = null;
if (isset($_GET['edit'])) {
    $edit = mysqli_fetch_assoc(
        query("SELECT * FROM murid WHERE id_murid='$_GET[edit]'")
    );
}

/* =================
   TAMPIL DATA
================= */
if ($_SESSION['role'] == 'wali') {
    $data = query("SELECT * FROM murid ORDER BY status = 'Aktif' DESC, nama ASC");
} else {
    $data = query("SELECT * FROM murid WHERE status = 'Aktif' ORDER BY nama ASC");
}
$no = 0;
?>

<!DOCTYPE html>
<html lang="id">

<?php 
$title = "Data Murid";
include '../php/header.php';
?>

<body class="p-4">

    <div class="d-flex">
        <?php include '../php/sidebar.php'; ?>

        <div class="content">

            <h3><b>Data Murid</b></h3>

            <?php if ($_SESSION['role'] == 'wali'): ?>    
            <div class="card">
                <form method="post" class="mb-3">
                    <input type="hidden" name="id_murid" value="<?= $edit['id_murid'] ?? '' ?>">

                    <label for="nama" class="form-label">Nama Murid</label>
                    <input
                        id="nama"
                        name="nama"
                        class="form-control mb-2"
                        placeholder="Nama Murid"
                        value="<?= $edit['nama'] ?? '' ?>"
                        required
                    >

                    <label for="kelas" class="form-label">Kelas</label>
                    <input
                        id="kelas"
                        name="kelas"
                        class="form-control mb-2"
                        placeholder="Kelas"
                        value="<?= $edit['kelas'] ?? '' ?>"
                        required
                    >

                    <!-- =================
                        FORM TAMBAH / EDIT
                    ================= -->
                    <?php if ($edit): ?>
                        <label for="status" class="form-label">Status</label>
                        <select id="status" name="status" class="form-control mb-2">
                            <option <?= $edit['status'] == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option <?= $edit['status'] == 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
                        </select>

                        <button name="update" class="btn btn-warning">Update</button>
                        <a href="murid.php" class="btn btn-secondary">Batal</a>
                    <?php else: ?>
                        <button name="simpan" class="btn btn-primary mt-4">Simpan</button>
                    <?php endif; ?>
                </form>
            </div>
            <?php endif; ?>
                
            <div class="card mt-3">
                <!-- =================
                    TABEL DATA 
                ================= -->
                <table class="table table-hover text-center">
                    <tr>
                        <th>No</th>
                        <th class="text-start">Nama</th>
                        <?php if ($_SESSION['role'] == 'wali'): ?>
                            <th>Status</th>
                            <th>Aksi</th>
                        <?php endif; ?>
                    </tr>

                    <?php while ($m = mysqli_fetch_assoc($data)) : ?>
                        <tr>
                            <td><?= ++$no; ?></td>
                            <td class="text-start"><b><?= $m['nama']; ?></b></td>
                            <?php if ($_SESSION['role'] == 'wali'): ?>
                                <td><?= $m['status']; ?></td>
                                <td>
                                    <a href="?edit=<?= $m['id_murid']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="?hapus=<?= $m['id_murid']; ?>"
                                    onclick="return confirm('Hapus data?')"
                                    class="btn btn-sm btn-danger">
                                    Hapus
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>
    </div>

</body>

<?php include '../php/loader.php'; ?>

</html>

