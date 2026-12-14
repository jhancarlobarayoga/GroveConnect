<?php
require_once __DIR__ . '/config/bootstrap.php';

function page_url(string $page, array $params = []): string {
    return app_url('index.php?' . http_build_query(['page'=>$page] + $params));
}
function page_header(string $title, ?array $user = null, string $active = ''): void {
    global $pdo;
    $flash = take_flash();
    $unreadAnnouncementCount = 0;

    if ($user && $user['role'] === 'homeowner') {
        try {
            $q = $pdo->prepare("SELECT COUNT(*) FROM announcements WHERE publication_status='published' AND COALESCE(published_at,created_at) > COALESCE((SELECT announcements_last_seen_at FROM users WHERE user_id=?), '1970-01-01 00:00:00')");
            $q->execute([(int)$user['user_id']]);
            $unreadAnnouncementCount = (int)$q->fetchColumn();
        } catch (Throwable $e) {
            $unreadAnnouncementCount = 0;
        }
    }

    $nav = [];
    if ($user) {
        if ($user['role'] === 'homeowner') {
            $nav = [
                ['home_dashboard','Dashboard'],
                ['home_complaints','My complaints'],
                ['home_community_complaints','Community complaints'],
                ['home_announcements','Announcements'],
                ['home_profile','My profile']
            ];
        } elseif ($user['role'] === 'hoa_admin') {
            $nav = [
                ['hoa_dashboard','Dashboard'],
                ['hoa_complaints','Manage complaints'],
                ['hoa_announcements','Announcements'],
                ['home_profile','My profile']
            ];
        } else {
            $nav = [
                ['admin_dashboard','Dashboard'],
                ['admin_users','User management'],
                ['admin_logs','System logs'],
                ['admin_settings','System settings'],
                ['home_profile','My profile']
            ];
        }
    }
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> - GroveConnect</title>
        <link rel="stylesheet" href="<?= h(app_url('assets/css/style.css?v=13')) ?>">
    </head>
    <body>
        <a class="skip-link" href="#main-content">Skip to main content</a>
        <header class="site-header">
            <div class="site-heading">
                <a href="<?= h(app_url()) ?>">GroveConnect</a>
                <span>Garden Grove Village</span>
            </div>
            <div class="account-area">
                <?php if ($user): ?>
                    <span><?= h($user['full_name']) ?> (<?= h(str_replace('_',' ',ucfirst($user['role']))) ?>)</span>
                    <form method="post" class="logout-form">
                        <input type="hidden" name="action" value="logout">
                        <?= csrf_input() ?>
                        <button class="button button-small">Log out</button>
                    </form>
                <?php else: ?>
                    <a href="<?= h(page_url('login')) ?>">Log in</a>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($user): ?>
            <nav class="main-navigation" aria-label="Main navigation">
                <?php foreach ($nav as [$route, $label]): ?>
                    <a class="nav-link <?= $active === $route ? 'active' : '' ?>" href="<?= h(page_url($route)) ?>">
                        <?= h($label) ?>
                        <?php if ($route === 'home_announcements' && $unreadAnnouncementCount > 0): ?>
                            <span class="notification-dot" title="New announcements" aria-label="New announcements"></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <main class="main-content" id="main-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= h($flash['type']) ?>" role="status" aria-live="polite"><?= h($flash['message']) ?></div>
            <?php endif; ?>
    <?php
}

function page_footer(?array $dashboard = null): void { ?>
        <?php if ($dashboard !== null): ?>
            <script type="application/json" id="dashboard-data"><?= json_script($dashboard) ?></script>
        <?php endif; ?>
        </main>
        <footer class="site-footer">GroveConnect - Garden Grove Village</footer>
        <script src="<?= h(app_url('assets/js/app.js?v=10')) ?>" defer></script>
        <?php if ($dashboard !== null): ?>
            <script src="<?= h(app_url('assets/js/dashboard.js?v=12')) ?>" defer></script>
        <?php endif; ?>
    </body>
    </html>
    <?php
}

function title_block(string $eyebrow, string $title, string $description = '', string $right = ''): void { ?>
    <div class="page-title">
        <h1><?= h($title) ?></h1>
        <?php if ($right !== ''): ?><div class="page-actions"><?= $right ?></div><?php endif; ?>
    </div>
<?php }

function dashboard_brand(string $description): void { ?>
    <div class="dashboard-brand">
        <div class="dashboard-brand-name">GroveConnect</div>
        <div class="dashboard-brand-course">UCOS 3 - 2</div>
        <div class="dashboard-brand-description"><?= h($description) ?></div>
    </div>
<?php }

function dashboard_kpis(array $values, string $totalLabel = 'Total Complaints'): void {
    $items = [
        ['label'=>$totalLabel,'value'=>$values['total'] ?? 0],
        ['label'=>'Unread','value'=>$values['unread'] ?? 0],
        ['label'=>'Read','value'=>$values['read'] ?? 0],
        ['label'=>'Ongoing','value'=>$values['ongoing'] ?? 0],
        ['label'=>'Resolved','value'=>$values['resolved'] ?? 0],
    ]; ?>
    <div class="dashboard-kpis">
        <?php foreach ($items as $item): ?>
            <section class="dashboard-kpi">
                <div class="dashboard-kpi-label"><?= h($item['label']) ?></div>
                <div class="dashboard-kpi-value"><?= (int)$item['value'] ?></div>
            </section>
        <?php endforeach; ?>
    </div>
<?php }

function dashboard_panels(array $d, bool $showActivity): void { ?>
    <div class="dashboard-chart-heading"><h2>Dashboard reports</h2></div>
    <div class="dashboard-grid <?= $showActivity ? 'with-activity' : 'no-activity' ?>">
        <section class="dashboard-chart chart-comments">
            <h3>Comments per Complaint</h3>
            <div class="chart-area" data-chart="comments"></div>
        </section>
        <section class="dashboard-chart chart-status">
            <h3>Complaints by Status</h3>
            <div class="chart-area" data-chart="status"></div>
        </section>
        <section class="dashboard-chart chart-engagement">
            <h3>Announcement Interactions</h3>
            <div class="chart-area" data-chart="engagement"></div>
        </section>
        <?php if ($showActivity): ?>
            <section class="dashboard-chart chart-activities">
                <h3>System Activities by Action Type</h3>
                <div class="chart-area" data-chart="activities"></div>
            </section>
        <?php endif; ?>
        <section class="dashboard-chart chart-category">
            <h3>Complaints per Category</h3>
            <div class="chart-area" data-chart="category"></div>
        </section>
        <section class="dashboard-chart chart-complaint-weeks">
            <h3>Weekly Trend of Submitted Complaints</h3>
            <div class="chart-area" data-chart="complaint-weeks"></div>
        </section>
        <?php if ($showActivity): ?>
            <section class="dashboard-chart chart-activity-weeks">
                <h3>Weekly System Activity Trend</h3>
                <div class="chart-area" data-chart="activity-weeks"></div>
            </section>
        <?php endif; ?>
    </div>
<?php }

