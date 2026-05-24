<?php
// ─── Environment setup ───────────────────────────────────────────────────────
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    foreach (parse_ini_file($envFile) as $k => $v) {
        $_ENV[$k] = $v;
        putenv("$k=$v");
    }
}
$APP_ENV = $_ENV['APP_ENV'] ?? 'production';
$IS_DEV  = ($APP_ENV === 'local' || $APP_ENV === 'development');

if ($IS_DEV) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/storage/logs/error.log');
}

session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);
session_start();
require __DIR__ . '/config/database.php';
require __DIR__ . '/config/helpers.php';
ensure_verse_schema();

$path   = trim(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),'/');
$base   = trim(dirname($_SERVER['SCRIPT_NAME']),'/');
if ($base && str_starts_with($path,$base)) $path = trim(substr($path,strlen($base)),'/');
$method = $_SERVER['REQUEST_METHOD'];

function seed_user_session(array $u): void {
    $_SESSION['user'] = [
        'id'             => $u['id'],
        'username'       => $u['username'],
        'email'          => $u['email'],
        'role'           => $u['role'],
        'avatar_url'     => $u['avatar_url'] ?? '',
        'accepted_terms' => !empty($u['accepted_terms_at']),
        'email_verified' => !empty($u['email_verified_at']),
        'email_promotions_opt_out' => !empty($u['email_promotions_opt_out'] ?? 0),
    ];
}

function render_500(): never {
    global $IS_DEV;
    http_response_code(500);
    if ($IS_DEV) {
        // let the exception bubble to the catch block for full trace
        throw new RuntimeException("render_500 called");
    }
    echo '<!doctype html><html><head><meta charset="utf-8"><title>Error · Verse</title><style>body{font-family:Georgia,serif;background:#f7f4ee;color:#3d3f38;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}div{text-align:center;max-width:400px;padding:40px}</style></head><body><div><h1 style="font-size:28px">Something went wrong.</h1><p>Please try again later.</p><a href="/" style="color:#77756f">Go home</a></div></body></html>';
    exit;
}

try {

/* ── Logout ──────────────────────────────────────────────────────────────── */
if ($path === 'logout') {
    verify_csrf();
    session_destroy();
    redirect('');
}

/* ── Terms accept ────────────────────────────────────────────────────────── */
if ($path === 'api/accept-terms' && $method === 'POST') {
    verify_csrf();
    $u = current_user();
    if ($u) { db()->prepare('UPDATE users SET accepted_terms_at=NOW() WHERE id=?')->execute([$u['id']]); $_SESSION['user']['accepted_terms'] = true; }
    json_out(['ok'=>true]);
}

/* ── Email verification ──────────────────────────────────────────────────── */
if ($path === 'verify-email') {
    $token = trim($_GET['token'] ?? '');
    if ($token) {
        $st = db()->prepare('SELECT * FROM users WHERE email_verify_token=?');
        $st->execute([$token]); $u = $st->fetch();
        if ($u) {
            db()->prepare('UPDATE users SET email_verified_at=NOW(),email_verify_token=NULL WHERE id=?')->execute([$u['id']]);
            // Refresh session if logged in
            if (current_user() && current_user()['id'] == $u['id']) {
                $fresh = db()->prepare('SELECT * FROM users WHERE id=?'); $fresh->execute([$u['id']]);
                seed_user_session($fresh->fetch());
            }
            render('auth', ['title'=>'Email Verified · Verse','active'=>'','mode'=>'verified','error'=>'']);
        } else {
            render('auth', ['title'=>'Verse','active'=>'','mode'=>'verify_failed','error'=>'Invalid or expired verification link.']);
        }
    } else { redirect('login'); }
    return;
}

/* ── Resend verification email ──────────────────────────────────────────── */
if ($path === 'api/verify/resend' && $method === 'POST') {
    require_login();
    verify_csrf();
    $u = current_user();
    if ($u['email_verified']) json_out(['success'=>false,'message'=>'Email already verified.']);
    if (!rate_limit('verify_resend_'.$u['id'], 3, 3600)) json_out(['success'=>false,'message'=>'Too many requests. Try again later.']);
    $st = db()->prepare('SELECT * FROM users WHERE id=?'); $st->execute([$u['id']]); $row = $st->fetch();
    if ($row) {
        $token = bin2hex(random_bytes(32));
        db()->prepare('UPDATE users SET email_verify_token=? WHERE id=?')->execute([$token, $u['id']]);
        send_verification_email($row, $token);
    }
    json_out(['success'=>true,'message'=>'Verification email sent.']);
}

/* ── Auth ────────────────────────────────────────────────────────────────── */
if ($path === 'verify-required') {
    $u = current_user();
    render('auth', ['title'=>'Verify Email - Verse','active'=>'','mode'=>'verify_required','error'=>'','email'=>$u['email'] ?? '']);
    return;
}

if ($path === 'forgot-password') {
    $notice = '';
    $error = '';
    if ($method === 'POST') {
        verify_csrf();
        $email = strtolower(trim($_POST['email'] ?? ''));
        $emailError = null;
        if ($email !== '' && validate_user_email($email, $emailError)) {
            $st = db()->prepare('SELECT * FROM users WHERE email=?');
            $st->execute([$email]);
            $u = $st->fetch();
            if ($u) {
                $rawToken = bin2hex(random_bytes(32));
                db()->prepare('UPDATE users SET password_reset_token=?,password_reset_expires_at=DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id=?')
                    ->execute([hash('sha256', $rawToken), $u['id']]);
                send_password_reset_email($u, $rawToken);
            }
        }
        $notice = 'If that email is connected to a Verse account, a reset link will be sent shortly.';
    }
    render('auth', ['title'=>'Forgot Password - Verse','active'=>'','mode'=>'forgot','error'=>$error,'notice'=>$notice]);
    return;
}

if ($path === 'reset-password') {
    $token = trim($_GET['token'] ?? $_POST['token'] ?? '');
    $tokenHash = $token ? hash('sha256', $token) : '';
    $error = '';
    $u = null;
    if ($tokenHash) {
        $st = db()->prepare('SELECT * FROM users WHERE password_reset_token=? AND password_reset_expires_at > NOW()');
        $st->execute([$tokenHash]);
        $u = $st->fetch();
    }
    $valid = (bool)$u;
    if ($method === 'POST') {
        verify_csrf();
        $pw = $_POST['password'] ?? '';
        $pw2 = $_POST['password_confirm'] ?? '';
        if (!$valid) {
            $error = 'This reset link is invalid or expired.';
        } elseif (strlen($pw) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($pw !== $pw2) {
            $error = 'Passwords do not match.';
        } else {
            $hash = password_hash($pw, PASSWORD_BCRYPT, ['cost'=>12]);
            db()->prepare('UPDATE users SET password=?,password_reset_token=NULL,password_reset_expires_at=NULL WHERE id=?')->execute([$hash, $u['id']]);
            audit_log((int)$u['id'], 'password_reset', 'user', (int)$u['id'], ['email'=>$u['email']], 'Password reset completed.');
            render('auth', ['title'=>'Password Updated - Verse','active'=>'','mode'=>'reset_done','error'=>'']);
            return;
        }
    }
    render('auth', ['title'=>'Reset Password - Verse','active'=>'','mode'=>'reset','error'=>$error,'token'=>$token,'valid'=>$valid]);
    return;
}

if ($path === 'unsubscribe') {
    $token = trim($_GET['token'] ?? '');
    if ($token) {
        $st = db()->prepare('SELECT id FROM users WHERE unsubscribe_token=?');
        $st->execute([$token]);
        $uid = $st->fetchColumn();
        if ($uid) db()->prepare('UPDATE users SET email_promotions_opt_out=1 WHERE id=?')->execute([$uid]);
    }
    render('auth', ['title'=>'Unsubscribed - Verse','active'=>'','mode'=>'unsubscribed','error'=>'']);
    return;
}

if ($path === 'login' || $path === 'register') {
    $error = '';
    if ($method === 'POST') {
        verify_csrf();
        if ($path === 'register') {
            $un  = trim($_POST['username'] ?? '');
            $em  = strtolower(trim($_POST['email'] ?? ''));
            $pw  = $_POST['password'] ?? '';
            $emailError = null;
            if (strlen($un) < 2 || strlen($un) > 40 || !preg_match('/^[a-zA-Z0-9_.-]+$/', $un)) {
                $error = 'Username must be 2–40 characters (letters, numbers, _ . - only).';
            } elseif (!validate_user_email($em, $emailError)) {
                $error = $emailError ?: 'Invalid email address.';
            } elseif (strlen($pw) < 8) {
                $error = 'Password must be at least 8 characters.';
            } elseif (captcha_enabled() && !verify_captcha()) {
                $error = 'CAPTCHA verification failed. Please try again.';
            } else {
                // MX check for email domain
                $domain = substr($em, strpos($em, '@') + 1);
                if (false) {
                    $error = 'Email domain does not appear to be valid.';
                } else {
                    try {
                        $hash  = password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]);
                        $token = bin2hex(random_bytes(32));
                        db()->prepare('INSERT INTO users(username,email,password,email_verify_token,unsubscribe_token) VALUES(?,?,?,?,?)')->execute([trim($un),$em,$hash,$token,bin2hex(random_bytes(24))]);
                        $u = db()->query('SELECT * FROM users WHERE id=LAST_INSERT_ID()')->fetch();
                        session_regenerate_id(true);
                        seed_user_session($u);
                        // In local dev, skip email; in production show "check email" page
                        if ($IS_DEV) {
                            // Auto-verify in dev
                            db()->prepare('UPDATE users SET email_verified_at=NOW(),email_verify_token=NULL WHERE id=?')->execute([$u['id']]);
                            $_SESSION['user']['email_verified'] = true;
                        } else {
                            send_verification_email($u, $token);
                        }
                        record_activity('register', (int)$u['id']);
                        redirect($IS_DEV ? '' : 'verify-required');
                    } catch (PDOException $ex) {
                        $error = str_contains($ex->getMessage(),'username') ? 'Username already taken.' : 'Email already registered.';
                    }
                }
            }
        } else {
            if (captcha_enabled() && !verify_captcha()) {
                $error = 'CAPTCHA verification failed.';
            } else {
                $st = db()->prepare('SELECT * FROM users WHERE email=?');
                $st->execute([strtolower(trim($_POST['email'] ?? ''))]); $u = $st->fetch();
                if ($u && !$u['suspended'] && password_verify($_POST['password'] ?? '', $u['password'])) {
                    session_regenerate_id(true);
                    seed_user_session($u);
                    record_activity('login', (int)$u['id']);
                    redirect('');
                }
                $error = 'Invalid email or password.';
            }
        }
    }
    render('auth', ['title'=>'Verse','active'=>'','mode'=>$path,'error'=>$error]);
    return;
}

