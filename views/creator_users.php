<?php $flashError = flash_get('error'); $flashSuccess = flash_get('success'); ?>
<div style="margin-bottom:28px;display:flex;align-items:center;justify-content:space-between">
  <h1 style="font:500 28px var(--font-serif);margin:0;color:#ede8dd">Users <small style="font-size:16px;font-weight:400;color:#6a8070">(<?= count($users_list) ?>)</small></h1>
</div>
<?php if ($flashError): ?><div class="dash-warning"><?= e($flashError) ?></div><?php endif; ?>
<?php if ($flashSuccess): ?><div class="dash-notice"><?= e($flashSuccess) ?></div><?php endif; ?>
<div class="dash-panel" style="overflow-x:auto">
  <table class="creator-table">
    <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($users_list as $u): $isSelf = current_user() && current_user()['id'] == $u['id']; ?>
    <tr>
      <td>
        <div style="display:flex;align-items:center;gap:10px">
          <img src="<?= e($u['avatar_url'] ?: url('assets/img/avatar.svg')) ?>" style="width:30px;height:30px;border-radius:50%;object-fit:cover;background:#273530" alt="">
          <a href="<?= url('profile/'.$u['id']) ?>" style="color:#ede8dd;text-decoration:none;font-weight:600"><?= e($u['username']) ?></a>
        </div>
      </td>
      <td style="color:#6a8070"><?= e($u['email']) ?></td>
      <td><span class="badge <?= $u['role']==='creator'?'badge-creator':($u['suspended']?'badge-suspended':'badge-user') ?>"><?= $u['suspended']?'suspended':e($u['role']) ?></span></td>
      <td style="color:#6a8070"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
      <td style="white-space:nowrap">
        <?php if ($isSelf): ?>
        <span class="protected-note">Current creator account - protected</span>
        <?php else: ?>
        <form method="post" action="<?= url('creator/users/suspend') ?>" style="display:inline">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
          <button type="submit" class="btn sm" style="background:<?= $u['suspended']?'#2a6048':'#4a1c1a' ?>;border-color:transparent;color:#ede8dd;font-size:11px">
            <?= $u['suspended']?'Restore':'Suspend' ?>
          </button>
        </form>
        <!-- Send warning -->
        <button class="btn sm" style="background:#1f2d26;border-color:#273530;color:#ede8dd;font-size:11px"
          onclick="document.getElementById('warnForm<?= $u['id'] ?>').classList.toggle('hidden')">Warn</button>
        <form id="warnForm<?= $u['id'] ?>" method="post" action="<?= url('creator/users/warn') ?>" class="hidden" style="margin-top:8px">
          <input type="hidden" name="csrf" value="<?= csrf() ?>">
          <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
          <input name="warning_message" placeholder="Warning message…" style="background:#1a2420;border-color:#273530;color:#ede8dd;margin-bottom:6px;font-size:12px;padding:7px 10px">
          <button type="submit" class="btn sm" style="background:#b07800;border-color:#b07800;color:#fff;font-size:11px">Send Warning</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
