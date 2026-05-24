<div style="margin-bottom:28px">
  <h1 style="font:500 28px var(--font-serif);margin:0;color:#ede8dd">
    Reports <small style="font-size:16px;font-weight:400;color:#6a8070">(<?= count($reports) ?> pending)</small>
  </h1>
</div>
<?php if (empty($reports)): ?>
<div class="dash-panel" style="text-align:center;padding:40px;color:#6a8070">
  <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#6a8070" stroke-width="1.5" style="margin:0 auto 14px"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
  <p>No open reports. The platform is clean.</p>
</div>
<?php else: ?>
<div class="dash-panel" style="overflow-x:auto">
  <table class="creator-table">
    <thead><tr><th>Type</th><th>Poem / Comment</th><th>Reporter</th><th>Reported user</th><th>Reason</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($reports as $r): ?>
    <tr>
      <td><span class="badge badge-user"><?= e($r['report_type'] ?? 'poem') ?></span></td>
      <td>
        <?php if ($r['poem_id']): ?><a href="<?= url('poem/'.$r['poem_id']) ?>" style="color:#ede8dd;text-decoration:none"><?= e($r['poem_title'] ?: 'Untitled') ?></a><?php else: ?><span style="color:#6a8070">Deleted</span><?php endif; ?>
        <?php if (!empty($r['comment_snapshot'])): ?><div class="report-comment-body"><?= e($r['comment_snapshot']) ?></div><?php endif; ?>
      </td>
      <td style="color:#b8c8b8"><?= e($r['reporter'] ?: 'Anonymous') ?></td>
      <td style="color:#b8c8b8"><?= e($r['reported_user'] ?? 'Poem author') ?></td>
      <td style="color:#6a8070"><?= e($r['reason']) ?></td>
      <td style="color:#6a8070;font-size:12px"><?= date('M j Y', strtotime($r['created_at'])) ?></td>
      <td>
        <div style="display:flex;gap:6px;flex-wrap:wrap">
          <?php if ($r['poem_id']): ?>
          <form method="post" action="<?= url('poem/'.$r['poem_id'].'/delete') ?>" onsubmit="return confirm('Delete this poem?')">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            <button type="submit" class="btn sm" style="background:#4a1c1a;border-color:transparent;color:#e07d7a;font-size:11px">Delete poem</button>
          </form>
          <form method="post" action="<?= url('creator/reports/warn') ?>">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
            <button type="submit" class="btn sm" style="background:#4a3800;border-color:transparent;color:#f0c040;font-size:11px">Warn user</button>
          </form>
          <?php endif; ?>
          <?php if (!empty($r['comment_id'])): ?>
          <form method="post" action="<?= url('creator/reports/remove-comment') ?>" onsubmit="return confirm('Remove this reported comment?')">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
            <button type="submit" class="btn sm" style="background:#4a1c1a;border-color:transparent;color:#e07d7a;font-size:11px">Remove comment</button>
          </form>
          <?php endif; ?>
          <form method="post" action="<?= url('creator/reports/dismiss') ?>">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
            <button type="submit" class="btn sm" style="background:#1f2d26;border-color:#273530;color:#ede8dd;font-size:11px">Dismiss</button>
          </form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
