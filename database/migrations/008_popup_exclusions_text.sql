-- 008: popup exclusions become an editable textarea (one address per line) in Settings → Popups.
UPDATE settings SET `type` = 'text', `value` = '/contact\n/thank-you\n/privacy-policy\n/terms\n/disclaimer'
 WHERE `group` = 'popups' AND `key` = 'excluded' AND `type` = 'json';
