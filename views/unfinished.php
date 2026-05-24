<?php $user = current_user(); ?>
<div class="page-head">
  <h1>The Unfinished Room</h1>
  <p>A poem is not complete without another soul.</p>
</div>
<nav class="tabs">
  <button class="active" data-unfinished-tab="open">Open Poems</button>
  <button data-unfinished-tab="mine">My Contributions</button>
</nav>

<div data-unfinished-panel="open">
  <?php if (empty($poems)): ?>
  <div class="empty-state">
    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
    <h3>No open poems right now</h3>
    <p>All poems have found their second voice, or no one has planted an unfinished one yet.</p>
    <a class="btn dark" href="<?= url('write') ?>" style="margin-top:14px;display:inline-flex">Plant an unfinished poem</a>
  </div>
  <?php else: ?>
  <div class="unfinished-grid">
    <?php foreach ($poems as $p): ?>
    <article class="unfinished-card">
      <?= thumb_div($p, 'unfinished-thumb', 'min-height:100px') ?>
      <div style="min-width:0">
        <h2><a href="<?= url('poem/'.$p['id']) ?>" style="text-decoration:none;color:inherit"><?= e($p['title'] ?: 'Untitled Poem') ?></a></h2>
        <small style="color:var(--muted);font-style:italic">by a hidden poet · <?= ago($p['created_at']) ?></small>
        <p class="excerpt-text"><?= e(excerpt($p['body'], 3)) ?></p>
        <small style="color:var(--muted);font-size:11.5px">Open for one final line</small>
      </div>
      <!-- Always visible add button — fixes mobile hidden button issue -->
      <button class="btn dark unfinished-add-btn" data-line-modal="<?= $p['id'] ?>">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        <span class="add-label">Add your line</span>
      </button>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<div data-unfinished-panel="mine" class="hidden">
  <?php if (empty($contributions)): ?>
  <div class="empty-state">
    <h3>No contributions yet</h3>
    <p>Add a final line to an open poem and it will appear here.</p>
  </div>
  <?php else: ?>
  <div style="display:grid;gap:12px">
    <?php foreach ($contributions as $c): ?>
    <div class="contribution-card">
      <h3><a href="<?= url('poem/'.$c['id']) ?>" style="text-decoration:none;color:inherit"><?= e($c['title'] ?: 'Untitled Poem') ?></a></h3>
      <div class="fused-preview"><?= e($c['line']) ?></div>
      <div class="meta-row">
        <span>by <?= e($c['author']) ?></span>
        <span>·</span>
        <span><?= ago($c['collab_date']) ?></span>
        <?php $st = $c['collab_status'] ?? 'pending'; ?>
        <span class="collab-status-badge collab-<?= $st ?>"><?= ucfirst($st) ?></span>
        <?php if ($st !== 'approved'): ?>
        <button class="link-btn" style="margin-left:auto"
          data-edit-collab="<?= $c['collab_id'] ?>"
          data-collab-line="<?= e($c['line']) ?>">Edit</button>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