// All state-changing operations are handled here so each form remains easy to trace.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    post_only();
    $action = (string)($_POST['action'] ?? '');
    try {
        switch ($action) {
            case 'setup_admin': {
                $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='system_admin'")->fetchColumn();
                if ($count > 0) throw new RuntimeException('The initial administrator has already been created.');
                $name=trim((string)($_POST['full_name']??''));$email=strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');
                if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12)throw new RuntimeException('Enter a name, valid email, and password of at least 12 characters.');
                $q=$pdo->prepare("INSERT INTO users(full_name,email,password_hash,role,account_status,created_at,updated_at) VALUES(?,?,?,'system_admin','verified',NOW(),NOW())");$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
                log_event($pdo,(int)$pdo->lastInsertId(),'Initial System Administrator Created','Initial System Administrator account created.');
                flash('success','System Administrator created. Log in, then remove the setup page from the project.');go('login');
            }
            case 'register': {
                if(setting($pdo,'allow_registration','1')!=='1')throw new RuntimeException('New registrations are currently closed.');
                $name=trim((string)($_POST['full_name']??''));$email=strtolower(trim((string)($_POST['email']??'')));$phase=trim((string)($_POST['phase']??''));$block=trim((string)($_POST['block']??''));$lot=trim((string)($_POST['lot']??''));$password=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm_password']??'');
                if($name===''||strlen($name)>150||!filter_var($email,FILTER_VALIDATE_EMAIL)||$phase===''||$block===''||$lot==='')throw new RuntimeException('Complete all required fields with valid information.');
                if(strlen($password)<10||$password!==$confirm)throw new RuntimeException('Passwords must match and contain at least 10 characters.');
                $q=$pdo->prepare('SELECT user_id FROM users WHERE email=?');$q->execute([$email]);if($q->fetch())throw new RuntimeException('This email address is already registered.');
                $q=$pdo->prepare("INSERT INTO users(full_name,email,password_hash,phase,block,lot,role,account_status,created_at,updated_at) VALUES(?,?,?,?,?,?,'homeowner','pending',NOW(),NOW())");$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$phase,$block,$lot]);$id=(int)$pdo->lastInsertId();
                log_event($pdo,$id,'Homeowner Registration','A new homeowner registered and is awaiting verification.','users',$id);flash('success','Registration submitted. Wait for System Administrator verification before logging in.');go('login');
            }
            case 'login': {
                $email=strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');
                if(!filter_var($email,FILTER_VALIDATE_EMAIL)||$password==='')throw new RuntimeException('Enter a valid email address and password.');
                $q=$pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1');$q->execute([$email]);$found=$q->fetch();
                if(!$found||!password_verify($password,$found['password_hash']))throw new RuntimeException('The email address or password is incorrect.');
                if($found['account_status']==='pending')throw new RuntimeException('Your registration is awaiting System Administrator verification.');
                if($found['account_status']==='rejected')throw new RuntimeException('Your registration was not approved. Please contact the village administrator.');
                if($found['account_status']!=='verified')throw new RuntimeException('Your account is suspended or unavailable.');
                session_regenerate_id(true);$_SESSION['user']=['user_id'=>(int)$found['user_id'],'full_name'=>$found['full_name'],'email'=>$found['email'],'role'=>$found['role'],'account_status'=>$found['account_status']];
                log_event($pdo,(int)$found['user_id'],'User Login','User logged in.');go(role_home($found['role']));
            }
            case 'logout': {
                $u=current_user();if($u)log_event($pdo,(int)$u['user_id'],'User Logout','User logged out.');$_SESSION=[];session_regenerate_id(true);flash('success','You have logged out.');go('login');
            }
            case 'profile_save': {
                $u=require_user($pdo);
                $name=trim((string)($_POST['full_name']??''));
                $email=strtolower(trim((string)($_POST['email']??'')));
                if($name===''||mb_strlen($name)>150||!filter_var($email,FILTER_VALIDATE_EMAIL)) {
                    throw new RuntimeException('Enter your name and a valid email address.');
                }
                $q=$pdo->prepare('SELECT user_id FROM users WHERE email=? AND user_id<>?');
                $q->execute([$email,(int)$u['user_id']]);
                if($q->fetch()) throw new RuntimeException('That email address is already used by another account.');

                if($u['role']==='homeowner') {
                    $phase=trim((string)($_POST['phase']??''));
                    $block=trim((string)($_POST['block']??''));
                    $lot=trim((string)($_POST['lot']??''));
                    if($phase===''||$block===''||$lot==='') throw new RuntimeException('Complete the Phase, Block, and Lot fields.');
                    $q=$pdo->prepare('UPDATE users SET full_name=?,email=?,phase=?,block=?,lot=?,updated_at=NOW() WHERE user_id=?');
                    $q->execute([$name,$email,$phase,$block,$lot,$u['user_id']]);
                } else {
                    $q=$pdo->prepare('UPDATE users SET full_name=?,email=?,updated_at=NOW() WHERE user_id=?');
                    $q->execute([$name,$email,$u['user_id']]);
                }
                $_SESSION['user']['full_name']=$name;
                $_SESSION['user']['email']=$email;
                log_event($pdo,(int)$u['user_id'],'Profile Updated','User updated personal profile details.','users',(int)$u['user_id']);
                flash('success','Profile updated.');
                go('home_profile');
            }
            case 'complaint_save': {
                $u=require_user($pdo,['homeowner']);$id=(int)($_POST['complaint_id']??0);$title=trim((string)($_POST['title']??''));$category=(string)($_POST['category']??'');$location=trim((string)($_POST['location_details']??''));$description=trim((string)($_POST['description']??''));$allowed=['Drainage/Utilities','Security','Streetlights','Maintenance','Others'];
                if($title===''||$location===''||$description===''||!in_array($category,$allowed,true))throw new RuntimeException('Complete all complaint fields and select a valid category.');
                if($id){$q=$pdo->prepare("SELECT complaint_id FROM complaints WHERE complaint_id=? AND user_id=? AND status='Unread'");$q->execute([$id,$u['user_id']]);if(!$q->fetch())throw new RuntimeException('Only your own Unread complaints can be edited.');$q=$pdo->prepare('SELECT COUNT(*) FROM complaint_images WHERE complaint_id=?');$q->execute([$id]);$existing=(int)$q->fetchColumn();}
                else $existing=0;
                $uploadLimit=(int)setting($pdo,'max_upload_mb','5');$paths=store_images($_FILES['images']??[],'complaints',max(0,5-$existing),$uploadLimit);
                if(!$id && count($paths)<1)throw new RuntimeException('Attach at least one supporting image when submitting a complaint.');
                if($existing+count($paths)>5)throw new RuntimeException('A complaint can contain no more than five images.');
                try{$pdo->beginTransaction();if($id){$q=$pdo->prepare("UPDATE complaints SET title=?,category=?,location_details=?,description=?,updated_at=NOW() WHERE complaint_id=? AND user_id=? AND status='Unread'");$q->execute([$title,$category,$location,$description,$id,$u['user_id']]);$newId=$id;}else{$q=$pdo->prepare("INSERT INTO complaints(user_id,title,category,location_details,description,status,created_at,updated_at) VALUES(?,?,?,?,?,'Unread',NOW(),NOW())");$q->execute([$u['user_id'],$title,$category,$location,$description]);$newId=(int)$pdo->lastInsertId();}
                    foreach($paths as $path){$q=$pdo->prepare("INSERT INTO complaint_images(complaint_id,uploaded_by,image_path,image_type,created_at) VALUES(?,?,?,'evidence',NOW())");$q->execute([$newId,$u['user_id'],$path]);}$pdo->commit();
                }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();foreach($paths as $path)remove_image($path);throw $e;}
                log_event($pdo,(int)$u['user_id'],$id?'Complaint Updated':'Complaint Submitted',$id?'Homeowner updated an Unread complaint.':'Homeowner submitted a new complaint.','complaints',$newId);flash('success',$id?'Complaint updated.':'Complaint submitted to the HOA.');go('home_complaint_view&id='.$newId);
            }
            case 'complaint_delete': {
                $u=require_user($pdo,['homeowner']);$id=(int)($_POST['complaint_id']??0);$q=$pdo->prepare("SELECT complaint_id FROM complaints WHERE complaint_id=? AND user_id=? AND status='Unread'");$q->execute([$id,$u['user_id']]);if(!$q->fetch())throw new RuntimeException('Only your own Unread complaints can be deleted.');$q=$pdo->prepare('SELECT image_path FROM complaint_images WHERE complaint_id=?');$q->execute([$id]);$paths=$q->fetchAll();$q=$pdo->prepare('DELETE FROM complaints WHERE complaint_id=?');$q->execute([$id]);foreach($paths as $p)remove_image($p['image_path']);log_event($pdo,(int)$u['user_id'],'Complaint Deleted','Homeowner deleted an Unread complaint.','complaints',$id);flash('success','Complaint deleted.');go('home_complaints');
            }
            case 'complaint_comment': {
                $u=require_user($pdo,['homeowner']);$id=(int)($_POST['complaint_id']??0);$text=trim((string)($_POST['comment_text']??''));$q=$pdo->prepare('SELECT complaint_id FROM complaints WHERE complaint_id=?');$q->execute([$id]);if(!$q->fetch()||$text===''||mb_strlen($text)>2000)throw new RuntimeException('The comment could not be posted.');$q=$pdo->prepare("INSERT INTO complaint_comments(complaint_id,user_id,comment_text,comment_type,is_hidden,created_at) VALUES(?,?,?,'regular',0,NOW())");$q->execute([$id,$u['user_id'],$text]);log_event($pdo,(int)$u['user_id'],'Complaint Comment Added','Homeowner posted a complaint comment.','complaints',$id);flash('success','Comment posted.');go('home_complaint_view&id='.$id);
            }
            case 'announcement_comment': {
                $u=require_user($pdo,['homeowner','hoa_admin']);$id=(int)($_POST['announcement_id']??0);$text=trim((string)($_POST['comment_text']??''));$q=$pdo->prepare("SELECT announcement_id FROM announcements WHERE announcement_id=? AND publication_status='published'");$q->execute([$id]);if(!$q->fetch()||$text===''||mb_strlen($text)>2000)throw new RuntimeException('The comment could not be posted.');$q=$pdo->prepare('INSERT INTO announcement_comments(announcement_id,user_id,comment_text,is_hidden,created_at) VALUES(?,?,?,0,NOW())');$q->execute([$id,$u['user_id'],$text]);log_event($pdo,(int)$u['user_id'],'Announcement Comment Added',ucfirst(str_replace('_',' ',$u['role'])).' commented on an announcement.','announcements',$id);flash('success','Comment posted.');go(($u['role']==='hoa_admin'?'hoa_announcement_view':'home_announcement_view').'&id='.$id);
            }
            case 'complaint_status': {
                $u=require_user($pdo,['hoa_admin']);$id=(int)($_POST['complaint_id']??0);$status=(string)($_POST['status']??'');if(!in_array($status,['Unread','Read','Ongoing','Resolved'],true))throw new RuntimeException('Invalid complaint status.');$q=$pdo->prepare('UPDATE complaints SET status=?,updated_at=NOW() WHERE complaint_id=?');$q->execute([$status,$id]);if(!$q->rowCount()){$q=$pdo->prepare('SELECT complaint_id FROM complaints WHERE complaint_id=?');$q->execute([$id]);if(!$q->fetch())throw new RuntimeException('Complaint not found.');}log_event($pdo,(int)$u['user_id'],'Complaint Status Updated','Complaint status changed to '.$status.'.','complaints',$id);flash('success','Complaint status updated.');go('hoa_complaint_view&id='.$id);
            }
            case 'complaint_reply': {
                $u=require_user($pdo,['hoa_admin']);$id=(int)($_POST['complaint_id']??0);$text=trim((string)($_POST['reply']??''));$q=$pdo->prepare('SELECT complaint_id FROM complaints WHERE complaint_id=?');$q->execute([$id]);if(!$q->fetch()||$text===''||mb_strlen($text)>2000)throw new RuntimeException('Enter an official reply of up to 2,000 characters.');$q=$pdo->prepare("INSERT INTO complaint_comments(complaint_id,user_id,comment_text,comment_type,is_hidden,created_at) VALUES(?,?,?,'official_reply',0,NOW())");$q->execute([$id,$u['user_id'],$text]);log_event($pdo,(int)$u['user_id'],'Official HOA Reply','HOA Administrator posted an official reply.','complaints',$id);flash('success','Official reply posted.');go('hoa_complaint_view&id='.$id);
            }
            case 'resolution_upload': {
                $u=require_user($pdo,['hoa_admin']);$id=(int)($_POST['complaint_id']??0);$q=$pdo->prepare('SELECT complaint_id FROM complaints WHERE complaint_id=?');$q->execute([$id]);if(!$q->fetch())throw new RuntimeException('Complaint not found.');$uploadLimit=(int)setting($pdo,'max_upload_mb','5');$paths=store_images($_FILES['images']??[],'resolutions',5,$uploadLimit);if(!$paths)throw new RuntimeException('Select at least one resolution photograph.');try{$pdo->beginTransaction();foreach($paths as $path){$q=$pdo->prepare("INSERT INTO complaint_images(complaint_id,uploaded_by,image_path,image_type,created_at) VALUES(?,?,?,'resolution',NOW())");$q->execute([$id,$u['user_id'],$path]);}$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();foreach($paths as $p)remove_image($p);throw $e;}log_event($pdo,(int)$u['user_id'],'Resolution Proof Uploaded','HOA Administrator uploaded resolution photographs.','complaints',$id);flash('success','Resolution photographs uploaded.');go('hoa_complaint_view&id='.$id);
            }
            case 'complaint_moderate': {
                $u=require_user($pdo,['hoa_admin']);$id=(int)($_POST['complaint_id']??0);$comment=(int)($_POST['comment_id']??0);$mode=(string)($_POST['mode']??'');if(!in_array($mode,['hide','restore'],true))throw new RuntimeException('Invalid moderation action.');$q=$pdo->prepare("UPDATE complaint_comments SET is_hidden=?,moderated_by=?,moderated_at=NOW() WHERE comment_id=? AND complaint_id=? AND comment_type='regular'");$q->execute([$mode==='hide'?1:0,$u['user_id'],$comment,$id]);log_event($pdo,(int)$u['user_id'],'Complaint Comment Moderated','HOA Administrator '.$mode.' a complaint comment.','complaint_comments',$comment);flash('success','Comment moderation updated.');go('hoa_complaint_view&id='.$id);
            }
            case 'announcement_save': {
                $u=require_user($pdo,['hoa_admin']);$id=(int)($_POST['announcement_id']??0);$title=trim((string)($_POST['title']??''));$type=(string)($_POST['announcement_type']??'');$content=trim((string)($_POST['content']??''));$status=(string)($_POST['publication_status']??'draft');$types=['General','Urgent Advisory','Missing Pet','Missing Item','Missing Person'];if($title===''||$content===''||!in_array($type,$types,true)||!in_array($status,['draft','published'],true))throw new RuntimeException('Complete the announcement form and select valid options.');
                if($id){$q=$pdo->prepare("UPDATE announcements SET title=?,announcement_type=?,content=?,publication_status=?,published_at=IF(?='published',COALESCE(published_at,NOW()),NULL),updated_at=NOW() WHERE announcement_id=?");$q->execute([$title,$type,$content,$status,$status,$id]);$verb='Announcement Updated';}
                else{$q=$pdo->prepare("INSERT INTO announcements(user_id,title,announcement_type,content,publication_status,published_at,created_at,updated_at) VALUES(?,?,?,?,?,IF(?='published',NOW(),NULL),NOW(),NOW())");$q->execute([$u['user_id'],$title,$type,$content,$status,$status]);$id=(int)$pdo->lastInsertId();$verb='Announcement Created';}
                log_event($pdo,(int)$u['user_id'],$verb,'HOA Administrator saved an announcement.','announcements',$id);flash('success','Announcement saved.');go('hoa_announcements');
            }
            case 'announcement_delete': {
                $u=require_user($pdo,['hoa_admin']);$id=(int)($_POST['announcement_id']??0);$q=$pdo->prepare('DELETE FROM announcements WHERE announcement_id=?');$q->execute([$id]);log_event($pdo,(int)$u['user_id'],'Announcement Deleted','HOA Administrator deleted an announcement.','announcements',$id);flash('success','Announcement deleted.');go('hoa_announcements');
            }
            case 'announcement_moderate': {
                $u=require_user($pdo,['hoa_admin']);$id=(int)($_POST['announcement_id']??0);$comment=(int)($_POST['comment_id']??0);$mode=(string)($_POST['mode']??'');if(!in_array($mode,['hide','restore'],true))throw new RuntimeException('Invalid moderation action.');$q=$pdo->prepare('UPDATE announcement_comments SET is_hidden=?,moderated_by=?,moderated_at=NOW() WHERE comment_id=? AND announcement_id=?');$q->execute([$mode==='hide'?1:0,$u['user_id'],$comment,$id]);log_event($pdo,(int)$u['user_id'],'Announcement Comment Moderated','HOA Administrator '.$mode.' an announcement comment.','announcement_comments',$comment);flash('success','Comment moderation updated.');go('hoa_announcement_view&id='.$id);
            }
            case 'user_action': {
                $u=require_user($pdo,['system_admin']);$id=(int)($_POST['user_id']??0);$mode=(string)($_POST['mode']??'');if($id<1||$id===(int)$u['user_id'])throw new RuntimeException('This account action is not allowed.');$q=$pdo->prepare('SELECT user_id,full_name,role,account_status FROM users WHERE user_id=?');$q->execute([$id]);$target=$q->fetch();if(!$target)throw new RuntimeException('User not found.');
                switch($mode){
                    case 'approve': if($target['role']!=='homeowner'||$target['account_status']!=='pending')throw new RuntimeException('Only pending homeowners can be approved.');$q=$pdo->prepare("UPDATE users SET account_status='verified',verified_by=?,verified_at=NOW(),updated_at=NOW() WHERE user_id=?");$q->execute([$u['user_id'],$id]);$log='Homeowner Account Approved';break;
                    case 'reject': if($target['role']!=='homeowner'||$target['account_status']!=='pending')throw new RuntimeException('Only pending homeowners can be rejected.');$q=$pdo->prepare("UPDATE users SET account_status='rejected',verified_by=?,verified_at=NOW(),updated_at=NOW() WHERE user_id=?");$q->execute([$u['user_id'],$id]);$log='Homeowner Account Rejected';break;
                    case 'assign_hoa': if($target['role']!=='homeowner'||$target['account_status']!=='verified')throw new RuntimeException('Only verified homeowners can be made HOA Administrators.');$q=$pdo->prepare("UPDATE users SET role='hoa_admin',updated_at=NOW() WHERE user_id=?");$q->execute([$id]);$log='HOA Administrator Role Assigned';break;
                    case 'revoke_hoa': if($target['role']!=='hoa_admin')throw new RuntimeException('This user is not an HOA Administrator.');$q=$pdo->prepare("UPDATE users SET role='homeowner',updated_at=NOW() WHERE user_id=?");$q->execute([$id]);$log='HOA Administrator Role Revoked';break;
                    case 'suspend': if($target['role']==='system_admin')throw new RuntimeException('System Administrator accounts cannot be suspended here.');$q=$pdo->prepare("UPDATE users SET account_status='suspended',updated_at=NOW() WHERE user_id=?");$q->execute([$id]);$log='User Account Suspended';break;
                    case 'restore': if($target['account_status']!=='suspended')throw new RuntimeException('Only suspended accounts can be restored.');$q=$pdo->prepare("UPDATE users SET account_status='verified',updated_at=NOW() WHERE user_id=?");$q->execute([$id]);$log='User Account Restored';break;
                    case 'delete': if($target['role']==='system_admin')throw new RuntimeException('System Administrator accounts cannot be deleted here.');$q=$pdo->prepare('DELETE FROM users WHERE user_id=?');$q->execute([$id]);$log='User Account Deleted';break;
                    default: throw new RuntimeException('Unknown account action.');
                }
                log_event($pdo,(int)$u['user_id'],$log,'System Administrator performed '.$mode.' for '.$target['full_name'].'.','users',$id);flash('success','User account updated.');go('admin_users');
            }
            case 'settings_save': {
                $u=require_user($pdo,['system_admin']);$community=trim((string)($_POST['community_name']??''));$registration=(string)($_POST['allow_registration']??'0');$uploadMb=(string)($_POST['max_upload_mb']??'5');if($community===''||!in_array($registration,['0','1'],true)||!in_array($uploadMb,['2','5','10'],true))throw new RuntimeException('Check the system settings.');$q=$pdo->prepare('INSERT INTO system_settings(setting_key,setting_value,updated_by,updated_at) VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_by=VALUES(updated_by),updated_at=NOW()');$q->execute(['community_name',$community,$u['user_id']]);$q->execute(['allow_registration',$registration,$u['user_id']]);$q->execute(['max_upload_mb',$uploadMb,$u['user_id']]);log_event($pdo,(int)$u['user_id'],'System Settings Updated','System Administrator updated system and upload settings.','system_settings',null);flash('success','System settings saved.');go('admin_settings');
            }
            default: throw new RuntimeException('Unknown request.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('GroveConnect action error ['.$action.']: '.$e->getMessage());
        flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'The request could not be completed. Please check the information and try again.');
        $fallback = match($action) {
            'register'=>'register','login'=>'login','profile_save'=>'home_profile','complaint_save'=>'home_complaint_form','complaint_delete','complaint_comment'=>'home_complaints','announcement_comment'=>((current_user()['role']??'')==='hoa_admin'?'hoa_announcements':'home_announcements'),'complaint_status','complaint_reply','resolution_upload','complaint_moderate'=>'hoa_complaints','announcement_save','announcement_delete','announcement_moderate'=>'hoa_announcements','user_action','settings_save'=>'admin_settings','setup_admin'=>'setup', default=>'home'
        };
        go($fallback);
    }
}

