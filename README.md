# DTU Survey System — Code Audit Report

---

## CRITICAL BUG

### `admin/login.php` — Entire old page duplicated after a stray `?>`

**Severity: CRITICAL — causes a PHP fatal error / blank page.**

The file contains the full new i18n login page, then a stray closing `?>` tag, then the entire old login page (with hardcoded Amharic dual-spans) appended after it. PHP will output both HTML documents and throw errors.

**What is wrong:**
```php
// ... correct new page ends here ...
<script src="../assets/js/main.js"></script>
</body>
</html>
?>                          ← STRAY CLOSING TAG — should not exist
<!DOCTYPE html>             ← ENTIRE OLD PAGE STARTS HERE (dead duplicate)
<html lang="am">
...
<h2 class="am">የአድሚን መግቢያ</h2>
<h2 class="en" style="display:none;">Admin Login</h2>
...
</html>                     ← file ends here
```

**Fix:** Delete everything from the stray `?>` to the end of the file. Keep only the first complete page.

---

## Issues Found

---

### 1. `public/switch_lang.php` — Unused `$supported` variable

The variable `$supported = ['am', 'en']` is declared but never used. The toggle logic ignores it entirely.

```php
$supported = ['am', 'en']; // ← declared but never referenced
$current   = $_SESSION['lang'] ?? 'am';
$_SESSION['lang'] = ($current === 'am') ? 'en' : 'am';
```

**Fix:** Remove the `$supported` line.

---

### 2. `public/submit.php` — `$_SESSION['submitted']` set but never read

```php
$_SESSION['submitted'] = true; // ← set here
header('Location: thankyou.php');
```

`thankyou.php` never checks `$_SESSION['submitted']`. It is a leftover from an earlier design. No harm, but it is dead session data written on every submission.

**Fix:** Remove the `$_SESSION['submitted'] = true;` line.

---

### 3. `db/db_setup.sql` — Stale commented-out ALTER commands

These three comment lines reference a `username` column that was removed long ago and a `emp_id` type change that is already in the `CREATE TABLE`:

```sql
-- ALTER TABLE employees MODIFY emp_id VARCHAR(50);
-- ALTER TABLE employees DROP COLUMN username;
-- ALTER TABLE employees MODIFY password VARCHAR(255) NOT NULL;
```

The `employees` table no longer has a `username` column, and `emp_id` is already `VARCHAR(50)` in the `CREATE TABLE`. These comments are misleading.

**Fix:** Remove the three stale `ALTER` comment lines.

---

### 4. `db/migration_department.sql` — Redundant with `db_setup.sql`

`db_setup.sql` already includes `department` and `is_temp_password` in the `CREATE TABLE IF NOT EXISTS employees` definition. The migration file only matters for databases created before those columns were added. It is not harmful, but should be clearly labelled as "for existing installations only" — which it already is. No action needed, just noting it is safe to ignore for fresh installs.

---

### 5. `public/index.php` — `hero_about` button links to `login.php`

The "About Us" / "ስለ እኛ" button on the hero page links to `login.php`, which is not an about page. This is a placeholder that was never replaced.

```php
<a href="login.php" class="hero-btn-outline"><?= __('hero_about') ?></a>
```

**Fix:** Either create an `about.php` page or remove the button. For now it is functional (takes user to login) but misleading.

---

### 6. `admin/import_logic.php` — SMTP credentials hardcoded in source

```php
define('SMTP_PASS', 'mnajovytdnvayoma'); // ← real app password in source code
define('SMTP_USER', 'markosabebemark@gmail.com');
```

These should be in a `.env` file or in `config/config.php`, not hardcoded in a page file. Anyone with read access to the source sees the Gmail app password.

**Fix:** Move SMTP credentials to `config/config.php` as constants, or use a `.env` file with `getenv()`.

---

### 7. `admin/import_logic.php` — Debug info leaks into `$mailErrors`

On a successful XLSX import, a diagnostic info message is pushed into `$mailErrors`:

```php
if (!empty($rows)) {
    $mailErrors[] = 'ℹ️ ' . $debugInfo . ' | Data rows to process: ...';
}
```

This means the "Email Errors" section shows a blue info message even when everything worked. It is confusing to the admin.

**Fix:** Use a separate `$infoMessages` array for diagnostic output, or remove the debug line entirely once the XLSX parsing is confirmed stable.

---

### 8. `assets/js/chatbot.js` — Dual-span labels inside chatbot HTML still use old pattern

The chatbot window HTML still uses `<span class="am">` / `<span class="en" style="display:none;">` for the quick-button labels:

```js
win.innerHTML = `
  <button class="chat-quick-btn" data-key="howToFill">
    <span class="am">እንዴት ይሞላል?</span>
    <span class="en" style="display:none;">How to fill?</span>
  </button>
  ...
`;
```

Since `main.js` no longer runs the JS that shows/hides `.am` / `.en` spans, these labels are always shown in both languages simultaneously when the chatbot is opened.

**Fix:** Replace the dual-span pattern with a single label driven by `getLang()`:
```js
const lang = getLang();
const labels = {
  howToFill: { am: 'እንዴት ይሞላል?', en: 'How to fill?' },
  ...
};
// Use labels[key][lang] when building buttons
```

---

### 9. `config/lang_helper.php` — Translation cache breaks on language switch within same request

`_loadTranslations()` uses a `static $translations = null` cache. If `$_SESSION['lang']` changes mid-request (e.g., `switch_lang.php` changes the session then redirects), the cache is fine because it is a new request. However, if any code calls `__()` before and after changing `$_SESSION['lang']` in the same PHP process, the cache returns the old language.

This is not currently a problem because language switching always does a redirect. But it is a fragile design — if a future developer changes `$_SESSION['lang']` without redirecting, translations will be wrong.

**Fix (optional hardening):** Key the cache on the language code:
```php
static $cache = [];
$lang = $_SESSION['lang'] ?? 'am';
if (isset($cache[$lang])) return $cache[$lang];
// ... load ...
$cache[$lang] = $translations;
return $cache[$lang];
```

---

### 10. `public/survey_form.php` — Trailing whitespace in section E items array

Section E has a trailing comma and blank line inside the `items` array:

```php
['am'=>'የሚሰጡ ስልጠናዎች የመፈፀም ብቃትን የሚጨምሩ ናቸው','en'=>'...'],
     ← blank line here
```

This is harmless in PHP but is inconsistent with all other sections.

---

## Summary Table

| # | File | Issue | Severity |
|---|---|---|---|
| 1 | `admin/login.php` | Entire old page duplicated after stray `?>` | **CRITICAL** |
| 2 | `public/switch_lang.php` | Unused `$supported` variable | Low |
| 3 | `public/submit.php` | `$_SESSION['submitted']` set but never read | Low |
| 4 | `db/db_setup.sql` | Stale commented-out ALTER commands | Low |
| 5 | `public/index.php` | "About Us" button links to login page | Medium |
| 6 | `admin/import_logic.php` | SMTP credentials hardcoded in source | **High** |
| 7 | `admin/import_logic.php` | Debug info pushed into `$mailErrors` | Medium |
| 8 | `assets/js/chatbot.js` | Dual-span labels still used inside chatbot | Medium |
| 9 | `config/lang_helper.php` | Translation cache fragile on same-request lang change | Low |
| 10 | `public/survey_form.php` | Trailing whitespace in section E array | Cosmetic |
