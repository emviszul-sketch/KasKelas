<div id="loading">
    <div class="text-center text-white">
        <div class="loader mb-3"></div>
        <div class="progress-bar mb-2" id="progressBar"></div>
        <small id="loadingMessage">Tungguin Yahhh...</small>
        <div class="dots mt-2">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>
</div>

<script>
    function showLoader(message = "Tungguin Yahhh...") {
        const loading = document.getElementById("loading");
        loading.classList.add("show");
        document.getElementById("loadingMessage").textContent = message;
        // Animasi progress bar sederhana
        const progressBar = document.getElementById("progressBar");
        progressBar.style.width = "0%";
        setTimeout(() => progressBar.style.width = "100%", 100);
    }

    function hideLoader() {
        document.getElementById("loading").classList.remove("show");
    }

    // Saat submit form
    document.querySelector("form")?.addEventListener("submit", function() {
        showLoader("Menyimpan data, sabar yahhh...");
    });

    // Saat klik nav-link
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
            showLoader("Memuat halaman, sabar yahhh...");
        });
    });

    // Sembunyikan loader saat halaman selesai load
    window.addEventListener('load', function() {
        hideLoader();
        document.body.classList.add('loaded'); // Tambah transisi fade-in
    });

    // Contoh untuk error handling (bisa dipanggil dari kode lain)
    function showError(message) {
        document.getElementById("loadingMessage").textContent = message;
        document.getElementById("progressBar").style.display = "none";
    }
</script>