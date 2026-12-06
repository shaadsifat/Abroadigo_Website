<!DOCTYPE html>
<html lang="en"><body style="margin:0;background:#F6F8FB;font-family:Arial,Helvetica,sans-serif;color:#0F172A">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F6F8FB;padding:32px 12px"><tr><td align="center">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border:1px solid #E5EAF1;border-radius:14px">
    <tr><td style="padding:32px 32px 8px"><strong style="font-size:20px;color:#093561">Abroadi<span style="color:#DC0D1D">go</span></strong></td></tr>
    <tr><td style="padding:8px 32px 0;font-size:16px;line-height:1.6">
      <p>Hi <?= e($name) ?>,</p>
      <p>Someone (hopefully you) asked to reset the password for your Abroadigo admin account. Tap the button to choose a new one. The link works for 30 minutes.</p>
    </td></tr>
    <tr><td style="padding:16px 32px"><a href="<?= e($link) ?>" style="display:inline-block;background:#DC0D1D;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:999px">Choose a new password</a></td></tr>
    <tr><td style="padding:0 32px 32px;font-size:13px;line-height:1.6;color:#475569">
      <p>If you did not ask for this, you can ignore this email — your password stays the same.</p>
      <p style="word-break:break-all">Link: <?= e($link) ?></p>
    </td></tr>
  </table>
</td></tr></table>
</body></html>
