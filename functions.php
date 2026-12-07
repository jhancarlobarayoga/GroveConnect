<?php
declare(strict_types=1);

function h(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function go(string $page): never {
    $parts = explode('&', $page, 2);
    $params = ['page' => $parts[0]];
    if (isset($parts[1])) { parse_str($parts[1], $extra); $params = array_merge($params, $extra); }
    header('Location: /GroveConnect/index.php?' . http_build_query($params));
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
function image_url(string $path): string { return '/GroveConnect/' . ltrim($path, '/'); }
function store_images(array $files, string $kind, int $limit = 5): array {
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
            if ($size < 1 || $size > 5 * 1024 * 1024) throw new RuntimeException('Each image must be 5 MB or smaller.');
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
    $status = ['Unread'=>0,'Read'=>0,'Ongoing'=>0,'Resolved'=>0];
    foreach ($pdo->query('SELECT status,COUNT(*) total FROM complaints GROUP BY status') as $row) {
        if (isset($status[$row['status']])) $status[$row['status']] = (int)$row['total'];
    }
    $categories = $pdo->query('SELECT category label,COUNT(*) value FROM complaints GROUP BY category ORDER BY value DESC')->fetchAll();
    $comments = $pdo->query('SELECT c.title label,COUNT(cc.comment_id) value FROM complaints c LEFT JOIN complaint_comments cc ON cc.complaint_id=c.complaint_id AND cc.is_hidden=0 GROUP BY c.complaint_id,c.title ORDER BY value DESC LIMIT 12')->fetchAll();
    $engagement = $pdo->query("SELECT a.title label,COUNT(ac.comment_id) value FROM announcements a LEFT JOIN announcement_comments ac ON ac.announcement_id=a.announcement_id AND ac.is_hidden=0 WHERE a.publication_status='published' GROUP BY a.announcement_id,a.title ORDER BY value DESC LIMIT 8")->fetchAll();
    $activities = $pdo->query('SELECT action_type label,COUNT(*) value FROM system_logs GROUP BY action_type ORDER BY value DESC LIMIT 16')->fetchAll();
    $monthly = static function(array $rows): array {
        $map=[]; foreach($rows as $r) $map[$r['m']] = (int)$r['v'];
        $labels=[];$values=[];$d=new DateTime('first day of this month');$d->modify('-11 months');
        for($i=0;$i<12;$i++){ $k=$d->format('Y-m');$labels[]=$d->format('M y');$values[]=$map[$k]??0;$d->modify('+1 month'); }
        return ['labels'=>$labels,'values'=>$values];
    };
    $cm = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') m,COUNT(*) v FROM complaints WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 11 MONTH) GROUP BY m ORDER BY m")->fetchAll();
    $am = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') m,COUNT(*) v FROM system_logs WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 11 MONTH) GROUP BY m ORDER BY m")->fetchAll();
    return ['status'=>$status,'total'=>array_sum($status),'categories'=>$categories,'comments'=>$comments,'engagement'=>$engagement,'activities'=>$activities,'complaint_months'=>$monthly($cm),'activity_months'=>$monthly($am)];
}
function json_script(array $data): string {
    return json_encode($data, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?: '{}';
}
function post_only(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('home'); check_csrf(); }
