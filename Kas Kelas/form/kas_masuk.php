<?php
session_start();
if (!isset($_SESSION['login']))
    header("location:login.php");
include '../config/app.php';

function buildAllocation($payments, $kas_wajib) {
    $alloc = [];

    foreach ($payments as $payment) {
        $amount = intval($payment['jumlah']);
        $dt = new DateTime($payment['tanggal']);
        $dt->modify('first day of this month');

        while ($amount > 0) {
            $monthKey = $dt->format('Y-m');
            $currentPaid = isset($alloc[$monthKey]) ? $alloc[$monthKey] : 0;
            $needed = $kas_wajib - $currentPaid;

            if ($needed > 0) {
                $assign = min($amount, $needed);
                $alloc[$monthKey] = $currentPaid + $assign;
                $amount -= $assign;
            }

            $dt->modify('+1 month');
        }
    }

    return $alloc;
}

$error = '';
$success = '';

if(isset($_POST['simpan'])){
    $id_murid = intval($_POST['id_murid']);
    $tanggal = mysqli_real_escape_string($db, $_POST['tanggal']);
    $jumlah = intval($_POST['jumlah']);
    $keterangan = mysqli_real_escape_string($db, $_POST['keterangan']);

    $timestamp = strtotime($tanggal);
    if (!$timestamp) {
        $error = 'Tanggal transaksi tidak valid.';
    } else if ($jumlah < 20000) {
        $error = 'Nominal kas masuk minimal Rp 20.000.';
    } else if ($id_murid == 0) {
        // Pemasukan Lain - tanpa validasi semester
        query("INSERT INTO transaksi VALUES(
                NULL,
                NULL,
                '$tanggal',
                'Masuk',
                '$jumlah',
                '$keterangan'
            )");
        $success = '---Pemasukan Lain--- berhasil ditambahkan.';
    } else {
        // Kas masuk murid - dengan validasi semester
        $month = intval(date('n', $timestamp));
        $year = intval(date('Y', $timestamp));

        if ($month >= 7 && $month <= 12) {
            $semester_start = "$year-07-01";
            $semester_end = "$year-12-31";
            $semester_label = "Semester 1 $year";
        } else {
            $semester_start = "$year-01-01";
            $semester_end = "$year-06-30";
            $semester_label = "Semester 2 $year";
        }

        $paymentsResult = query("SELECT jumlah, tanggal FROM transaksi WHERE id_murid='$id_murid' AND jenis='Masuk' AND tanggal BETWEEN '$semester_start' AND '$semester_end' ORDER BY tanggal ASC");
        $payments = [];
        while ($row = mysqli_fetch_assoc($paymentsResult)) {
            $payments[] = $row;
        }

        $alloc = buildAllocation($payments, 20000);
        $startMonth = ($month >= 7 && $month <= 12) ? 7 : 1;
        $missingMonth = null;

        for ($m = $startMonth; $m < $month; $m++) {
            $monthKey = sprintf('%04d-%02d', $year, $m);
            if (!isset($alloc[$monthKey]) || $alloc[$monthKey] < 20000) {
                $missingMonth = $monthKey;
                break;
            }
        }

        if ($missingMonth) {
            $error = 'Pembayaran ditolak karena belum bayar mulai bulan '. date('F Y', strtotime($missingMonth . '-01')) .'. Silakan bayar dari bulan tersebut terlebih dahulu.';
        } else {
            $existingSemesterTotal = mysqli_fetch_assoc(query("SELECT COALESCE(SUM(jumlah),0) t FROM transaksi WHERE id_murid='$id_murid' AND jenis='Masuk' AND tanggal BETWEEN '$semester_start' AND '$semester_end'"))['t'];
            $semesterCap = 20000 * 6;

            if ($existingSemesterTotal + $jumlah > $semesterCap) {
                $remaining = $semesterCap - $existingSemesterTotal;
                $error = 'Pembayaran akan melebihi batas semester '. $semester_label .'. Sisa dana semester: Rp '. number_format($remaining) .'.';
            } else {
                query("INSERT INTO transaksi VALUES(
                        NULL,
                        '$id_murid',
                        '$tanggal',
                        'Masuk',
                        '$jumlah',
                        '$keterangan'
                    )");
                $success = 'Pembayaran kas masuk berhasil ditambahkan untuk '. $semester_label .'.';
            }
        }
    }
}

