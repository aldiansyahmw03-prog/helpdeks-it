<?php
/**
 * Logika bisnis tiket: membuat tiket, mengambil, mencatat, menyelesaikan,
 * menolak, mengubah prioritas, serta pencarian dan statistik.
 *
 * Aturan yang diterapkan di sini (bukan di halaman) agar konsisten:
 * - Perubahan status selalu dicatat di ticket_history.
 * - Perubahan data tiket dilakukan dalam transaksi database.
 * - Tiket berstatus Selesai atau Ditolak bersifat final.
 */

/* ------------------------------------------------------------------ */
/* Pembantu                                                            */
/* ------------------------------------------------------------------ */

function input_str(array $input, string $key): string
{
    $v = $input[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/**
 * Jalankan $fn dalam transaksi.
 * Jika $fn mengembalikan ['ok' => false, ...] transaksi dibatalkan (rollback),
 * selain itu di-commit. Jika terjadi exception, transaksi dibatalkan lalu exception dilempar ulang.
 */
function in_transaction(PDO $pdo, callable $fn): array
{
    $pdo->beginTransaction();
    try {
        $result = $fn();
        if ($pdo->inTransaction()) {
            if (isset($result['ok']) && $result['ok'] === false) {
                $pdo->rollBack();
            } else {
                $pdo->commit();
            }
        }
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function fail(string $message): array
{
    return ['ok' => false, 'error' => $message];
}

function lock_ticket(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM tickets WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function add_history(PDO $pdo, int $ticketId, int $userId, string $old, string $new, ?string $notes, bool $internal): void
{
    $stmt = $pdo->prepare('INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, notes, is_internal) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$ticketId, $userId, $old, $new, $notes, $internal ? 1 : 0]);
}

/* ------------------------------------------------------------------ */
/* Nomor tiket dan unggah lampiran                                     */
/* ------------------------------------------------------------------ */

/** Format: TKT-20261218-0001 (tanggal + nomor urut hari itu). Panggil di dalam transaksi. */
function generate_ticket_number(PDO $pdo): string
{
    $prefix = 'TKT-' . date('Ymd') . '-';
    $stmt = $pdo->prepare('SELECT ticket_number FROM tickets WHERE ticket_number LIKE ? ORDER BY ticket_number DESC LIMIT 1 FOR UPDATE');
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

/**
 * Validasi dan simpan foto lampiran. Mengembalikan nama file acak, atau null jika tidak ada file.
 * Pesan kesalahan dimasukkan ke $errors['attachment'].
 */
function process_upload(?array $file, array &$errors): ?string
{
    if ($file === null || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $tooBig = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        $errors['attachment'] = $tooBig ? 'Ukuran foto melebihi batas. Maksimal 2 MB.' : 'Foto gagal diunggah. Silakan coba lagi.';
        return null;
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        $errors['attachment'] = 'Ukuran foto melebihi batas. Maksimal 2 MB.';
        return null;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        $errors['attachment'] = 'Foto gagal diunggah. Silakan coba lagi.';
        return null;
    }

    // Periksa ekstensi, MIME type, dan isi gambar sekaligus
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!isset(UPLOAD_EXT_MIME[$ext])) {
        $errors['attachment'] = 'Format foto harus JPG atau PNG.';
        return null;
    }
    $info = @getimagesize($file['tmp_name']);
    $mime = $info['mime'] ?? '';
    if (class_exists('finfo')) {
        $finfoMime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($finfoMime !== $mime) {
            $mime = '';
        }
    }
    if ($mime !== UPLOAD_EXT_MIME[$ext]) {
        $errors['attachment'] = 'Isi file bukan gambar JPG/PNG yang valid.';
        return null;
    }

    if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0755, true)) {
        error_log('Folder uploads tidak dapat dibuat: ' . UPLOAD_DIR);
        $errors['attachment'] = 'Foto tidak dapat disimpan. Hubungi administrator.';
        return null;
    }
    // Nama file acak; ekstensi mengikuti MIME type hasil pemeriksaan
    $name = bin2hex(random_bytes(16)) . ($mime === 'image/png' ? '.png' : '.jpg');
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        error_log('move_uploaded_file gagal ke ' . UPLOAD_DIR);
        $errors['attachment'] = 'Foto tidak dapat disimpan. Hubungi administrator.';
        return null;
    }
    return $name;
}

/* ------------------------------------------------------------------ */
/* Membuat tiket                                                       */
/* ------------------------------------------------------------------ */

/**
 * Validasi input lalu simpan tiket baru (status Menunggu, prioritas Sedang).
 * Mengembalikan ['ok' => true, 'id' => ..., 'ticket_number' => ...] atau ['ok' => false, 'errors' => [...]].
 */
function create_ticket(PDO $pdo, int $reporterId, array $input, ?array $file): array
{
    $errors      = [];
    $categoryId  = (int) input_str($input, 'category_id');
    $title       = input_str($input, 'title');
    $description = input_str($input, 'description');
    $location    = input_str($input, 'location');
    $createdAt   = null;
    if (array_key_exists('report_date', $input) || array_key_exists('report_time', $input)) {
        $date = input_str($input, 'report_date');
        $time = input_str($input, 'report_time');
        $dt = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $time);
        $validDateTime = $dt && $dt->format('Y-m-d H:i') === $date . ' ' . $time;
        if (!$validDateTime) {
            $errors['report_date'] = 'Tanggal dan jam laporan tidak valid.';
        } else {
            $createdAt = $dt->format('Y-m-d H:i:00');
        }
    }

    $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND is_active = 1');
    $stmt->execute([$categoryId]);
    if (!$stmt->fetchColumn()) {
        $errors['category_id'] = 'Pilih kategori kendala.';
    }
    if (mb_strlen($title) < 5 || mb_strlen($title) > 150) {
        $errors['title'] = 'Judul laporan harus 5 sampai 150 karakter.';
    }
    if (mb_strlen($description) < 10 || mb_strlen($description) > 3000) {
        $errors['description'] = 'Penjelasan kendala harus 10 sampai 3000 karakter.';
    }
    if (mb_strlen($location) < 2 || mb_strlen($location) > 150) {
        $errors['location'] = 'Lokasi atau unit kerja harus 2 sampai 150 karakter.';
    }

    $attachment = process_upload($file, $errors);
    if ($errors) {
        if ($attachment) {
            @unlink(UPLOAD_DIR . '/' . $attachment);
        }
        return ['ok' => false, 'errors' => $errors];
    }

    for ($try = 0; $try < 3; $try++) {
        try {
            $pdo->beginTransaction();
            $number = generate_ticket_number($pdo);
            $ins = $pdo->prepare(
                "INSERT INTO tickets (ticket_number, user_id, category_id, title, description, location, attachment, priority, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'medium', 'pending', COALESCE(?, NOW()))"
            );
            $ins->execute([$number, $reporterId, $categoryId, $title, $description, $location, $attachment, $createdAt]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
            return ['ok' => true, 'id' => $id, 'ticket_number' => $number];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // 23000 = nomor tiket bentrok (dua laporan masuk bersamaan): ulangi dengan nomor baru
            if ((string) $e->getCode() === '23000' && $try < 2) {
                continue;
            }
            if ($attachment) {
                @unlink(UPLOAD_DIR . '/' . $attachment);
            }
            throw $e;
        }
    }
    return ['ok' => false, 'errors' => ['general' => 'Laporan gagal disimpan. Silakan coba lagi.']];
}

/* ------------------------------------------------------------------ */
/* Membaca tiket                                                       */
/* ------------------------------------------------------------------ */

function get_ticket(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT t.*, c.category_name,
                r.name AS reporter_name, r.employee_id AS reporter_employee_id,
                r.department AS reporter_department, r.phone AS reporter_phone,
                tech.name AS technician_name
         FROM tickets t
         JOIN categories c ON c.id = t.category_id
         JOIN users r ON r.id = t.user_id
         LEFT JOIN users tech ON tech.id = t.technician_id
         WHERE t.id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Riwayat tiket. Karyawan hanya boleh melihat catatan non-internal ($includeInternal = false). */
function get_ticket_history(PDO $pdo, int $ticketId, bool $includeInternal): array
{
    $sql = 'SELECT h.*, u.name AS user_name, u.role AS user_role
            FROM ticket_history h JOIN users u ON u.id = h.user_id
            WHERE h.ticket_id = ?' . ($includeInternal ? '' : ' AND h.is_internal = 0') . '
            ORDER BY h.created_at ASC, h.id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ticketId]);
    return $stmt->fetchAll();
}

/** Apakah pengguna ini boleh melihat tiket tersebut? (karyawan: hanya miliknya) */
function can_view_ticket(array $user, array $ticket): bool
{
    if ($user['role'] === 'employee') {
        return (int) $ticket['user_id'] === (int) $user['id'];
    }
    return in_array($user['role'], ['technician', 'admin'], true);
}

function is_final_status(string $status): bool
{
    return in_array($status, ['completed', 'rejected'], true);
}

/* ------------------------------------------------------------------ */
/* Tindakan pada tiket                                                 */
/* ------------------------------------------------------------------ */

/** Teknisi mengambil tiket Menunggu: status menjadi Diproses (opsional sekaligus mengatur prioritas). */
function take_ticket(PDO $pdo, int $ticketId, array $tech, ?string $priority): array
{
    if ($tech['role'] !== 'admin') {
        return fail('Hanya admin yang dapat mengambil tiket.');
    }
    if ($priority !== null && !isset(PRIORITY_LABELS[$priority])) {
        return fail('Prioritas tidak valid.');
    }
    return in_transaction($pdo, function () use ($pdo, $ticketId, $tech, $priority) {
        $t = lock_ticket($pdo, $ticketId);
        if (!$t) {
            return fail('Tiket tidak ditemukan.');
        }
        if ($t['status'] !== 'pending') {
            return fail('Tiket ini sudah tidak berstatus Menunggu (mungkin sudah diambil teknisi lain).');
        }
        $newPriority = $priority ?? $t['priority'];
        $upd = $pdo->prepare("UPDATE tickets SET technician_id = ?, status = 'in_progress', priority = ? WHERE id = ?");
        $upd->execute([(int) $tech['id'], $newPriority, $ticketId]);
        add_history($pdo, $ticketId, (int) $tech['id'], 'pending', 'in_progress', 'Tiket diambil oleh ' . $tech['name'] . '.', false);
        if ($newPriority !== $t['priority']) {
            add_history($pdo, $ticketId, (int) $tech['id'], 'in_progress', 'in_progress',
                'Prioritas diubah dari ' . priority_label($t['priority']) . ' menjadi ' . priority_label($newPriority) . '.', true);
        }
        return ['ok' => true];
    });
}

/** Catatan pemeriksaan (internal, hanya terlihat teknisi dan admin). Boleh ditambah berkali-kali. */
function add_inspection_note(PDO $pdo, int $ticketId, array $tech, string $note): array
{
    $note = trim($note);
    if (mb_strlen($note) < 3 || mb_strlen($note) > 2000) {
        return fail('Catatan pemeriksaan harus 3 sampai 2000 karakter.');
    }
    return in_transaction($pdo, function () use ($pdo, $ticketId, $tech, $note) {
        $t = lock_ticket($pdo, $ticketId);
        if (!$t) {
            return fail('Tiket tidak ditemukan.');
        }
        if ($tech['role'] !== 'admin' || $t['status'] !== 'in_progress' || (int) $t['technician_id'] !== (int) $tech['id']) {
            return fail('Catatan hanya dapat ditambahkan oleh admin yang menangani tiket berstatus Diproses.');
        }
        add_history($pdo, $ticketId, (int) $tech['id'], 'in_progress', 'in_progress', $note, true);
        return ['ok' => true];
    });
}

/** Ubah prioritas: teknisi (tiket Menunggu atau yang ia tangani) atau admin (tiket yang belum final). */
function set_priority(PDO $pdo, int $ticketId, array $actor, string $priority): array
{
    if (!isset(PRIORITY_LABELS[$priority])) {
        return fail('Prioritas tidak valid.');
    }
    if ($actor['role'] !== 'admin') {
        return fail('Anda tidak berwenang mengubah prioritas.');
    }
    return in_transaction($pdo, function () use ($pdo, $ticketId, $actor, $priority) {
        $t = lock_ticket($pdo, $ticketId);
        if (!$t) {
            return fail('Tiket tidak ditemukan.');
        }
        if (is_final_status($t['status'])) {
            return fail('Tiket yang sudah selesai atau ditolak tidak dapat diubah.');
        }
        if ($actor['role'] === 'technician' && $t['status'] === 'in_progress' && (int) $t['technician_id'] !== (int) $actor['id']) {
            return fail('Tiket ini ditangani teknisi lain.');
        }
        if ($t['priority'] === $priority) {
            return fail('Prioritas tidak berubah.');
        }
        $pdo->prepare('UPDATE tickets SET priority = ? WHERE id = ?')->execute([$priority, $ticketId]);
        add_history($pdo, $ticketId, (int) $actor['id'], $t['status'], $t['status'],
            'Prioritas diubah dari ' . priority_label($t['priority']) . ' menjadi ' . priority_label($priority) . ' oleh ' . $actor['name'] . '.', true);
        return ['ok' => true];
    });
}

/** Selesaikan tiket: hanya teknisi pemegang tiket, hasil penanganan wajib diisi. */
function complete_ticket(PDO $pdo, int $ticketId, array $tech, string $result): array
{
    $result = trim($result);
    if (mb_strlen($result) < 5 || mb_strlen($result) > 3000) {
        return fail('Hasil penanganan wajib diisi (5 sampai 3000 karakter).');
    }
    return in_transaction($pdo, function () use ($pdo, $ticketId, $tech, $result) {
        $t = lock_ticket($pdo, $ticketId);
        if (!$t) {
            return fail('Tiket tidak ditemukan.');
        }
        if ($tech['role'] !== 'admin' || $t['status'] !== 'in_progress' || (int) $t['technician_id'] !== (int) $tech['id']) {
            return fail('Hanya admin yang menangani tiket berstatus Diproses yang dapat menyelesaikannya.');
        }
        $pdo->prepare("UPDATE tickets SET status = 'completed', resolution_notes = ?, completed_at = NOW() WHERE id = ?")
            ->execute([$result, $ticketId]);
        add_history($pdo, $ticketId, (int) $tech['id'], 'in_progress', 'completed', $result, false);
        return ['ok' => true];
    });
}

/** Tolak tiket dengan alasan wajib. Teknisi: tiket Menunggu atau yang ia tangani. Admin: semua yang belum final. */
function reject_ticket(PDO $pdo, int $ticketId, array $actor, string $reason): array
{
    $reason = trim($reason);
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
        return fail('Alasan penolakan wajib diisi (5 sampai 1000 karakter).');
    }
    if ($actor['role'] !== 'admin') {
        return fail('Anda tidak berwenang menolak tiket.');
    }
    return in_transaction($pdo, function () use ($pdo, $ticketId, $actor, $reason) {
        $t = lock_ticket($pdo, $ticketId);
        if (!$t) {
            return fail('Tiket tidak ditemukan.');
        }
        if (is_final_status($t['status'])) {
            return fail('Tiket ini sudah selesai atau ditolak.');
        }
        if ($actor['role'] === 'technician' && $t['status'] === 'in_progress' && (int) $t['technician_id'] !== (int) $actor['id']) {
            return fail('Tiket ini ditangani teknisi lain.');
        }
        // Teknisi yang menolak tiket Menunggu dicatat sebagai petugas yang memeriksa
        $handler = $actor['role'] === 'technician' ? (int) $actor['id'] : null;
        $pdo->prepare("UPDATE tickets SET status = 'rejected', rejection_reason = ?, technician_id = COALESCE(technician_id, ?) WHERE id = ?")
            ->execute([$reason, $handler, $ticketId]);
        add_history($pdo, $ticketId, (int) $actor['id'], $t['status'], 'rejected', $reason, false);
        return ['ok' => true];
    });
}

/* ------------------------------------------------------------------ */
/* Pencarian dan statistik                                             */
/* ------------------------------------------------------------------ */

/**
 * Cari tiket dengan filter. Kunci $f yang dikenali:
 * q, status, statuses (array), category, priority, from, to (Y-m-d),
 * user_id (batasi pelapor), handled_by (batasi teknisi), sort ('priority').
 * Mengembalikan ['rows' => [...], 'pg' => [...pagination...]].
 */
function search_tickets(PDO $pdo, array $f, int $page, int $perPage = PER_PAGE): array
{
    $where  = [];
    $params = [];

    if (!empty($f['user_id'])) {
        $where[]  = 't.user_id = ?';
        $params[] = (int) $f['user_id'];
    }
    if (!empty($f['handled_by'])) {
        $where[]  = 't.technician_id = ?';
        $params[] = (int) $f['handled_by'];
    }
    if (!empty($f['statuses']) && is_array($f['statuses'])) {
        $valid = array_values(array_intersect($f['statuses'], array_keys(STATUS_LABELS)));
        if ($valid) {
            $where[] = 't.status IN (' . implode(',', array_fill(0, count($valid), '?')) . ')';
            $params  = array_merge($params, $valid);
        }
    } elseif (!empty($f['status']) && isset(STATUS_LABELS[$f['status']])) {
        $where[]  = 't.status = ?';
        $params[] = $f['status'];
    }
    if (!empty($f['category'])) {
        $where[]  = 't.category_id = ?';
        $params[] = (int) $f['category'];
    }
    if (!empty($f['priority']) && isset(PRIORITY_LABELS[$f['priority']])) {
        $where[]  = 't.priority = ?';
        $params[] = $f['priority'];
    }
    if (!empty($f['from']) && valid_date($f['from'])) {
        $where[]  = 't.created_at >= ?';
        $params[] = $f['from'] . ' 00:00:00';
    }
    if (!empty($f['to']) && valid_date($f['to'])) {
        $where[]  = 't.created_at <= ?';
        $params[] = $f['to'] . ' 23:59:59';
    }
    if (!empty($f['q'])) {
        $like     = '%' . like_escape($f['q']) . '%';
        $where[]  = '(t.ticket_number LIKE ? OR t.title LIKE ? OR r.name LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $count = $pdo->prepare('SELECT COUNT(*) FROM tickets t JOIN users r ON r.id = t.user_id' . $whereSql);
    $count->execute($params);
    $pg = paginate((int) $count->fetchColumn(), $page, $perPage);

    $order = (($f['sort'] ?? '') === 'priority')
        ? "FIELD(t.priority, 'urgent', 'high', 'medium', 'low'), t.created_at ASC"
        : 't.created_at DESC, t.id DESC';

    $sql = 'SELECT t.id, t.ticket_number, t.title, t.priority, t.status, t.created_at, t.completed_at,
                   c.category_name, r.name AS reporter_name, tech.name AS technician_name
            FROM tickets t
            JOIN categories c ON c.id = t.category_id
            JOIN users r ON r.id = t.user_id
            LEFT JOIN users tech ON tech.id = t.technician_id'
        . $whereSql . ' ORDER BY ' . $order
        . ' LIMIT ' . (int) $pg['per_page'] . ' OFFSET ' . (int) $pg['offset'];
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return ['rows' => $stmt->fetchAll(), 'pg' => $pg];
}

/**
 * Jumlah tiket per status. $scope: user_id, handled_by, from, to.
 * Hasil: ['total', 'pending', 'in_progress', 'completed', 'rejected'].
 */
function ticket_counts(PDO $pdo, array $scope = []): array
{
    $where  = [];
    $params = [];
    if (!empty($scope['user_id'])) {
        $where[] = 'user_id = ?';
        $params[] = (int) $scope['user_id'];
    }
    if (!empty($scope['handled_by'])) {
        $where[] = 'technician_id = ?';
        $params[] = (int) $scope['handled_by'];
    }
    if (!empty($scope['from'])) {
        $where[] = 'created_at >= ?';
        $params[] = $scope['from'] . ' 00:00:00';
    }
    if (!empty($scope['to'])) {
        $where[] = 'created_at <= ?';
        $params[] = $scope['to'] . ' 23:59:59';
    }
    $sql = 'SELECT status, COUNT(*) AS c FROM tickets' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' GROUP BY status';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $out = ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'completed' => 0, 'rejected' => 0];
    foreach ($stmt->fetchAll() as $row) {
        $out[$row['status']] = (int) $row['c'];
        $out['total'] += (int) $row['c'];
    }
    return $out;
}

/** Jumlah tiket mendesak yang belum selesai (Menunggu atau Diproses). */
function urgent_open_count(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM tickets WHERE priority = 'urgent' AND status IN ('pending', 'in_progress')")->fetchColumn();
}

/** Rata-rata waktu dari tiket dibuat sampai selesai (menit). Null jika belum ada tiket selesai. */
function average_resolution_minutes(PDO $pdo, array $scope = []): ?float
{
    $where  = ["status = 'completed'", 'completed_at IS NOT NULL'];
    $params = [];
    if (!empty($scope['handled_by'])) {
        $where[] = 'technician_id = ?';
        $params[] = (int) $scope['handled_by'];
    }
    if (!empty($scope['from'])) {
        $where[] = 'created_at >= ?';
        $params[] = $scope['from'] . ' 00:00:00';
    }
    if (!empty($scope['to'])) {
        $where[] = 'created_at <= ?';
        $params[] = $scope['to'] . ' 23:59:59';
    }
    $stmt = $pdo->prepare('SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, completed_at)) FROM tickets WHERE ' . implode(' AND ', $where));
    $stmt->execute($params);
    $v = $stmt->fetchColumn();
    return ($v === null || $v === false) ? null : (float) $v;
}
