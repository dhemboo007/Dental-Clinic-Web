<?php
/* ---------- Cadangan jika ekstensi mbstring tidak aktif ---------- */
if (!function_exists('mb_strlen')) {
    function mb_strlen($s) { return preg_match_all('/./us', (string)$s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null) {
        preg_match_all('/./us', (string)$s, $m);
        return implode('', array_slice($m[0], $start, $len));
    }
}

/* ---------- Umum ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path) { header('Location: ' . url($path)); exit; }
function old(string $key, $default = '') { return $_POST[$key] ?? $default; }
function initials(string $name): string {
    $p = preg_split('/\s+/', trim(preg_replace('/^drg?\.\s*/i', '', $name)));
    return strtoupper(mb_substr($p[0] ?? '?', 0, 1) . (isset($p[1]) ? mb_substr($p[1], 0, 1) : ''));
}

/* ---------- Flash message ---------- */
function set_flash(string $msg, string $type = 'success'): void { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; }
function show_flash(): string {
    if (empty($_SESSION['flash'])) return '';
    $f = $_SESSION['flash']; unset($_SESSION['flash']);
    return '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_SESSION['csrf'] ?? '';
        if ($token === '' || !hash_equals($token, (string)($_POST['csrf'] ?? ''))) {
            http_response_code(419);
            exit('Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.');
        }
    }
}

/* ---------- Auth & role ---------- */
function current_user() { return $_SESSION['user'] ?? null; }
function role_home(string $role): string {
    return ['admin' => 'admin/dashboard.php', 'dokter' => 'dokter-panel/dashboard.php', 'pasien' => 'pasien/dashboard.php'][$role] ?? 'index.php';
}
function require_login(array $roles = []): void {
    $u = current_user();
    if (!$u) redirect('login.php');
    if ($roles && !in_array($u['role'], $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak: halaman ini bukan untuk role Anda.');
    }
}
function patient_of_user(PDO $pdo, int $uid) {
    $s = $pdo->prepare('SELECT * FROM patients WHERE user_id = ?'); $s->execute([$uid]); return $s->fetch();
}
function doctor_of_user(PDO $pdo, int $uid) {
    $s = $pdo->prepare('SELECT * FROM doctors WHERE user_id = ?'); $s->execute([$uid]); return $s->fetch();
}

/* ---------- Format ---------- */
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function hari_id(string $date): string {
    return ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][(int)date('w', strtotime($date))];
}
function tgl_id(?string $date): string {
    if (!$date) return '-';
    $b = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $b[(int)date('n', $t)] . ' ' . date('Y', $t);
}
function jam(?string $t): string { return $t ? substr($t, 0, 5) : '-'; }
function status_badge(string $s): string {
    $map = [
        'pending' => ['Menunggu', 'warn'], 'confirmed' => ['Dikonfirmasi', 'info'],
        'completed' => ['Selesai', 'ok'], 'cancelled' => ['Dibatalkan', 'bad'],
        'belum_bayar' => ['Belum bayar', 'warn'], 'lunas' => ['Lunas', 'ok'],
    ];
    [$label, $cls] = $map[$s] ?? [$s, 'info'];
    return '<span class="badge badge-' . $cls . '">' . e($label) . '</span>';
}

