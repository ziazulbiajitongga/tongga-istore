<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db   = "tongga_istore";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

function brandLogoHTML() {
    return '
    <svg class="brand-logo" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="tgGrad" x1="0" y1="0" x2="64" y2="64" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#3b82f6"/>
                <stop offset="100%" stop-color="#8b5cf6"/>
            </linearGradient>
        </defs>
        <rect width="64" height="64" rx="16" fill="url(#tgGrad)"/>
        <path d="M18 22H46M32 22V45" stroke="white" stroke-width="6.5" stroke-linecap="round"/>
        <circle cx="44" cy="43" r="4.5" fill="#6ee7b7"/>
    </svg>
    <span class="brand-text">TONGGA <span>iSTORE</span></span>';
}
?>