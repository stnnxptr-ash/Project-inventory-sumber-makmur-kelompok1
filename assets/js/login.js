
document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("form_login");
    const username = document.getElementById("username");
    const password = document.getElementById("password");
    const tombol = document.getElementById("btn_login");
    const alertBox = document.getElementById("login_alert");
    const alertText = document.getElementById("login_alert_text");
    const togglePassword = document.getElementById("toggle_password");

    // Menampilkan atau menyembunyikan password
    togglePassword.addEventListener("click", function () {
        if (password.type === "password") {
            password.type = "text";
            togglePassword.classList.replace("bi-eye", "bi-eye-slash");
        } else {
            password.type = "password";
            togglePassword.classList.replace("bi-eye-slash", "bi-eye");
        }
    });

    // Proses login menggunakan AJAX
    form.addEventListener("submit", async function (event) {
        event.preventDefault();

        alertBox.classList.add("d-none");

        const data = new FormData(form);

        tombol.disabled = true;
        tombol.textContent = "Memproses...";

        try {
            const response = await fetch("api/login.php", {
                method: "POST",
                body: data
            });

            const hasil = await response.json();

            if (hasil.status === "success") {
                localStorage.setItem("nama_admin", hasil.data.nama);
                localStorage.setItem("role_admin", hasil.data.role);

                window.location.href = "index.html";
            } else {
                alertText.textContent = hasil.message;
                alertBox.classList.remove("d-none");
            }

        } catch (error) {
            alertText.textContent = "Gagal menghubungkan ke server.";
            alertBox.classList.remove("d-none");
        }

        tombol.disabled = false;
        tombol.textContent = "Login";
    });
});
