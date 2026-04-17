<?php
session_start();
if (!isset($_SESSION['login']))
    header("location:login.php");
include '../config/app.php';

$bulan = isset($_GET['bulan']) ? (int) $_GET['bulan'] : date('n');
$tahun = isset($_GET['tahun']) ? (int) $_GET['tahun'] : date('Y');
$periode_awal = sprintf('%04d-%02d-01', $tahun, $bulan);
$periode_akhir = date('Y-m-t', strtotime($periode_awal));

$data = query("SELECT t.*, m.nama FROM transaksi t LEFT JOIN murid m ON t.id_murid = m.id_murid WHERE t.tanggal BETWEEN '$periode_awal' AND '$periode_akhir' ORDER BY t.tanggal DESC");

$totalMasuk = mysqli_fetch_assoc(query("SELECT COALESCE(SUM(jumlah),0) as total FROM transaksi WHERE jenis='Masuk' AND tanggal BETWEEN '$periode_awal' AND '$periode_akhir'"))['total'];
$totalKeluar = mysqli_fetch_assoc(query("SELECT COALESCE(SUM(jumlah),0) as total FROM transaksi WHERE jenis='Keluar' AND tanggal BETWEEN '$periode_awal' AND '$periode_akhir'"))['total'];
$saldoPeriode = $totalMasuk - $totalKeluar;

// Hitung leaderboard nunggak bulan ini
$kas_wajib = 20000;
$target_month_key = sprintf('%04d-%02d', $tahun, $bulan);
$payments_by_student = [];
$payments = query("SELECT id_murid, jumlah, tanggal FROM transaksi WHERE jenis = 'Masuk' ORDER BY tanggal ASC");
while ($p = mysqli_fetch_assoc($payments)) {
    $payments_by_student[$p['id_murid']][] = $p;
}

function getMonthPaid(array $payments, string $targetKey, int $kas_wajib) {
    $alloc = [];
    foreach ($payments as $payment) {
        $amount = (int) $payment['jumlah'];
        $dt = new DateTime($payment['tanggal']);
        $dt->modify('first day of this month');
        while ($amount > 0) {
            $monthKey = $dt->format('Y-m');
            $currentPaid = $alloc[$monthKey] ?? 0;
            $needed = $kas_wajib - $currentPaid;
            if ($needed > 0) {
                $assign = min($amount, $needed);
                $alloc[$monthKey] = $currentPaid + $assign;
                $amount -= $assign;
            }
            $dt->modify('+1 month');
        }
    }
    return $alloc[$targetKey] ?? 0;
}

$nunggak_bulan = [];
$murid_list = query("SELECT id_murid, nama FROM murid ORDER BY nama ASC");
while ($m = mysqli_fetch_assoc($murid_list)) {
    $paid = getMonthPaid($payments_by_student[$m['id_murid']] ?? [], $target_month_key, $kas_wajib);
    $nunggak = max(0, $kas_wajib - $paid);
    if ($nunggak > 0) {
        $nunggak_bulan[] = ['nama' => $m['nama'], 'nunggak' => $nunggak];
    }
}
usort($nunggak_bulan, fn($a, $b) => $b['nunggak'] <=> $a['nunggak']);

// Hitung leaderboard nunggak semester ini
$semester = $bulan <= 6 ? 2 : 1;
$semester_start_month = $semester == 1 ? 7 : 1;
$semester_end_month = $semester == 1 ? 12 : 6;
$semester_start = sprintf('%04d-%02d-01', $tahun, $semester_start_month);
$semester_end = sprintf('%04d-%02d-t', $tahun, min($bulan, $semester_end_month));
$months_in_semester = min($bulan, $semester_end_month) - $semester_start_month + 1;
$total_semester_harus = $kas_wajib * $months_in_semester;

$nunggak_semester = [];
mysqli_data_seek($murid_list, 0); // Reset pointer
while ($m = mysqli_fetch_assoc($murid_list)) {
    $total_paid_semester = 0;
    for ($mth = $semester_start_month; $mth <= min($bulan, $semester_end_month); $mth++) {
        $month_key = sprintf('%04d-%02d', $tahun, $mth);
        $paid = getMonthPaid($payments_by_student[$m['id_murid']] ?? [], $month_key, $kas_wajib);
        $total_paid_semester += $paid;
    }
    $nunggak = max(0, $total_semester_harus - $total_paid_semester);
    if ($nunggak > 0) {
        $nunggak_semester[] = ['nama' => $m['nama'], 'nunggak' => $nunggak];
    }
}
usort($nunggak_semester, fn($a, $b) => $b['nunggak'] <=> $a['nunggak']);
?>
?>

