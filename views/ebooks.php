<?php
$user = current_user();
$ordersByEbook = [];
foreach ($myOrders ?? [] as $order) $ordersByEbook[$order['ebook_id']][] = $order;
?>
<div class="page-head">
  <h1>Ebooks</h1>
  <p>Creator books with manual payment verification.</p>
</div>

<?php if (empty($ebooks)): ?>
<div class="empty-state"><h3>No ebooks yet</h3><p>Check back soon.</p></div>
<?php else: ?>
<div class="ebook-grid">
  <?php foreach ($ebooks as $book): ?>
  <article class="ebook-card">
    <div class="ebook-cover"<?= $book['cover_image_url'] ? ' data-bg-src="'.e($book['cover_image_url']).'"' : '' ?>></div>
    <div class="ebook-body">
      <h2><?= e($book['title']) ?></h2>
      <p><?= e($book['description'] ?: $book['preview_text']) ?></p>
      <?php if ($book['preview_text']): ?><blockquote><?= e($book['preview_text']) ?></blockquote><?php endif; ?>
      <div class="ebook-price"><?= e($book['price']) ?></div>
      <?php if ($user): ?>
      <button class="btn dark" data-toggle="#ebookOrder<?= (int)$book['id'] ?>">Buy Book</button>
      <div id="ebookOrder<?= (int)$book['id'] ?>" class="ebook-order-form hidden">
        <h3>Payment instructions</h3>
        <p><?= nl2br(e($book['payment_instructions'] ?: 'Complete payment using the creator instructions, then upload proof below.')) ?></p>
        <form method="post" action="<?= url('ebooks/order') ?>" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <input type="hidden" name="ebook_id" value="<?= (int)$book['id'] ?>">
          <div class="field"><label class="field-label">Transaction ID</label><input name="transaction_id" required maxlength="120"></div>
          <div class="field"><label class="field-label">Payment screenshot</label><input type="file" name="payment_screenshot" accept="image/*" required></div>
          <button class="btn dark" type="submit">Submit proof</button>
        </form>
      </div>
      <?php else: ?>
      <a class="btn dark" href="<?= url('login') ?>">Log in to buy</a>
      <?php endif; ?>
      <?php if (!empty($ordersByEbook[$book['id']])): ?>
      <div class="ebook-order-status">
        <?php foreach ($ordersByEbook[$book['id']] as $order): ?>
        <span><?= e(ucfirst($order['status'])) ?> proof submitted <?= ago($order['created_at']) ?></span>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
