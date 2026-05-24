<?php $user = current_user(); ?>
<div class="page-head">
  <h1>Community</h1>
  <p>Notifications, writers, and connections.</p>
</div>

<nav class="tabs">
  <button class="active" data-community-tab="notifications">Notifications</button>
  <button data-community-tab="writers">Writers</button>
</nav>

<!-- Notifications -->
<div data-community-panel="notifications">
  <?php if (empty($items)): ?>
  <div class="empty-state">
    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
    <h3>Nothing yet</h3><p>Likes, comments, and follows will appear here.</p>
  </div>
  <?php else: ?>
  <div class="notif-list">
    <?php foreach ($items as $n): ?>
    <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
      <img src="<?= e($n['avatar_url'] ?: url('assets/img/avatar.svg')) ?>" alt="">
      <div>
        <div class="notif-text">
          <?php if ($n['type'] === 'creator_warning'): ?>
          <span style="color:var(--warning)">⚠ <?= e($n['message']) ?></span>
          <?php else: ?>
          <b><?= e($n['username']) ?></b> <?= e($n['message']) ?>
          <?php if ($n['poem_id']): ?> — <a href="<?= url('poem/'.$n['poem_id']) ?>" style="color:var(--text);text-decoration:underline">view poem</a><?php endif; ?>
          <?php endif; ?>
        </div>
        <div class="notif-time"><?= ago($n['created_at']) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Writers -->
<div data-community-panel="writers" class="hidden">
  <?php if (empty($users_list)): ?>
  <div class="empty-state"><h3>No writers found</h3></div>
  <?php else: ?>
  <div>
    <?php foreach ($users_list as $u): ?>
    <div class="user-card" style="display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border-soft)">
      <a href="<?= url('profile/'.$u['id']) ?>" style="display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit;flex:1">
        <img src="<?= e($u['avatar_url'] ?: url('assets/img/avatar.svg')) ?>" style="width:40px;height:40px;border-radius:50%;object-fit:cover" alt="">
        <div class="user-card-info">
          <b><?= e($u['username']) ?></b>
          <small><?= e($u['bio'] ? mb_substr($u['bio'],0,60).(strlen($u['bio'])>60?'…':'') : 'Poet on Verse') ?></small>
        </div>
        <small data-follower-count-for="<?= (int)$u['id'] ?>" style="color:var(--muted);font-size:12px;margin-left:auto;margin-right:12px"><?= (int)$u['followers'] ?> followers</small>
      </a>
      <?php if ($user && $user['id'] != $u['id']): ?>
      <button class="btn sm follow-btn <?= $u['is_following'] ? 'following' : '' ?>"
              data-follow="<?= $u['id'] ?>"
              style="flex-shrink:0">
        <?= $u['is_following'] ? 'Following' : 'Follow' ?>
      </button>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
