<?php
$user         = current_user();
$active       = $active ?? '';
$creatorTheme = str_starts_with($active, 'creator');
$notifCount   = ($user && !$creatorTheme) ? unread_notifications() : 0;
$msgCount     = ($user && !$creatorTheme) ? unread_messages() : 0;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($title ?? 'Verse') ?></title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="<?= $creatorTheme ? 'creator-shell' : '' ?>">
<div id="toast" class="toast"></div>

<!-- Mobile header -->
<header class="mobile-header" id="mobileHeader">
  <a class="mobile-logo" href="<?= url('') ?>">❧ Verse</a>
  <div style="display:flex;gap:8px;align-items:center">
    <?php if ($user && !$creatorTheme): ?>
    <a href="<?= url('write') ?>" class="btn dark sm">Write</a>
    <?php endif; ?>
    <button class="mobile-menu-btn" aria-label="Open menu">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
  </div>
</header>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= url('') ?>"><span class="brand-icon">❧</span><span>Verse</span></a>

    <?php if ($creatorTheme): ?>
    <nav class="side-nav">
      <a class="<?= $active==='creator'?'active':'' ?>" href="<?= url('creator') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg></span>Dashboard</a>
      <a class="<?= $active==='creator-poems'?'active':'' ?>" href="<?= url('creator/poems') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></span>Poems</a>
      <a class="<?= $active==='creator-users'?'active':'' ?>" href="<?= url('creator/users') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>Users</a>
      <a class="<?= $active==='creator-moods'?'active':'' ?>" href="<?= url('creator/moods') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg></span>Moods &amp; Audio</a>
      <a class="<?= $active==='creator-reports'?'active':'' ?>" href="<?= url('creator/reports') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></span>Reports</a>
      <a class="<?= $active==='creator-originality'?'active':'' ?>" href="<?= url('creator/originality') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>Originality</a>
      <a class="<?= $active==='creator-audit'?'active':'' ?>" href="<?= url('creator/audit') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11h6"/><path d="M9 15h6"/><path d="M9 7h6"/><rect x="4" y="3" width="16" height="18" rx="2"/></svg></span>Audit Logs</a>
      <a class="<?= $active==='creator-ebooks'?'active':'' ?>" href="<?= url('creator/ebooks') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5z"/></svg></span>Ebooks</a>
      <a class="<?= $active==='creator-promotions'?'active':'' ?>" href="<?= url('creator/promotions') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16v16H4z"/><path d="M22 6l-10 7L2 6"/></svg></span>Promotions</a>
      <a href="<?= url('') ?>" style="margin-top:8px"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg></span>View Site</a>
    </nav>
    <?php else: ?>
    <nav class="side-nav">
      <a class="<?= $active==='home'?'active':'' ?>" href="<?= url('') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg></span>Home</a>
      <a class="<?= $active==='explore'?'active':'' ?>" href="<?= url('explore') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>Explore</a>
      <a class="<?= $active==='unfinished'?'active':'' ?>" href="<?= url('unfinished') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></span>Unfinished Room</a>
      <a class="<?= $active==='profile'?'active':'' ?>" href="<?= url('me') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg></span>My Library</a>
      <a class="<?= $active==='bookmarks'?'active':'' ?>" href="<?= url('bookmarks') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg></span>Bookmarks</a>
      <a class="<?= $active==='ebooks'?'active':'' ?>" href="<?= url('ebooks') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5z"/></svg></span>Ebooks</a>
      <a class="<?= $active==='community'?'active':'' ?>" href="<?= url('community') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>Community<?php if($notifCount>0): ?><span class="notif-badge"><?= $notifCount ?></span><?php endif; ?></a>
      <a class="<?= $active==='messages'?'active':'' ?>" href="<?= url('messages') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>Messages<?php if($msgCount>0): ?><span class="notif-badge"><?= $msgCount ?></span><?php endif; ?></a>
      <?php if ($user && $user['role']==='creator'): ?>
      <a href="<?= url('creator') ?>"><span class="nav-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span>Creator</a>
      <?php endif; ?>
    </nav>

    <div class="moods-section">
      <p class="moods-label">Ink Mood</p>
      <a href="<?= url('') ?>"><span class="mood-dot" style="background:var(--muted)"></span>All Moods</a>
      <?php foreach ($sidebar_moods as $sm): ?>
      <a href="<?= url('?mood='.$sm) ?>"><span class="mood-dot" style="background:<?= mood_color($sm) ?>"></span><?= ucfirst($sm) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="sidebar-footer">
      <button class="theme-btn" data-theme-toggle title="Toggle theme">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
      </button>
      <?php if ($user): ?>
      <a class="mini-user" href="<?= url('me') ?>">
        <img src="<?= e($user['avatar_url'] ?: url('assets/img/avatar.svg')) ?>" alt=""
             onerror="this.onerror=null;this.src='<?= url('assets/img/avatar.svg') ?>'">
        <div><b><?= e($user['username']) ?></b><small>View profile</small></div>
      </a>
      <?php else: ?>
      <a class="btn dark" href="<?= url('login') ?>" style="width:100%;justify-content:center">Log in</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </aside>

  <main class="main-content <?= $creatorTheme ? 'creator-main' : '' ?>">
    <?php include __DIR__.'/'.$view.'.php'; ?>
  </main>
