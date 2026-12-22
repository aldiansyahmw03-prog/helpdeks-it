<?php
/**
 * Fungsi bantu umum: escape output, CSRF, flash message, format tampilan,
 * label status/prioritas, pagination, grafik sederhana, dan penanganan error.
 * Kompatibel dengan PHP 7.4 ke atas.
 */

const STATUS_LABELS = [
    'pending'     => 'Menunggu',
    'in_progress' => 'Diproses',
    'completed'   => 'Selesai',
    'rejected'    => 'Ditolak',
];
const PRIORITY_LABELS = [
    'low'    => 'Rendah',
    'medium' => 'Sedang',
    'high'   => 'Tinggi',
    'urgent' => 'Mendesak',
];
const ROLE_LABELS = [
    'admin'      => 'Admin',
    'technician' => 'Teknisi IT',
    'employee'   => 'Karyawan',
];

if (!function_exists('mb_strlen')) {
    function mb_strlen($s) { return strlen($s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $length = null) { return substr($s, $start, $length); }
}

/* ------------------------------------------------------------------ */
/* Keamanan dasar                                                      */
/* ------------------------------------------------------------------ */

/** Escape output HTML. Pakai e() untuk SEMUA data yang ditampilkan ke halaman. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Hentikan proses jika token CSRF pada form tidak cocok. Panggil di awal setiap proses POST. */
function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        abort(400, 'Sesi formulir tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function client_ip(): ?string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    return $ip ? substr($ip, 0, 45) : null;
}

/* ------------------------------------------------------------------ */
/* URL dan redirect                                                    */
/* ------------------------------------------------------------------ */

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/* ------------------------------------------------------------------ */
/* Input                                                               */
/* ------------------------------------------------------------------ */

function post_str(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function get_str(string $key): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function get_int(string $key, int $default = 0): int
{
    $v = $_GET[$key] ?? null;
    return (is_string($v) && ctype_digit($v)) ? (int) $v : $default;
}

/** Mengisi ulang nilai form (sudah di-escape) setelah validasi gagal. */
function old(string $key, $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return e(is_string($v) ? $v : $default);
}

function valid_date(string $value): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

/** Escape karakter khusus LIKE agar pencarian aman. */
function like_escape(string $s): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);
}

