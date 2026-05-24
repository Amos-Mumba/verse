<div class="creator-page-head">
  <h1>Audit Logs</h1>
  <div style="display:flex;gap:8px">
    <a class="btn sm" href="<?= url('creator/audit?'.http_build_query(array_filter(['q'=>$q,'type'=>$type,'csv'=>1]))) ?>">Download CSV</a>
    <a class="btn sm" href="<?= url('creator/audit?'.http_build_query(array_filter(['q'=>$q,'type'=>$type,'json'=>1]))) ?>">Download JSON</a>
  </div>
</div>

<form class="creator-filter" method="get" action="<?= url('creator/audit') ?>">
  <input name="q" placeholder="Search action, type, reason" value="<?= e($q ?? '') ?>">
  <select name="type">
    <option value="">All types</option>
    <?php foreach (['poem','comment','report','ebook','ebook_order','promotion_email','mood_settings','originality_review','user'] as $t): ?>
    <option value="<?= $t ?>" <?= ($type ?? '')===$t?'selected':'' ?>><?= e($t) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn sm" type="submit">Filter</button>
</form>

<div class="dash-panel table-wrap">
  <table class="creator-table">
    <thead><tr><th>Date</th><th>Actor</th><th>Action</th><th>Entity</th><th>Reason</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $log): ?>
    <tr>
      <td style="color:#6a8070"><?= e($log['created_at']) ?></td>
      <td><?= e($log['actor'] ?? ('User #'.$log['actor_id'])) ?></td>
      <td><span class="badge badge-user"><?= e($log['action']) ?></span></td>
      <td><?= e($log['entity_type']) ?> #<?= e($log['entity_id']) ?></td>
      <td style="color:#b8c8b8"><?= e($log['reason']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($logs)): ?><tr><td colspan="5" style="color:#6a8070;text-align:center;padding:28px">No audit logs found.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