</div>

<!-- Modal -->
<div class="modal" id="modal" role="dialog" aria-modal="true">
  <div class="modal-card">
    <button class="modal-x" data-close-modal aria-label="Close">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
    <div id="modalContent"></div>
  </div>
</div>

<!-- Terms modal (first login) -->
<?php if ($user && empty($user['accepted_terms'])): ?>
<div class="modal open" id="termsModal" role="dialog" aria-modal="true">
  <div class="modal-card" style="max-width:540px">
    <h2 style="font:500 24px var(--font-serif);margin:0 0 8px">Welcome to Verse</h2>
    <p style="font-size:14px;color:var(--muted);margin:0 0 18px">Please read and accept our terms before continuing.</p>
    <div id="termsScroll" style="background:var(--surface-soft);border:1px solid var(--border);border-radius:var(--r-sm);padding:16px 18px;max-height:220px;overflow-y:auto;font-size:13px;line-height:1.7;color:var(--text-soft);margin-bottom:18px">
      <p><b>Verse Terms of Use</b></p>
      <p>Verse is a respectful poetry community built for original human creativity. By using Verse, you agree to the following terms.</p>
      <p><b>1. Original Creativity Only.</b> Verse is a platform for authentic human expression. You must not submit poems or content that you did not meaningfully create yourself. This includes, but is not limited to: fully AI-generated poems, plagiarized work, copied content from other sources, or automated submissions. We celebrate the craft of writing — please honor that by sharing only your own original work.</p>
      <p><b>2. AI-Generated Content Detection.</b> Verse uses layered automated tools and human review to identify content that may be AI-generated, non-original, or spam-like. These tools evaluate factors such as writing patterns, structural uniformity, and similarity to existing content. Detection results are signals, not absolute proof. Content flagged as potentially AI-generated may be blocked, marked for review, or removed at the discretion of the Verse team. Repeated violations may lead to account restriction or suspension.</p>
      <p><b>3. Community Conduct.</b> Do not harass, threaten, impersonate, spam, or abuse other users. Do not post hateful content, private information, or content that violates another person's rights. Be kind and respectful in comments and messages.</p>
      <p><b>4. Moderation.</b> The Verse team and designated creators may review, hide, remove, or reject content and may warn, restrict, or suspend accounts that violate platform guidelines. Creators and administrators have the right to protect the service and community.</p>
      <p><b>5. Blind Read.</b> Author names are hidden by design to reduce reader bias. Enjoy poems for what they say, not who wrote them. You may reveal the author after reading.</p>
      <p><b>6. Unfinished Room.</b> By submitting a fused line, you grant the original poet the right to accept or decline it. Approved lines become part of the poem and are credited to you.</p>
      <p><b>7. Ebooks and Payments.</b> Ebook payments are verified manually from submitted proof. Verse does not process card payments inside the platform. Purchase verification is at the creator's discretion.</p>
      <p><b>8. External Links.</b> Users are responsible for the links they share and open. Do not use Verse to distribute malicious, misleading, or spam links.</p>
      <p><b>9. Privacy.</b> We store your email and content to provide the service. We do not display user email addresses publicly. Promotional emails are sent only to eligible users and include an unsubscribe option. You may opt out of promotional emails at any time.</p>
      <p><b>10. Changes.</b> We may update these terms. Continued use constitutes acceptance of any changes.</p>
      <p style="color:var(--muted);font-size:12px;margin:0">Last updated: 2026</p>
    </div>
    <button class="btn dark" id="acceptTermsBtn" disabled style="width:100%;padding:12px;font-size:14px;justify-content:center;opacity:.5;cursor:not-allowed">
      Scroll to read all terms, then accept
    </button>
    <p style="font-size:12px;color:var(--muted);text-align:center;margin-top:10px">By accepting, you confirm you are 13 years or older.</p>
  </div>
</div>
<script>
// Enable accept button only after scrolling to bottom of terms
const ts = document.getElementById('termsScroll');
const ab = document.getElementById('acceptTermsBtn');
if (ts && ab) {
  ts.addEventListener('scroll', () => {
    if (ts.scrollTop + ts.clientHeight >= ts.scrollHeight - 10) {
      ab.disabled = false;
      ab.style.opacity = '1';
      ab.style.cursor = 'pointer';
      ab.textContent = 'I accept the Terms of Use';
    }
  });
}
</script>
<?php endif; ?>

<script>
window.VERSE = {
  base: '<?= url('') ?>',
  csrf: '<?= csrf() ?>',
  userId: <?= $user ? (int)$user['id'] : 'null' ?>,
  isCreator: <?= is_creator() ? 'true' : 'false' ?>,
  fallbackImg:   '<?= url('assets/img/default-image.svg') ?>',
  fallbackAvatar:'<?= url('assets/img/avatar.svg') ?>'
};
</script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
