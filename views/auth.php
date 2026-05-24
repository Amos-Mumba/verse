<?php
$mode = $mode ?? 'login';
$isRegister = ($mode === 'register');
$IS_DEV = in_array($_ENV['APP_ENV'] ?? 'production', ['local','development'], true);
?>
<style>
  .app-shell{grid-template-columns:0 1fr}
  .sidebar{display:none!important}
  .main-content{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px}
  .mobile-header{display:none!important}
</style>

<?php if ($mode === 'verified'): ?>
<div class="auth-card auth-center">
  <h1>Email verified</h1>
  <p>Your account is now active.</p>
  <a href="<?= url('') ?>" class="btn dark">Go to Verse</a>
</div>
<?php elseif ($mode === 'verify_failed'): ?>
<div class="auth-card auth-center">
  <h1>Invalid link</h1>
  <div class="error-msg"><?= e($error) ?></div>
  <a href="<?= url('login') ?>" class="btn dark">Back to login</a>
</div>
<?php elseif ($mode === 'verify_required'): ?>
<div class="auth-card auth-center">
  <h1>Verify your email</h1>
  <p>Check <?= e($email ?? 'your inbox') ?> for a verification link before using the full platform.</p>
  <?php if (!smtp_configured() && !$IS_DEV): ?>
  <div class="error-msg">SMTP is not configured, so Verse cannot send verification email yet. Configure SMTP in <code>.env</code>.</div>
  <?php endif; ?>
  <?php if ($IS_DEV): ?><p class="auth-note">Local mode auto-verifies new accounts.</p><?php endif; ?>
  <button class="btn ghost" id="resendVerifyBtn" style="margin-top:12px">Resend verification email</button>
  <a href="<?= url('logout') ?>" class="btn ghost" onclick="event.preventDefault();document.getElementById('logoutAuth').submit()" style="margin-top:8px">Log out</a>
  <form id="logoutAuth" method="post" action="<?= url('logout') ?>" style="display:none"><input type="hidden" name="csrf" value="<?= csrf() ?>"></form>
</div>
<script>
document.getElementById('resendVerifyBtn')?.addEventListener('click', async function() {
  this.disabled = true; this.textContent = 'Sending…';
  const j = await api('api/verify/resend', {});
  toast(j.message, j.success ? 'default' : 'error');
  this.disabled = false; this.textContent = 'Resend verification email';
});
</script>
<?php elseif ($mode === 'forgot'): ?>
<div class="auth-card">
  <a class="auth-brand" href="<?= url('') ?>">Verse</a>
  <h1>Reset password</h1>
  <p>Enter your email and we will send a secure reset link if the account exists.</p>
  <?php if (!empty($notice)): ?><div class="success-msg"><?= e($notice) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="error-msg"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <div class="field">
      <label class="field-label">Email</label>
      <input type="email" name="email" required autocomplete="email" placeholder="you@example.com">
    </div>
    <?php if (captcha_enabled()): ?><?= captcha_html() ?><?php endif; ?>
    <button class="btn dark auth-submit" type="submit">Send reset link</button>
  </form>
  <p class="auth-switch"><a href="<?= url('login') ?>">Back to login</a></p>
</div>
<?php elseif ($mode === 'reset'): ?>
<div class="auth-card">
  <a class="auth-brand" href="<?= url('') ?>">Verse</a>
  <h1>Choose a new password</h1>
  <?php if (!empty($error)): ?><div class="error-msg"><?= e($error) ?></div><?php endif; ?>
  <?php if (empty($valid)): ?>
    <p class="auth-note">This reset link is invalid or expired. Request a new one.</p>
    <a href="<?= url('forgot-password') ?>" class="btn dark">Request new link</a>
  <?php else: ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
    <div class="field">
      <label class="field-label">New password</label>
      <div class="password-wrap">
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password"></button>
      </div>
    </div>
    <div class="field">
      <label class="field-label">Confirm password</label>
      <div class="password-wrap">
        <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password">
        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password"></button>
      </div>
    </div>
    <button class="btn dark auth-submit" type="submit">Update password</button>
  </form>
  <?php endif; ?>
</div>
<?php elseif ($mode === 'reset_done'): ?>
<div class="auth-card auth-center">
  <h1>Password updated</h1>
  <p>You can log in with your new password.</p>
  <a href="<?= url('login') ?>" class="btn dark">Log in</a>
</div>
<?php elseif ($mode === 'unsubscribed'): ?>
<div class="auth-card auth-center">
  <h1>Unsubscribed</h1>
  <p>You will no longer receive promotional emails from Verse.</p>
  <a href="<?= url('') ?>" class="btn dark">Return to Verse</a>
</div>
<?php else: ?>
<div class="auth-card">
  <a class="auth-brand" href="<?= url('') ?>">Verse</a>
  <h1><?= $isRegister ? 'Join Verse' : 'Welcome back' ?></h1>
  <p><?= $isRegister ? 'Create your writing account.' : 'Sign in to your account.' ?></p>

  <?php if (!empty($error)): ?><div class="error-msg"><?= e($error) ?></div><?php endif; ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= csrf() ?>">
    <?php if ($isRegister): ?>
    <div class="field">
      <label class="field-label">Username</label>
      <input name="username" required minlength="2" maxlength="40" placeholder="Your pen name" autocomplete="username" pattern="[a-zA-Z0-9_.\-]+" value="<?= e($_POST['username'] ?? '') ?>">
    </div>
    <?php endif; ?>
    <div class="field">
      <label class="field-label">Email</label>
      <input type="email" name="email" required placeholder="you@example.com" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
    </div>
    <div class="field">
      <label class="field-label">Password</label>
      <div class="password-wrap">
        <input type="password" name="password" required minlength="8" placeholder="<?= $isRegister ? 'At least 8 characters' : 'Your password' ?>" autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>">
        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password"></button>
      </div>
    </div>
    <?php if (captcha_enabled()): ?><?= captcha_html() ?><?php endif; ?>
    <button class="btn dark auth-submit" type="submit"><?= $isRegister ? 'Create account' : 'Log in' ?></button>
  </form>

  <p class="auth-switch">
    <?= $isRegister ? 'Already have an account?' : "Don't have an account?" ?>
    <a href="<?= url($isRegister ? 'login' : 'register') ?>"><?= $isRegister ? 'Log in' : 'Join Verse' ?></a>
  </p>
  <?php if (!$isRegister): ?><p class="auth-switch"><a href="<?= url('forgot-password') ?>">Forgot password?</a></p><?php endif; ?>

  <?php if ($IS_DEV): ?>
  <div class="dev-note"><b>Dev mode</b> - creator@verse.local / password123</div>
  <?php elseif (!smtp_configured()): ?>
  <div class="dev-note"><b>Email setup needed</b> - configure SMTP in <code>.env</code> for verification and resets.</div>
  <?php endif; ?>
</div>
<?php endif; ?>