<!DOCTYPE html>
<html lang="id">

<?php 
$title = "Laporan";
include '../php/header.php';
?>

<body class="p-4">

    <div class="d-flex">
        <?php include '../php/sidebar.php'; ?>

        <div class="content">

            <h3><b>Laporan Kas</b></h3>

            <div class="card">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <img src="../img/logo.webp" width="48" alt="Logo Kas Kelas">
                    <div>
                        <h5 class="mb-1">Laporan Transaksi</h5>
                        <p class="mb-0 text-muted">Detail transaksi kas untuk periode <?= date('F Y', strtotime($periode_awal)) ?>. Gunakan filter untuk melihat laporan per bulan.</p>
                    </div>
                </div>
            </div>

            <div class="mt-3 mb-3 d-flex gap-2 flex-wrap align-items-end">
                <form method="get" class="d-flex gap-2 flex-wrap align-items-end">
                    <div>
                        <label class="form-label small mb-1">Bulan</label>
                        <select name="bulan" class="form-select">
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?= $i ?>" <?= $i == $bulan ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0,0,0,$i,1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div>
                        <label class="form-label small mb-1">Tahun</label>
                        <select name="tahun" class="form-select">
                            <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
                                <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Filter</button>
                </form>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <small class="text-muted">Total Kas Masuk</small>
                            <h5 class="fw-bold mt-2 mb-2 text-success">Rp <?= number_format($totalMasuk) ?></h5>
                            <small>Bulan ini</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <small class="text-muted">Total Kas Keluar</small>
                            <h5 class="fw-bold mt-2 mb-2 text-danger">Rp <?= number_format($totalKeluar) ?></h5>
                            <small>Bulan ini</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <small class="text-muted">Saldo Periode</small>
                            <h5 class="fw-bold mt-2 mb-2">Rp <?= number_format($saldoPeriode) ?></h5>
                            <small><?= date('F Y', strtotime($periode_awal)) ?></small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-calendar-day me-2"></i><b>Leaderboard</b> Nunggak Bulan Ini</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($nunggak_bulan)): ?>
                                <p class="text-muted mb-0">Tidak ada murid yang nunggak bulan ini.</p>
                            <?php else: ?>
                                <ol class="list-group list-group-numbered">
                                    <?php foreach ($nunggak_bulan as $item): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-start">
                                            <div class="ms-2 me-auto">
                                                <div class="fw-bold"><?= htmlspecialchars($item['nama']) ?></div>
                                            </div>
                                            <span class="badge bg-danger rounded-pill">Rp <?= number_format($item['nunggak']) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-graduation-cap me-2"></i><b>Leaderboard</b> Nunggak Semester Ini</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($nunggak_semester)): ?>
                                <p class="text-muted mb-0">Tidak ada murid yang nunggak semester ini.</p>
                            <?php else: ?>
                                <ol class="list-group list-group-numbered">
                                    <?php foreach ($nunggak_semester as $item): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-start">
                                            <div class="ms-2 me-auto">
                                                <div class="fw-bold"><?= htmlspecialchars($item['nama']) ?></div>
                                            </div>
                                            <span class="badge bg-danger rounded-pill">Rp <?= number_format($item['nunggak']) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle report-table">
                        <thead class="table-dark">
                            <tr>
                                <th class="text-center">No</th>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Murid</th>
                                <th>Jumlah</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 0; while ($t = mysqli_fetch_assoc($data)): ?>

                            <?php $isMasuk = $t['jenis'] == 'Masuk'; ?>
                            <tr>
                                <td class="text-center"><?= ++$no; ?></td>
                                <td><?= date('d M Y', strtotime($t['tanggal'])); ?></td>
                                <td class="text-start">
                                    <span class="badge <?= $isMasuk ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger' ?>">
                                        <i class="fas <?= $isMasuk ? 'fa-arrow-down' : 'fa-arrow-up' ?> me-1"></i>
                                        <?= $t['jenis']; ?>
                                    </span>
                                </td>
                                <td class="text-start"><b><?= $t['nama'] ? htmlspecialchars($t['nama']) : '-'; ?></b></td>
                                <td>Rp <?= number_format($t['jumlah']); ?></td>
                                <td class="text-start"><?= htmlspecialchars($t['keterangan']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3">Total</th>
                                <th colspan="3" class="text-start">Masuk: Rp <?= number_format($totalMasuk) ?> &nbsp;|&nbsp; Keluar: Rp <?= number_format($totalKeluar) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

</body>

<?php include '../php/loader.php'; ?>

</html>