$page = (string)($_GET['page'] ?? 'home');
if (current_user() && in_array($page,['home','login','register','setup'],true)) go(role_home(current_user()['role'] ?? 'homeowner'));

if ($page === 'home') {
    page_header('Community portal'); ?>
    <section class="welcome-section">
      <h1>GroveConnect</h1>
      <p>Community communication and concern management system for Garden Grove Village.</p>
      <p><a class="button" href="<?= h(page_url('login')) ?>">Log in</a> <a href="<?= h(page_url('register')) ?>">Register as a homeowner</a></p>
    </section>
    <?php page_footer();

} elseif ($page === 'setup') {
    $admins=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='system_admin'")->fetchColumn();
    page_header('Initial administrator setup'); ?>
    <section class="form-section"><h2>Create System Administrator</h2>
    <?php if($admins>0): ?><div class="alert alert-warning">Administrator setup is already complete.</div><a class="button" href="<?= h(page_url('login')) ?>">Go to login</a>
    <?php else: ?><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="setup_admin"><div class="form-group"><label for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" maxlength="150" required></div><div class="form-group"><label for="email">Email address</label><input class="form-control" id="email" name="email" type="email" required></div><div class="form-group"><label for="password">Password</label><input class="form-control" id="password" name="password" type="password" minlength="12" required></div><div class="form-actions"><button class="button">Create account</button></div></form><?php endif; ?>
    </section>
    <?php page_footer();

} elseif ($page === 'login') {
    require_guest(); page_header('Log in'); ?>
    <section class="form-section"><h2>Log in</h2><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="login"><div class="form-group"><label for="email">Email address</label><input class="form-control" id="email" name="email" type="email" autocomplete="username" maxlength="190" required></div><div class="form-group"><label for="password">Password</label><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required></div><div class="form-actions"><button class="button">Log in</button></div></form><p class="small"><a href="<?= h(page_url('register')) ?>">Register as a homeowner</a></p></section>
    <?php page_footer();

} elseif ($page === 'register') {
    require_guest(); $registration=setting($pdo,'allow_registration','1')==='1'; page_header('Homeowner registration'); ?>
    <section class="form-section"><h2>Homeowner registration</h2>
    <?php if(!$registration): ?><div class="alert alert-warning">Registration is currently closed.</div><?php else: ?><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="register"><div class="form-group"><label for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" maxlength="150" autocomplete="name" required></div><div class="form-group"><label for="email">Email address</label><input class="form-control" id="email" name="email" type="email" maxlength="190" autocomplete="email" required></div><div class="form-layout"><div class="form-group"><label for="phase">Phase</label><input class="form-control" id="phase" name="phase" maxlength="50" required></div><div class="form-group"><label for="block">Block</label><input class="form-control" id="block" name="block" maxlength="50" required></div><div class="form-group"><label for="lot">Lot</label><input class="form-control" id="lot" name="lot" maxlength="50" required></div><div class="form-group"><label for="password">Password</label><input class="form-control" id="password" name="password" type="password" minlength="10" autocomplete="new-password" required></div></div><div class="form-group"><label for="confirm_password">Confirm password</label><input class="form-control" id="confirm_password" name="confirm_password" type="password" minlength="10" autocomplete="new-password" required></div><div class="form-actions"><button class="button">Submit registration</button></div></form><?php endif; ?><p class="small"><a href="<?= h(page_url('login')) ?>">Back to login</a></p></section>
    <?php page_footer();

} elseif ($page === 'home_dashboard') {
    $u=require_user($pdo,['homeowner']);$q=$pdo->prepare('SELECT status,COUNT(*) total FROM complaints WHERE user_id=? GROUP BY status');$q->execute([$u['user_id']]);$counts=['Unread'=>0,'Read'=>0,'Ongoing'=>0,'Resolved'=>0];foreach($q->fetchAll() as $r)$counts[$r['status']]=(int)$r['total'];$total=array_sum($counts);$q=$pdo->prepare('SELECT complaint_id,title,status,created_at FROM complaints WHERE user_id=? ORDER BY created_at DESC LIMIT 5');$q->execute([$u['user_id']]);$recent=$q->fetchAll();$ann=$pdo->query("SELECT announcement_id,title,announcement_type,content,published_at FROM announcements WHERE publication_status='published' ORDER BY published_at DESC LIMIT 3")->fetchAll();
    page_header('Homeowner dashboard',$u,'home_dashboard'); ?>
    <div class="dashboard-toprow"><?php dashboard_brand('Homeowner dashboard'); dashboard_kpis(['total'=>$total,'unread'=>$counts['Unread'],'read'=>$counts['Read'],'ongoing'=>$counts['Ongoing'],'resolved'=>$counts['Resolved']], 'My Complaints'); ?></div>
    <?php title_block('Homeowner workspace','Welcome, '.$u['full_name'].'.','','<a class="button" href="'.h(page_url('home_complaint_form')).'">Submit a complaint</a>'); ?>
    <div class="plain-columns"><section class="plain-section"><div class="page-heading"><div><h2>My recent complaints</h2></div><a href="<?= h(page_url('home_complaints')) ?>">View all</a></div><div class="table-wrap"><table><thead><tr><th>Complaint</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($recent as $r): ?><tr><td><strong><?= h($r['title']) ?></strong><div class="small muted"><?= h(date('M d, Y',strtotime($r['created_at']))) ?></div></td><td><span class="status <?= h(status_class($r['status'])) ?>"><?= h($r['status']) ?></span></td><td><a class="button button-outline button-small" href="<?= h(page_url('home_complaint_view',['id'=>$r['complaint_id']])) ?>">View</a></td></tr><?php endforeach; if(!$recent): ?><tr><td colspan="3"><div class="empty-state"><strong>No complaints yet</strong></div></td></tr><?php endif; ?></tbody></table></div></section>
    <section class="plain-section"><div class="page-heading"><div><h2>Latest announcements</h2></div><a href="<?= h(page_url('home_announcements')) ?>">View all</a></div><div class="plain-list"><?php foreach($ann as $a): ?><article class="announcement-row <?= $a['announcement_type']==='Urgent Advisory'?'urgent':'' ?>"><div class="announcement-meta"><?= h($a['announcement_type']) ?> · <?= h(date('M d, Y',strtotime($a['published_at']??'now'))) ?></div><h3><?= h($a['title']) ?></h3><p class="small muted"><?= h(mb_strimwidth($a['content'],0,120,'…')) ?></p><a href="<?= h(page_url('home_announcement_view',['id'=>$a['announcement_id']])) ?>">Read announcement</a></article><?php endforeach; if(!$ann): ?><div class="empty-state"><strong>No announcements yet</strong></div><?php endif; ?></div></section></div>
    <?php page_footer();

} elseif ($page === 'home_profile') {
    $u=require_user($pdo);
    $q=$pdo->prepare('SELECT * FROM users WHERE user_id=?');
    $q->execute([$u['user_id']]);
    $p=$q->fetch();
    page_header('My profile',$u,'home_profile');
    title_block('Account','My profile'); ?>
    <section class="plain-section">
      <form method="post">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="profile_save">
        <div class="form-layout">
          <div class="form-group"><label for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" maxlength="150" required value="<?= h($p['full_name']) ?>"></div>
          <div class="form-group"><label for="email">Email address</label><input class="form-control" id="email" name="email" type="email" maxlength="190" required value="<?= h($p['email']) ?>"></div>
          <?php if($p['role']==='homeowner'): ?>
            <div class="form-group"><label for="phase">Phase</label><input class="form-control" id="phase" name="phase" maxlength="60" required value="<?= h($p['phase']) ?>"></div>
            <div class="form-group"><label for="block">Block</label><input class="form-control" id="block" name="block" maxlength="60" required value="<?= h($p['block']) ?>"></div>
            <div class="form-group"><label for="lot">Lot</label><input class="form-control" id="lot" name="lot" maxlength="60" required value="<?= h($p['lot']) ?>"></div>
          <?php endif; ?>
        </div>
        <p class="small muted">Account role: <?= h(str_replace('_',' ',ucfirst($p['role']))) ?> · Status: <?= h(ucfirst($p['account_status'])) ?></p>
        <button class="button">Save changes</button>
      </form>
    </section>
    <?php page_footer();

} elseif ($page === 'home_community_complaints') {
    $u=require_user($pdo,['homeowner']);
    $status=(string)($_GET['status']??'');$category=(string)($_GET['category']??'');$search=trim((string)($_GET['q']??''));
    $sql='SELECT c.complaint_id,c.user_id,c.title,c.category,c.location_details,c.description,c.status,c.created_at FROM complaints c WHERE 1=1';$args=[];
    if(in_array($status,['Unread','Read','Ongoing','Resolved'],true)){$sql.=' AND c.status=?';$args[]=$status;}
    if(in_array($category,['Drainage/Utilities','Security','Streetlights','Maintenance','Others'],true)){$sql.=' AND c.category=?';$args[]=$category;}
    if($search!==''){$sql.=' AND (c.title LIKE ? OR c.location_details LIKE ? OR c.description LIKE ?)';$like='%'.$search.'%';array_push($args,$like,$like,$like);}
    $sql.=' ORDER BY c.created_at DESC LIMIT 300';$q=$pdo->prepare($sql);$q->execute($args);$rows=$q->fetchAll();
    page_header('Community complaints',$u,'home_community_complaints');title_block('Community board','Community complaints','View concerns reported by residents across Garden Grove Village. Personal contact details are not shown.'); ?>
    <form class="filter-row" method="get"><input type="hidden" name="page" value="home_community_complaints"><input class="form-control" type="search" name="q" value="<?= h($search) ?>" placeholder="Search complaints" aria-label="Search community complaints"><select class="form-control" name="status" aria-label="Filter by status"><option value="">All statuses</option><?php foreach(['Unread','Read','Ongoing','Resolved'] as $v): ?><option value="<?= h($v) ?>" <?= $status===$v?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select><select class="form-control" name="category" aria-label="Filter by category"><option value="">All categories</option><?php foreach(['Drainage/Utilities','Security','Streetlights','Maintenance','Others'] as $v): ?><option value="<?= h($v) ?>" <?= $category===$v?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select><button class="button button-outline button-small">Apply filters</button><a class="button button-outline button-small" href="<?= h(page_url('home_community_complaints')) ?>">Clear</a></form>
    <section class="plain-section"><div class="table-wrap"><table><thead><tr><th>Complaint</th><th>Category</th><th>Location</th><th>Date</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><strong><?= h($r['title']) ?></strong><div class="small muted">#<?= (int)$r['complaint_id'] ?></div></td><td><?= h($r['category']) ?></td><td><?= h($r['location_details']) ?></td><td><?= h(date('M d, Y',strtotime($r['created_at']))) ?></td><td><span class="status <?= h(status_class($r['status'])) ?>"><?= h($r['status']) ?></span></td><td><a class="button button-outline button-small" href="<?= h(page_url('home_complaint_view',['id'=>$r['complaint_id']])) ?>">View / discuss</a></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="6"><div class="empty-state"><strong>No community complaints found</strong>Try another filter or check back later.</div></td></tr><?php endif; ?></tbody></table></div><p class="pagination-note">Showing up to 300 community complaints. Resident names, emails, and account details are not displayed.</p></section>
    <?php page_footer();

} elseif ($page === 'home_complaints') {
    $u=require_user($pdo,['homeowner']);$filter=(string)($_GET['status']??'');$sql='SELECT * FROM complaints WHERE user_id=?';$args=[$u['user_id']];if(in_array($filter,['Unread','Read','Ongoing','Resolved'],true)){$sql.=' AND status=?';$args[]=$filter;}$sql.=' ORDER BY created_at DESC';$q=$pdo->prepare($sql);$q->execute($args);$rows=$q->fetchAll();page_header('My complaints',$u,'home_complaints');title_block('Complaints management','My complaints','View the concerns you have submitted and follow their progress.','<a class="button" href="'.h(page_url('home_complaint_form')).'">＋ Submit complaint</a>'); ?>
    <form class="filter-row" method="get"><input type="hidden" name="page" value="home_complaints"><label class="visually-hidden" for="status">Filter status</label><select class="form-control" id="status" name="status"><option value="">All statuses</option><?php foreach(['Unread','Read','Ongoing','Resolved'] as $s): ?><option <?= $filter===$s?'selected':'' ?>><?= h($s) ?></option><?php endforeach; ?></select><button class="button button-outline button-small">Filter</button><a class="button button-outline button-small" href="<?= h(page_url('home_complaints')) ?>">Clear</a></form>
    <section class="plain-section"><div class="table-wrap"><table><thead><tr><th>Complaint</th><th>Category</th><th>Date submitted</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><strong><?= h($r['title']) ?></strong><div class="small muted">#<?= (int)$r['complaint_id'] ?></div></td><td><?= h($r['category']) ?></td><td><?= h(date('M d, Y',strtotime($r['created_at']))) ?></td><td><span class="status <?= h(status_class($r['status'])) ?>"><?= h($r['status']) ?></span></td><td><a class="button button-outline button-small" href="<?= h(page_url('home_complaint_view',['id'=>$r['complaint_id']])) ?>">View details</a></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="5"><div class="empty-state"><strong>No matching complaints</strong>Your submitted concerns will appear here.</div></td></tr><?php endif; ?></tbody></table></div></section>
    <?php page_footer();

} elseif ($page === 'home_complaint_form') {
    $u=require_user($pdo,['homeowner']);$id=(int)($_GET['id']??0);$c=null;if($id){$q=$pdo->prepare("SELECT * FROM complaints WHERE complaint_id=? AND user_id=? AND status='Unread'");$q->execute([$id,$u['user_id']]);$c=$q->fetch();if(!$c){flash('error','Only your own Unread complaints can be edited.');go('home_complaints');}}page_header($id?'Edit complaint':'Submit complaint',$u,'home_complaints');title_block('Complaints management',$id?'Edit complaint':'Submit a complaint','Provide clear details so the HOA can review the concern.'); ?>
    <section class="plain-section"><form method="post" enctype="multipart/form-data"><?= csrf_input() ?><input type="hidden" name="action" value="complaint_save"><input type="hidden" name="complaint_id" value="<?= $id ?>"><div class="form-layout"><div class="form-group full"><label for="title">Complaint title</label><input class="form-control" id="title" name="title" maxlength="180" value="<?= h($c['title']??'') ?>" placeholder="Example: Streetlight not working" required></div><div class="form-group"><label for="category">Category</label><select class="form-control" id="category" name="category" required><option value="" disabled <?= empty($c['category'])?'selected':'' ?>>Select a category</option><?php foreach(['Drainage/Utilities','Security','Streetlights','Maintenance','Others'] as $cat): ?><option value="<?= h($cat) ?>" <?= ($c['category']??'')===$cat?'selected':'' ?>><?= h($cat) ?></option><?php endforeach; ?></select></div><div class="form-group"><label for="location_details">Location details</label><input class="form-control" id="location_details" name="location_details" maxlength="255" value="<?= h($c['location_details']??'') ?>" placeholder="Phase, block, nearby landmark" required></div><div class="form-group full"><label for="description">Description</label><textarea class="form-control" id="description" name="description" maxlength="5000" required placeholder="Describe the concern and when it was noticed."><?= h($c['description']??'') ?></textarea></div><div class="form-group full"><label for="images">Supporting images (1–5 when submitting)</label><input class="form-control" id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple data-image-input data-preview="#image-preview" <?= $id?'':'required' ?>><div class="image-grid" id="image-preview"></div></div></div><div class="form-actions"><button class="button"><?= $id?'Save changes':'Submit complaint' ?></button><a class="button button-outline" href="<?= h(page_url('home_complaints')) ?>">Cancel</a></div></form></section>
    <?php page_footer();

} elseif ($page === 'home_complaint_view') {
    $u=require_user($pdo,['homeowner']);$id=(int)($_GET['id']??0);$q=$pdo->prepare('SELECT c.*,u.full_name FROM complaints c LEFT JOIN users u ON u.user_id=c.user_id WHERE c.complaint_id=?');$q->execute([$id]);$c=$q->fetch();if(!$c){flash('error','Complaint not found or unavailable.');go('home_community_complaints');}$isOwner=(int)$c['user_id']===(int)$u['user_id'];$q=$pdo->prepare('SELECT * FROM complaint_images WHERE complaint_id=? ORDER BY created_at');$q->execute([$id]);$images=$q->fetchAll();$q=$pdo->prepare('SELECT cc.*,u.full_name FROM complaint_comments cc LEFT JOIN users u ON u.user_id=cc.user_id WHERE cc.complaint_id=? AND cc.is_hidden=0 ORDER BY cc.created_at');$q->execute([$id]);$comments=$q->fetchAll();page_header('Complaint details',$u,$isOwner?'home_complaints':'home_community_complaints');title_block('Community complaint #'.$id,$c['title'],$c['category'].' · Submitted '.date('M d, Y',strtotime($c['created_at'])), '<a class="button button-outline" href="'.h(page_url($isOwner?'home_complaints':'home_community_complaints')).'">Back</a>'.($isOwner && $c['status']==='Unread'?' <a class="button" href="'.h(page_url('home_complaint_form',['id'=>$id])).'">Edit complaint</a>':'')); ?>
    <div class="plain-columns"><section class="plain-section"><h2>Concern details</h2><p><strong>Status:</strong> <span class="status <?= h(status_class($c['status'])) ?>"><?= h($c['status']) ?></span></p><p><strong>Location:</strong> <?= h($c['location_details']) ?></p><p><?= nl2br(h($c['description'])) ?></p><h3>Supporting and resolution images</h3><div class="image-grid"><?php foreach($images as $im): ?><?php if (image_file_exists($im['image_path'])): ?><a href="<?= h(image_url($im['image_path'])) ?>" target="_blank" rel="noopener"><img src="<?= h(image_url($im['image_path'])) ?>" alt="<?= h($im['image_type']==='resolution'?'Resolution proof':'Complaint evidence') ?>" loading="lazy"></a><?php else: ?><div class="image-file-missing"><strong>Image file not found</strong><span><?= h(basename(normalize_image_path($im['image_path']))) ?></span></div><?php endif; ?><?php endforeach; if(!$images): ?><p class="muted small">No images attached.</p><?php endif; ?></div></section><section class="plain-section"><h2>Discussion and official HOA replies</h2><?php foreach($comments as $r): ?><article class="comment <?= $r['comment_type']==='official_reply'?'official':'' ?>"><div class="comment-head"><span><?= h($r['full_name']??'Former user') ?> <?= $r['comment_type']==='official_reply'?'<span class="tag">Official HOA reply</span>':'' ?></span><span class="small muted"><?= h(date('M d, Y',strtotime($r['created_at']))) ?></span></div><div class="comment-body"><?= nl2br(h($r['comment_text'])) ?></div></article><?php endforeach; if(!$comments): ?><p class="muted">No discussion yet.</p><?php endif; ?><form method="post" style="margin-top:15px"><?= csrf_input() ?><input type="hidden" name="action" value="complaint_comment"><input type="hidden" name="complaint_id" value="<?= $id ?>"><div class="form-group"><label for="comment_text">Add a comment</label><textarea class="form-control" id="comment_text" name="comment_text" maxlength="2000" required></textarea></div><div class="form-actions"><button class="button">Post comment</button></div></form></section></div>
    <?php if($isOwner && $c['status']==='Unread'): ?><form method="post" data-confirm="Delete this Unread complaint? This cannot be undone." style="margin-top:15px"><?= csrf_input() ?><input type="hidden" name="action" value="complaint_delete"><input type="hidden" name="complaint_id" value="<?= $id ?>"><button class="button button-danger button-small">Delete complaint</button></form><?php endif; ?>
    <?php page_footer();

} elseif ($page === 'home_announcements') {
    $u=require_user($pdo,['homeowner']);try{$seen=$pdo->prepare('UPDATE users SET announcements_last_seen_at=NOW() WHERE user_id=?');$seen->execute([$u['user_id']]);}catch(Throwable $e){error_log('GroveConnect announcement read marker: '.$e->getMessage());}$rows=$pdo->query("SELECT a.*,u.full_name author,(SELECT COUNT(*) FROM announcement_comments ac WHERE ac.announcement_id=a.announcement_id AND ac.is_hidden=0) comment_count FROM announcements a LEFT JOIN users u ON u.user_id=a.user_id WHERE a.publication_status='published' ORDER BY a.published_at DESC")->fetchAll();page_header('Announcements',$u,'home_announcements');title_block('Community information','Announcements and news','Official updates, urgent advisories, and community notices from the HOA.'); ?>
    <div class="plain-columns"><?php foreach($rows as $a): ?><article class="announcement-row <?= $a['announcement_type']==='Urgent Advisory'?'urgent':'' ?>"><div class="announcement-meta"><?= h($a['announcement_type']) ?> · <?= h(date('M d, Y',strtotime($a['published_at']??$a['created_at']))) ?></div><h3><?= h($a['title']) ?></h3><p><?= h(mb_strimwidth($a['content'],0,220,'…')) ?></p><div class="small muted">Posted by <?= h($a['author']??'HOA Administrator') ?> · <?= (int)$a['comment_count'] ?> comments</div><p><a class="button button-outline button-small" href="<?= h(page_url('home_announcement_view',['id'=>$a['announcement_id']])) ?>">Read and comment</a></p></article><?php endforeach; if(!$rows): ?><section class="plain-empty"><strong>No published announcements</strong>Official community updates will appear here.</section><?php endif; ?></div>
    <?php page_footer();

} elseif ($page === 'home_announcement_view') {
    $u=require_user($pdo,['homeowner']);$id=(int)($_GET['id']??0);$q=$pdo->prepare("SELECT a.*,u.full_name author FROM announcements a LEFT JOIN users u ON u.user_id=a.user_id WHERE a.announcement_id=? AND a.publication_status='published'");$q->execute([$id]);$a=$q->fetch();if(!$a){flash('error','Announcement not found.');go('home_announcements');}$q=$pdo->prepare('SELECT ac.*,u.full_name FROM announcement_comments ac LEFT JOIN users u ON u.user_id=ac.user_id WHERE ac.announcement_id=? AND ac.is_hidden=0 ORDER BY ac.created_at');$q->execute([$id]);$comments=$q->fetchAll();page_header('Announcement details',$u,'home_announcements');title_block($a['announcement_type'],$a['title'],'Posted by '.($a['author']??'HOA Administrator').' · '.date('M d, Y',strtotime($a['published_at']??$a['created_at'])),'<a class="button button-outline" href="'.h(page_url('home_announcements')).'">Back</a>'); ?>
    <div class="plain-columns"><article class="plain-section"><p><?= nl2br(h($a['content'])) ?></p></article><section class="plain-section"><h2>Community comments</h2><?php foreach($comments as $r): ?><article class="comment"><div class="comment-head"><span><?= h($r['full_name']??'Former user') ?></span><span class="small muted"><?= h(date('M d, Y',strtotime($r['created_at']))) ?></span></div><div class="comment-body"><?= nl2br(h($r['comment_text'])) ?></div></article><?php endforeach; if(!$comments): ?><p class="muted">No comments yet.</p><?php endif; ?><form method="post" style="margin-top:15px"><?= csrf_input() ?><input type="hidden" name="action" value="announcement_comment"><input type="hidden" name="announcement_id" value="<?= $id ?>"><div class="form-group"><label for="comment_text">Write a comment</label><textarea class="form-control" id="comment_text" name="comment_text" maxlength="2000" required></textarea></div><div class="form-actions"><button class="button">Post comment</button></div></form></section></div>
    <?php page_footer();

}

