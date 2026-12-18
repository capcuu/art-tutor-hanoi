<?php
/**
 * Telegram webhook for teacher replies.
 *
 * Missing or invalid /home1/zmuxibmy/.secrets/telegram.json
 *   → 503 {"ok":false,"error":"not_configured"}
 * Header X-Telegram-Bot-Api-Secret-Token must match webhook_secret.
 * /start replies with the chat id so teacher_chat_id can be filled in.
 * Any other chat is ignored. A reply to a student notification is saved
 * on that student's thread. Otherwise the bot asks the teacher to use Reply.
 */
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('html_errors', '0');

require_once __DIR__ . '/chat-lib.php';

if (PHP_SAPI === 'cli') {
    exit(1);
}

kchat_webhook_entry();
