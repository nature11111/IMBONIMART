<?php
/**
 * Site visit tracker — included by /includes/header.php on every public page load.
 * Auto-creates the site_visits table on first run (no manual migration needed).
 * Silently skips on any error so it can never break a page.
 */
(static function (): void {

    /* Only track GET requests; skip AJAX */
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']))        return;

    /* Skip admin and API paths */
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    foreach (['/admin/', '/api/'] as $seg) {
        if (strpos($script, $seg) !== false) return;
    }

    try {
        $pdo = Database::getInstance()->getConnection();

        /* Auto-create table once; subsequent requests skip the DDL immediately */
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS site_visits (
                id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
                session_id  VARCHAR(128)    NOT NULL DEFAULT '',
                ip_address  VARCHAR(45)     NULL,
                user_agent  VARCHAR(512)    NULL,
                page_path   VARCHAR(255)    NOT NULL DEFAULT '/',
                referrer    VARCHAR(512)    NULL,
                user_id     INT UNSIGNED    NULL,
                visited_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_sv_date    (visited_at),
                INDEX idx_sv_session (session_id),
                INDEX idx_sv_page    (page_path)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        $pdo->prepare(
            "INSERT INTO site_visits
                (session_id, ip_address, user_agent, page_path, referrer, user_id)
             VALUES (?, ?, ?, ?, ?, ?)"
        )->execute([
            session_id() ?: '',
            $_SERVER['REMOTE_ADDR']      ?? null,
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 512) ?: null,
            substr(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), 0, 255),
            substr($_SERVER['HTTP_REFERER'] ?? '', 0, 512) ?: null,
            isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
        ]);

    } catch (Throwable $e) { /* never break the page */ }

})();
