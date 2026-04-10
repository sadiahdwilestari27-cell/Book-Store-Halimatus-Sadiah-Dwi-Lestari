<?php
// data admin
$username = "bookstore";
$password = "bookstore1234";

// buat hash password
$hash_password = password_hash($password, PASSWORD_DEFAULT);

// tampilkan hasilnya
echo "Username: " . $username . "<br>";
echo "Password asli: " . $password . "<br>";
echo "Hash password: " . $hash_password . "<br>";

// contoh query insert ke database
echo "<br>Query SQL untuk insert admin:<br>";
echo "INSERT INTO admin (username, password) VALUES ('$username', '$hash_password');";
?>