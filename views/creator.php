<div style="margin-bottom:6px;display:flex;align-items:center;justify-content:space-between">
  <div>
    <h1 style="font:500 28px var(--font-serif);margin:0 0 4px;color:#ede8dd">Dashboard</h1>
    <p class="dash-subtitle">Verse Creator Panel</p>
  </div>
  <a class="btn" href="<?= url('') ?>" style="background:#1f2d26;border-color:#273530;color:#ede8dd;font-size:13px">← View Site</a>
</div>

<div class="dash-grid">
  <?php foreach ($stats as $label => $value): ?>
  <div class="dash-card"><b><?= number_format((int)$value) ?></b><span><?= e($label) ?></span></div>
  <?php endforeach; ?>
</div>

<div class="dash-columns">
  <section class="dash-panel">
    <h3>Recent Poems</h3>
    <?php foreach ($recent as $p): ?>
    <a class="dark-row" href="<?= url('poem/'.$p['id']) ?>">
      <?= thumb_div($p, 'dark-thumb') ?>
      <div><b><?= e($p['title'] ?: 'Untitled Poem') ?></b><small><?= e($p['username']) ?> · <?= ago($p['created_at']) ?></small></div>
    </a>
    <?php endforeach; ?>
    <a class="btn" href="<?= url('creator/poems') ?>" style="background:#1f2d26;border-color:#273530;color:#ede8dd;margin-top:14px;font-size:12px">View all poems →</a>
  </section>
  <section class="dash-panel">
    <h3>Mood Settings</h3>
    <?php foreach ($mood_settings as $ms): ?>
    <div class="mood-edit-row">
      <span class="mood-color-dot" style="background:<?= e($ms['color']) ?>"></span>
      <div style="flex:1">
        <div style="font-size:14px;font-weight:500"><?= e($ms['label']) ?></div>
        <div style="font-size:11.5px;color:#6a8070"><?= $ms['default_audio_url'] ? e($ms['default_audio_url']) : 'No audio set' ?></div>
      </div>
    </div>
    <?php endforeach; ?>
    <a class="btn" href="<?= url('creator/moods') ?>" style="background:#1f2d26;border-color:#273530;color:#ede8dd;margin-top:14px;font-size:12px">Manage moods →</a>
  </section>
</div>
