<?php
$user       = current_user();
$sort       = $sort ?? 'for-you';
$q          = $q ?? '';
$moodFilter = $mood_filter ?? '';
$page       = $page ?? 1;
$total      = $total ?? 0;
$limit      = $limit ?? 20;
?>

<header class="topbar">
  <div class="search-wrap">
    <input id="search" type="search" placeholder="Search poems, authors…"
           value="<?= e($q) ?>" autocomplete="off">
    <span class="search-icon">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    </span>
  </div>
  <div class="topbar-right">
    <?php if ($user): ?>
    <a class="btn dark" href="<?= url('write') ?>">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Write
    </a>
    <?php else: ?>
    <a class="btn ghost" href="<?= url('login') ?>">Log in</a>
    <a class="btn dark"  href="<?= url('register') ?>">Join Verse</a>
    <?php endif; ?>
  </div>
</header>

<?php if ($active === 'home' && !$q && !$moodFilter): ?>
<section class="hero"><h1>Discover poems<br>that speak to you.</h1><p>Read blind. Feel first. Reveal after.</p></section>
<?php elseif ($active === 'explore'): ?>
<section class="hero"><h1>Explore</h1><p>All poems, all moods, all voices.</p></section>
<?php elseif ($active === 'bookmarks'): ?>
<section class="hero"><h1>Bookmarks</h1><p>Poems you've saved to return to.</p></section>
<?php elseif ($q): ?>
<section class="hero" style="margin-bottom:16px"><p style="color:var(--muted);font-size:13px">Results for <b style="color:var(--text)">"<?= e($q) ?>"</b></p></section>
<?php elseif ($moodFilter): ?>
<section class="hero" style="margin-bottom:16px"><p style="color:var(--muted);font-size:13px">Mood: <b style="color:<?= mood_color($moodFilter) ?>"><?= ucfirst($moodFilter) ?></b></p></section>
<?php endif; ?>

<?php if (in_array($active, ['home','explore'])): ?>
<nav class="tabs">
  <a class="<?= $sort==='for-you'   ?'active':'' ?>" href="<?= url('?sort=for-you'   .($moodFilter?'&mood='.$moodFilter:'')) ?>">For You</a>
  <a class="<?= $sort==='newest'    ?'active':'' ?>" href="<?= url('?sort=newest'    .($moodFilter?'&mood='.$moodFilter:'')) ?>">Newest</a>
  <a class="<?= $sort==='most-loved'?'active':'' ?>" href="<?= url('?sort=most-loved'.($moodFilter?'&mood='.$moodFilter:'')) ?>">Most Loved</a>
</nav>
<?php endif; ?>

<section class="feed" id="feed">
<?php if (empty($poems)): ?>
<div class="empty-state">
  <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
  <h3><?= $q ? 'No poems found' : ($active==='bookmarks'?'No bookmarks yet':'No poems yet') ?></h3>
  <p><?= $q ? 'Try a different search term.' : ($active==='bookmarks'?'Save poems as you read them.':'Be the first to write one.') ?></p>
  <?php if ($user && !$q && $active !== 'bookmarks'): ?>
  <a class="btn dark" href="<?= url('write') ?>" style="margin-top:14px;display:inline-flex">Write a poem</a>
  <?php endif; ?>
</div>
<?php else: ?>
<?php foreach ($poems as $p):
  $moodColor    = !empty($p['custom_mood_color']) ? $p['custom_mood_color'] : mood_color($p['mood']);
  $moodLabel    = $p['custom_mood_label'] ?: ucfirst($p['mood']);
  $isLiked      = is_liked((int)$p['id']);
  $isBookmarked = is_bookmarked((int)$p['id']);
  $isBookmarksPage = ($active === 'bookmarks');
?>
<article class="poem-card" data-href="<?= url('poem/'.$p['id']) ?>">
  <?= thumb_div($p, 'card-thumb', 'min-height:130px') ?>
  <div class="poem-card-body">
    <h2><?= e($p['title'] ?: 'Untitled Poem') ?></h2>
    <p class="excerpt"><?= e(excerpt($p['body'], 3)) ?></p>
    <div class="card-meta">
      <span class="hidden-author-badge">
        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        by hidden poet
      </span>
      · <?= ago($p['created_at']) ?>
      · <span class="mood-tag" style="color:<?= $moodColor ?>"><?= e($moodLabel) ?></span>
    </div>
    <div class="card-actions">
      <?php if ($user): ?>
      <button data-like="<?= $p['id'] ?>" class="<?= $isLiked?'liked':'' ?>" title="Like">
        <span class="like-icon"><?= $isLiked?'<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>':'<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>' ?></span>
        <span class="like-count"><?= (int)$p['like_count'] ?></span>
      </button>
      <button data-bookmark="<?= $p['id'] ?>" class="<?= $isBookmarked?'bookmarked':'' ?>" title="<?= $isBookmarksPage?'Remove bookmark':'Bookmark' ?>">
        <span class="bm-icon"><?= $isBookmarked?'<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>':'<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>' ?></span>
      </button>
      <?php else: ?>
      <a href="<?= url('login') ?>" class="icon-btn" onclick="event.stopPropagation()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        <span><?= (int)$p['like_count'] ?></span>
      </a>
      <?php endif; ?>
      <span class="spacer"></span>
      <a class="read-link" href="<?= url('poem/'.$p['id']) ?>" onclick="event.stopPropagation()">Read</a>
    </div>
  </div>
</article>
<?php endforeach; ?>

<!-- Pagination -->
<?php if ($total > $limit): ?>
<nav class="pagination">
  <?php if ($page > 1): ?>
  <a href="<?= url('?'.http_build_query(array_merge($_GET,['page'=>$page-1]))) ?>" class="btn ghost sm">← Prev</a>
  <?php endif; ?>
  <span style="font-size:13px;color:var(--muted)">Page <?= $page ?> of <?= ceil($total/$limit) ?></span>
  <?php if ($page < ceil($total/$limit)): ?>
  <a href="<?= url('?'.http_build_query(array_merge($_GET,['page'=>$page+1]))) ?>" class="btn ghost sm">Next →</a>
  <?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
</section>
