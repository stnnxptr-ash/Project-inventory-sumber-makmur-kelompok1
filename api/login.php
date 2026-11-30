<?php


//ini untuk memanggil database yang sudah dibuat di file config supaya terhubung dan 
require_once 'config.php';


/*
yang ini untuk menangkap data dari form login yang menggunakan method post lalu 
menampungnya di variable 

saya menggunakan null coalescing supaya kasih string kodong aja kalo misal masih kosong dan belum 
di isi
*/
$username = $_POST ['username'] ?? '';
$password = $_POST ['password'] ?? '';



/*
ini untuk pengecekan jadi jika username atau password kosong maka php bakal 
memberhentikan prosesnya 
lalu tampilkan json 
bahwa username dan password wajib diisi 
*/
if (empty ($username) || empty ($password)) {
  echo json_encode (
    ["status" => "error",
      "message" => "Username dan Password wajib diisi!!",
      "data" => null
    ]
  );

  exit;
} 

/*
lalu lihat di database apakah ada username yang cocok dengan yang diketik sama user.
kalau ada jalankan query nya ke database $conn 
lalu menyimpan hasilnya dalam variable $result
*/
$query = "SELECT id, username, password FROM users WHERE username = '$username' LIMIT 1";
$result = mysqli_query ($conn, $query);


/*
nahh setelah itu kita buat pengecekan 
jika $result ini lebih dari 0 brrti user sudah berhasil masuk!!
lalu
simpan dalam variable user tapi dalam bentuk array assosiate 
*/
if($result && mysqli_num_rows($result)> 0) {
    $user = mysqli_fetch_assoc($result);
}


/*
lalu dilakukan pengecekan lagi 
jika password yang diketik dengan yang di database cocok maka 
menampilkan pesan json berhasil login
*/
if ($password === $user['password']) {
    echo json_encode ([
        "status" => "success",
        "message" => "Login berhasil",
        "data" => [
            "id" => $user['id'],
            "username" => $user['username']
        ]
    ]);
}


//ini jika user salah memasukkan password dan username
echo json_encode([
    "status"  => "error",
    "message" => "Username atau password salah!",
    "data"    => null
]);
exit;