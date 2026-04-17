        <?php $page = basename($_SERVER['PHP_SELF']); ?>
        
        <div class="sidebar">

            <div class="logo-box d-flex align-items-center gap-2 mb-3">
                <img src="../img/logo.webp" width="40">
                
                <div> 
                    <h6 class="mb-0">SMKN 7 SMD - XI PPLG 2</h6>    
                    <small>Kas Kelas</small>
                </div>
            </div>
            
            <ul class="nav flex-column">
                <a href="../form/dashboard.php" 
                    class="nav-link <?= $page == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>

                <a href="../form/status_pembayaran.php" 
                    class="nav-link <?= $page == 'status_pembayaran.php' ? 'active' : '' ?>">
                    <i class="fas fa-file-invoice-dollar"></i> Status Pembayaran
                </a>

                <a href="../form/murid.php" 
                    class="nav-link <?= $page == 'murid.php' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> Data Murid
                </a>

                <?php if ($_SESSION['role'] == 'bendahara'): ?>

                    <a href="../form/kas_masuk.php" 
                        class="nav-link <?= $page == 'kas_masuk.php' ? 'active' : '' ?>">
                        <i class="fas fa-arrow-down"></i> Kas Masuk
                    </a>

                    <a href="../form/kas_keluar.php" 
                        class="nav-link <?= $page == 'kas_keluar.php' ? 'active' : '' ?>">
                        <i class="fas fa-arrow-up"></i> Kas Keluar
                    </a>
                <?php endif; ?>

                <a href="../form/laporan.php" 
                    class="nav-link <?= $page == 'laporan.php' ? 'active' : '' ?>">
                 <i class="fas fa-chart-bar"></i> Laporan
                </a>

                <button class="btn btn-logout bg-danger text-white" onclick="window.location.href='logout.php'">
                    <i class="fas fa-sign-out-alt"></i> <b>Logout</b>
                </button>
            </ul>
        </div>