/* ── API (all require login) ─────────────────────────────────────────────── */
if (str_starts_with($path, 'api/')) {
    require_login();
    $uid = current_user()['id'];

    /* Like / Unlike */
    if ($path === 'api/like') {
        verify_csrf();
        $pid = (int)($_POST['poem_id'] ?? 0);
        $st  = db()->prepare('SELECT id FROM likes WHERE poem_id=? AND user_id=?');
        $st->execute([$pid,$uid]);
        if ($st->fetch()) {
            db()->prepare('DELETE FROM likes WHERE poem_id=? AND user_id=?')->execute([$pid,$uid]);
            db()->prepare('UPDATE poems SET like_count=GREATEST(like_count-1,0) WHERE id=?')->execute([$pid]);
            $liked = false;
        } else {
            db()->prepare('INSERT IGNORE INTO likes(poem_id,user_id) VALUES(?,?)')->execute([$pid,$uid]);
            db()->prepare('UPDATE poems SET like_count=like_count+1 WHERE id=?')->execute([$pid]);
            $o = db()->prepare('SELECT user_id,title FROM poems WHERE id=?'); $o->execute([$pid]); $o=$o->fetch();
            if ($o) notif($o['user_id'],$uid,'like',$pid,'liked your poem "'.$o['title'].'"');
            $liked = true;
        }
        $c = db()->prepare('SELECT like_count FROM poems WHERE id=?'); $c->execute([$pid]);
        record_activity('like');
        json_out(['liked'=>$liked,'count'=>(int)$c->fetchColumn()]);
    }

    /* Bookmark */
    if ($path === 'api/bookmark') {
        verify_csrf();
        $pid = (int)($_POST['poem_id'] ?? 0);
        $st  = db()->prepare('SELECT id FROM bookmarks WHERE poem_id=? AND user_id=?');
        $st->execute([$pid,$uid]);
        if ($st->fetch()) {
            db()->prepare('DELETE FROM bookmarks WHERE poem_id=? AND user_id=?')->execute([$pid,$uid]);
            record_activity('bookmark');
            json_out(['saved'=>false]);
        } else {
            db()->prepare('INSERT IGNORE INTO bookmarks(poem_id,user_id) VALUES(?,?)')->execute([$pid,$uid]);
            record_activity('bookmark');
            json_out(['saved'=>true]);
        }
    }

    /* Reveal Author — reads counted HERE, not on page load */
    if ($path === 'api/reveal-author') {
        verify_csrf();
        $pid = (int)($_POST['poem_id'] ?? 0);
        if (!$pid) json_out(['error'=>'Invalid poem']);
        $st  = db()->prepare('SELECT p.*,u.username,u.avatar_url FROM poems p JOIN users u ON u.id=p.user_id WHERE p.id=?');
        $st->execute([$pid]); $p = $st->fetch();
        if (!$p) json_out(['error'=>'Not found']);
        // Count read only once per user/session, never for owner
        if ($p['user_id'] != $uid) {
            $sesHash = hash('sha256', 'u'.$uid.'_'.$pid);
            $ins = db()->prepare('INSERT IGNORE INTO poem_reads(poem_id,user_id,session_hash) VALUES(?,?,?)');
            $ins->execute([$pid,$uid,$sesHash]);
            if ($ins->rowCount()) {
                db()->prepare('UPDATE poems SET read_count=read_count+1 WHERE id=?')->execute([$pid]);
            }
        }
        // Log blind reveal (deduplicated per session)
        $revHash = hash('sha256', 'rev_'.$uid.'_'.$pid);
        $ri = db()->prepare('INSERT IGNORE INTO blind_read_events(poem_id,session_id,revealed) VALUES(?,?,1)');
        $ri->execute([$pid, $revHash]);
        if ($ri->rowCount()) {
            db()->prepare('UPDATE poems SET blind_reveals=blind_reveals+1 WHERE id=?')->execute([$pid]);
        }
        // Return fresh read count
        $rc = db()->prepare('SELECT read_count FROM poems WHERE id=?'); $rc->execute([$pid]);
        $reads = (int)$rc->fetchColumn();
        json_out([
            'author_name' => $p['username'],
            'profile_url' => url('profile/'.$p['user_id']),
            'avatar_url'  => $p['avatar_url'] ?: url('assets/img/avatar.svg'),
            'reads'       => $reads,
        ]);
    }

    /* Follow / Unfollow */
    if ($path === 'api/follow') {
        verify_csrf();
        $tid = (int)($_POST['target_id'] ?? 0);
        if (!$tid || $tid === $uid) json_out(['error'=>'Invalid']);
        // Check target not suspended
        $tu = db()->prepare('SELECT suspended FROM users WHERE id=?'); $tu->execute([$tid]); $tu=$tu->fetch();
        if (!$tu || $tu['suspended']) json_out(['error'=>'User not available.']);
        $st = db()->prepare('SELECT 1 FROM follows WHERE follower_id=? AND following_id=?');
        $st->execute([$uid,$tid]);
        if ($st->fetch()) {
            db()->prepare('DELETE FROM follows WHERE follower_id=? AND following_id=?')->execute([$uid,$tid]);
            db()->prepare('UPDATE users SET followers=GREATEST(followers-1,0) WHERE id=?')->execute([$tid]);
            db()->prepare('UPDATE users SET following=GREATEST(following-1,0) WHERE id=?')->execute([$uid]);
            record_activity('follow');
            json_out(['following'=>false,'target_id'=>$tid] + follower_counts($tid,$uid));
        } else {
            if (!rate_limit('follow_'.$uid,20,3600)) json_out(['error'=>'Rate limit reached.']);
            db()->prepare('INSERT IGNORE INTO follows(follower_id,following_id) VALUES(?,?)')->execute([$uid,$tid]);
            db()->prepare('UPDATE users SET followers=followers+1 WHERE id=?')->execute([$tid]);
            db()->prepare('UPDATE users SET following=following+1 WHERE id=?')->execute([$uid]);
            notif($tid,$uid,'follow',null,'started following you');
            record_activity('follow');
            json_out(['following'=>true,'target_id'=>$tid] + follower_counts($tid,$uid));
        }
    }

    /* Contribute fused line */
    if ($path === 'api/contribute') {
        verify_csrf();
        if (!rate_limit('contribute_'.$uid,5,3600)) json_out(['success'=>false,'message'=>'Too many submissions. Try again later.']);
        $pid  = (int)($_POST['poem_id'] ?? 0);
        $line = trim($_POST['line'] ?? '');
        if ($line === '' || strlen($line) > 600) json_out(['success'=>false,'message'=>'Line must be 1–600 characters.']);
        $st = db()->prepare('SELECT * FROM poems WHERE id=?'); $st->execute([$pid]); $p=$st->fetch();
        if (!$p || $p['user_id'] == $uid) json_out(['success'=>false,'message'=>'You cannot contribute to your own poem.']);
        if (!$p['collab_open'] || $p['is_complete']) json_out(['success'=>false,'message'=>'This poem is no longer accepting contributions.']);
        $ex = db()->prepare('SELECT id FROM collaborations WHERE poem_id=?'); $ex->execute([$pid]);
        if ($ex->fetch()) json_out(['success'=>false,'message'=>'This poem already has a pending line.']);
        db()->beginTransaction();
        db()->prepare('INSERT INTO collaborations(poem_id,contributor_id,line,status) VALUES(?,?,?,?)')->execute([$pid,$uid,$line,'pending']);
        db()->prepare('UPDATE poems SET collab_open=0 WHERE id=?')->execute([$pid]);
        notif($p['user_id'],$uid,'collaboration',$pid,'submitted a fused line for "'.$p['title'].'" — awaiting your approval');
        db()->commit();
        json_out(['success'=>true,'message'=>'Your line was submitted. The poet will review it.']);
    }

    /* Collab approve/reject */
    if ($path === 'api/collab/approve' || $path === 'api/collab/reject') {
        verify_csrf();
        $cid    = (int)($_POST['collab_id'] ?? 0);
        $action = $path === 'api/collab/approve' ? 'approved' : 'rejected';
        $st     = db()->prepare('SELECT c.*,p.user_id AS poem_owner FROM collaborations c JOIN poems p ON p.id=c.poem_id WHERE c.id=?');
        $st->execute([$cid]); $c=$st->fetch();
        if (!$c || $c['poem_owner'] != $uid) json_out(['success'=>false,'message'=>'Not allowed.']);
        db()->prepare('UPDATE collaborations SET status=? WHERE id=?')->execute([$action,$cid]);
        if ($action === 'approved') {
            db()->prepare('UPDATE poems SET is_complete=1,collab_open=0 WHERE id=?')->execute([$c['poem_id']]);
            notif($c['contributor_id'],$uid,'collab_approved',$c['poem_id'],'approved your fused line');
        } else {
            db()->prepare('UPDATE poems SET is_complete=0,collab_open=1 WHERE id=?')->execute([$c['poem_id']]);
            notif($c['contributor_id'],$uid,'collab_rejected',$c['poem_id'],'reviewed your fused line — the poem is open again');
        }
        json_out(['success'=>true,'status'=>$action]);
    }

    /* Edit collab line */
    if ($path === 'api/collab/update') {
        verify_csrf();
        $cid  = (int)($_POST['collab_id'] ?? 0);
        $line = trim($_POST['line'] ?? '');
        if ($line === '' || strlen($line) > 600) json_out(['success'=>false,'message'=>'Line must be 1–600 characters.']);
        $st = db()->prepare('SELECT c.*,p.user_id AS poem_owner FROM collaborations c JOIN poems p ON p.id=c.poem_id WHERE c.id=?');
        $st->execute([$cid]); $c=$st->fetch();
        if (!$c) json_out(['success'=>false,'message'=>'Not found.']);
        if ($c['contributor_id'] != $uid && !is_creator()) json_out(['success'=>false,'message'=>'Not allowed.']);
        $newStatus = ($c['status'] === 'approved') ? 'pending' : $c['status'];
        db()->prepare('UPDATE collaborations SET line=?,status=? WHERE id=?')->execute([$line,$newStatus,$cid]);
        if ($newStatus === 'pending' && $c['status'] === 'approved') {
            db()->prepare('UPDATE poems SET is_complete=0 WHERE id=?')->execute([$c['poem_id']]);
        }
        json_out(['success'=>true,'message'=>'Line updated.']);
    }

    /* Add comment */
    if ($path === 'api/comment') {
        verify_csrf();
        if (!rate_limit('comment_'.$uid,15,3600)) {
            $wait = comment_cooldown_remaining($uid);
            json_out(['success'=>false,'message'=>'Try again in '.$wait.'.']);
        }
        $pid    = (int)($_POST['poem_id'] ?? 0);
        $body   = trim($_POST['body'] ?? '');
        $parent = (int)($_POST['parent_id'] ?? 0) ?: null;
        if ($body === '' || strlen($body) > 600) json_out(['success'=>false,'message'=>'Comment must be 1–600 characters.']);
        $p = db()->prepare('SELECT user_id,title FROM poems WHERE id=?'); $p->execute([$pid]); $p=$p->fetch();
        if (!$p) json_out(['success'=>false,'message'=>'Poem not found.']);
        // Reply authorization: only poem owner or creator can reply
        if ($parent) {
            if ($p['user_id'] != $uid && !is_creator()) {
                json_out(['success'=>false,'message'=>'Only the poem owner can reply to comments.']);
            }
        }
        db()->prepare('INSERT INTO comments(poem_id,user_id,parent_id,body) VALUES(?,?,?,?)')->execute([$pid,$uid,$parent,$body]);
        $cid2 = db()->lastInsertId();
        // Recalculate accurate count
        $cnt = db()->prepare('SELECT COUNT(*) FROM comments WHERE poem_id=? AND parent_id IS NULL'); $cnt->execute([$pid]);
        $newCount = (int)$cnt->fetchColumn();
        db()->prepare('UPDATE poems SET comment_count=? WHERE id=?')->execute([$newCount,$pid]);
        if ($parent) {
            $par = db()->prepare('SELECT user_id FROM comments WHERE id=?'); $par->execute([$parent]); $par=$par->fetch();
            if ($par && $par['user_id'] != $uid) notif($par['user_id'],$uid,'reply',$pid,'replied to your comment');
        } else {
            notif($p['user_id'],$uid,'comment',$pid,'commented on your poem "'.$p['title'].'"');
        }
        // Notify followers of the commenter that they commented
        $cu = current_user();
        $fst = db()->prepare('SELECT follower_id FROM follows WHERE following_id=? AND follower_id NOT IN (?,?)');
        $fst->execute([$uid, $uid, $p['user_id']]);
        foreach ($fst->fetchAll() as $f) {
            notif((int)$f['follower_id'], $uid, 'followed_writer_comment', $pid, $cu['username'] . ' commented on "' . $p['title'] . '"');
        }
        record_activity('comment');
        json_out(['success'=>true,'count'=>$newCount,'comment'=>['id'=>$cid2,'body'=>$body,'username'=>$cu['username'],'avatar_url'=>$cu['avatar_url']?:url('assets/img/avatar.svg'),'created_at'=>'just now','parent_id'=>$parent]]);
    }

    /* Delete comment */
    if ($path === 'api/comment/delete') {
        verify_csrf();
        $cid3 = (int)($_POST['comment_id'] ?? 0);
        $st   = db()->prepare('SELECT c.*,p.user_id AS poem_owner FROM comments c JOIN poems p ON p.id=c.poem_id WHERE c.id=?');
        $st->execute([$cid3]); $cm=$st->fetch();
        if (!$cm) json_out(['success'=>false]);
        if ($cm['user_id'] != $uid && !is_creator()) json_out(['success'=>false,'message'=>'Not allowed.']);
        delete_comment_with_audit($cid3, $uid, is_creator() ? 'Creator removed comment.' : 'Author removed own comment.');
        // Recalculate accurate count
        $cnt = db()->prepare('SELECT COUNT(*) FROM comments WHERE poem_id=? AND parent_id IS NULL'); $cnt->execute([$cm['poem_id']]);
        $newCount = (int)$cnt->fetchColumn();
        db()->prepare('UPDATE poems SET comment_count=? WHERE id=?')->execute([$newCount,$cm['poem_id']]);
        json_out(['success'=>true,'count'=>$newCount]);
    }

    /* Report */
    if ($path === 'api/report') {
        verify_csrf();
        if (!rate_limit('report_'.$uid,5,3600)) json_out(['success'=>false,'message'=>'Too many reports submitted.']);
        $pid    = (int)($_POST['poem_id'] ?? 0);
        $cid    = (int)($_POST['comment_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? 'Inappropriate content');
        if ($cid) {
            $st = db()->prepare('SELECT c.*,p.id AS poem_id,p.title,p.user_id AS poem_owner FROM comments c JOIN poems p ON p.id=c.poem_id WHERE c.id=?');
            $st->execute([$cid]);
            $cm = $st->fetch();
            if (!$cm) json_out(['success'=>false,'message'=>'Comment not found.']);
            if ((int)$cm['user_id'] === $uid) json_out(['success'=>false,'message'=>'You cannot report your own comment.']);
            db()->prepare('INSERT INTO reports(poem_id,comment_id,reporter_id,reported_user_id,reason,report_type,comment_snapshot,status) VALUES(?,?,?,?,?,?,?,?)')
                ->execute([$cm['poem_id'],$cid,$uid,$cm['user_id'],$reason,'comment',$cm['body'],'pending']);
            json_out(['success'=>true,'message'=>'Comment flagged for creator review.']);
        }
        db()->prepare('INSERT INTO reports(poem_id,reporter_id,reason,report_type,status) VALUES(?,?,?,?,?)')->execute([$pid,$uid,$reason,'poem','pending']);
        json_out(['success'=>true,'message'=>'Report submitted.']);
    }

    /* Mark notifications read */
    if ($path === 'api/notifications/read') {
        verify_csrf();
        db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]);
        json_out(['success'=>true]);
    }

    /* Publish a draft */
    if ($path === 'api/draft/publish') {
        verify_csrf();
        $pid = (int)($_POST['poem_id'] ?? 0);
        $st  = db()->prepare('SELECT * FROM poems WHERE id=? AND user_id=? AND status="draft"');
        $st->execute([$pid,$uid]); $p=$st->fetch();
        if (!$p) json_out(['success'=>false,'message'=>'Draft not found.']);
        $review = originality_review($p['body'], $uid, null);
        if ($review['status'] === 'needs_confirmation') {
            json_out(['success'=>false,'message'=>'Open this draft in the editor and confirm it is your original work before publishing.']);
        }
        db()->prepare('UPDATE poems SET status="published",originality_status=?,originality_score=?,originality_notes=?,updated_at=NOW() WHERE id=?')
            ->execute([$review['status'],(int)$review['score'],implode("\n",$review['notes']),$pid]);
        record_activity('write');
        if ($review['status'] !== 'pending_review') notify_followers_new_poem($uid, $pid, $p['title'] ?: 'Untitled Poem');
        json_out(['success'=>true,'url'=>url('poem/'.$pid)]);
    }

    /* Media validation */
    if ($path === 'api/media/validate') {
        verify_csrf();
        $url  = trim($_POST['url'] ?? '');
        $type = trim($_POST['type'] ?? 'image');
        if (!$url) json_out(['ok'=>false,'message'=>'No URL provided.']);
        if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
            json_out(['ok'=>false,'message'=>'Not a valid URL.']);
        }
        if (preg_match('#google\.com/url|goo\.gl|google\.com/search|google\.com/imgres#i', $url)) {
            json_out(['ok'=>false,'message'=>'This is a Google redirect link, not a direct image. Open the image in a new tab and copy the image address (ending in .jpg, .png, .webp, etc.).']);
        }
        // For images, check the URL looks like an image
        if ($type === 'image') {
            $path_part = strtolower(parse_url($url, PHP_URL_PATH) ?? '');
            $looks_like_image = preg_match('/\.(jpg|jpeg|png|webp|gif|avif|svg)(\?.*)?$/', $path_part);
            if (!$looks_like_image) {
                json_out(['ok'=>false,'message'=>'This does not appear to be a direct image link. Use a URL ending in .jpg, .png, .webp, or similar.']);
            }
        }
        json_out(['ok'=>true,'kind'=>$type,'url'=>$url,'message'=>'Link looks valid. It will be verified when displayed.']);
    }

    /* Send message */
    if ($path === 'api/message/send') {
        verify_csrf();
        if (!rate_limit('msg_'.$uid,30,3600)) json_out(['success'=>false,'message'=>'Slow down.']);
        $rid  = (int)($_POST['receiver_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        if ($rid === $uid || !$rid) json_out(['success'=>false,'message'=>'Invalid recipient.']);
        if ($body === '' || strlen($body) > 2000) json_out(['success'=>false,'message'=>'Message must be 1–2000 characters.']);
        // Prevent messaging suspended users
        $ru = db()->prepare('SELECT suspended FROM users WHERE id=?'); $ru->execute([$rid]); $ru=$ru->fetch();
        if (!$ru || $ru['suspended']) json_out(['success'=>false,'message'=>'Cannot message this user.']);
        db()->prepare('INSERT INTO messages(sender_id,receiver_id,body) VALUES(?,?,?)')->execute([$uid,$rid,$body]);
        $mid = db()->lastInsertId();
        record_activity('message');
        json_out(['success'=>true,'message'=>['id'=>$mid,'body'=>$body,'created_at'=>'just now']]);
    }

    /* Mark messages read */
    if ($path === 'api/messages/read') {
        verify_csrf();
        $rid = (int)($_POST['other_id'] ?? 0);
        db()->prepare('UPDATE messages SET is_read=1 WHERE receiver_id=? AND sender_id=?')->execute([$uid,$rid]);
        json_out(['success'=>true]);
    }

    http_response_code(404); json_out(['error'=>'Unknown endpoint']);
}

/* ── Home / Explore ──────────────────────────────────────────────────────── */
if ($path === '' || $path === 'home' || $path === 'explore') {
    $sort    = $_GET['sort'] ?? 'for-you';
    $q       = trim($_GET['q'] ?? '');
    $mood_f  = trim($_GET['mood'] ?? '');
    $page    = max(1,(int)($_GET['page'] ?? 1));
    $limit   = 20; $offset = ($page-1)*$limit;
    $where   = 'p.status="published"' . public_originality_clause();
    $params  = [];
    if ($mood_f) { $where .= ' AND p.mood=?'; $params[] = $mood_f; }
    if ($q !== '') {
        $like   = '%'.$q.'%';
        $where .= ' AND (p.title LIKE ? OR p.body LIKE ? OR u.username LIKE ?)';
        $params = array_merge($params, [$like,$like,$like]);
    }
    // Fixed sort: Newest shows today first, Most Loved prioritises 100+ likes
    $order = match($sort) {
        'most-loved' => '(p.like_count >= 100) DESC, p.like_count DESC, p.created_at DESC',
        'newest'     => 'DATE(p.created_at) = CURDATE() DESC, p.created_at DESC',
        default      => 'p.created_at DESC',
    };
    $poems = get_poems($where,$params,$order,$limit,$offset);
    $total = get_poems_count($where,$params);
    if (current_user()) record_activity('feed_open');
    render('home',['title'=>'Verse','active'=>($path==='explore'?'explore':'home'),
        'poems'=>$poems,'sort'=>$sort,'q'=>$q,'mood_filter'=>$mood_f,
        'page'=>$page,'total'=>$total,'limit'=>$limit]);
    return;
}

/* ── Write ───────────────────────────────────────────────────────────────── */
if ($path === 'write') {
    require_login();
    $_SESSION['poem_started_at'] = time();
    render('write',['title'=>'Write · Verse','active'=>'write','started_at'=>$_SESSION['poem_started_at']]);
    return;
}

/* ── Publish poem ────────────────────────────────────────────────────────── */
if ($path === 'poems' && $method === 'POST') {
    require_login(); verify_csrf();
    if (!rate_limit('publish_'.current_user()['id'],10,3600))
        { render('write',['title'=>'Write · Verse','active'=>'write','error'=>'Publishing too fast. Wait a moment.']); return; }
    $uid        = current_user()['id'];
    $title      = trim($_POST['title'] ?? '') ?: 'Untitled Poem';
    $body       = trim($_POST['body'] ?? '');
    $mood       = trim($_POST['mood'] ?? 'silence');
    if ($mood === '' || $mood === 'custom') $mood = 'silence';
    $cml        = trim($_POST['custom_mood_label'] ?? '');
    $cmc        = $_POST['custom_mood_color'] ?? null;
    $rawImg     = trim($_POST['custom_mood_image_url'] ?? '');
    $cmimg      = validate_image_url($rawImg); if ($cmimg === '__google_redirect__') $cmimg = '';
    $audioUrl   = trim($_POST['audio_url'] ?? '');
    if ($audioUrl && !preg_match('#^https?://#i',$audioUrl)) $audioUrl = '';
    $audioType  = detect_audio_type($audioUrl);
    $status     = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $unfinished = isset($_POST['unfinished']);
    $letter     = trim($_POST['archive_letter'] ?? '');
    $align      = $_POST['text_alignment'] ?? 'left';
    if (!in_array($align, ['left','center','right','justify'], true)) $align = 'left';
    if (strlen($body) < 5) { render('write',['title'=>'Write · Verse','active'=>'write','error'=>'Poem body is too short.']); return; }
    $startedAt = (int)($_POST['started_at'] ?? ($_SESSION['poem_started_at'] ?? 0));
    $review = $status === 'published' ? originality_review($body, $uid, $startedAt ?: null) : ['score'=>0,'status'=>'clear','notes'=>['Drafts are not reviewed until publishing.']];
    if ($status === 'published' && $review['status'] === 'needs_confirmation' && empty($_POST['originality_confirmed'])) {
        render('write',[
            'title'=>'Write - Verse',
            'active'=>'write',
            'poem'=>$_POST,
            'started_at'=>$startedAt ?: time(),
            'originality_warning'=>'This poem looks unusually polished or non-original. Verse is built for personal writing. Please revise or confirm that this is your own original work.',
            'originality_notes'=>$review['notes'],
        ]);
        return;
    }
    $origStatus = $review['status'];
    $st = db()->prepare('INSERT INTO poems(user_id,title,body,mood,custom_mood_label,custom_mood_color,custom_mood_image_url,audio_type,audio_url,status,is_complete,collab_open,text_alignment,originality_status,originality_score,originality_notes) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $st->execute([$uid,$title,$body,$mood,$cml,$cmc?:null,$cmimg?:null,$audioType,$audioUrl,$status,$unfinished?0:1,$unfinished?1:0,$align,$origStatus,(int)$review['score'],implode("\n",$review['notes'])]);
    $pid = db()->lastInsertId();
    if ($letter !== '') db()->prepare('INSERT INTO archive_letters(poem_id,letter_body) VALUES(?,?)')->execute([$pid,$letter]);
    record_activity('write');
    if ($status === 'published' && !in_array($origStatus, ['pending_review','rejected'], true)) notify_followers_new_poem($uid, (int)$pid, $title);
    redirect($status === 'draft' ? 'me' : 'poem/'.$pid);
}

/* ── Edit poem ───────────────────────────────────────────────────────────── */
if (preg_match('#^poem/(\d+)/edit$#',$path,$m)) {
    require_login();
    $id = (int)$m[1];
    $st = db()->prepare('SELECT * FROM poems WHERE id=?'); $st->execute([$id]); $poem=$st->fetch();
    if (!$poem) { http_response_code(404); render('404',['title'=>'404 · Verse','active'=>'']); return; }
    if ($poem['user_id'] != current_user()['id'] && !is_creator()) { http_response_code(403); exit('Forbidden'); }
    $ls = db()->prepare('SELECT * FROM archive_letters WHERE poem_id=?'); $ls->execute([$id]);
    render('write',['title'=>'Edit · Verse','active'=>'write','poem'=>$poem,'letter'=>$ls->fetch()]); return;
}

/* ── Update poem ─────────────────────────────────────────────────────────── */
if (preg_match('#^poem/(\d+)/update$#',$path,$m) && $method === 'POST') {
    require_login(); verify_csrf();
    $id = (int)$m[1];
    $st = db()->prepare('SELECT * FROM poems WHERE id=?'); $st->execute([$id]); $poem=$st->fetch();
    if (!$poem || ($poem['user_id'] != current_user()['id'] && !is_creator())) { http_response_code(403); exit('Forbidden'); }
    $title     = trim($_POST['title'] ?? '') ?: 'Untitled Poem';
    $body      = trim($_POST['body'] ?? '');
    $mood      = trim($_POST['mood'] ?? $poem['mood']);
    if ($mood === '' || $mood === 'custom') $mood = $poem['mood'];
    $cml       = trim($_POST['custom_mood_label'] ?? '');
    $cmc       = $_POST['custom_mood_color'] ?? null;
    $rawImg    = trim($_POST['custom_mood_image_url'] ?? '');
    $cmimg     = validate_image_url($rawImg); if ($cmimg === '__google_redirect__') $cmimg = '';
    $audioUrl  = trim($_POST['audio_url'] ?? '');
    if ($audioUrl && !preg_match('#^https?://#i',$audioUrl)) $audioUrl = '';
    $audioType = detect_audio_type($audioUrl);
    $status    = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $align     = $_POST['text_alignment'] ?? ($poem['text_alignment'] ?? 'left');
    if (!in_array($align, ['left','center','right','justify'], true)) $align = 'left';
    $origStatus = $poem['originality_status'] ?? 'clear';
    $origScore = (int)($poem['originality_score'] ?? 0);
    $origNotes = $poem['originality_notes'] ?? '';
    if ($status === 'published' && $body !== $poem['body'] && !is_creator()) {
        $startedAt = (int)($_POST['started_at'] ?? ($_SESSION['poem_started_at'] ?? 0));
        $review = originality_review($body, current_user()['id'], $startedAt ?: null);
        if ($review['status'] === 'needs_confirmation' && empty($_POST['originality_confirmed'])) {
            $form = $_POST; $form['id'] = $id; $form['user_id'] = $poem['user_id'];
            render('write',[
                'title'=>'Edit - Verse',
                'active'=>'write',
                'poem'=>$form,
                'letter'=>['letter_body'=>trim($_POST['archive_letter'] ?? '')],
                'started_at'=>$startedAt ?: time(),
                'originality_warning'=>'This poem looks unusually polished or non-original. Verse is built for personal writing. Please revise or confirm that this is your own original work.',
                'originality_notes'=>$review['notes'],
            ]);
            return;
        }
        $origStatus = $review['status'];
        $origScore = (int)$review['score'];
        $origNotes = implode("\n", $review['notes']);
    }
    db()->prepare('UPDATE poems SET title=?,body=?,mood=?,custom_mood_label=?,custom_mood_color=?,custom_mood_image_url=?,audio_type=?,audio_url=?,status=?,text_alignment=?,originality_status=?,originality_score=?,originality_notes=?,updated_at=NOW() WHERE id=?')
         ->execute([$title,$body,$mood,$cml,$cmc?:null,$cmimg?:null,$audioType,$audioUrl,$status,$align,$origStatus,$origScore,$origNotes,$id]);
    $letter = trim($_POST['archive_letter'] ?? '');
    if ($letter !== '') {
        $ex = db()->prepare('SELECT id FROM archive_letters WHERE poem_id=?'); $ex->execute([$id]);
        if ($ex->fetch()) db()->prepare('UPDATE archive_letters SET letter_body=? WHERE poem_id=?')->execute([$letter,$id]);
        else db()->prepare('INSERT INTO archive_letters(poem_id,letter_body) VALUES(?,?)')->execute([$id,$letter]);
    }
    redirect('poem/'.$id);
}

/* ── Poem page ───────────────────────────────────────────────────────────── */
if (preg_match('#^poem/(\d+)$#',$path,$m)) {
    $id = (int)$m[1];
    $st = db()->prepare('SELECT p.*,u.username,u.avatar_url AS author_avatar FROM poems p JOIN users u ON u.id=p.user_id WHERE p.id=?');
    $st->execute([$id]); $poem=$st->fetch();
    if (!$poem) { http_response_code(404); render('404',['title'=>'404 · Verse','active'=>'']); return; }
    $cu      = current_user();
    $isOwner = $cu && $cu['id'] == $poem['user_id'];
    if (in_array($poem['originality_status'] ?? 'clear', ['pending_review','rejected'], true) && !$isOwner && !is_creator()) {
        http_response_code(404); render('404',['title'=>'404 Â· Verse','active'=>'']); return;
    }
    if ($cu) record_activity('poem_open');
    // DO NOT track reads here — reads are counted in api/reveal-author
    $ls = db()->prepare('SELECT * FROM archive_letters WHERE poem_id=?'); $ls->execute([$id]);
    $letter = $ls->fetch();
    if ($isOwner || is_creator())
        $cs = db()->prepare('SELECT c.*,u.username,u.avatar_url FROM collaborations c JOIN users u ON u.id=c.contributor_id WHERE c.poem_id=?');
    else
        $cs = db()->prepare('SELECT c.*,u.username,u.avatar_url FROM collaborations c JOIN users u ON u.id=c.contributor_id WHERE c.poem_id=? AND c.status="approved"');
    $cs->execute([$id]); $collab=$cs->fetch();
    $pendingCollab = null;
    if ($cu && !$isOwner) {
        $pc = db()->prepare('SELECT * FROM collaborations WHERE poem_id=? AND contributor_id=? AND status="pending"');
        $pc->execute([$id,$cu['id']]); $pendingCollab=$pc->fetch();
    }
    $cms = db()->prepare('SELECT c.*,u.username,u.avatar_url FROM comments c JOIN users u ON u.id=c.user_id WHERE c.poem_id=? ORDER BY c.parent_id IS NOT NULL ASC, c.created_at ASC');
    $cms->execute([$id]); $allComments=$cms->fetchAll();
    $ms = db()->prepare('SELECT default_audio_url FROM mood_settings WHERE mood_key=?'); $ms->execute([$poem['mood']]);
    $defaultAudio = $ms->fetchColumn() ?: '';
    $audio_url    = $poem['audio_url'] ?: $defaultAudio;
    $audio_type   = $poem['audio_url'] ? $poem['audio_type'] : detect_audio_type($defaultAudio);
    $audio_classified = classify_audio_url($audio_url);
    render('poem',[
        'title'         => e($poem['title']).' · Verse',
        'active'        => 'home',
        'poem'          => $poem,
        'letter'        => $letter,
        'collab'        => $collab,
        'pendingCollab' => $pendingCollab,
        'comments'      => $allComments,
        'audio_url'     => $audio_url,
        'audio_type'    => $audio_type,
        'audio_classified' => $audio_classified,
        'liked'         => is_liked($id),
        'bookmarked'    => is_bookmarked($id),
        'isOwner'       => $isOwner,
    ]); return;
}

/* ── Delete poem ─────────────────────────────────────────────────────────── */
if (preg_match('#^poem/(\d+)/delete$#',$path,$m) && $method === 'POST') {
    require_login(); verify_csrf();
    $id = (int)$m[1];
    $st = db()->prepare('SELECT user_id FROM poems WHERE id=?'); $st->execute([$id]); $p=$st->fetch();
    if (!$p || ($p['user_id'] != current_user()['id'] && !is_creator())) { http_response_code(403); exit('Forbidden'); }
    delete_poem_with_audit($id, current_user()['id'], is_creator() ? 'Creator removed poem.' : 'Author removed poem.');
    redirect(is_creator() && current_user()['id'] != $p['user_id'] ? 'creator/poems' : 'me');
}

/* ── Unfinished Room ─────────────────────────────────────────────────────── */
if ($path === 'unfinished') {
    require_login(); $uid2 = current_user()['id'];
    $open = get_poems('p.status="published" AND p.originality_status NOT IN ("pending_review","rejected") AND p.is_complete=0 AND p.collab_open=1 AND p.user_id!=? AND NOT EXISTS(SELECT 1 FROM collaborations c WHERE c.poem_id=p.id)',[$uid2]);
    $mine = db()->prepare('SELECT p.*,u.username AS author,col.line,col.id AS collab_id,col.status AS collab_status,col.created_at AS collab_date FROM collaborations col JOIN poems p ON p.id=col.poem_id JOIN users u ON u.id=p.user_id WHERE col.contributor_id=? ORDER BY col.created_at DESC');
    $mine->execute([$uid2]);
    render('unfinished',['title'=>'Unfinished Room · Verse','active'=>'unfinished','poems'=>$open,'contributions'=>$mine->fetchAll()]); return;
}

/* ── Profile ─────────────────────────────────────────────────────────────── */
if ($path === 'me') { require_login(); redirect('profile/'.current_user()['id']); }

if (preg_match('#^profile/(\d+)$#',$path,$m)) {
    $pid     = (int)$m[1];
    $st      = db()->prepare('SELECT * FROM users WHERE id=?'); $st->execute([$pid]); $profile=$st->fetch();
    if (!$profile) { http_response_code(404); render('404',['title'=>'404 · Verse','active'=>'']); return; }
    $cu      = current_user(); $isOwner = $cu && $cu['id'] == $pid;
    $poems   = get_poems('p.user_id=? AND p.status="published"' . public_originality_clause(),[$pid]);
    $drafts  = [];
    if ($isOwner) {
        $ds = db()->prepare('SELECT * FROM poems WHERE user_id=? AND status="draft" ORDER BY updated_at DESC');
        $ds->execute([$pid]); $drafts=$ds->fetchAll();
    }
    $bookmarks = [];
    if ($isOwner) {
        $bst = db()->prepare('SELECT p.*,u.username,u.avatar_url FROM bookmarks b JOIN poems p ON p.id=b.poem_id JOIN users u ON u.id=p.user_id WHERE b.user_id=? AND p.originality_status NOT IN ("pending_review","rejected") ORDER BY b.created_at DESC');
        $bst->execute([$pid]); $bookmarks=$bst->fetchAll();
    }
    $activity = [];
    if ($isOwner) {
        $ast = db()->prepare('SELECT n.*,u.username AS actor,u.avatar_url AS actor_avatar FROM notifications n JOIN users u ON u.id=n.actor_id WHERE n.user_id=? ORDER BY n.created_at DESC LIMIT 40');
        $ast->execute([$pid]); $activity=$ast->fetchAll();
        db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$pid]);
    }
    $following = $cu && !$isOwner ? is_following($pid) : false;
    $followersList = []; $followingList = [];
    if ($_GET['followers'] ?? false) {
        $fst = db()->prepare('SELECT u.id,u.username,u.avatar_url,u.bio FROM follows f JOIN users u ON u.id=f.follower_id WHERE f.following_id=? ORDER BY f.created_at DESC LIMIT 50');
        $fst->execute([$pid]); $followersList=$fst->fetchAll();
    }
    if ($_GET['following'] ?? false) {
        $fst2 = db()->prepare('SELECT u.id,u.username,u.avatar_url,u.bio FROM follows f JOIN users u ON u.id=f.following_id WHERE f.follower_id=? ORDER BY f.created_at DESC LIMIT 50');
        $fst2->execute([$pid]); $followingList=$fst2->fetchAll();
    }
    render('profile',[
        'title'         => e($profile['username']).' · Verse',
        'active'        => 'profile',
        'profile'       => $profile,
        'poems'         => $poems,
        'drafts'        => $drafts,
        'bookmarks'     => $bookmarks,
        'activity'      => $activity,
        'isOwner'       => $isOwner,
        'following'     => $following,
        'followersList' => $followersList,
        'followingList' => $followingList,
    ]); return;
}

