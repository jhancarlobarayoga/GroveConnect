<?php
declare(strict_types=1);

function h(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function app_base_path(): string {
    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $directory = dirname($scriptName);
    return ($directory === '.' || $directory === '/' || $directory === '\\') ? '' : rtrim($directory, '/');
}
function app_url(string $path = ''): string {
    $base = app_base_path();
    $path = ltrim($path, '/');
    return $base . '/' . $path;
}
function go(string $page): never {
    $parts = explode('&', $page, 2);
    $params = ['page' => $parts[0]];
    if (isset($parts[1])) { parse_str($parts[1], $extra); $params = array_merge($params, $extra); }
    header('Location: ' . app_url('index.php?' . http_build_query($params)));
    exit;
}
function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function take_flash(): ?array {
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_input(): string {
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}
function check_csrf(): void {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('The form session expired. Refresh the page and try again.');
    }
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function role_home(string $role): string {
    return match ($role) {
        'hoa_admin' => 'hoa_dashboard',
        'system_admin' => 'admin_dashboard',
        default => 'home_dashboard',
    };
}
function require_user(PDO $pdo, array $roles = []): array {
    $session = current_user();
    if (!$session || empty($session['user_id'])) {
        flash('info', 'Please log in to continue.');
        go('login');
    }
    $q = $pdo->prepare('SELECT user_id,full_name,email,phase,block,lot,role,account_status FROM users WHERE user_id=?');
    $q->execute([(int)$session['user_id']]);
    $user = $q->fetch();
    if (!$user || $user['account_status'] !== 'verified') {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('warning', 'Your account is not currently authorized to access GroveConnect.');
        go('login');
    }
    $_SESSION['user'] = $user;
    if ($roles && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Access denied. Your role does not have permission to open this page.');
    }
    return $user;
}
function require_guest(): void {
    if (current_user()) go(role_home(current_user()['role'] ?? 'homeowner'));
}
function setting(PDO $pdo, string $key, string $default = ''): string {
    $q = $pdo->prepare('SELECT setting_value FROM system_settings WHERE setting_key=? LIMIT 1');
    $q->execute([$key]);
    $v = $q->fetchColumn();
    return $v === false ? $default : (string)$v;
}
function log_event(PDO $pdo, ?int $userId, string $action, string $description, ?string $table = null, ?int $recordId = null): void {
    try {
        $q = $pdo->prepare('INSERT INTO system_logs(user_id,action_type,description,related_table,related_id,ip_address,created_at) VALUES(?,?,?,?,?,?,NOW())');
        $q->execute([$userId,$action,$description,$table,$recordId,$_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $e) { error_log('GroveConnect log: ' . $e->getMessage()); }
}
function status_class(string $s): string {
    return match (strtolower($s)) {
        'unread' => 'unread', 'read' => 'read', 'ongoing' => 'ongoing', 'resolved' => 'resolved', default => 'neutral'
    };
}
function normalize_image_path(string $path): string {
    $path = str_replace('\\', '/', trim($path));
    $path = ltrim($path, '/');

    // Support records created when the application was stored in a folder
    // named GroveConnect, while also supporting a differently named folder.
    $baseFolder = trim(app_base_path(), '/');
    if ($baseFolder !== '' && str_starts_with($path, $baseFolder . '/')) {
        $path = substr($path, strlen($baseFolder) + 1);
    }
    if (str_starts_with($path, 'GroveConnect/')) {
        $path = substr($path, strlen('GroveConnect/'));
    }
    return $path;
}
function image_file_path(string $path): ?string {
    $relative = normalize_image_path($path);
    if (!preg_match('~^uploads/(complaints|resolutions)/[A-Za-z0-9._-]+$~D', $relative)) {
        return null;
    }

    $projectRoot = dirname(__DIR__);
    $uploadRoot = realpath($projectRoot . '/uploads');
    $filePath = realpath($projectRoot . '/' . $relative);
    if ($uploadRoot === false || $filePath === false || !is_file($filePath)) {
        return null;
    }

    // Ensure a database path cannot point outside the uploads directory.
    if (!str_starts_with($filePath, $uploadRoot . DIRECTORY_SEPARATOR)) {
        return null;
    }
    return $filePath;
}
function image_file_exists(string $path): bool {
    return image_file_path($path) !== null;
}
function image_url(string $path): string {
    $relative = normalize_image_path($path);
    if (!preg_match('~^uploads/(complaints|resolutions)/[A-Za-z0-9._-]+$~D', $relative)) {
        return '#';
    }
    return app_url($relative);
}
function store_images(array $files, string $kind, int $limit = 5, int $maxMb = 5): array {
    if (!isset($files['name']) || !is_array($files['name'])) return [];
    $names = array_filter($files['name'], static fn($n) => $n !== '');
    if (count($names) > $limit) throw new RuntimeException("A maximum of {$limit} images is allowed.");
    $directory = dirname(__DIR__) . '/uploads/' . $kind;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) throw new RuntimeException('Upload folder is not available.');
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $saved = [];
    try {
        foreach ($files['name'] as $i => $original) {
            if ($original === '') continue;
            $err = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($err !== UPLOAD_ERR_OK) throw new RuntimeException('An image could not be uploaded.');
            $tmp = $files['tmp_name'][$i] ?? '';
            $size = (int)($files['size'][$i] ?? 0);
            if (!is_uploaded_file($tmp)) throw new RuntimeException('An uploaded file could not be verified.');
            if ($size < 1 || $size > max(1, min(10, $maxMb)) * 1024 * 1024) throw new RuntimeException('Each image must be within the configured upload size limit.');
            $mime = $finfo->file($tmp);
            if (!isset($allowed[$mime])) throw new RuntimeException('Only JPG, PNG, or WEBP images are accepted.');
            $file = bin2hex(random_bytes(18)) . '.' . $allowed[$mime];
            if (!move_uploaded_file($tmp, $directory . '/' . $file)) throw new RuntimeException('An image could not be saved.');
            $saved[] = 'uploads/' . $kind . '/' . $file;
        }
    } catch (Throwable $e) {
        foreach ($saved as $path) remove_image($path);
        throw $e;
    }
    return $saved;
}
function remove_image(?string $relative): void {
    if (!$relative || str_contains($relative, '..')) return;
    $full = dirname(__DIR__) . '/' . ltrim($relative, '/');
    if (is_file($full)) unlink($full);
}
function dashboard_data(PDO $pdo): array {
    // Complaint status summary used by the four dashboard KPI values.
    $status = ['Unread'=>0,'Read'=>0,'Ongoing'=>0,'Resolved'=>0];
    foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM complaints GROUP BY status') as $row) {
        if (array_key_exists($row['status'], $status)) {
            $status[$row['status']] = (int)$row['total'];
        }
    }

    // Keep all SRS complaint categories visible, including categories with no records yet.
    $categoryCounts = array_fill_keys(
        ['Drainage/Utilities','Security','Streetlights','Maintenance','Others'], 0
    );
    foreach ($pdo->query('SELECT category, COUNT(*) AS total FROM complaints GROUP BY category') as $row) {
        if (array_key_exists($row['category'], $categoryCounts)) {
            $categoryCounts[$row['category']] = (int)$row['total'];
        }
    }
    $categories = [];
    foreach ($categoryCounts as $label => $value) {
        $categories[] = ['label'=>$label, 'value'=>$value];
    }

    // Highest-commented complaints, including complaints that have no comments.
    $comments = $pdo->query("SELECT CONCAT('#',c.complaint_id,' ',c.title) AS label,
        COUNT(cc.comment_id) AS value
        FROM complaints c
        LEFT JOIN complaint_comments cc
          ON cc.complaint_id=c.complaint_id AND cc.is_hidden=0
        GROUP BY c.complaint_id,c.title,c.created_at
        ORDER BY value DESC,c.created_at DESC
        LIMIT 10")->fetchAll();

    // Announcement interactions are measured by visible community comments.
    $engagement = $pdo->query("SELECT a.title AS label, COUNT(ac.comment_id) AS value
        FROM announcements a
        LEFT JOIN announcement_comments ac
          ON ac.announcement_id=a.announcement_id AND ac.is_hidden=0
        WHERE a.publication_status='published'
        GROUP BY a.announcement_id,a.title,a.published_at
        ORDER BY value DESC,a.published_at DESC
        LIMIT 10")->fetchAll();

    // Administrative actions recorded in the system_logs table.
    $activities = $pdo->query("SELECT action_type AS label, COUNT(*) AS value
        FROM system_logs
        GROUP BY action_type
        ORDER BY value DESC, action_type ASC
        LIMIT 12")->fetchAll();

    // Build a 12-week series ending at the newest record in each table.
    // This keeps older existing records visible instead of returning an empty
    // chart simply because they fall outside the current calendar date range.
    $weeklySeries = static function (PDO $pdo, string $table): array {
        // Only known internal table names are accepted in this query.
        if (!in_array($table, ['complaints', 'system_logs'], true)) {
            throw new InvalidArgumentException('Unsupported weekly dashboard table.');
        }

        $latest = $pdo->query("SELECT MAX(created_at) FROM {$table}")->fetchColumn();
        if ($latest === false || $latest === null) {
            return ['labels' => [], 'values' => [], 'has_data' => false];
        }

        $latestWeek = new DateTime((string)$latest);
        $latestWeek->setTime(0, 0, 0);
        $daysSinceMonday = (int)$latestWeek->format('N') - 1;
        if ($daysSinceMonday > 0) {
            $latestWeek->modify('-' . $daysSinceMonday . ' days');
        }

        $firstWeek = (clone $latestWeek)->modify('-11 weeks');
        $endDate = (clone $latestWeek)->modify('+1 week');
        $startDateText = $firstWeek->format('Y-m-d H:i:s');
        $endDateText = $endDate->format('Y-m-d H:i:s');

        // MySQL WEEKDAY() uses Monday as 0, matching the displayed week labels.
        $sql = "SELECT DATE_SUB(DATE(created_at), INTERVAL WEEKDAY(created_at) DAY) AS week_start,
                       COUNT(*) AS total
                FROM {$table}
                WHERE created_at >= ? AND created_at < ?
                GROUP BY week_start
                ORDER BY week_start";
        $q = $pdo->prepare($sql);
        $q->execute([$startDateText, $endDateText]);

        $countsByWeek = [];
        foreach ($q->fetchAll() as $row) {
            $countsByWeek[(string)$row['week_start']] = (int)$row['total'];
        }

        $labels = [];
        $values = [];
        $week = clone $firstWeek;
        for ($i = 0; $i < 12; $i++) {
            $key = $week->format('Y-m-d');
            $labels[] = $week->format('M j');
            $values[] = $countsByWeek[$key] ?? 0;
            $week->modify('+1 week');
        }

        return ['labels' => $labels, 'values' => $values, 'has_data' => true];
    };

    $complaintWeeks = $weeklySeries($pdo, 'complaints');
    $activityWeeks = $weeklySeries($pdo, 'system_logs');

    return [
        'status'=>$status,
        'total'=>array_sum($status),
        'categories'=>$categories,
        'comments'=>$comments,
        'engagement'=>$engagement,
        'activities'=>$activities,
        'complaint_weeks'=>$complaintWeeks,
        'activity_weeks'=>$activityWeeks
    ];
}
function json_script(array $data): string {
    return json_encode($data, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?: '{}';
}
function post_only(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('home'); check_csrf(); }
