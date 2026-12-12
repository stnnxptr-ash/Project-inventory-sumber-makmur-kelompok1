// Mengatur pemeriksaan sesi, nama Admin, dan tombol keluar di halaman dalam.
(function () {
    const body = document.body;
    if (body && body.classList.contains('app-page')) {
        body.classList.add('auth-pending');
    }

    const fetchWithSession = window.fetch.bind(window);
    // Mengarahkan kembali ke halaman masuk jika sesi sudah berakhir.
    window.fetch = function (input, options) {
        return fetchWithSession(input, options).then(function (response) {
            if (response.status === 401) {
                window.location.replace('login.html');
            }
            return response;
        });
    };

    // Menampilkan nama dan peran Admin pada bagian atas halaman.
    function isiIdentitas(user) {
        const welcome = document.getElementById('welcome_user_name');
        if (welcome) welcome.textContent = user.username;
        document.querySelectorAll('.user-name').forEach(function (element) {
            element.textContent = user.username;
        });
        document.querySelectorAll('.user-role').forEach(function (element) {
            element.textContent = user.role;
        });

        const initials = String(user.username || 'A').trim().split(/\s+/).slice(0, 2)
            .map(part => part.charAt(0).toUpperCase()).join('');
        document.querySelectorAll('.avatar').forEach(function (element) {
            element.textContent = initials || 'A';
        });
    }

    // Memeriksa sesi lebih dulu sebelum halaman lain mulai mengambil data.
    window.stockwiseAuthReady = fetch('api/session.php', {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Accept': 'application/json' }
    }).then(async function (response) {
        const result = await response.json();
        if (!response.ok || result.status !== 'success' || !result.data) {
            return false;
        }

        isiIdentitas(result.data);
        if (body) body.classList.remove('auth-pending');
        return true;
    }).catch(function () {
        return false;
    }).then(function (authenticated) {
        if (!authenticated) {
            window.location.replace('login.html');
        }
        return authenticated;
    });

    // Mengakhiri sesi saat Admin memilih tombol keluar.
    document.querySelectorAll('#btn_logout').forEach(function (button) {
        button.addEventListener('click', async function (event) {
            event.preventDefault();
            button.setAttribute('aria-disabled', 'true');
            try {
                await fetch('api/logout.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                });
            } catch (error) {
                // Navigasi tetap mengakhiri akses halaman, meski server tidak merespons.
            }
            try {
                ['user_id', 'username_admin', 'nama_admin', 'role_admin'].forEach(function (key) {
                    localStorage.removeItem(key);
                });
            } catch (error) {}
            window.location.replace('login.html');
        });
    });
})();
