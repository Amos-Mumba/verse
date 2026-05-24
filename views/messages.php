<?php $fb = url('assets/img/avatar.svg'); ?>
<div class="messages-page">
  <div class="page-head">
    <h1>Messages</h1>
    <p>Your conversations.</p>
  </div>

  <?php if (empty($conversations)): ?>
  <div class="empty-state">
    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    <h3>No messages yet</h3>
    <p>Visit a writer's profile and start a conversation.</p>
  </div>
  <?php else: ?>
  <div class="conversation-list">
    <?php foreach ($conversations as $c): ?>
    <a href="<?= url('messages/'.$c['id']) ?>" class="conversation-row">
      <img src="<?= e($c['avatar_url'] ?: $fb) ?>" alt="" onerror="this.onerror=null;this.src='<?= $fb ?>'">
      <div class="conversation-info">
        <b class="conversation-name"><?= e($c['username']) ?></b>
        <span class="conversation-time"><?= ago($c['last_msg']) ?></span>
      </div>
      <?php if ((int)$c['unread']): ?><em class="unread-badge"><?= (int)$c['unread'] ?></em><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
