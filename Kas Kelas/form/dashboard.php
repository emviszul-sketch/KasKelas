<?php
session_start();
if (!isset($_SESSION['login']))
    header("location:login.php");
include '../config/app.php';

$q_chart = query("
    SELECT 
        DATE_FORMAT(tanggal, '%Y-%m') as bulan_key,
        MONTH(tanggal) as bulan,
        YEAR(tanggal) as tahun,
        SUM(CASE WHEN jenis='Masuk' THEN jumlah ELSE 0 END) as masuk,
        SUM(CASE WHEN jenis='Keluar' THEN jumlah ELSE 0 END) as keluar
    FROM transaksi
    GROUP BY bulan_key
    HAVING masuk > 0 OR keluar > 0
    ORDER BY MIN(tanggal)
");

$kas_wajib = 20000;

function getMonthPaid(array $payments, string $targetKey, int $kas_wajib) {
    $alloc = [];

    foreach ($payments as $payment) {
        $amount = intval($payment['jumlah']);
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

$currentYear = date('Y');
$currentMonth = date('n');

if ($currentMonth >= 7 && $currentMonth <= 12) {
    $semester_start = "$currentYear-07-01";
    $semester_end = "$currentYear-12-31";
} else {
    $semester_start = "$currentYear-01-01";
    $semester_end = "$currentYear-06-30";
}

$targetKey = date('Y-m');
$payments_by_student = [];
$payments = query("SELECT id_murid, jumlah, tanggal FROM transaksi WHERE jenis = 'Masuk' AND tanggal BETWEEN '$semester_start' AND '$semester_end' ORDER BY tanggal ASC");
while ($p = mysqli_fetch_assoc($payments)) {
    $payments_by_student[$p['id_murid']][] = $p;
}

$data_bulan = [];
$data_masuk = [];
$data_keluar = [];

while ($d = mysqli_fetch_assoc($q_chart)) {
    $data_bulan[] = date('M Y', strtotime($d['bulan_key'].'-01'));
    $data_masuk[] = $d['masuk'];
    $data_keluar[] = $d['keluar'];
}

$saldo = getSaldo();
$totalMasuk = mysqli_fetch_assoc(query("SELECT SUM(jumlah) as total FROM transaksi WHERE jenis='Masuk'"))['total'] ?? 0;
$totalKeluar = mysqli_fetch_assoc(query("SELECT SUM(jumlah) as total FROM transaksi WHERE jenis='Keluar'"))['total'] ?? 0;
$currentMasuk = mysqli_fetch_assoc(query("SELECT SUM(jumlah) as total FROM transaksi WHERE jenis='Masuk' AND MONTH(tanggal)=MONTH(CURDATE()) AND YEAR(tanggal)=YEAR(CURDATE())"))['total'] ?? 0;
$currentKeluar = mysqli_fetch_assoc(query("SELECT SUM(jumlah) as total FROM transaksi WHERE jenis='Keluar' AND MONTH(tanggal)=MONTH(CURDATE()) AND YEAR(tanggal)=YEAR(CURDATE())"))['total'] ?? 0;
$totalMurid = mysqli_num_rows(query("SELECT * FROM murid"));

$recentTransactions = query("SELECT * FROM transaksi ORDER BY tanggal DESC LIMIT 5");

$belum = 0;
$sebagian = 0;
$lunas = 0;

$students = query("SELECT id_murid FROM murid");
while ($student = mysqli_fetch_assoc($students)) {
    $paid = getMonthPaid($payments_by_student[$student['id_murid']] ?? [], $targetKey, $kas_wajib);

    if ($paid == 0) {
        $belum++;
    } elseif ($paid < $kas_wajib) {
        $sebagian++;
    } else {
        $lunas++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<?php 
$title = "Dashboard";
include '../php/header.php';
?>

<body class="p-4">

    <div class="d-flex">
        <?php include '../php/sidebar.php'; ?>    

        <div class="content">

            <h3><b>Dashboard</b></h3>
            <h5>Role: <?= $_SESSION['role']; ?></h5>

            <div class="row g-3">
                <div class="col-md-3">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column gap-2">
                            <small class="text-muted">Total Saldo</small>
                            <h5 class="fw-bold mb-0">Rp <?= number_format($saldo) ?></h5>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column gap-2">
                            <small class="text-muted">Kas Masuk</small>
                            <h5 class="fw-bold text-success mb-2">Rp <?= number_format($totalMasuk) ?></h5>
                            <small class="text-muted">Pemasukan Bulan Ini : Rp <?= number_format($currentMasuk) ?></small>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column gap-2">
                            <small class="text-muted">Kas Keluar</small>
                            <h5 class="fw-bold text-danger mb-2">Rp <?= number_format($totalKeluar) ?></h5>
                            <small class="text-muted">Pengeluaran Bulan Ini : Rp <?= number_format($currentKeluar) ?></small>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column gap-2">
                            <small class="text-muted">Total Murid</small>
                            <h5 class="fw-bold mb-2"><?= $totalMurid ?></h5>
                            <small class="text-muted">Pelunasan Bulan Ini : <?= $lunas ?></small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mt-3">
                <h5><b>Selamat Datang di Dashboard Kas Kelas!</b></h5>
                <p>Di sini Anda dapat mengelola data murid, memantau status pembayaran, mencatat kas masuk dan keluar, serta menghasilkan laporan keuangan dengan mudah.</p>
            </div>

            <div class="row mt-1 g-3">

                <!-- Grafik Kas (LEBIH BESAR) -->
                <div class="col-md-8">
                    <div class="card p-3 h-100" style="height: 400px;">
                        <h5><b>Grafik Kas Masuk & Keluar</b></h5>
                        <canvas id="chartKas"></canvas>
                    </div>
                </div>

                <!-- Grafik Status (LEBIH KECIL) -->
                <div class="col-md-4">
                    <div class="card p-3 h-100" style="height: 400px;">
                        <h5><b>Status Pembayaran</b></h5>
                        <canvas id="chartStatus" class="d-flex justify-content-center align-items-center" style="height: 100%;" style="max-height: 250px;"></canvas>
                    </div>
                </div>

            </div>
        </div>
    </div>
    
</body>

<?php include '../php/loader.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const ctx = document.getElementById('chartKas');

new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($data_bulan) ?>,
        datasets: [
            {
                label: 'Kas Masuk',
                data: <?= json_encode($data_masuk) ?>,
                fill: true,
                tension: 0.35,
                backgroundColor: 'rgba(34, 197, 94, 0.18)',
                borderColor: 'rgba(34, 197, 94, 1)',
                borderWidth: 2,
                pointBackgroundColor: 'rgba(34, 197, 94, 1)',
                pointRadius: 4,
                pointHoverRadius: 6
            },
            {
                label: 'Kas Keluar',
                data: <?= json_encode($data_keluar) ?>,
                fill: true,
                tension: 0.35,
                backgroundColor: 'rgba(239, 68, 68, 0.18)',
                borderColor: 'rgba(239, 68, 68, 1)',
                borderWidth: 2,
                pointBackgroundColor: 'rgba(239, 68, 68, 1)',
                pointRadius: 4,
                pointHoverRadius: 6
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'top'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let value = context.parsed.y || 0;
                        return context.dataset.label + ': Rp ' + value.toLocaleString();
                    }
                }
            }
        },
        scales: {
            x: {
                grid: {
                    display: false
                }
            },
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString();
                    }
                }
            }
        }
    }
});
</script>
<script>
    const centerTextPlugin = {
    id: 'centerText',
    beforeDraw(chart) {
        const { width, height, ctx } = chart;

        ctx.restore();

        const data = chart.data.datasets[0].data;

        const belumLunas = data[0] + data[1];
        const lunas = data[2];

        // warna dinamis
        let color = "#22c55e";

        if (belumLunas > lunas * 1.5) {
            color = "#dc2626";
        } else if (belumLunas > lunas) {
            color = "#ef4444";
        } else if (belumLunas === lunas) {
            color = "#eab308";
        }

        const text1 = "Belum Lunas";
        const text2 = belumLunas + " Murid";

        ctx.fillStyle = color;

        ctx.font = "bold 13px Poppins";
        let x1 = width/2 - ctx.measureText(text1).width/2;
        ctx.fillText(text1, x1, height/2 - 30);

        ctx.font = "bold 18px Poppins";
        let x2 = width/2 - ctx.measureText(text2).width/2;
        ctx.fillText(text2, x2, height/2 - 10);

        ctx.save();
    }
};
</script>
<script>
const ctx2 = document.getElementById('chartStatus').getContext('2d');

new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: ['Belum Bayar', 'Sebagian', 'Lunas'],
        datasets: [{
            data: [
                <?= $belum ?>,
                <?= $sebagian ?>,
                <?= $lunas ?>
            ],
            backgroundColor: [
                'rgba(239, 68, 68, 0.7)',
                'rgba(234, 179, 8, 0.7)',
                'rgba(34, 197, 94, 0.7)'
            ],
            borderWidth: 2,
            borderColor: 'rgba(255,255,255,0.8)'
        }]
    },
    options: {
        responsive: true,
        cutout: '70%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    usePointStyle: true,
                    padding: 16
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const value = context.parsed;
                        const total = context.dataset.data.reduce((sum, val) => sum + val, 0);
                        const percent = total ? (value / total * 100).toFixed(1) : 0;
                        return context.label + ': ' + value + ' (' + percent + '%)';
                    }
                }
            }
        }
    }, // ✅ INI PENTING (koma)
    
    plugins: [centerTextPlugin] // plugin jalan
});
</script>

</html>