/* ---------- Gambar & upload ---------- */
function img_url(?string $rel): ?string {
    if (!$rel || strpos($rel, '..') !== false) return null;
    return is_file(ROOT_PATH . '/assets/img/' . $rel) ? url('assets/img/' . $rel) : null;
}
function save_upload(array $file, string $subdir, int $maxBytes = 2097152): array {
    // return [path relatif|null, pesan error|null]
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Upload gagal, coba lagi.'];
    if ($file['size'] > $maxBytes) return [null, 'Ukuran file maksimal 2 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) return [null, 'Format gambar harus JPG, PNG, atau WEBP.'];
    $dir = ROOT_PATH . '/assets/img/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return [null, 'Gagal menyimpan file.'];
    return [$subdir . '/' . $name, null];
}
function delete_upload(?string $rel): void {
    if ($rel && strpos($rel, '..') === false && preg_match('#^(gallery|doctors)/#', $rel)) {
        $p = ROOT_PATH . '/assets/img/' . $rel;
        if (is_file($p)) @unlink($p);
    }
}

/* ---------- Validasi user & pasien ---------- */
function validate_user_input(PDO $pdo, array $in, bool $pwRequired, int $ignoreId = 0): array {
    $err = [];
    $name = trim($in['name'] ?? ''); $email = trim($in['email'] ?? '');
    $phone = trim($in['phone'] ?? ''); $pw = $in['password'] ?? '';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $err['name'] = 'Nama harus 2-100 karakter.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $err['email'] = 'Format email tidak valid.';
    } else {
        $s = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $s->execute([$email, $ignoreId]);
        if ($s->fetch()) $err['email'] = 'Email sudah terdaftar.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) $err['phone'] = 'Nomor telepon tidak valid.';
    if ($pwRequired || $pw !== '') {
        if (strlen($pw) < 8) $err['password'] = 'Password minimal 8 karakter.';
        elseif (isset($in['password2']) && $pw !== $in['password2']) $err['password2'] = 'Konfirmasi password tidak cocok.';
    }
    return $err;
}
function validate_patient_extra(array $in): array {
    $err = [];
    $bd = $in['birth_date'] ?? '';
    if ($bd !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $bd);
        if (!$d || $d->format('Y-m-d') !== $bd || $bd > date('Y-m-d')) $err['birth_date'] = 'Tanggal lahir tidak valid.';
    }
    if (($in['gender'] ?? '') !== '' && !in_array($in['gender'], ['L', 'P'], true)) $err['gender'] = 'Pilih jenis kelamin yang valid.';
    return $err;
}
function create_patient(PDO $pdo, array $in): int {
    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?,?,?,?, 'pasien')")
            ->execute([trim($in['name']), trim($in['email']), password_hash($in['password'], PASSWORD_DEFAULT), trim($in['phone'] ?? '') ?: null]);
        $uid = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO patients (user_id, medical_no, birth_date, gender, address) VALUES (?,?,?,?,?)')
            ->execute([$uid, 'TMP' . $uid, ($in['birth_date'] ?? '') ?: null, ($in['gender'] ?? '') ?: null, trim($in['address'] ?? '') ?: null]);
        $pid = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE patients SET medical_no = ? WHERE id = ?')
            ->execute(['RM-' . str_pad((string)$pid, 4, '0', STR_PAD_LEFT), $pid]);
        $pdo->commit();
        return $pid;
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}

/* ---------- Slot janji temu ---------- */
// Mengembalikan daftar jam ("H:i") yang masih kosong untuk dokter pada tanggal tertentu.
function get_available_slots(PDO $pdo, int $doctorId, string $date, int $excludeAppointmentId = 0): array {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) return [];
    $s = $pdo->prepare('SELECT start_time, end_time FROM schedules WHERE doctor_id = ? AND day_of_week = ?');
    $s->execute([$doctorId, hari_id($date)]);
    $ranges = $s->fetchAll();
    $b = $pdo->prepare("SELECT TIME_FORMAT(appointment_time, '%H:%i') AS t FROM appointments
                        WHERE doctor_id = ? AND appointment_date = ? AND status <> 'cancelled' AND id <> ?");
    $b->execute([$doctorId, $date, $excludeAppointmentId]);
    $taken = array_column($b->fetchAll(), 't');
    $slots = []; $now = time(); $step = SLOT_MINUTES * 60;
    foreach ($ranges as $r) {
        $cur = strtotime($date . ' ' . $r['start_time']); $end = strtotime($date . ' ' . $r['end_time']);
        for (; $cur + $step <= $end; $cur += $step) {
            $t = date('H:i', $cur);
            if ($cur > $now && !in_array($t, $taken, true)) $slots[] = $t;
        }
    }
    $slots = array_values(array_unique($slots)); sort($slots);
    return $slots;
}