/* ── Profile update ──────────────────────────────────────────────────────── */
if ($path === 'profile/update' && $method === 'POST') {
    require_login(); verify_csrf(); $uid2=current_user()['id'];
    $avatar = current_user()['avatar_url']; $coverImg = null;
    if (!empty($_FILES['avatar']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'],PATHINFO_EXTENSION));
        if (in_array($ext,['jpg','jpeg','png','webp','gif'])) {
            @mkdir(__DIR__.'/uploads/avatars', 0755, true);
            $name = 'uploads/avatars/'.$uid2.'_'.time().'.'.$ext;
            move_uploaded_file($_FILES['avatar']['tmp_name'],__DIR__.'/'.$name);
            $avatar = url($name);
        }
    }
    if (!empty($_FILES['cover']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['cover']['name'],PATHINFO_EXTENSION));
        if (in_array($ext,['jpg','jpeg','png','webp','gif'])) {
            @mkdir(__DIR__.'/uploads/avatars', 0755, true);
            $name = 'uploads/avatars/'.$uid2.'_cover_'.time().'.'.$ext;
            move_uploaded_file($_FILES['cover']['tmp_name'],__DIR__.'/'.$name);
            $coverImg = url($name);
        }
    }
    $coverUrlRaw = validate_image_url(trim($_POST['cover_image_url'] ?? ''));
    $coverUrl    = ($coverUrlRaw === '__google_redirect__') ? '' : $coverUrlRaw;
    if ($coverUrl && !$coverImg) $coverImg = $coverUrl;
    $un  = trim($_POST['username'] ?? current_user()['username']);
    $bio = trim($_POST['bio'] ?? '');
    $un  = (strlen($un) >= 2 && strlen($un) <= 40) ? $un : current_user()['username'];
    if ($coverImg)
        db()->prepare('UPDATE users SET username=?,bio=?,avatar_url=?,cover_image_url=? WHERE id=?')->execute([$un,$bio,$avatar,$coverImg,$uid2]);
    else
        db()->prepare('UPDATE users SET username=?,bio=?,avatar_url=? WHERE id=?')->execute([$un,$bio,$avatar,$uid2]);
    $u = db()->prepare('SELECT * FROM users WHERE id=?'); $u->execute([$uid2]); seed_user_session($u->fetch());
    redirect('me');
}

