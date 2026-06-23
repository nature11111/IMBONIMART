<?php
/**
 * Application Logger
 * Handles error and activity logging
 */
class Logger
{
    /**
     * Log error to file
     * 
     * @param string $message Error message
     * @param array $context Additional context
     * @param string $level Log level (error, warning, info)
     */
    public static function error(string $message, array $context = [], string $level = 'ERROR'): void
    {
        self::write('error.log', $level, $message, $context);
    }

    /**
     * Log activity (admin actions, user actions, etc.)
     * 
     * @param string $user User identifier (name, email, ID)
     * @param string $action Action description
     * @param array $data Additional data
     */
    public static function activity(string $user, string $action, array $data = []): void
    {
        self::write('activity.log', 'INFO', "User: $user | Action: $action", $data);
    }

    /**
     * Log database query (debug mode only)
     * 
     * @param string $query SQL query
     * @param array $params Query parameters
     * @param float $executionTime Execution time in ms
     */
    public static function query(string $query, array $params = [], float $executionTime = 0): void
    {
        if (!APP_DEBUG) return;
        
        $data = [
            'query' => $query,
            'params' => $params,
            'execution_time_ms' => $executionTime,
        ];
        self::write('query.log', 'DEBUG', 'Database Query', $data);
    }

    /**
     * Log payment transaction
     * 
     * @param string $orderId Order ID
     * @param string $status Payment status
     * @param array $details Transaction details
     */
    public static function payment(string $orderId, string $status, array $details = []): void
    {
        $data = array_merge(['order_id' => $orderId, 'status' => $status], $details);
        self::write('payment.log', 'INFO', "Payment $status", $data);
    }

    /**
     * Log security event
     * 
     * @param string $event Security event description
     * @param array $context Event context (IP, user, etc.)
     */
    public static function security(string $event, array $context = []): void
    {
        self::write('security.log', 'WARN', $event, $context);
    }

    /**
     * Internal write function
     */
    private static function write(string $filename, string $level, string $message, array $context = []): void
    {
        if (!defined('LOG_PATH')) return;

        $log = sprintf(
            "[%s] [%s] %s | %s\n",
            date('Y-m-d H:i:s'),
            $level,
            $message,
            !empty($context) ? json_encode($context) : ''
        );

        $filepath = LOG_PATH . $filename;
        error_log($log, 3, $filepath);
    }
}
