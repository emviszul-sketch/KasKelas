<?php
session_start();
if (!isset($_SESSION['login']))
    header("location:login.php");
include '../config/app.php';

if(isset($_POST['simpan'])){
    $jumlah = $_POST['jumlah'];
    $saldo = getSaldo();
    $keterangan = mysqli_real_escape_string($db, $_POST['keterangan']);

    if($jumlah <= 0){
        $error = "Nominal harus lebih dari 0!";
    } 
    elseif($jumlah > $saldo){
        $error = "Saldo tidak cukup!";
    } 
    else {
        query("INSERT INTO transaksi VALUES(
            NULL,
            NULL,
            '$_POST[tanggal]',
            'Keluar',
            '$jumlah',
            '$keterangan'
        )");

        $success = "Kas keluar berhasil ditambahkan!";
    }
}

$data = query("SELECT * FROM transaksi WHERE jenis='Keluar' ORDER BY tanggal DESC");
?>

<!DOCTYPE html>
<html lang="id">

<?php 
$title = "Kas Keluar";
include '../php/header.php';
?>

<body class="p-4">

    <div class="d-flex">
        <?php include '../php/sidebar_bendahara.php'; ?>

        <div class="content">

            <h3><b>Kas Keluar</b></h3>
                
            <div class="card">
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                <form method="post" class="mb-3">
                    <label for="tanggal" class="form-label">Tanggal Transaksi</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control mb-2" placeholder="Tanggal transaksi" required>

                    <label for="jumlah" class="form-label">Nominal Keluar</label>
                    <input type="number" id="jumlah" name="jumlah" class="form-control mb-2" placeholder="Nominal keluar" min="1" required>

                    <label for="keterangan" class="form-label">Deskripsi Transaksi</label>
                    <input type="text" id="keterangan" name="keterangan" class="form-control mb-2" placeholder="Deskripsi transaksi" required>

                    <button name="simpan" class="btn btn-secondary mt-4">Simpan</button>
                </form>
            </div>

            <div class="card mt-3">

                <div class="card-body">
                    <h5><b>Daftar Kas Keluar</b></h5>

                        <table class="table table-hover text-center">
                            <thead class="text-muted">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jumlah</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($m = mysqli_fetch_assoc($data)): ?>
                                <tr>
                                    <td><?= date('d M Y', strtotime($m['tanggal'])); ?></td>
                                    <td>Rp <?= number_format($m['jumlah']) ?></td>
                                    <td><?= $m['keterangan']; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                </div>

            </div>                            
        </div>
    </div>
    
</body>

<?php include '../php/loader.php'; ?>

</html>