/* ── Bookmarks page ──────────────────────────────────────────────────────── */
if ($path === 'bookmarks') {
    require_login();
    $st = db()->prepare('SELECT p.*,u.username,u.avatar_url FROM bookmarks b JOIN poems p ON p.id=b.poem_id JOIN users u ON u.id=p.user_id WHERE b.user_id=? AND p.originality_status NOT IN ("pending_review","rejected") ORDER BY b.created_at DESC');
    $st->execute([current_user()['id']]);
    render('home',['title'=>'Bookmarks · Verse','active'=>'bookmarks','poems'=>$st->fetchAll(),'sort'=>'','q'=>'','mood_filter'=>'','page'=>1,'total'=>0,'limit'=>100]); return;
}

/* ── Community ────────────────────────────────────────────────────────────── */
if ($path === 'ebooks') {
    $ebooks = db()->query('SELECT * FROM ebooks ORDER BY created_at DESC')->fetchAll();
    $myOrders = [];
    if (current_user()) {
        $st = db()->prepare('SELECT * FROM ebook_orders WHERE user_id=? ORDER BY created_at DESC');
        $st->execute([current_user()['id']]);
        $myOrders = $st->fetchAll();
    }
    render('ebooks',['title'=>'Ebooks - Verse','active'=>'ebooks','ebooks'=>$ebooks,'myOrders'=>$myOrders]); return;
}

