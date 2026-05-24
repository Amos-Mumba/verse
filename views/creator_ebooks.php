<div class="creator-page-head">
  <h1>Ebooks</h1>
</div>

<div class="dash-columns">
  <section class="dash-panel">
    <h3>Create Ebook</h3>
    <form method="post" action="<?= url('creator/ebooks/save') ?>" class="creator-form">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="hidden" name="ebook_id" value="">
      <label>Title</label><input name="title" required>
      <label>Description</label><textarea name="description" rows="3"></textarea>
      <label>Cover image URL</label><input name="cover_image_url" placeholder="https://.../cover.jpg">
      <label>Preview text</label><textarea name="preview_text" rows="3"></textarea>
      <label>Price</label><input name="price" placeholder="K150 / $12">
      <label>Payment instructions</label><textarea name="payment_instructions" rows="4" required></textarea>
      <button class="btn dark" type="submit">Save ebook</button>
    </form>
  </section>

  <section class="dash-panel">
    <h3>Current Ebooks</h3>
    <?php foreach ($ebooks as $book): ?>
    <div class="dark-row">
      <div><b><?= e($book['title']) ?></b><small><?= e($book['price']) ?></small></div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($ebooks)): ?><p style="color:#6a8070">No ebooks yet.</p><?php endif; ?>
  </section>
</div>

<div class="dash-panel table-wrap" style="margin-top:20px">
  <h3>Payment Proofs</h3>
  <table class="creator-table">
    <thead><tr><th>Book</th><th>User</th><th>Transaction</th><th>Proof</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
    <tr>
      <td><?= e($o['title']) ?></td>
      <td><?= e($o['username']) ?><br><small style="color:#6a8070"><?= e($o['email']) ?></small></td>
      <td><?= e($o['transaction_id']) ?></td>
      <td><?php if ($o['screenshot_path']): ?><a href="<?= url($o['screenshot_path']) ?>" target="_blank" style="color:#b8c8b8">View</a><?php else: ?><span style="color:#6a8070">None</span><?php endif; ?></td>
      <td><span class="badge badge-user"><?= e($o['status']) ?></span></td>
      <td style="color:#6a8070"><?= e($o['created_at']) ?></td>
      <td>
        <form method="post" action="<?= url('creator/ebooks/order') ?>" class="inline-actions">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
          <button class="btn sm" name="status" value="approved">Approve</button>
          <button class="btn sm danger" name="status" value="rejected">Reject</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($orders)): ?><tr><td colspan="7" style="text-align:center;color:#6a8070;padding:28px">No payment proofs yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