$murid = query("SELECT * FROM murid");
$data = query("SELECT t.*, IFNULL(m.nama, '---Pemasukan Lain---') as nama FROM transaksi t LEFT JOIN murid m ON t.id_murid = m.id_murid WHERE t.jenis='Masuk' ORDER BY t.tanggal DESC");
?>

<!DOCTYPE html>
<html lang="id">

<?php 
$title = "Kas Masuk";
include '../php/header.php';
?>
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">

<body class="p-4">

    <div class="d-flex">
        <?php include '../php/sidebar_bendahara.php'; ?>

        <div class="content">

            <h3><b>Kas Masuk</b></h3>
                
            <div class="card">
                <form method="post" class="mb-3">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <div class="alert alert-info mb-3">
                        Pembayaran kas masuk minimal: <strong>Rp 20.000</strong><br>
                        Total maksimal per semester: <strong>Rp 120.000</strong><br>
                        <strong>Semester 1: Jul - Des</strong> dan <strong>Semester 2: Jan - Jun</strong>.<br>
                        Pembayaran bulan baru hanya bisa dilakukan jika semua bulan sebelumnya di semester itu sudah dibayar.
                    </div>

                    <label for="murid-select" class="form-label">Murid</label>
                    <select id="murid-select" name="id_murid" class="form-control mb-2" required>
                        <option value="" disabled selected>Pilih murid</option>
                        <option value="0">---Pemasukan Lain---</option>
                        <?php while($m = mysqli_fetch_assoc($murid)) : ?>
                            <option value="<?= $m['id_murid']; ?>"><?= $m['nama']; ?></option>
                        <?php endwhile; ?>
                    </select>

                    <label for="tanggal" class="form-label">Tanggal Transaksi</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control mb-2" placeholder="Tanggal transaksi" required>

                    <label for="jumlah" class="form-label">Nominal Masuk</label>
                    <input type="number" id="jumlah" name="jumlah" class="form-control mb-2" placeholder="Nominal masuk" min="20000" required>

                    <label for="keterangan" class="form-label">Deskripsi Transaksi</label>
                    <input type="text" id="keterangan" name="keterangan" class="form-control mb-2" placeholder="Deskripsi transaksi" value="Kas Masuk" required>

                    <button name="simpan" class="btn btn-primary mt-4">Simpan</button>
                </form>
            </div>

            <div class="card mt-3">

                <div class="card-body">
                    <h5><b>Daftar Kas Masuk</b></h5>

                        <table class="table table-hover text-center">
                            <thead class="text-muted">
                                <tr>
                                    <th>Tanggal</th>
                                    <th class="text-start">Murid</th>
                                    <th>Jumlah</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($t = mysqli_fetch_assoc($data)): ?>
                                <tr>
                                    <td><?= date('d M Y', strtotime($t['tanggal'])); ?></td>
                                    <td class="text-start"><b><?= $t['nama']; ?></b></td>
                                    <td>Rp <?= number_format($t['jumlah']) ?></td>
                                    <td><?= htmlspecialchars($t['keterangan']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                </div>

            </div>
        </div>
    </div>

</body>

    <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new TomSelect('#murid-select', {
                create: false,
                sortField: {
                    field: 'text',
                    direction: 'asc'
                },
                placeholder: 'Cari atau pilih murid...'
            });
        });
    </script>
<?php include '../php/loader.php'; ?>

</html>