if ($path === 'ebooks/order' && $method === 'POST') {
    require_login(); verify_csrf();
    $ebookId = (int)($_POST['ebook_id'] ?? 0);
    $tx = trim($_POST['transaction_id'] ?? '');
    $ebook = db()->prepare('SELECT * FROM ebooks WHERE id=?');
    $ebook->execute([$ebookId]);
    $ebook = $ebook->fetch();
    if (!$ebook || $tx === '') redirect('ebooks');
    $screenshotPath = '';
    if (!empty($_FILES['payment_screenshot']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['payment_screenshot']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp'], true) && ($_FILES['payment_screenshot']['size'] ?? 0) <= 4 * 1024 * 1024) {
            @mkdir(__DIR__.'/uploads/ebook_orders', 0755, true);
            $name = 'uploads/ebook_orders/'.current_user()['id'].'_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
            if (move_uploaded_file($_FILES['payment_screenshot']['tmp_name'], __DIR__.'/'.$name)) $screenshotPath = $name;
        }
    }
    db()->prepare('INSERT INTO ebook_orders(ebook_id,user_id,transaction_id,screenshot_path,status) VALUES(?,?,?,?,?)')
        ->execute([$ebookId,current_user()['id'],$tx,$screenshotPath,'pending']);
    audit_log(current_user()['id'], 'submit_payment_proof', 'ebook_order', (int)db()->lastInsertId(), ['ebook_id'=>$ebookId,'transaction_id'=>$tx], 'User submitted ebook payment proof.');
    redirect('ebooks');
}