elseif ($page === 'hoa_dashboard') {
    $u=require_user($pdo,['hoa_admin']);$d=dashboard_data($pdo);$published=(int)$pdo->query("SELECT COUNT(*) FROM announcements WHERE publication_status='published'")->fetchColumn();$recent=$pdo->query('SELECT complaint_id,title,category,status,created_at FROM complaints ORDER BY created_at DESC LIMIT 5')->fetchAll();page_header('HOA dashboard',$u,'hoa_dashboard'); ?>
    <div class="dashboard-toprow"><?php dashboard_brand('HOA administration'); dashboard_kpis(['total'=>$d['total'],'unread'=>$d['status']['Unread'],'read'=>$d['status']['Read'],'ongoing'=>$d['status']['Ongoing'],'resolved'=>$d['status']['Resolved']]); ?></div>
    <?php title_block('HOA workspace','Community overview','','<a class="button" href="'.h(page_url('hoa_complaints')).'">Manage complaints</a> <a class="button button-outline" href="'.h(page_url('hoa_announcement_form')).'">New announcement</a>'); dashboard_panels($d,false); ?>
    <div class="plain-columns" style="margin-bottom:16px"><section class="plain-section"><h2>Latest complaints</h2><div class="table-wrap"><table><thead><tr><th>Concern</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($recent as $r): ?><tr><td><?= h($r['title']) ?><div class="small muted"><?= h($r['category']) ?></div></td><td><span class="status <?= h(status_class($r['status'])) ?>"><?= h($r['status']) ?></span></td><td><a href="<?= h(page_url('hoa_complaint_view',['id'=>$r['complaint_id']])) ?>">Open</a></td></tr><?php endforeach; if(!$recent): ?><tr><td colspan="3">No complaints have been submitted.</td></tr><?php endif; ?></tbody></table></div></section><section class="plain-section"><h2>Announcements</h2><p><?= $published ?> published announcements</p><p><a class="button button-outline button-small" href="<?= h(page_url('hoa_announcements')) ?>">Open announcements</a></p></section></div>
    <?php page_footer($d);

} elseif ($page === 'hoa_complaints') {
    $u=require_user($pdo,['hoa_admin']);$status=(string)($_GET['status']??'');$category=(string)($_GET['category']??'');$sql='SELECT c.*,u.full_name FROM complaints c LEFT JOIN users u ON u.user_id=c.user_id WHERE 1=1';$args=[];if(in_array($status,['Unread','Read','Ongoing','Resolved'],true)){$sql.=' AND c.status=?';$args[]=$status;}if(in_array($category,['Drainage/Utilities','Security','Streetlights','Maintenance','Others'],true)){$sql.=' AND c.category=?';$args[]=$category;}$sql.=' ORDER BY c.created_at DESC';$q=$pdo->prepare($sql);$q->execute($args);$rows=$q->fetchAll();page_header('Manage complaints',$u,'hoa_complaints');title_block('HOA administration','Complaint management',''); ?>
    <form class="filter-row" method="get"><input type="hidden" name="page" value="hoa_complaints"><select class="form-control" name="status" aria-label="Filter status"><option value="">All statuses</option><?php foreach(['Unread','Read','Ongoing','Resolved'] as $v): ?><option <?= $status===$v?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select><select class="form-control" name="category" aria-label="Filter category"><option value="">All categories</option><?php foreach(['Drainage/Utilities','Security','Streetlights','Maintenance','Others'] as $v): ?><option <?= $category===$v?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select><button class="button button-outline button-small">Filter</button><a class="button button-outline button-small" href="<?= h(page_url('hoa_complaints')) ?>">Clear</a></form>
    <section class="plain-section"><div class="table-wrap"><table><thead><tr><th>ID</th><th>Homeowner</th><th>Complaint</th><th>Category</th><th>Date</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td>#<?= (int)$r['complaint_id'] ?></td><td><?= h($r['full_name']??'Former user') ?></td><td><strong><?= h($r['title']) ?></strong><div class="small muted"><?= h(mb_strimwidth($r['location_details'],0,45,'…')) ?></div></td><td><?= h($r['category']) ?></td><td><?= h(date('M d, Y',strtotime($r['created_at']))) ?></td><td><span class="status <?= h(status_class($r['status'])) ?>"><?= h($r['status']) ?></span></td><td><a class="button button-outline button-small" href="<?= h(page_url('hoa_complaint_view',['id'=>$r['complaint_id']])) ?>">Review</a></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="7"><div class="empty-state"><strong>No complaints found</strong>Try changing the filters or wait for new submissions.</div></td></tr><?php endif; ?></tbody></table></div></section>
    <?php page_footer();

} elseif ($page === 'hoa_complaint_view') {
    $u=require_user($pdo,['hoa_admin']);$id=(int)($_GET['id']??0);$q=$pdo->prepare('SELECT c.*,u.full_name,u.email FROM complaints c LEFT JOIN users u ON u.user_id=c.user_id WHERE c.complaint_id=?');$q->execute([$id]);$c=$q->fetch();if(!$c){flash('error','Complaint not found.');go('hoa_complaints');}$q=$pdo->prepare('SELECT ci.*,u.full_name uploader FROM complaint_images ci LEFT JOIN users u ON u.user_id=ci.uploaded_by WHERE ci.complaint_id=? ORDER BY ci.created_at');$q->execute([$id]);$images=$q->fetchAll();$q=$pdo->prepare('SELECT cc.*,u.full_name FROM complaint_comments cc LEFT JOIN users u ON u.user_id=cc.user_id WHERE cc.complaint_id=? ORDER BY cc.created_at');$q->execute([$id]);$comments=$q->fetchAll();page_header('Review complaint',$u,'hoa_complaints');title_block('Complaint #'.$id.' · '.$c['category'],$c['title'],'Submitted by '.($c['full_name']??'Former user').' · '.date('M d, Y g:i A',strtotime($c['created_at'])),'<a class="button button-outline" href="'.h(page_url('hoa_complaints')).'">Back to complaints</a>'); ?>
    <div class="plain-columns"><section class="plain-section"><h2>Complaint details</h2><p><strong>Location:</strong> <?= h($c['location_details']) ?></p><p><?= nl2br(h($c['description'])) ?></p><p><strong>Current status:</strong> <span class="status <?= h(status_class($c['status'])) ?>"><?= h($c['status']) ?></span></p><div class="image-grid"><?php foreach($images as $im): ?><?php if (image_file_exists($im['image_path'])): ?><a href="<?= h(image_url($im['image_path'])) ?>" target="_blank" rel="noopener"><img src="<?= h(image_url($im['image_path'])) ?>" alt="<?= h($im['image_type']==='resolution'?'Resolution proof':'Complaint evidence') ?>" loading="lazy"></a><?php else: ?><div class="image-file-missing"><strong>Image file not found</strong><span><?= h(basename(normalize_image_path($im['image_path']))) ?></span></div><?php endif; ?><?php endforeach; if(!$images): ?><p class="muted small">No images attached.</p><?php endif; ?></div>
    <h3 style="margin-top:20px">Update complaint status</h3><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="complaint_status"><input type="hidden" name="complaint_id" value="<?= $id ?>"><div class="form-group"><label for="status">Status</label><select class="form-control" id="status" name="status"><?php foreach(['Unread','Read','Ongoing','Resolved'] as $v): ?><option <?= $c['status']===$v?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select></div><div class="form-actions"><button class="button">Save status</button></div></form>
    <h3 style="margin-top:22px">Upload resolution proof</h3><form method="post" enctype="multipart/form-data"><?= csrf_input() ?><input type="hidden" name="action" value="resolution_upload"><input type="hidden" name="complaint_id" value="<?= $id ?>"><div class="form-group"><label for="resolution-images">Resolution photographs</label><input class="form-control" id="resolution-images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required data-image-input data-preview="#resolution-preview"><div class="image-grid" id="resolution-preview"></div></div><div class="form-actions"><button class="button button-outline">Upload proof</button></div></form>
    </section><section class="plain-section"><h2>Discussion and official HOA replies</h2><?php foreach($comments as $r): ?><article class="comment <?= $r['comment_type']==='official_reply'?'official':'' ?>"><div class="comment-head"><span><?= h($r['full_name']??'Former user') ?> <?= $r['comment_type']==='official_reply'?'<span class="tag">Official reply</span>':'' ?> <?= $r['is_hidden']?'<span class="tag">Hidden</span>':'' ?></span><span class="small muted"><?= h(date('M d, Y',strtotime($r['created_at']))) ?></span></div><div class="comment-body"><?= nl2br(h($r['comment_text'])) ?></div><?php if($r['comment_type']==='regular'): ?><form method="post" style="margin-top:8px"><?= csrf_input() ?><input type="hidden" name="action" value="complaint_moderate"><input type="hidden" name="complaint_id" value="<?= $id ?>"><input type="hidden" name="comment_id" value="<?= (int)$r['comment_id'] ?>"><input type="hidden" name="mode" value="<?= $r['is_hidden']?'restore':'hide' ?>"><button class="button button-outline button-small"><?= $r['is_hidden']?'Restore':'Hide' ?> comment</button></form><?php endif; ?></article><?php endforeach; if(!$comments): ?><p class="muted">No discussion yet.</p><?php endif; ?><form method="post" style="margin-top:16px"><?= csrf_input() ?><input type="hidden" name="action" value="complaint_reply"><input type="hidden" name="complaint_id" value="<?= $id ?>"><div class="form-group"><label for="reply">Official HOA reply</label><textarea class="form-control" id="reply" name="reply" maxlength="2000" required></textarea></div><div class="form-actions"><button class="button">Post official reply</button></div></form></section></div>
    <?php page_footer();

} elseif ($page === 'hoa_announcements') {
    $u=require_user($pdo,['hoa_admin']);$rows=$pdo->query("SELECT a.*,(SELECT COUNT(*) FROM announcement_comments ac WHERE ac.announcement_id=a.announcement_id AND ac.is_hidden=0) comment_count FROM announcements a ORDER BY a.created_at DESC")->fetchAll();page_header('Manage announcements',$u,'hoa_announcements');title_block('HOA communications','Announcements and news','','<a class="button" href="'.h(page_url('hoa_announcement_form')).'">＋ Create announcement</a>'); ?>
    <section class="plain-section"><div class="table-wrap"><table><thead><tr><th>Title</th><th>Type</th><th>Publication</th><th>Comments</th><th>Created</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $a): ?><tr><td><strong><?= h($a['title']) ?></strong></td><td><?= h($a['announcement_type']) ?></td><td><span class="tag"><?= h(ucfirst($a['publication_status'])) ?></span></td><td><?= (int)$a['comment_count'] ?></td><td><?= h(date('M d, Y',strtotime($a['created_at']))) ?></td><td><div class="heading-actions"><a class="button button-outline button-small" href="<?= h(page_url('hoa_announcement_form',['id'=>$a['announcement_id']])) ?>">Edit</a><a class="button button-outline button-small" href="<?= h(page_url('hoa_announcement_view',['id'=>$a['announcement_id']])) ?>">Read / comments</a><form method="post" data-confirm="Delete this announcement?"><?= csrf_input() ?><input type="hidden" name="action" value="announcement_delete"><input type="hidden" name="announcement_id" value="<?= (int)$a['announcement_id'] ?>"><button class="button button-danger button-small">Delete</button></form></div></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="6"><div class="empty-state"><strong>No announcements yet</strong>Create the first official village update.</div></td></tr><?php endif; ?></tbody></table></div></section>
    <?php page_footer();

} elseif ($page === 'hoa_announcement_form') {
    $u=require_user($pdo,['hoa_admin']);$id=(int)($_GET['id']??0);$a=null;if($id){$q=$pdo->prepare('SELECT * FROM announcements WHERE announcement_id=?');$q->execute([$id]);$a=$q->fetch();if(!$a){flash('error','Announcement not found.');go('hoa_announcements');}}page_header($id?'Edit announcement':'Create announcement',$u,'hoa_announcements');title_block('HOA communications',$id?'Edit announcement':'Create announcement',''); ?>
    <section class="plain-section"><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="announcement_save"><input type="hidden" name="announcement_id" value="<?= $id ?>"><div class="form-layout"><div class="form-group full"><label for="title">Announcement title</label><input class="form-control" id="title" name="title" maxlength="180" required value="<?= h($a['title']??'') ?>"></div><div class="form-group"><label for="announcement_type">Announcement type</label><select class="form-control" id="announcement_type" name="announcement_type"><?php foreach(['General','Urgent Advisory','Missing Pet','Missing Item','Missing Person'] as $v): ?><option <?= ($a['announcement_type']??'General')===$v?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select></div><div class="form-group"><label for="publication_status">Publication status</label><select class="form-control" id="publication_status" name="publication_status"><option value="published" <?= ($a['publication_status']??'published')==='published'?'selected':'' ?>>Published</option><option value="draft" <?= ($a['publication_status']??'')==='draft'?'selected':'' ?>>Draft</option></select></div><div class="form-group full"><label for="content">Announcement content</label><textarea class="form-control" id="content" name="content" maxlength="10000" required><?= h($a['content']??'') ?></textarea></div></div><div class="form-actions"><button class="button">Save announcement</button><a class="button button-outline" href="<?= h(page_url('hoa_announcements')) ?>">Cancel</a></div></form></section>
    <?php page_footer();

} elseif ($page === 'hoa_announcement_view') {
    $u=require_user($pdo,['hoa_admin']);$id=(int)($_GET['id']??0);$q=$pdo->prepare('SELECT * FROM announcements WHERE announcement_id=?');$q->execute([$id]);$a=$q->fetch();if(!$a){flash('error','Announcement not found.');go('hoa_announcements');}$q=$pdo->prepare('SELECT ac.*,u.full_name FROM announcement_comments ac LEFT JOIN users u ON u.user_id=ac.user_id WHERE ac.announcement_id=? ORDER BY ac.created_at');$q->execute([$id]);$rows=$q->fetchAll();page_header('Announcement comments',$u,'hoa_announcements');title_block('Community announcement',$a['title'],$a['announcement_type'].' · '.ucfirst($a['publication_status']),'<a class="button button-outline" href="'.h(page_url('hoa_announcements')).'">Back to announcements</a>'); ?>
    <div class="plain-columns"><section class="plain-section"><h2>Announcement details</h2><div class="announcement-meta"><?= h($a['announcement_type']) ?> · <?= h(ucfirst($a['publication_status'])) ?></div><p><?= nl2br(h($a['content'])) ?></p></section><section class="plain-section"><h2>Community comments</h2><?php foreach($rows as $r): ?><article class="comment"><div class="comment-head"><span><?= h($r['full_name']??'Former user') ?> <?= $r['is_hidden']?'<span class="tag">Hidden</span>':'' ?></span><span class="small muted"><?= h(date('M d, Y',strtotime($r['created_at']))) ?></span></div><div class="comment-body"><?= nl2br(h($r['comment_text'])) ?></div><form method="post" style="margin-top:8px"><?= csrf_input() ?><input type="hidden" name="action" value="announcement_moderate"><input type="hidden" name="announcement_id" value="<?= $id ?>"><input type="hidden" name="comment_id" value="<?= (int)$r['comment_id'] ?>"><input type="hidden" name="mode" value="<?= $r['is_hidden']?'restore':'hide' ?>"><button class="button button-outline button-small"><?= $r['is_hidden']?'Restore':'Hide' ?> comment</button></form></article><?php endforeach; if(!$rows): ?><p class="muted">No community comments yet.</p><?php endif; ?>
    <?php if($a['publication_status']==='published'): ?><form method="post" class="comment-form" style="margin-top:16px"><?= csrf_input() ?><input type="hidden" name="action" value="announcement_comment"><input type="hidden" name="announcement_id" value="<?= $id ?>"><div class="form-group"><label for="comment_text">Add to the community discussion</label><textarea class="form-control" id="comment_text" name="comment_text" maxlength="2000" required></textarea></div><div class="form-actions"><button class="button">Post comment</button></div></form><?php else: ?><p class="help-text">Comments are available after this announcement is published.</p><?php endif; ?></section></div>
    <?php page_footer();


} elseif ($page === 'admin_dashboard') {
    $u=require_user($pdo,['system_admin']);$d=dashboard_data($pdo);$pending=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE account_status='pending'")->fetchColumn();$users=(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();$hoa=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='hoa_admin' AND account_status='verified'")->fetchColumn();$logs=(int)$pdo->query('SELECT COUNT(*) FROM system_logs')->fetchColumn();$recent=$pdo->query('SELECT l.action_type,l.description,l.created_at,u.full_name FROM system_logs l LEFT JOIN users u ON u.user_id=l.user_id ORDER BY l.created_at DESC LIMIT 6')->fetchAll();page_header('System administration',$u,'admin_dashboard'); ?>
    <div class="dashboard-toprow"><?php dashboard_brand('System administration'); dashboard_kpis(['total'=>$d['total'],'unread'=>$d['status']['Unread'],'read'=>$d['status']['Read'],'ongoing'=>$d['status']['Ongoing'],'resolved'=>$d['status']['Resolved']]); ?></div>
    <?php title_block('System administration','System overview','','<a class="button" href="'.h(page_url('admin_users')).'">Manage users</a>'); dashboard_panels($d,true); ?>
    <h2>System summary</h2>
    <table class="summary-table"><thead><tr><th>Item</th><th>Number</th></tr></thead><tbody>
      <tr><td>Registered accounts</td><td><?= $users ?></td></tr>
      <tr><td>Pending verification</td><td><?= $pending ?></td></tr>
      <tr><td>HOA Administrators</td><td><?= $hoa ?></td></tr>
      <tr><td>System activities</td><td><?= $logs ?></td></tr>
    </tbody></table>
    <section class="plain-section" style="margin-top:16px"><h2>Recent administrative activity</h2><div class="table-wrap"><table><thead><tr><th>Action</th><th>Description</th><th>Date and time</th></tr></thead><tbody><?php foreach($recent as $r): ?><tr><td><span class="tag"><?= h($r['action_type']) ?></span></td><td><?= h($r['description']) ?></td><td><?= h(date('M d, Y g:i A',strtotime($r['created_at']))) ?></td></tr><?php endforeach; if(!$recent): ?><tr><td colspan="3">No activity recorded yet.</td></tr><?php endif; ?></tbody></table></div><p><a href="<?= h(page_url('admin_logs')) ?>">View all system logs</a></p></section>
    <?php page_footer($d);

} elseif ($page === 'admin_users') {
    $u=require_user($pdo,['system_admin']);$search=trim((string)($_GET['q']??''));$status=(string)($_GET['status']??'');$sql='SELECT user_id,full_name,email,phase,block,lot,role,account_status,created_at FROM users WHERE 1=1';$args=[];if($search!==''){$sql.=' AND (full_name LIKE ? OR email LIKE ? OR block LIKE ? OR lot LIKE ?)';$like='%'.$search.'%';array_push($args,$like,$like,$like,$like);}if(in_array($status,['pending','verified','suspended','rejected'],true)){$sql.=' AND account_status=?';$args[]=$status;}$sql.=' ORDER BY created_at DESC';$q=$pdo->prepare($sql);$q->execute($args);$rows=$q->fetchAll();page_header('User management',$u,'admin_users');title_block('Access governance','User management',''); ?>
    <form class="filter-row" method="get"><input type="hidden" name="page" value="admin_users"><input class="form-control" type="search" name="q" value="<?= h($search) ?>" placeholder="Search name, email, block, or lot" aria-label="Search users"><select class="form-control" name="status" aria-label="Filter account status"><option value="">All account statuses</option><?php foreach(['pending','verified','suspended','rejected'] as $v): ?><option value="<?= h($v) ?>" <?= $status===$v?'selected':'' ?>><?= h(ucfirst($v)) ?></option><?php endforeach; ?></select><button class="button button-outline button-small">Search</button></form>
    <section class="plain-section" style="margin-bottom:16px">
      <p>Homeowners create their own accounts through the Registration page. New registrations appear in this list as Pending and can be reviewed here.</p>
    </section>
    <section class="plain-section"><div class="table-wrap"><table><thead><tr><th>User</th><th>Household</th><th>Role</th><th>Account status</th><th>Registered</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><strong><?= h($r['full_name']) ?></strong><div class="small muted"><?= h($r['email']) ?></div></td><td><?= h('Phase '.$r['phase'].' / Block '.$r['block'].' / Lot '.$r['lot']) ?></td><td><?= h(str_replace('_',' ',ucfirst($r['role']))) ?></td><td><span class="tag"><?= h(ucfirst($r['account_status'])) ?></span></td><td><?= h(date('M d, Y',strtotime($r['created_at']))) ?></td><td><div class="plain-list" style="gap:6px;min-width:155px">
    <?php if($r['role']==='homeowner'&&$r['account_status']==='pending'): ?><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="user_action"><input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>"><input type="hidden" name="mode" value="approve"><button class="button button-small">Approve</button></form><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="user_action"><input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>"><input type="hidden" name="mode" value="reject"><button class="button button-outline button-small">Reject</button></form><?php endif; ?>
    <?php if($r['role']==='homeowner'&&$r['account_status']==='verified'): ?><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="user_action"><input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>"><input type="hidden" name="mode" value="assign_hoa"><button class="button button-outline button-small">Make HOA Admin</button></form><?php endif; ?>
    <?php if($r['role']==='hoa_admin'): ?><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="user_action"><input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>"><input type="hidden" name="mode" value="revoke_hoa"><button class="button button-outline button-small">Revoke HOA role</button></form><?php endif; ?>
    <?php if($r['account_status']==='verified'&&$r['role']!=='system_admin'): ?><form method="post" data-confirm="Suspend this account? The user will lose access."><?= csrf_input() ?><input type="hidden" name="action" value="user_action"><input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>"><input type="hidden" name="mode" value="suspend"><button class="button button-outline button-small">Suspend</button></form><?php elseif($r['account_status']==='suspended'): ?><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="user_action"><input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>"><input type="hidden" name="mode" value="restore"><button class="button button-outline button-small">Restore access</button></form><?php endif; ?>
    <?php if((int)$r['user_id']!==(int)$u['user_id']&&$r['role']!=='system_admin'): ?><form method="post" data-confirm="Permanently delete this user account? Historical records will remain with the account name removed."><?= csrf_input() ?><input type="hidden" name="action" value="user_action"><input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>"><input type="hidden" name="mode" value="delete"><button class="button button-danger button-small">Delete account</button></form><?php endif; ?>
    </div></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="6"><div class="empty-state"><strong>No users found</strong></div></td></tr><?php endif; ?></tbody></table></div></section>
    <?php page_footer();

} elseif ($page === 'admin_logs') {
    $u=require_user($pdo,['system_admin']);$filter=trim((string)($_GET['action_type']??''));$sql='SELECT l.*,u.full_name FROM system_logs l LEFT JOIN users u ON u.user_id=l.user_id';$args=[];if($filter!==''){$sql.=' WHERE l.action_type=?';$args[]=$filter;}$sql.=' ORDER BY l.created_at DESC LIMIT 300';$q=$pdo->prepare($sql);$q->execute($args);$rows=$q->fetchAll();$types=$pdo->query('SELECT DISTINCT action_type FROM system_logs ORDER BY action_type')->fetchAll(PDO::FETCH_COLUMN);page_header('System logs',$u,'admin_logs');title_block('System monitoring','Administrative logs',''); ?>
    <form class="filter-row" method="get"><input type="hidden" name="page" value="admin_logs"><select class="form-control" name="action_type" aria-label="Filter activity type"><option value="">All action types</option><?php foreach($types as $v): ?><option value="<?= h($v) ?>" <?= $filter===$v?'selected':'' ?>><?= h($v) ?></option><?php endforeach; ?></select><button class="button button-outline button-small">Filter</button><a class="button button-outline button-small" href="<?= h(page_url('admin_logs')) ?>">Clear</a></form>
    <section class="plain-section"><div class="table-wrap"><table><thead><tr><th>Date and time</th><th>User</th><th>Action</th><th>Description</th><th>Related record</th><th>IP address</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= h(date('M d, Y g:i A',strtotime($r['created_at']))) ?></td><td><?= h($r['full_name']??'Former user') ?></td><td><span class="tag"><?= h($r['action_type']) ?></span></td><td><?= h($r['description']) ?></td><td><?= h($r['related_table']??'—') ?> <?= $r['related_id']?'#'.(int)$r['related_id']:'' ?></td><td><?= h($r['ip_address']??'—') ?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="6">No system activity recorded.</td></tr><?php endif; ?></tbody></table></div></section>
    <?php page_footer();

} elseif ($page === 'admin_settings') {
    $u=require_user($pdo,['system_admin']);$community=setting($pdo,'community_name','Garden Grove Village');$registration=setting($pdo,'allow_registration','1');$uploadMb=setting($pdo,'max_upload_mb','5');page_header('System settings',$u,'admin_settings');title_block('System administration','System settings',''); ?>
    <section class="plain-section"><form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="settings_save"><div class="form-layout"><div class="form-group full"><label for="community_name">Community name</label><input class="form-control" id="community_name" name="community_name" maxlength="150" required value="<?= h($community) ?>"></div><div class="form-group"><label for="allow_registration">Homeowner registration</label><select class="form-control" id="allow_registration" name="allow_registration"><option value="1" <?= $registration==='1'?'selected':'' ?>>Enabled</option><option value="0" <?= $registration==='0'?'selected':'' ?>>Disabled</option></select></div><div class="form-group"><label for="max_upload_mb">Maximum image upload size</label><select class="form-control" id="max_upload_mb" name="max_upload_mb"><?php foreach(['2','5','10'] as $size): ?><option value="<?= $size ?>" <?= $uploadMb===$size?'selected':'' ?>><?= $size ?> MB</option><?php endforeach; ?></select></div></div><div class="form-actions"><button class="button">Save settings</button></div></form></section>
    <?php page_footer();

} else {
    http_response_code(404);page_header('Page not found',current_user());echo '<section class="plain-empty"><strong>Page not found</strong><a href="'.h(app_url()).'">Return to GroveConnect</a></section>';page_footer();
}
