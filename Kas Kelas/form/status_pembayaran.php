<?php
session_start();
if (!isset($_SESSION['login']))
    header("location:login.php");
include '../config/app.php';

$no = 0;

$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : date('n');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');
$prev_bulan = $bulan - 1;
$prev_tahun = $tahun;

if ($bulan == 1) {
    $prev_bulan = 12;
    $prev_tahun = $tahun - 1;
}
$kas_wajib = 20000;

$targetDate = DateTime::createFromFormat('!Y-n', "$tahun-$bulan");
$month_end = $targetDate->format('Y-m-t');
$target_month_key = $targetDate->format('Y-m');

$payments_by_student = [];
$payments = query("SELECT id_murid, jumlah, tanggal FROM transaksi WHERE jenis = 'Masuk' AND tanggal <= '$month_end' ORDER BY tanggal ASC");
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

$q = query("SELECT id_murid, nama FROM murid ORDER BY nama ASC");
?>

<!DOCTYPE html>
<html lang="id">

<?php 
$title = "Status Pembayaran";
include '../php/header.php';
?>

<body class="p-4">

    <div class="d-flex">
        <?php include '../php/sidebar.php'; ?>

        <div class="content">

            <h3><b>Status Pembayaran Bulanan</b></h3>
            <h5>Bulan: <?= date('F', mktime(0,0,0,$bulan,1)) ?> <?= $tahun ?></h5>

            <form method="get" class="mb-3 d-flex gap-2 align-items-end flex-wrap">

                <div>
                    <label for="bulan" class="form-label small mb-1">Bulan</label>
                    <select id="bulan" name="bulan" class="form-select w-auto" onchange="this.form.submit()">
                        <?php 
                        $nama_bulan = [
                            1=>'Januari','Februari','Maret','April','Mei','Juni',
                            'Juli','Agustus','September','Oktober','November','Desember'
                        ];

                        for($i=1; $i<=12; $i++): ?>
                            <option value="<?= $i ?>" <?= $i == $bulan ? 'selected' : '' ?>>
                                <?= $nama_bulan[$i] ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div>
                    <label for="tahun" class="form-label small mb-1">Tahun</label>
                    <select id="tahun" name="tahun" class="form-select w-auto" onchange="this.form.submit()">
                        <?php for($t = date('Y')-2; $t <= date('Y')+1; $t++): ?>
                            <option value="<?= $t ?>" <?= $t == $tahun ? 'selected' : '' ?>>
                                <?= $t ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <button class="btn btn-primary">Filter</button>

            </form>
                            
            <div class="card">

                <table class="table table-hover text-center">
                    <tr>
                        <th>No</th>
                        <th class="text-start">Nama</th>
                        <th>Total Bayar</th>
                        <th>Target</th>
                        <th>Status</th>
                    </tr>

                    <?php while ($m = mysqli_fetch_assoc($q)):
                        $paid = getMonthPaid($payments_by_student[$m['id_murid']] ?? [], $target_month_key, $kas_wajib);

                        if ($paid == 0) {
                            $s = "Belum Bayar";
                            $w = "danger";
                        } elseif ($paid < $kas_wajib) {
                            $s = "Sebagian";
                            $w = "warning";
                        } else {
                            $s = "Lunas";
                            $w = "success";
                        }
                        ?>
                        <tr>
                            <td><?= ++$no; ?></td>
                            <td class="text-start"><b><?= $m['nama']; ?></b></td>
                            <td>Rp <?= number_format($paid) ?></td>
                            <td>Rp <?= number_format($kas_wajib) ?></td>
                            <td>
                                <span class="badge-<?= $w; ?>">
                                    <?= $s; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>
    </div>

</body>

<?php include '../php/loader.php'; ?>

</html>
