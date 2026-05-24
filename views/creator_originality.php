<div class="creator-page-head">
  <h1>Originality Review <small>(<?= count($poems) ?>)</small></h1>
</div>

<?php if (empty($poems)): ?>
<div class="dash-panel empty-dark">No poems need originality review.</div>
<?php else: ?>
<div class="dash-panel table-wrap">
  <table class="creator-table">
    <thead><tr><th>Poem</th><th>Writer</th><th>Status</th><th>Score</th><th>Notes</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($poems as $p): ?>
    <tr>
      <td><a href="<?= url('poem/'.$p['id']) ?>" style="color:#ede8dd;text-decoration:none;font-weight:600"><?= e($p['title']) ?></a></td>
      <td><?= e($p['username']) ?></td>
      <td><span class="badge badge-user"><?= e($p['originality_status']) ?></span></td>
      <td><?= (int)$p['originality_score'] ?></td>
      <td style="color:#6a8070;max-width:320px"><?= nl2br(e($p['originality_notes'])) ?></td>
      <td>
        <form method="post" action="<?= url('creator/originality/action') ?>" class="inline-actions">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <input type="hidden" name="poem_id" value="<?= (int)$p['id'] ?>">
          <button class="btn sm" name="review_action" value="approve">Approve</button>
          <button class="btn sm" name="review_action" value="revision">Request revision</button>
          <button class="btn sm" name="review_action" value="warn">Warn</button>
          <button class="btn sm danger" name="review_action" value="reject">Reject</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
