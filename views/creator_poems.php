<div style="margin-bottom:28px">
  <h1 style="font:500 28px var(--font-serif);margin:0;color:#ede8dd">
    Poems <small style="font-size:16px;font-weight:400;color:#6a8070">(<?= count($poems) ?>)</small>
  </h1>
</div>
<div class="dash-panel" style="overflow-x:auto">
  <table class="creator-table">
    <thead>
      <tr><th>Poem</th><th>Mood</th><th>Likes</th><th>Status</th><th>Date</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($poems as $p): ?>
    <tr>
      <td>
        <div style="display:flex;align-items:center;gap:10px">
          <?= thumb_div($p, 'dark-thumb', 'width:34px;height:30px') ?>
          <div>
            <a href="<?= url('poem/'.$p['id']) ?>" style="color:#ede8dd;text-decoration:none;font-weight:600;display:block"><?= e($p['title'] ?: 'Untitled Poem') ?></a>
            <span style="font-size:11.5px;color:#6a8070">by <?= e($p['username']) ?></span>
          </div>
        </div>
      </td>
      <td><span style="color:<?= mood_color($p['mood']) ?>;font-size:12px;font-weight:600"><?= e($p['custom_mood_label'] ?: ucfirst($p['mood'])) ?></span></td>
      <td style="color:#6a8070"><?= (int)$p['like_count'] ?></td>
      <td><span class="badge <?= $p['status']==='published'?'badge-creator':'badge-user' ?>"><?= e($p['status']) ?></span></td>
      <td style="color:#6a8070;font-size:12px"><?= date('M j Y', strtotime($p['created_at'])) ?></td>
      <td style="white-space:nowrap">
        <a href="<?= url('poem/'.$p['id'].'/edit') ?>" class="btn sm" style="background:#1f2d26;border-color:#273530;color:#ede8dd;font-size:11px;margin-right:4px">Edit</a>
        <form method="post" action="<?= url('poem/'.$p['id'].'/delete') ?>" style="display:inline" onsubmit="return confirm('Delete permanently?')">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <button type="submit" class="btn sm" style="background:#4a1c1a;border-color:transparent;color:#e07d7a;font-size:11px">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
