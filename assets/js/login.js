
// Menangani pemeriksaan sesi, tampil/sembunyinya kata sandi, dan proses masuk.
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("form_login");
    const username = document.getElementById("username");
    const password = document.getElementById("password");
    const tombol = document.getElementById("btn_login");
    const alertBox = document.getElementById("login_alert");
    const alertText = document.getElementById("login_alert_text");
    const togglePassword = document.getElementById("toggle_password");

    // Jika Admin sudah masuk, buka dashboard tanpa meminta nama akun lagi.
    fetch("api/session.php", { credentials: "same-origin", cache: "no-store" })
        .then(response => response.json())
        .then(result => {
            if (result.status === "success" && result.data) {
                window.location.replace("index.html");
            }
        })
        .catch(function () {});

    // Mengubah kata sandi menjadi terlihat atau tersembunyi saat ikon ditekan.
    togglePassword.addEventListener("click", function () {
        if (password.type === "password") {
            password.type = "text";
            togglePassword.classList.replace("bi-eye", "bi-eye-slash");
        } else {
            password.type = "password";
            togglePassword.classList.replace("bi-eye-slash", "bi-eye");
        }
    });

    // Mengirim nama akun dan kata sandi, lalu menampilkan hasil dari server.
    form.addEventListener("submit", async function (event) {
        event.preventDefault();

        if (!form.reportValidity()) return;

        alertBox.classList.add("d-none");
        alertBox.classList.remove("d-flex");

        const data = new FormData(form);

        tombol.disabled = true;
        tombol.textContent = "Memproses...";

        try {
            const response = await fetch("api/login.php", {
                method: "POST",
                body: data
            });

            const hasil = await response.json();

            if (hasil.status === "success" && hasil.data) {
                window.location.href = "index.html";
                return;
            } else {
                alertText.textContent = hasil.message || "Username atau password salah.";
                alertBox.classList.remove("d-none");
                alertBox.classList.add("d-flex");
            }

        } catch (error) {
            alertText.textContent = "Gagal menghubungkan ke server.";
            alertBox.classList.remove("d-none");
            alertBox.classList.add("d-flex");
        } finally {
            tombol.disabled = false;
            tombol.textContent = "Login";
        }
    });
});
