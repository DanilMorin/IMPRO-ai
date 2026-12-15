<?php

namespace Alver\Impro\AiAssistant;

use PDO;
use RuntimeException;

final class ChatLeadStore
{
    public static function consentVersion(): string
    {
        return trim((string) getenv('IMPRO_AI_LEAD_CONSENT_VERSION'));
    }

    public static function enabled(): bool
    {
        return self::consentVersion() !== '' && trim((string) getenv('IMPRO_AI_LEAD_DB')) !== '';
    }

    public static function save(array $draft): int
    {
        $db = self::database();
        $db->beginTransaction();
        try {
            $id = self::saveAndQueue($db, $draft);
            if (trim((string) getenv('IMPRO_AI_LEAD_EMAIL')) !== '') {
                require_once __DIR__ . '/ProjectForm.php';
                ProjectForm::save($draft);
            }
            $db->commit();
            return $id;
        } catch (\Throwable $error) {
            $db->rollBack();
            throw new RuntimeException('Could not save chat lead.', 0, $error);
        }
    }

    private static function saveAndQueue(PDO $db, array $draft): int
    {
        $insert = $db->prepare('INSERT INTO chat_leads (attempt, created_at, request_type, contact_channel,
            contact_value, summary, source_page, service_id, status, consent_at, consent_version)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT(attempt) DO NOTHING');
        $now = time();
        $insert->execute([
            $draft['id'], $now, $draft['type'], $draft['channel'], $draft['value'], $draft['summary'],
            $draft['page'], $draft['service'], 'new', $now, $draft['consent'],
        ]);
        $query = $db->prepare('SELECT id FROM chat_leads WHERE attempt = ?');
        $query->execute([$draft['id']]);
        $id = (int) $query->fetchColumn();
        if ($id < 1) {
            throw new RuntimeException('Lead ID unavailable.');
        }
        $event = $db->prepare('INSERT INTO chat_lead_delivery (lead_id, available_at) VALUES (?, ?)
            ON CONFLICT(lead_id) DO NOTHING');
        $event->execute([$id, $now]);
        $formId = filter_var(getenv('IMPRO_AI_LEAD_WEBFORM_ID'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($formId !== false) {
            $webform = $db->prepare('INSERT INTO chat_lead_webform (lead_id, form_id, available_at) VALUES (?, ?, ?)
                ON CONFLICT(lead_id) DO NOTHING');
            $webform->execute([$id, $formId, $now]);
        }
        return $id;
    }

    public static function database(): PDO
    {
        $file = trim((string) getenv('IMPRO_AI_LEAD_DB'));
        $directory = $file === '' ? false : realpath(dirname($file));
        $root = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__, 4));
        $normalized = static fn(string $path): string => strtolower(rtrim(str_replace('\\', '/', $path), '/')) . '/';
        if ($directory === false || $root === false || is_link($file)
            || str_starts_with($normalized($directory), $normalized($root))
            || !preg_match('/\A[a-z0-9_.-]+\.sqlite\z/i', basename($file))) {
            throw new RuntimeException('Configure the lead database in a private directory outside the web root.');
        }
        $oldMask = umask(0077);
        try {
            $db = new PDO('sqlite:' . $directory . DIRECTORY_SEPARATOR . basename($file));
        } finally {
            umask($oldMask);
        }
        $db->exec('PRAGMA busy_timeout = 5000');
        $db->exec('CREATE TABLE IF NOT EXISTS chat_leads (
            id INTEGER PRIMARY KEY,
            attempt TEXT NOT NULL UNIQUE,
            created_at INTEGER NOT NULL,
            request_type TEXT NOT NULL,
            contact_channel TEXT NOT NULL,
            contact_value TEXT NOT NULL,
            summary TEXT NOT NULL,
            source_page TEXT NOT NULL,
            service_id TEXT,
            status TEXT NOT NULL,
            consent_at INTEGER NOT NULL,
            consent_version TEXT NOT NULL
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS chat_lead_delivery (
            lead_id INTEGER PRIMARY KEY REFERENCES chat_leads(id),
            available_at INTEGER NOT NULL,
            lease TEXT,
            attempts INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT \'pending\'
        )');
        $db->exec('CREATE TABLE IF NOT EXISTS chat_lead_webform (
            lead_id INTEGER PRIMARY KEY REFERENCES chat_leads(id),
            form_id INTEGER NOT NULL,
            result_id INTEGER,
            available_at INTEGER NOT NULL,
            mail_queued INTEGER NOT NULL DEFAULT 0
        )');
        return $db;
    }
}
