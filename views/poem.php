<?php
$user      = current_user();
$moodColor = !empty($poem['custom_mood_color']) ? $poem['custom_mood_color'] : mood_color($poem['mood']);
$moodLabel = $poem['custom_mood_label'] ?: ucfirst($poem['mood']);
$canEdit   = $user && ($user['id'] == $poem['user_id'] || is_creator());
$isOwner   = $user && $user['id'] == $poem['user_id'];
$fb        = url('assets/img/avatar.svg');

// Build nested comment tree
$commentMap = []; $rootComments = [];
foreach ($comments as $c) {
    $c['replies'] = [];
    $commentMap[$c['id']] = $c;
}
foreach ($commentMap as $id => $c) {
    if ($c['parent_id']) {
        if (isset($commentMap[$c['parent_id']])) $commentMap[$c['parent_id']]['replies'][] = &$commentMap[$id];
    } else {
        $rootComments[] = &$commentMap[$id];
    }
}
function render_comment(array $c, bool $isReply, int $poemUserId, bool $isOwner, bool $isCreator, ?array $user, string $fb): void {
    $canDel = $user && ($user['id'] == $c['user_id'] || $isCreator);
    $canFlag = $user && $user['id'] != $c['user_id'];
    ?>
    <div class="comment-item <?= $isReply ? 'comment-reply' : '' ?>" data-comment-id="<?= $c['id'] ?>">
      <img src="<?= e($c['avatar_url'] ?: $fb) ?>" alt="" onerror="this.onerror=null;this.src='<?= $fb ?>'">
      <div class="comment-body-wrap">
        <div class="comment-header">
          <span class="comment-author"><a href="<?= url('profile/'.$c['user_id']) ?>" style="text-decoration:none;color:inherit"><?= e($c['username']) ?></a></span>
          <span class="comment-time"><?= ago($c['created_at']) ?></span>
          <?php if ($canDel): ?>
          <button class="comment-del" data-del-comment="<?= $c['id'] ?>">Delete</button>
          <?php endif; ?>
          <?php if ($canFlag): ?>
          <button class="comment-del" data-report-comment="<?= $c['id'] ?>">Flag</button>
          <?php endif; ?>
          <?php if ($isOwner && !$isReply && $user): ?>
          <button class="comment-reply-btn link-btn" data-reply-to="<?= $c['id'] ?>" data-reply-user="<?= e($c['username']) ?>">Reply</button>
          <?php endif; ?>
        </div>
        <div class="comment-body"><?= e($c['body']) ?></div>
        <?php foreach ($c['replies'] as $r): ?>
          <?php render_comment($r, true, $poemUserId, $isOwner, $isCreator, $user, $fb); ?>
        <?php endforeach; ?>
      </div>
    </div>
    <?php
}
?>

