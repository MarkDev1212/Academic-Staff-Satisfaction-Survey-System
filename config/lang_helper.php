<?php
/**
 * DTU Survey — Language Helper
 *
 * Usage:
 *   require_once '../config/lang_helper.php';
 *   echo __('login_title');          // returns translated string
 *   echo __('survey_step_label', 2, 8); // supports sprintf placeholders
 *
 * Session must already be started before including this file.
 */

// ── Ensure session is active ──────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Default language ──────────────────────────────────────────────────────────
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'am';
}

// ── Load translations (cached in static variable) ─────────────────────────────
function _loadTranslations(): array
{
    static $translations = null;
    if ($translations !== null) {
        return $translations;
    }

    $lang     = $_SESSION['lang'] ?? 'am';
    $langFile = __DIR__ . '/../lang/' . $lang . '.json';

    // Fallback to Amharic if requested file doesn't exist
    if (!file_exists($langFile)) {
        $langFile = __DIR__ . '/../lang/am.json';
    }

    $json = file_get_contents($langFile);
    $translations = json_decode($json, true) ?? [];

    return $translations;
}

/**
 * Translate a key. Supports sprintf-style placeholders.
 *
 * @param string $key      Translation key
 * @param mixed  ...$args  Optional sprintf arguments
 * @return string
 */
function __(string $key, ...$args): string
{
    $t   = _loadTranslations();
    $str = $t[$key] ?? $key;   // fall back to the key itself if missing

    if (!empty($args)) {
        $str = sprintf($str, ...$args);
    }

    return $str;
}

/**
 * Return the current language code ('am' or 'en').
 */
function currentLang(): string
{
    return $_SESSION['lang'] ?? 'am';
}

/**
 * Return true if current language is English.
 */
function isEnglish(): bool
{
    return currentLang() === 'en';
}
