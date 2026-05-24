<div class="creator-page-head">
  <h1>Promotions</h1>
</div>

<?php if (!empty($sent_result)): ?><div class="dash-notice"><?= e($sent_result) ?></div><?php endif; ?>
<?php if (!smtp_configured()): ?><div class="dash-warning">SMTP is not configured. Emails will remain queued or fail until SMTP is added to .env.</div><?php endif; ?>

<div class="dash-columns">
  <section class="dash-panel">
    <h3>Queue Promotional Email</h3>
    <form method="post" action="<?= url('creator/promotions/send') ?>" class="creator-form">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <label>Subject</label><input name="subject" required maxlength="180">
      <label>Message body</label><textarea name="message_body" rows="8" required></textarea>
      <label>Optional ebook link</label>
      <select name="ebook_id">
        <option value="">No ebook link</option>
        <?php foreach ($ebooks as $ebook): ?><option value="<?= (int)$ebook['id'] ?>"><?= e($ebook['title']) ?></option><?php endforeach; ?>
      </select>
      <button class="btn dark" type="submit">Queue emails</button>
    </form>
    <p class="creator-help">Recipients are verified users who accepted the Terms and have not unsubscribed.</p>
  </section>

  <section class="dash-panel">
    <h3>Email Queue</h3>
    <div class="dash-card mini"><b><?= number_format((int)$queued) ?></b><span>Queued emails</span></div>
    <form method="post" action="<?= url('creator/promotions/process') ?>" style="margin-top:14px">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <button class="btn" type="submit">Send next 20</button>
    </form>
    <p class="creator-help">Sending is rate-limited in batches to protect the server.</p>
  </section>
</div>

<div class="dash-panel table-wrap" style="margin-top:20px">
  <h3>Recent Campaigns</h3>
  <table class="creator-table">
    <thead><tr><th>Date</th><th>Subject</th><th>Ebook</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $p): ?>
    <tr><td style="color:#6a8070"><?= e($p['created_at']) ?></td><td><?= e($p['subject']) ?></td><td><?= $p['ebook_id'] ? '#'.(int)$p['ebook_id'] : 'None' ?></td></tr>
    <?php endforeach; ?>
    <?php if (empty($recent)): ?><tr><td colspan="3" style="text-align:center;color:#6a8070;padding:28px">No promotions yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