if ($path === 'community') {
    require_login(); $uid2=current_user()['id'];
    $st = db()->prepare('SELECT n.*,u.username,u.avatar_url FROM notifications n JOIN users u ON u.id=n.actor_id WHERE n.user_id=? ORDER BY n.created_at DESC LIMIT 60');
    $st->execute([$uid2]); $items=$st->fetchAll();
    db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid2]);
    $users_list = db()->query('SELECT id,username,bio,avatar_url,followers FROM users WHERE suspended=0 ORDER BY followers DESC LIMIT 20')->fetchAll();
    foreach ($users_list as &$uw) $uw['is_following'] = is_following((int)$uw['id']);
    unset($uw);
    render('community',['title'=>'Community · Verse','active'=>'community','items'=>$items,'users_list'=>$users_list]); return;
}

/* ── Messages ─────────────────────────────────────────────────────────────── */
if ($path === 'messages') {
    require_login(); $uid2=current_user()['id'];
    $convs = db()->prepare('SELECT u.id,u.username,u.avatar_url,MAX(m.created_at) AS last_msg,SUM(m.is_read=0 AND m.receiver_id=?) AS unread FROM messages m JOIN users u ON u.id=CASE WHEN m.sender_id=? THEN m.receiver_id ELSE m.sender_id END WHERE m.sender_id=? OR m.receiver_id=? GROUP BY u.id ORDER BY last_msg DESC');
    $convs->execute([$uid2,$uid2,$uid2,$uid2]); $conversations=$convs->fetchAll();
    render('messages',['title'=>'Messages · Verse','active'=>'messages','conversations'=>$conversations]); return;
}
if (preg_match('#^messages/(\d+)$#',$path,$m)) {
    require_login(); $uid2=current_user()['id']; $oid=(int)$m[1];
    $oth = db()->prepare('SELECT id,username,avatar_url,suspended FROM users WHERE id=?'); $oth->execute([$oid]); $other=$oth->fetch();
    if (!$other) redirect('messages');
    db()->prepare('UPDATE messages SET is_read=1 WHERE receiver_id=? AND sender_id=?')->execute([$uid2,$oid]);
    $msgs = db()->prepare('SELECT m.*,u.username,u.avatar_url FROM messages m JOIN users u ON u.id=m.sender_id WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?) ORDER BY m.created_at ASC LIMIT 100');
    $msgs->execute([$uid2,$oid,$oid,$uid2]); $thread=$msgs->fetchAll();
    render('message_thread',['title'=>'Messages · Verse','active'=>'messages','other'=>$other,'thread'=>$thread]); return;
}