<section class="reader">
  <nav class="reader-nav">
    <button class="btn ghost sm" onclick="history.length>1?history.back():location.href='<?= url('') ?>'">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>Back
    </button>
    <div class="reader-nav-right">
      <?php if ($user): ?>
      <button class="icon-btn <?= $bookmarked?'bookmarked':'' ?>" data-bookmark="<?= $poem['id'] ?>" title="Bookmark">
        <span class="bm-icon"><?= $bookmarked?'<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>':'<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>' ?></span>
      </button>
      <?php endif; ?>
      <button class="icon-btn" data-share="<?= url('poem/'.$poem['id']) ?>" title="Share">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
      </button>
      <?php if ($canEdit): ?>
      <a class="icon-btn" href="<?= url('poem/'.$poem['id'].'/edit') ?>" title="Edit">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
      </a>
      <?php if ($isOwner): ?>
      <form method="post" action="<?= url('poem/'.$poem['id'].'/delete') ?>" id="deletePoemForm" style="display:inline">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <button type="button" class="icon-btn" title="Delete poem"
          onclick="if(confirm('Delete this poem permanently?\nThis cannot be undone.')) document.getElementById('deletePoemForm').submit()"
          style="color:var(--danger)">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
        </button>
      </form>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </nav>

  <?php if (!empty($poem['custom_mood_image_url']) && $poem['custom_mood_image_url'] !== '__google_redirect__'): ?>
  <div class="reader-banner"
       data-bg-src="<?= e($poem['custom_mood_image_url']) ?>"
       style="background:<?= mood_image($poem['mood'], $poem['custom_mood_color'] ?? null) ?>"></div>
  <?php endif; ?>

  <div class="reader-mood">
    <span class="mood-dot" style="background:<?= $moodColor ?>"></span>
    <span style="color:<?= $moodColor ?>"><?= e($moodLabel) ?></span>
  </div>
  <div class="reader-date"><?= date('F j, Y', strtotime($poem['created_at'])) ?></div>
  <h1><?= e($poem['title'] ?: 'Untitled Poem') ?></h1>

  <!-- Blind author / Reveal + reads shown AFTER reveal -->
  <div class="blind-wrap" id="blind">
    <span class="blind-author">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline;vertical-align:middle;margin-right:4px"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
      Author hidden
    </span>
    <?php if ($user): ?>
    <button class="btn ghost sm" data-reveal="<?= $poem['id'] ?>">Reveal Author</button>
    <?php else: ?><a class="btn ghost sm" href="<?= url('login') ?>">Log in to reveal</a><?php endif; ?>
  </div>

  <div class="botanical" aria-hidden="true">❧</div>
  <?php if (in_array($poem['originality_status'] ?? 'clear', ['needs_confirmation','pending_review','rejected'], true) && ($isOwner || is_creator())): ?>
  <div class="originality-status-panel">
    <b><?= e(ucwords(str_replace('_',' ', $poem['originality_status']))) ?></b>
    <p>Verse uses layered originality signals and human review. This is not a claim of perfect AI detection.</p>
    <?php if (!empty($poem['originality_notes'])): ?><small><?= e($poem['originality_notes']) ?></small><?php endif; ?>
  </div>
  <?php endif; ?>
  <article class="poem-body align-<?= e($poem['text_alignment'] ?? 'left') ?>" id="poemBody"><?= e($poem['body']) ?></article>

  <!-- Approved fused line -->
  <?php if ($collab && $collab['status'] === 'approved'): ?>
  <div class="fused-line">
    <div class="fused-line-inner"><blockquote><?= e($collab['line']) ?></blockquote></div>
    <div class="fused-meta">
      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
      Fused by <a href="<?= url('profile/'.$collab['contributor_id']) ?>" style="font-weight:600;text-decoration:none;color:inherit"><?= e($collab['username']) ?></a>
      · <?= ago($collab['created_at']) ?>
      <?php if ($user && ($user['id'] == $collab['contributor_id'] || is_creator())): ?>
      <button class="link-btn" style="margin-left:8px" data-edit-collab="<?= $collab['id'] ?>" data-collab-line="<?= e($collab['line']) ?>">Edit</button>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Pending fused line — owner sees approval controls -->
  <?php if ($collab && $collab['status'] === 'pending' && $isOwner): ?>
  <div class="soft-panel">
    <h3><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>Fused Line — Awaiting Your Approval</h3>
    <div class="fused-line-inner" style="margin-bottom:14px"><blockquote><?= e($collab['line']) ?></blockquote></div>
    <div class="fused-meta" style="margin-bottom:14px">
      by <a href="<?= url('profile/'.$collab['contributor_id']) ?>" style="font-weight:600;text-decoration:none;color:inherit"><?= e($collab['username']) ?></a>
      · <?= ago($collab['created_at']) ?>
      <span class="collab-status-badge collab-pending">Pending approval</span>
    </div>
    <div class="collab-actions">
      <button class="btn success" data-approve-collab="<?= $collab['id'] ?>">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>Approve
      </button>
      <button class="btn danger" data-reject-collab="<?= $collab['id'] ?>">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>Reject
      </button>
    </div>
  </div>
  <?php endif; ?>

  <!-- Contributor sees own pending line -->
  <?php if ($pendingCollab): ?>
  <div class="soft-panel">
    <h3>Your submitted line — pending review</h3>
    <div class="fused-line-inner"><blockquote><?= e($pendingCollab['line']) ?></blockquote></div>
    <div class="fused-meta" style="margin-top:10px">
      <span class="collab-status-badge collab-pending">Awaiting poet's approval</span>
      <button class="link-btn" data-edit-collab="<?= $pendingCollab['id'] ?>" data-collab-line="<?= e($pendingCollab['line']) ?>">Edit line</button>
    </div>
  </div>
  <?php endif; ?>

  <!-- Reader actions -->
  <div class="reader-actions">
    <?php if ($user): ?>
    <button class="action-btn <?= $liked?'liked':'' ?>" data-like="<?= $poem['id'] ?>">
      <span class="like-icon"><?= $liked?'<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>':'<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>' ?></span>
      <span class="like-count"><?= (int)$poem['like_count'] ?></span>
    </button>
    <?php else: ?>
    <a class="action-btn" href="<?= url('login') ?>">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
      <?= (int)$poem['like_count'] ?>
    </a>
    <?php endif; ?>
    <button class="action-btn" onclick="document.getElementById('commentsSection').scrollIntoView({behavior:'smooth'})">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      <span id="commentCount"><?= (int)$poem['comment_count'] ?></span>
    </button>
    <button class="action-btn" data-slow data-audio="<?= e($audio_url) ?>" data-audio-type="<?= e($audio_type) ?>" data-audio-classified="<?= htmlspecialchars(json_encode($audio_classified, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT), ENT_QUOTES) ?>">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      Slow Read<?php if ($audio_url && $audio_type !== 'none'): ?> <span class="audio-type-badge"><?= e(audio_type_label($audio_type)) ?></span><?php endif; ?>
    </button>
    <span class="spacer"></span>
    <?php if ($user && !$isOwner): ?>
    <button class="action-btn" data-report="<?= $poem['id'] ?>" style="color:var(--muted);border-color:transparent" title="Report">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
    </button>
    <?php endif; ?>
  </div>

  <!-- Archive letter -->
  <?php if ($letter): ?>
  <div class="soft-panel">
    <h3><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>Archive Letter</h3>
    <?php if (strtotime($letter['unlocks_at']) <= time()): ?>
      <p style="font:600 14px var(--font-sans);margin:0 0 14px">The Story Behind This Poem</p>
      <div class="archive-letter-body"><?= e($letter['letter_body']) ?></div>
    <?php else: ?>
      <div class="archive-locked">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        <div>
          <p style="margin:0 0 4px;font-size:13.5px">The poet sealed a private letter about this poem.</p>
          <p class="archive-countdown"><?= archive_countdown($letter['unlocks_at']) ?></p>
          <p style="margin:4px 0 0;font-size:12px;color:var(--muted)">Opens <?= date('M j, Y', strtotime($letter['unlocks_at'])) ?></p>
        </div>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- Unfinished room CTA -->
  <?php if (!$poem['is_complete'] && $poem['collab_open'] && !$collab && $user && !$isOwner): ?>
  <div class="soft-panel">
    <h3>The Unfinished Room</h3>
    <p style="font-size:14px;color:var(--text-soft);margin:0 0 16px">This poem is waiting for one final line. The poet will approve it before it becomes permanent.</p>
    <button class="btn dark" data-line-modal="<?= $poem['id'] ?>">Add Your Line</button>
  </div>
  <?php elseif (!$poem['is_complete'] && $poem['collab_open'] && !$user): ?>
  <div class="soft-panel">
    <h3>The Unfinished Room</h3>
    <p style="font-size:14px;color:var(--text-soft);margin:0 0 16px">This poem is waiting for one final line.</p>
    <a class="btn dark" href="<?= url('login') ?>">Log in to contribute</a>
  </div>
  <?php endif; ?>

  <!-- Comments -->
  <section class="comments-section" id="commentsSection">
    <h3>Comments (<span id="commentCount2"><?= count($rootComments) ?></span>)</h3>
    <?php if ($user): ?>
    <form class="comment-form" id="commentForm">
      <input type="hidden" name="poem_id" value="<?= $poem['id'] ?>">
      <input type="hidden" name="parent_id" id="commentParentId" value="">
      <img src="<?= e($user['avatar_url'] ?: url('assets/img/avatar.svg')) ?>" alt=""
           onerror="this.onerror=null;this.src='<?= url('assets/img/avatar.svg') ?>'">
      <div class="comment-form-inner">
        <div id="replyBanner" style="display:none;font-size:12px;color:var(--muted);margin-bottom:6px;display:none">
          Replying to <b id="replyToName"></b>
          <button type="button" class="link-btn" style="margin-left:8px" id="cancelReply">Cancel</button>
        </div>
        <textarea name="body" id="commentBody" placeholder="Share your thoughts…" rows="2" maxlength="600"></textarea>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px">
          <span style="font-size:12px;color:var(--muted)"><span id="commentCharCount">0</span>/600</span>
          <button type="submit" class="btn dark sm">Post</button>
        </div>
      </div>
    </form>
    <?php else: ?><p style="font-size:13.5px;color:var(--muted);margin-bottom:22px"><a href="<?= url('login') ?>" style="color:var(--text);font-weight:600">Log in</a> to leave a comment.</p><?php endif; ?>
    <div id="commentsList">
      <?php foreach ($rootComments as $c): ?>
        <?php render_comment($c, false, (int)$poem['user_id'], $isOwner, is_creator(), $user, $fb); ?>
      <?php endforeach; ?>
      <?php if (empty($rootComments)): ?><p style="font-size:13.5px;color:var(--muted);padding:16px 0">No comments yet.</p><?php endif; ?>
    </div>
  </section>
</section>