/* ------------------------------------------------------------------ */
/* Flash message                                                       */
/* ------------------------------------------------------------------ */

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_render(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $type = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
            . e($f['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/* ------------------------------------------------------------------ */
/* Format tampilan                                                     */
/* ------------------------------------------------------------------ */

function indo_months(): array
{
    return [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
}

function format_date(?string $value): string
{
    if (!$value) {
        return '-';
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return '-';
    }
    $m = indo_months();
    return date('j', $ts) . ' ' . $m[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function format_datetime(?string $value): string
{
    if (!$value) {
        return '-';
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return '-';
    }
    return format_date($value) . ', ' . date('H:i', $ts);
}

/** Ubah jumlah menit menjadi teks, contoh: "1 hari 3 jam" atau "45 menit". */
function format_duration($minutes): string
{
    if ($minutes === null || $minutes === '') {
        return '-';
    }
    $minutes = (int) round((float) $minutes);
    if ($minutes < 1) {
        return 'kurang dari 1 menit';
    }
    $d = intdiv($minutes, 1440);
    $h = intdiv($minutes % 1440, 60);
    $m = $minutes % 60;
    $parts = [];
    if ($d > 0) { $parts[] = $d . ' hari'; }
    if ($h > 0) { $parts[] = $h . ' jam'; }
    if ($m > 0 && $d === 0) { $parts[] = $m . ' menit'; }
    return implode(' ', $parts);
}

function status_label(string $s): string   { return STATUS_LABELS[$s] ?? $s; }
function priority_label(string $p): string { return PRIORITY_LABELS[$p] ?? $p; }
function role_label(string $r): string     { return ROLE_LABELS[$r] ?? $r; }

function status_badge(string $s): string
{
    return '<span class="badge badge-status status-' . e($s) . '">' . e(status_label($s)) . '</span>';
}

function priority_badge(string $p): string
{
    return '<span class="badge badge-status priority-' . e($p) . '">' . e(priority_label($p)) . '</span>';
}

function active_badge($isActive): string
{
    return $isActive
        ? '<span class="badge badge-status status-completed">Aktif</span>'
        : '<span class="badge badge-status priority-low">Nonaktif</span>';
}

/* ------------------------------------------------------------------ */
/* Pengguna yang sedang login                                          */
/* ------------------------------------------------------------------ */

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/* ------------------------------------------------------------------ */
/* Pagination                                                          */
/* ------------------------------------------------------------------ */

function paginate(int $total, int $page, int $perPage = PER_PAGE): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    return [
        'total'    => $total,
        'page'     => $page,
        'pages'    => $pages,
        'per_page' => $perPage,
        'offset'   => ($page - 1) * $perPage,
    ];
}

function pagination_html(array $pg): string
{
    if ($pg['pages'] <= 1) {
        return '';
    }
    $query = $_GET;
    unset($query['page']);
    $link = function (int $p) use ($query) {
        $q = $query;
        $q['page'] = $p;
        return '?' . http_build_query($q);
    };

    $html = '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm mb-0">';
    $prevDisabled = $pg['page'] <= 1 ? ' disabled' : '';
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . e($link(max(1, $pg['page'] - 1))) . '">Sebelumnya</a></li>';

    $start = max(1, $pg['page'] - 2);
    $end   = min($pg['pages'], $pg['page'] + 2);
    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($link(1)) . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pg['page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . e($link($i)) . '">' . $i . '</a></li>';
    }
    if ($end < $pg['pages']) {
        if ($end < $pg['pages'] - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . e($link($pg['pages'])) . '">' . $pg['pages'] . '</a></li>';
    }
    $nextDisabled = $pg['page'] >= $pg['pages'] ? ' disabled' : '';
    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . e($link(min($pg['pages'], $pg['page'] + 1))) . '">Berikutnya</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

/** Teks "Menampilkan 1-10 dari 53 data". */
function pagination_info(array $pg): string
{
    if ($pg['total'] === 0) {
        return 'Tidak ada data';
    }
    $from = $pg['offset'] + 1;
    $to   = min($pg['offset'] + $pg['per_page'], $pg['total']);
    return 'Menampilkan ' . $from . '–' . $to . ' dari ' . $pg['total'] . ' data';
}

/* ------------------------------------------------------------------ */
/* Grafik batang sederhana (HTML + CSS, tanpa internet)                */
/* ------------------------------------------------------------------ */

function bar_chart_html(array $labels, array $values, string $emptyText = 'Belum ada data pada periode ini', bool $dense = false): string
{
    if (count($values) === 0 || array_sum($values) === 0) {
        return '<div class="chart-empty">' . e($emptyText) . '</div>';
    }
    $max  = max(1, max($values));
    $html = '<div class="bar-chart' . ($dense ? ' dense' : '') . '" role="img" aria-label="Grafik jumlah tiket">';
    foreach ($labels as $i => $label) {
        $v = (int) $values[$i];
        $h = $v === 0 ? 0 : max(4, (int) round($v / $max * 100));
        $html .= '<div class="bar-col"><span class="bar-value">' . $v . '</span>'
            . '<div class="bar-track"><div class="bar" style="height:' . $h . '%"></div></div>'
            . '<span class="bar-label">' . e($label) . '</span></div>';
    }
    return $html . '</div>';
}

/* ------------------------------------------------------------------ */
/* Log aktivitas (tabel activity_logs)                                 */
/* ------------------------------------------------------------------ */

function log_activity(?int $userId, string $action, ?string $description = null): void
{
    try {
        $stmt = db()->prepare('INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $action, $description !== null ? mb_substr($description, 0, 255) : null, client_ip()]);
    } catch (Throwable $e) {
        // Kegagalan mencatat log tidak boleh menghentikan proses utama
        error_log('Gagal mencatat activity_log: ' . $e->getMessage());
    }
}

/* ------------------------------------------------------------------ */
/* Halaman error                                                       */
/* ------------------------------------------------------------------ */

/** Tampilkan halaman error (400/403/404) lalu hentikan proses. */
function abort(int $code, string $message = ''): void
{
    http_response_code($code);
    $titles = [400 => 'Permintaan tidak valid', 403 => 'Akses ditolak', 404 => 'Halaman tidak ditemukan'];
    $pageTitle    = $titles[$code] ?? 'Terjadi kesalahan';
    $errorCode    = $code;
    $errorMessage = $message !== '' ? $message : $pageTitle;

    if (current_user()) {
        $user = current_user();
        require ROOT_PATH . '/includes/header.php';
        require ROOT_PATH . '/includes/error-content.php';
        require ROOT_PATH . '/includes/footer.php';
    } else {
        require ROOT_PATH . '/includes/head.php';
        echo '<body class="auth-body"><div class="auth-wrap"><div class="card auth-card"><div class="card-body p-4">';
        require ROOT_PATH . '/includes/error-content.php';
        echo '</div></div></div></body></html>';
    }
    exit;
}

/** Halaman untuk error tak terduga (500). Detail hanya tampil jika APP_DEBUG = true. */
function show_fatal_error($e): void
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    $isDbFail = ($e instanceof RuntimeException && $e->getMessage() === 'DB_CONNECT_FAILED');
    $msg = $isDbFail
        ? 'Aplikasi belum dapat terhubung ke database. Pastikan MySQL sudah berjalan, database "helpdeks-it" sudah diimpor, dan pengaturan di config/database.php sudah benar.'
        : 'Terjadi kesalahan pada server. Silakan coba lagi, atau hubungi administrator jika masalah berlanjut.';
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Terjadi kesalahan</title>'
        . '<style>body{font-family:system-ui,Arial,sans-serif;background:#F5F7FA;color:#253247;margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:16px}'
        . '.box{background:#fff;border:1px solid #E5E7EB;border-radius:5px;padding:28px;max-width:520px}h1{font-size:20px;margin:0 0 10px;color:#163A5F}p{line-height:1.6;margin:0}pre{white-space:pre-wrap;font-size:12px;background:#F5F7FA;padding:10px;border-radius:4px;margin-top:14px}</style></head>'
        . '<body><div class="box"><h1>Terjadi kesalahan</h1><p>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p>';
    if (APP_DEBUG && $e instanceof Throwable) {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    echo '</div></body></html>';
}

/* ------------------------------------------------------------------ */
/* Tambahan kecil untuk tampilan                                       */
/* ------------------------------------------------------------------ */

/** Inisial nama untuk avatar, contoh "Budi Santoso" -> "BS". */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $out !== '' ? $out : '?';
}
