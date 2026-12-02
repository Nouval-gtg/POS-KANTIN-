<?php
// Session guard + helper umum. Di-include oleh semua halaman.
session_start();
require_once __DIR__ . '/../koneksi.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

function home_for($role) { return $role === 'kasir' ? 'transaksi.php' : 'dashboard.php'; }

// Session guard: wajib login, dan (opsional) wajib salah satu role
function require_login(array $roles = []) {
    if (empty($_SESSION['user'])) {
        $_SESSION['flash'] = ['danger', 'Silakan login terlebih dahulu.'];
        header('Location: login.php');
        exit;
    }
    if ($roles && !in_array($_SESSION['user']['role'], $roles, true)) {
        http_response_code(403);
        $home = home_for($_SESSION['user']['role']);
        die("<!doctype html><meta charset='utf-8'><link rel='stylesheet' href='assets/style.css'>
        <div class='forbidden'><h1>403</h1><p>Akses ditolak. Role Anda tidak boleh membuka halaman ini.</p>
        <a class='btn btn-primary' href='$home'>Kembali</a></div>");
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Token keamanan tidak valid. Muat ulang halaman.');
    }
}

function flash($type, $msg) { $_SESSION['flash'] = [$type, $msg]; }
function redirect($url) { header('Location: ' . $url); exit; }
