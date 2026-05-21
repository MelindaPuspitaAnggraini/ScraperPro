<?php

/**
 * Script Migrasi Data: SQLite → MySQL
 * Jalankan: php migrate_sqlite_to_mysql.php
 */

// ============================================================
// KONFIGURASI — Sesuaikan dengan setting MySQL kamu
// ============================================================
$sqlite_path = __DIR__ . '/database/database.sqlite';

$mysql_host     = '127.0.0.1';
$mysql_port     = '3306';
$mysql_db       = 'cobawebscrape';
$mysql_user     = 'root';
$mysql_password = 'secret'; // ← password yang sama dengan .env

// Tabel yang akan dimigrasi (urutan penting: users dulu, baru scraped_data)
$tables_to_migrate = ['users', 'scraped_data'];

// ============================================================
// KONEKSI
// ============================================================
echo "==============================================\n";
echo "  MIGRASI DATA SQLite → MySQL\n";
echo "==============================================\n\n";

// Koneksi SQLite
if (!file_exists($sqlite_path)) {
    die("❌ File SQLite tidak ditemukan: $sqlite_path\n");
}
try {
    $sqlite = new PDO("sqlite:$sqlite_path");
    $sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Koneksi SQLite berhasil\n";
} catch (PDOException $e) {
    die("❌ Gagal koneksi SQLite: " . $e->getMessage() . "\n");
}

// Koneksi MySQL
try {
    $mysql = new PDO(
        "mysql:host=$mysql_host;port=$mysql_port;dbname=$mysql_db;charset=utf8mb4",
        $mysql_user,
        $mysql_password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✅ Koneksi MySQL berhasil\n\n";
} catch (PDOException $e) {
    die("❌ Gagal koneksi MySQL: " . $e->getMessage() . "\n  → Pastikan MySQL sudah jalan dan database '$mysql_db' sudah dibuat.\n");
}

// ============================================================
// JALANKAN MIGRASI LARAVEL DULU (buat struktur tabel)
// ============================================================
echo "🔄 Menjalankan 'php artisan migrate' untuk membuat struktur tabel...\n";
$output = shell_exec('php artisan migrate --force 2>&1');
echo $output . "\n";

// ============================================================
// FUNGSI MIGRASI PER TABEL
// ============================================================
function migrateTable(PDO $sqlite, PDO $mysql, string $table): void
{
    echo "----------------------------------------------\n";
    echo "📦 Memindahkan tabel: $table\n";

    // Ambil semua data dari SQLite
    $rows = $sqlite->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC);
    $total = count($rows);

    if ($total === 0) {
        echo "   ℹ️  Tabel kosong, dilewati.\n";
        return;
    }

    echo "   📊 Ditemukan $total baris data\n";

    // Hapus data lama di MySQL agar tidak duplikat
    $mysql->exec("SET FOREIGN_KEY_CHECKS=0");
    $mysql->exec("TRUNCATE TABLE $table");
    $mysql->exec("SET FOREIGN_KEY_CHECKS=1");

    // Ambil kolom dari baris pertama
    $columns = array_keys($rows[0]);
    $colList  = implode(', ', array_map(fn($c) => "`$c`", $columns));
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));

    $stmt = $mysql->prepare("INSERT INTO `$table` ($colList) VALUES ($placeholders)");

    $success = 0;
    $failed  = 0;

    foreach ($rows as $row) {
        try {
            $stmt->execute(array_values($row));
            $success++;
        } catch (PDOException $e) {
            $failed++;
            echo "   ⚠️  Gagal insert baris ID=" . ($row['id'] ?? '?') . ": " . $e->getMessage() . "\n";
        }
    }

    echo "   ✅ Berhasil: $success baris\n";
    if ($failed > 0) {
        echo "   ❌ Gagal: $failed baris\n";
    }
}

// ============================================================
// EKSEKUSI MIGRASI
// ============================================================
foreach ($tables_to_migrate as $table) {
    migrateTable($sqlite, $mysql, $table);
}

// ============================================================
// VERIFIKASI
// ============================================================
echo "\n==============================================\n";
echo "  VERIFIKASI DATA\n";
echo "==============================================\n";

foreach ($tables_to_migrate as $table) {
    $sqlite_count = $sqlite->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    $mysql_count  = $mysql->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();

    $status = ($sqlite_count == $mysql_count) ? '✅' : '⚠️ ';
    echo "$status Tabel '$table': SQLite=$sqlite_count baris | MySQL=$mysql_count baris\n";
}

echo "\n✅ Migrasi selesai!\n";
echo "   Kamu sekarang bisa menggunakan MySQL.\n";
echo "   File SQLite lama masih ada di: database/database.sqlite\n";
