<div style="margin-bottom:28px">
  <h1 style="font:500 28px var(--font-serif);margin:0 0 4px;color:#ede8dd">Moods &amp; Audio</h1>
  <p class="dash-subtitle">Manage default images, colors, and Slow Read audio for each mood.</p>
</div>

<?php if (empty($mood_settings)): ?>
<div class="dash-panel" style="text-align:center;padding:40px;color:#6a8070">
  <p>No mood settings found. Run the seed SQL to populate defaults.</p>
</div>
<?php else: ?>
<div class="dash-panel">
  <?php foreach ($mood_settings as $ms):
    // Safe guard: skip if not an array
    if (!is_array($ms)) continue;
  ?>
  <div data-mood-row>
    <div class="mood-edit-row">
      <span class="mood-color-dot" style="background:<?= e($ms['color'] ?? '#888') ?>"></span>
      <div style="flex:1">
        <div style="font-size:14px;font-weight:500;color:#ede8dd"><?= e($ms['label'] ?? $ms['mood_key'] ?? '') ?></div>
        <div style="font-size:11.5px;color:#6a8070">
          <?php if (!empty($ms['default_audio_url'])): ?><?= e($ms['default_audio_url']) ?><?php else: ?>No audio set<?php endif; ?>
        </div>
      </div>
      <button class="btn sm" data-mood-edit style="background:#1f2d26;border-color:#273530;color:#ede8dd;font-size:11px">Edit</button>
    </div>
    <!-- Inline edit form -->
    <div class="mood-form hidden">
      <h3 style="color:#ede8dd;margin:0 0 4px">Edit: <?= e($ms['label'] ?? '') ?></h3>
      <form method="post" action="<?= url('creator/moods/update') ?>">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <input type="hidden" name="mood_key" value="<?= e($ms['mood_key'] ?? '') ?>">
        <label>Display Label</label>
        <input name="label" value="<?= e($ms['label'] ?? '') ?>">
        <label>Colour</label>
        <input type="color" name="color" value="<?= e($ms['color'] ?? '#888888') ?>" style="height:42px;padding:6px">
        <label>Default Audio URL or YouTube link</label>
        <input name="default_audio_url" placeholder="https://youtube.com/… or silence" value="<?= e($ms['default_audio_url'] ?? '') ?>">
        <label>Default Image URL</label>
        <input name="default_image_url" placeholder="https://…/image.jpg" value="<?= e($ms['default_image_url'] ?? '') ?>">
        <div style="display:flex;gap:10px;margin-top:16px">
          <button type="submit" class="btn dark">Save Changes</button>
          <button type="button" class="btn" data-mood-edit style="background:#1f2d26;border-color:#273530;color:#ede8dd">Cancel</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