/* ── Creator ──────────────────────────────────────────────────────────────── */
if (str_starts_with($path,'creator')) {
    require_login();
    if (!is_creator()) { http_response_code(403); exit('Creator access only'); }

    if ($path === 'creator') {
        $stats = [
            'Published Poems' => db()->query('SELECT COUNT(*) FROM poems WHERE status="published"')->fetchColumn(),
            'Draft Poems'     => db()->query('SELECT COUNT(*) FROM poems WHERE status="draft"')->fetchColumn(),
            'Total Users'     => db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'Daily Active Users' => db()->query('SELECT COUNT(DISTINCT user_id) FROM user_activity WHERE DATE(created_at)=CURDATE()')->fetchColumn(),
            'Weekly Active Users' => db()->query('SELECT COUNT(DISTINCT user_id) FROM user_activity WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')->fetchColumn(),
            'Monthly Active Users' => db()->query('SELECT COUNT(DISTINCT user_id) FROM user_activity WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)')->fetchColumn(),
            'Open Collabs'    => db()->query('SELECT COUNT(*) FROM poems WHERE collab_open=1')->fetchColumn(),
            'Total Likes'     => db()->query('SELECT COALESCE(SUM(like_count),0) FROM poems WHERE status="published"')->fetchColumn(),
            'Open Reports'    => db()->query('SELECT COUNT(*) FROM reports WHERE status IN ("open","pending")')->fetchColumn(),
            'Originality Review' => db()->query('SELECT COUNT(*) FROM poems WHERE originality_status IN ("needs_confirmation","pending_review")')->fetchColumn(),
        ];
        $recent = get_poems('p.status="published"',[],'p.created_at DESC',5);
        $mood_settings = db()->query('SELECT * FROM mood_settings ORDER BY mood_key')->fetchAll();
        render('creator',['title'=>'Creator · Verse','active'=>'creator','stats'=>$stats,'recent'=>$recent,'mood_settings'=>$mood_settings]); return;
    }
    if ($path === 'creator/users') {
        $users_list = db()->query('SELECT * FROM users ORDER BY created_at DESC')->fetchAll();
        render('creator_users',['title'=>'Users · Creator','active'=>'creator-users','users_list'=>$users_list]); return;
    }
    if ($path === 'creator/users/suspend' && $method === 'POST') {
        verify_csrf();
        $tid = (int)($_POST['user_id'] ?? 0);
        if ($tid === current_user()['id']) { flash_set('error', 'You cannot suspend yourself.'); redirect('creator/users'); }
        $cur = db()->prepare('SELECT suspended FROM users WHERE id=?'); $cur->execute([$tid]); $row=$cur->fetch();
        if ($row) db()->prepare('UPDATE users SET suspended=? WHERE id=?')->execute([$row['suspended']?0:1,$tid]);
        audit_log(current_user()['id'], $row['suspended']?'restore':'suspend', 'user', $tid, ['action'=>$row['suspended']?'restore':'suspend'], 'Creator '.($row['suspended']?'restored':'suspended').' user.');
        redirect('creator/users');
    }
    if ($path === 'creator/users/warn' && $method === 'POST') {
        verify_csrf(); $tid=(int)($_POST['user_id'] ?? 0);
        $msg = trim($_POST['warning_message'] ?? 'The Verse team has sent you a warning regarding content that may violate platform guidelines.');
        if ($tid === current_user()['id']) { flash_set('error', 'You cannot warn yourself.'); redirect('creator/users'); }
        if ($tid && $msg) notif($tid,current_user()['id'],'creator_warning',null,$msg);
        audit_log(current_user()['id'], 'warn', 'user', $tid, ['message'=>$msg], 'Creator warned user.');
        redirect('creator/users');
    }
    if ($path === 'creator/poems') {
        $poems = get_poems('p.status="published"',[],'p.created_at DESC',100);
        render('creator_poems',['title'=>'Poems · Creator','active'=>'creator-poems','poems'=>$poems]); return;
    }
    if ($path === 'creator/poems/delete' && $method === 'POST') {
        verify_csrf(); $pid=(int)($_POST['poem_id'] ?? 0);
        if ($pid) delete_poem_with_audit($pid, current_user()['id'], 'Creator removed poem from dashboard.');
        redirect('creator/poems');
    }
    if ($path === 'creator/moods') {
        $mood_settings = db()->query('SELECT * FROM mood_settings ORDER BY mood_key')->fetchAll();
        render('creator_moods',['title'=>'Moods · Creator','active'=>'creator-moods','mood_settings'=>$mood_settings]); return;
    }
    if ($path === 'creator/moods/update' && $method === 'POST') {
        verify_csrf();
        $key       = trim($_POST['mood_key'] ?? '');
        $label     = trim($_POST['label'] ?? '');
        $color     = preg_match('/^#[0-9a-fA-F]{3,6}$/',$_POST['color']??'')?$_POST['color']:'#888888';
        $audioUrl  = trim($_POST['default_audio_url'] ?? '');
        $imageUrl2 = validate_image_url(trim($_POST['default_image_url'] ?? ''));
        if ($imageUrl2 === '__google_redirect__') $imageUrl2 = '';
        if ($key) {
            $ex = db()->prepare('SELECT id FROM mood_settings WHERE mood_key=?'); $ex->execute([$key]);
            $before = db()->prepare('SELECT * FROM mood_settings WHERE mood_key=?'); $before->execute([$key]); $beforeRow=$before->fetch();
            if ($ex->fetch())
                db()->prepare('UPDATE mood_settings SET label=?,color=?,default_audio_url=?,default_image_url=? WHERE mood_key=?')->execute([$label,$color,$audioUrl,$imageUrl2,$key]);
            else
                db()->prepare('INSERT INTO mood_settings(mood_key,label,color,default_audio_url,default_image_url) VALUES(?,?,?,?,?)')->execute([$key,$label,$color,$audioUrl,$imageUrl2]);
            audit_log(current_user()['id'], 'update', 'mood_settings', $beforeRow['id'] ?? null, ['before'=>$beforeRow,'after'=>['mood_key'=>$key,'label'=>$label,'color'=>$color,'default_audio_url'=>$audioUrl,'default_image_url'=>$imageUrl2]], 'Mood settings changed.');
        }
        redirect('creator/moods');
    }
    if ($path === 'creator/reports') {
        $reports = db()->query('SELECT r.*,p.title AS poem_title,ru.username AS reported_user,u.username AS reporter FROM reports r LEFT JOIN poems p ON p.id=r.poem_id LEFT JOIN users u ON u.id=r.reporter_id LEFT JOIN users ru ON ru.id=r.reported_user_id WHERE r.status IN ("open","pending") ORDER BY r.created_at DESC')->fetchAll();
        render('creator_reports',['title'=>'Reports · Creator','active'=>'creator-reports','reports'=>$reports]); return;
    }
    if ($path === 'creator/reports/dismiss' && $method === 'POST') {
        verify_csrf(); $rid=(int)($_POST['report_id'] ?? 0);
        db()->prepare('UPDATE reports SET status="dismissed" WHERE id=?')->execute([$rid]);
        audit_log(current_user()['id'], 'dismiss', 'report', $rid, ['report_id'=>$rid], 'Creator dismissed report.');
        redirect('creator/reports');
    }
    if ($path === 'creator/reports/remove-comment' && $method === 'POST') {
        verify_csrf(); $rid=(int)($_POST['report_id'] ?? 0);
        $rep = db()->prepare('SELECT * FROM reports WHERE id=?'); $rep->execute([$rid]); $rep=$rep->fetch();
        if ($rep && !empty($rep['comment_id'])) {
            delete_comment_with_audit((int)$rep['comment_id'], current_user()['id'], 'Removed after comment report.');
            db()->prepare('UPDATE reports SET status="removed" WHERE id=?')->execute([$rid]);
        }
        redirect('creator/reports');
    }
    if ($path === 'creator/reports/warn' && $method === 'POST') {
        verify_csrf(); $rid=(int)($_POST['report_id'] ?? 0);
        $rep = db()->prepare('SELECT * FROM reports WHERE id=?'); $rep->execute([$rid]); $rep=$rep->fetch();
        if ($rep && !empty($rep['reported_user_id'])) {
            notif((int)$rep['reported_user_id'],current_user()['id'],'creator_warning',$rep['poem_id'] ? (int)$rep['poem_id'] : null,'The Verse team has sent you a warning regarding content that may violate platform guidelines.');
            db()->prepare('UPDATE reports SET status="reviewed" WHERE id=?')->execute([$rid]);
        } elseif ($rep && $rep['poem_id']) {
            $po = db()->prepare('SELECT user_id FROM poems WHERE id=?'); $po->execute([$rep['poem_id']]); $po=$po->fetch();
            if ($po) notif($po['user_id'],current_user()['id'],'creator_warning',$rep['poem_id'],'The Verse team has sent you a warning regarding content that may violate platform guidelines.');
            db()->prepare('UPDATE reports SET status="reviewed" WHERE id=?')->execute([$rid]);
        }
        redirect('creator/reports');
    }
    if ($path === 'creator/audit') {
        $q = trim($_GET['q'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $where = '1=1'; $params = [];
        if ($q !== '') { $where .= ' AND (action LIKE ? OR entity_type LIKE ? OR reason LIKE ?)'; $params = array_fill(0, 3, '%'.$q.'%'); }
        if ($type !== '') { $where .= ' AND entity_type=?'; $params[] = $type; }
        if (isset($_GET['csv'])) {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="verse-audit-logs.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id','actor_id','action','entity_type','entity_id','reason','created_at','snapshot']);
            $st = db()->prepare("SELECT * FROM audit_logs WHERE $where ORDER BY created_at DESC LIMIT 1000"); $st->execute($params);
            foreach ($st->fetchAll() as $row) fputcsv($out, [$row['id'],$row['actor_id'],$row['action'],$row['entity_type'],$row['entity_id'],$row['reason'],$row['created_at'],$row['entity_snapshot']]);
            exit;
        }
        if (isset($_GET['json'])) {
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="verse-audit-logs.json"');
            $st = db()->prepare("SELECT * FROM audit_logs WHERE $where ORDER BY created_at DESC LIMIT 1000"); $st->execute($params);
            echo json_encode($st->fetchAll(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        $st = db()->prepare("SELECT a.*,u.username AS actor FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_id WHERE $where ORDER BY a.created_at DESC LIMIT 200");
        $st->execute($params);
        render('creator_audit',['title'=>'Audit Logs - Creator','active'=>'creator-audit','logs'=>$st->fetchAll(),'q'=>$q,'type'=>$type]); return;
    }
    if ($path === 'creator/originality') {
        $st = db()->query('SELECT p.*,u.username,u.email FROM poems p JOIN users u ON u.id=p.user_id WHERE p.originality_status IN ("needs_confirmation","pending_review") ORDER BY p.updated_at DESC LIMIT 100');
        render('creator_originality',['title'=>'Originality Review - Creator','active'=>'creator-originality','poems'=>$st->fetchAll()]); return;
    }
    if ($path === 'creator/originality/action' && $method === 'POST') {
        verify_csrf();
        $pid = (int)($_POST['poem_id'] ?? 0);
        $action = $_POST['review_action'] ?? '';
        $st = db()->prepare('SELECT p.*,u.username FROM poems p JOIN users u ON u.id=p.user_id WHERE p.id=?');
        $st->execute([$pid]); $p=$st->fetch();
        if ($p) {
            if ($action === 'approve') {
                db()->prepare('UPDATE poems SET originality_status="approved",status="published",updated_at=NOW() WHERE id=?')->execute([$pid]);
                audit_log(current_user()['id'], 'approve', 'originality_review', $pid, $p, 'Creator approved poem originality.');
                notify_followers_new_poem((int)$p['user_id'], $pid, $p['title']);
            } elseif ($action === 'reject') {
                db()->prepare('UPDATE poems SET originality_status="rejected",updated_at=NOW() WHERE id=?')->execute([$pid]);
                audit_log(current_user()['id'], 'reject', 'originality_review', $pid, $p, 'Creator rejected poem originality.');
                notif((int)$p['user_id'], current_user()['id'], 'creator_warning', $pid, 'The Verse team has sent you a warning regarding content that may violate platform guidelines.');
            } elseif ($action === 'revision') {
                db()->prepare('UPDATE poems SET originality_status="needs_confirmation",updated_at=NOW() WHERE id=?')->execute([$pid]);
                audit_log(current_user()['id'], 'request_revision', 'originality_review', $pid, $p, 'Creator requested revision.');
                notif((int)$p['user_id'], current_user()['id'], 'creator_warning', $pid, 'The Verse team has sent you a warning regarding content that may violate platform guidelines.');
            } elseif ($action === 'warn') {
                notif((int)$p['user_id'], current_user()['id'], 'creator_warning', $pid, 'The Verse team has sent you a warning regarding content that may violate platform guidelines.');
                audit_log(current_user()['id'], 'warn', 'originality_review', $pid, $p, 'Creator warned writer from originality review.');
            }
        }
        redirect('creator/originality');
    }
    if ($path === 'creator/ebooks') {
        $ebooks = db()->query('SELECT * FROM ebooks ORDER BY created_at DESC')->fetchAll();
        $orders = db()->query('SELECT eo.*,e.title,u.username,u.email FROM ebook_orders eo JOIN ebooks e ON e.id=eo.ebook_id JOIN users u ON u.id=eo.user_id ORDER BY eo.created_at DESC LIMIT 100')->fetchAll();
        render('creator_ebooks',['title'=>'Ebooks - Creator','active'=>'creator-ebooks','ebooks'=>$ebooks,'orders'=>$orders]); return;
    }
    if ($path === 'creator/ebooks/save' && $method === 'POST') {
        verify_csrf();
        $id = (int)($_POST['ebook_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $cover = validate_image_url(trim($_POST['cover_image_url'] ?? ''));
        if ($cover === '__google_redirect__') $cover = '';
        $preview = trim($_POST['preview_text'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $instructions = trim($_POST['payment_instructions'] ?? '');
        if ($title !== '') {
            if ($id) {
                db()->prepare('UPDATE ebooks SET title=?,description=?,cover_image_url=?,preview_text=?,price=?,payment_instructions=? WHERE id=?')
                    ->execute([$title,$description,$cover,$preview,$price,$instructions,$id]);
                audit_log(current_user()['id'], 'update', 'ebook', $id, $_POST, 'Creator updated ebook.');
            } else {
                db()->prepare('INSERT INTO ebooks(title,description,cover_image_url,preview_text,price,payment_instructions) VALUES(?,?,?,?,?,?)')
                    ->execute([$title,$description,$cover,$preview,$price,$instructions]);
                audit_log(current_user()['id'], 'create', 'ebook', (int)db()->lastInsertId(), $_POST, 'Creator created ebook.');
            }
        }
        redirect('creator/ebooks');
    }
    if ($path === 'creator/ebooks/order' && $method === 'POST') {
        verify_csrf();
        $oid = (int)($_POST['order_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['approved','rejected'], true) ? $_POST['status'] : 'pending';
        db()->prepare('UPDATE ebook_orders SET status=? WHERE id=?')->execute([$status,$oid]);
        audit_log(current_user()['id'], $status, 'ebook_order', $oid, $_POST, 'Creator reviewed ebook payment proof.');
        redirect('creator/ebooks');
    }
    if ($path === 'creator/promotions') {
        $ebooks = db()->query('SELECT id,title FROM ebooks ORDER BY created_at DESC')->fetchAll();
        $queued = db()->query('SELECT COUNT(*) FROM email_queue WHERE status="queued"')->fetchColumn();
        $recent = db()->query('SELECT * FROM promotion_emails ORDER BY created_at DESC LIMIT 20')->fetchAll();
        render('creator_promotions',['title'=>'Promotions - Creator','active'=>'creator-promotions','ebooks'=>$ebooks,'queued'=>$queued,'recent'=>$recent,'sent_result'=>$_SESSION['promo_result'] ?? null]); unset($_SESSION['promo_result']); return;
    }
    if ($path === 'creator/promotions/send' && $method === 'POST') {
        verify_csrf();
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['message_body'] ?? '');
        $ebookId = (int)($_POST['ebook_id'] ?? 0) ?: null;
        if ($subject !== '' && $body !== '') {
            db()->prepare('INSERT INTO promotion_emails(creator_id,subject,body,ebook_id) VALUES(?,?,?,?)')->execute([current_user()['id'],$subject,$body,$ebookId]);
            $promoId = (int)db()->lastInsertId();
            $ebook = null;
            if ($ebookId) { $e = db()->prepare('SELECT * FROM ebooks WHERE id=?'); $e->execute([$ebookId]); $ebook=$e->fetch() ?: null; }
            $users = db()->query('SELECT id,email FROM users WHERE email_verified_at IS NOT NULL AND accepted_terms_at IS NOT NULL AND email_promotions_opt_out=0 AND suspended=0')->fetchAll();
            foreach ($users as $u) queue_promotional_email($promoId, $u, $subject, $body, $ebook);
            audit_log(current_user()['id'], 'queue', 'promotion_email', $promoId, ['recipients'=>count($users),'subject'=>$subject], 'Creator queued promotional email.');
            $_SESSION['promo_result'] = count($users) . ' emails queued.';
        }
        redirect('creator/promotions');
    }
    if ($path === 'creator/promotions/process' && $method === 'POST') {
        verify_csrf();
        $result = process_email_queue(20);
        $_SESSION['promo_result'] = $result['processed'] . ' processed, ' . $result['sent'] . ' sent, ' . $result['failed'] . ' failed.';
        redirect('creator/promotions');
    }
}

/* ── 404 ─────────────────────────────────────────────────────────────────── */
http_response_code(404);
render('404',['title'=>'404 · Verse','active'=>'']);

} catch (Throwable $e) {
    global $IS_DEV;
    if ($IS_DEV ?? true) {
        http_response_code(500);
        echo '<pre style="padding:20px;background:#fef2f2;color:#a13b32;font-family:monospace">'.htmlspecialchars($e->getMessage()."\n".$e->getTraceAsString()).'</pre>';
    } else {
        http_response_code(500);
        echo '<!doctype html><html><head><meta charset="utf-8"><title>Error · Verse</title><style>body{font-family:Georgia,serif;background:#f7f4ee;color:#3d3f38;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}div{text-align:center;max-width:400px;padding:40px}</style></head><body><div><h1 style="font-size:28px">Something went wrong.</h1><p>Please try again later.</p><a href="/" style="color:#77756f">Go home</a></div></body></html>';
        error_log('[Verse Error] '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());
    }
}
