<?php
/**
 * Erapex Shipping Logger
 *
 * Provides logging functionality with rotation and level-based filtering.
 * Only logs when debug mode is enabled.
 *
 * @package Erapex_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Erapex_Shipping_Logger
 *
 * Handles all plugin logging with file rotation and security.
 */
class Erapex_Shipping_Logger {

    /**
     * Log levels
     */
    const LEVEL_ERROR   = 'error';
    const LEVEL_WARNING = 'warning';
    const LEVEL_INFO    = 'info';
    const LEVEL_DEBUG   = 'debug';

    /**
     * Log file path
     *
     * @var string
     */
    private $log_file;

    /**
     * Maximum log file size (5MB default)
     *
     * @var int
     */
    private $max_size;

    /**
     * Maximum log files to keep
     *
     * @var int
     */
    private $max_files;

    /**
     * Whether debug mode is enabled
     *
     * @var bool
     */
    private $debug_enabled = false;

    /**
     * Whether to log only errors (even in debug mode)
     *
     * @var bool
     */
    private $log_errors_only = false;

    /**
     * Rate limit counter storage key
     */
    const RATE_LIMIT_KEY = 'erapex_log_rate_limit';

    /**
     * WP_Filesystem instance
     *
     * @var WP_Filesystem_Base|null
     */
    private $filesystem = null;

    /**
     * Constructor
     */
    public function __construct() {
        $upload_dir       = wp_upload_dir();
        $this->log_file   = $upload_dir['basedir'] . '/erapex-shipping-logs/erapex-shipping.log';

        // Load configuration
        $this->debug_enabled = defined( 'ERAPEX_SHIPPING_DEBUG' ) && ERAPEX_SHIPPING_DEBUG;
        $this->log_errors_only = defined( 'ERAPEX_SHIPPING_LOG_ERRORS_ONLY' ) && ERAPEX_SHIPPING_LOG_ERRORS_ONLY;
        $this->max_size = defined( 'ERAPEX_SHIPPING_LOG_MAX_SIZE' ) ? ERAPEX_SHIPPING_LOG_MAX_SIZE : 5242880;
        $this->max_files = defined( 'ERAPEX_SHIPPING_LOG_MAX_FILES' ) ? ERAPEX_SHIPPING_LOG_MAX_FILES : 5;

        // Initialize WP_Filesystem
        $this->init_filesystem();

        // Create log directory if it doesn't exist
        $this->ensure_log_directory();
    }

    /**
     * Initialize WP_Filesystem
     *
     * @return bool True if filesystem is initialized
     */
    private function init_filesystem() {
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $credentials = false;
        if ( ! WP_Filesystem( $credentials ) ) {
            // Fallback: use direct PHP functions if WP_Filesystem fails
            $this->filesystem = null;
            return false;
        }

        global $wp_filesystem;
        $this->filesystem = $wp_filesystem;
        return true;
    }

    /**
     * Check if file is writable using WP_Filesystem or fallback
     *
     * @param string $path File path to check
     * @return bool True if writable
     */
    private function is_writable_fallback( $path ) {
        if ( $this->filesystem && $this->filesystem->method === 'direct' ) {
            return $this->filesystem->is_writable( $path );
        }
        // Fallback to PHP's is_writable() when WP_Filesystem is not available
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
        return is_writable( $path );
    }

    /**
     * Check rate limit for error logs
     *
     * @return bool True if can log
     */
    private function check_rate_limit() {
        $rate_limit = defined( 'ERAPEX_SHIPPING_LOG_RATE_LIMIT' ) ? ERAPEX_SHIPPING_LOG_RATE_LIMIT : 50;

        if ( $rate_limit <= 0 ) {
            return true;
        }

        $count = get_transient( self::RATE_LIMIT_KEY );
        if ( false === $count ) {
            set_transient( self::RATE_LIMIT_KEY, 1, HOUR_IN_SECONDS );
            return true;
        }

        if ( $count >= $rate_limit ) {
            return false;
        }

        set_transient( self::RATE_LIMIT_KEY, $count + 1, HOUR_IN_SECONDS );
        return true;
    }

    /**
     * Ensure log directory exists with proper security
     *
     * Uses WP_Filesystem for all file operations to comply with WordPress standards.
     *
     * @return bool True if directory exists and is secure
     */
    private function ensure_log_directory() {
        $log_dir = dirname( $this->log_file );

        $upload_dir = wp_upload_dir();
        $allowed_base = $upload_dir['basedir'];
        $log_dir_real = realpath( $log_dir );
        $allowed_base_real = realpath( $allowed_base );

        if ( $log_dir_real !== false && $allowed_base_real !== false && strpos( $log_dir_real, $allowed_base_real ) !== 0 ) {
            $log_dir = $allowed_base . '/erapex-shipping-logs';
            $this->log_file = $log_dir . '/erapex-shipping.log';
        }

        // ================================================================
        // Initialize WP_Filesystem
       // ================================================================
        global $wp_filesystem;
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
    
        $credentials = false;
        if ( ! WP_Filesystem( $credentials ) ) {
            // Fallback: use direct PHP functions if WP_Filesystem fails
            return $this->ensure_log_directory_fallback( $log_dir );
        }

        // ================================================================
        // Create directory using WP_Filesystem
        // ================================================================
        if ( ! $wp_filesystem->is_dir( $log_dir ) ) {
            $created = wp_mkdir_p( $log_dir );
            if ( ! $created ) {
                if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log( 'Erapex Shipping: Failed to create log directory: ' . $log_dir );
                }
                return false;
            }
        }

        // ================================================================
        // Check writability using WP_Filesystem
        // ================================================================
        if ( ! $wp_filesystem->is_writable( $log_dir ) ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( 'Erapex Shipping: Log directory is not writable: ' . $log_dir );
            }
            return false;
        }

        // ================================================================
        // Create security files using WP_Filesystem
        // ================================================================
        $this->create_security_files( $log_dir );

        // ================================================================
        // Clean up old log files
        // ================================================================
        $this->cleanup_old_logs();

        return true;
    }

    /**
     * Create security files (.htaccess, index.html, index.php)
     * 
     * Uses WP_Filesystem for file operations.
     *
     * @since 2.0.0
     * @param string $log_dir Log directory path.
     * @return void
     */
    private function create_security_files( $log_dir ) {
        global $wp_filesystem;
    
        if ( ! $wp_filesystem || ! $wp_filesystem->is_writable( $log_dir ) ) {
            return;
        }

        // .htaccess for Apache
        $htaccess = $log_dir . '/.htaccess';
        if ( ! $wp_filesystem->exists( $htaccess ) ) {
            $htaccess_content = "# Apache 2.4\n<Files \"*\">\n    Require all denied\n</Files>\n\n# Apache 2.2\nOrder Allow,Deny\nDeny from all\n";
            $wp_filesystem->put_contents( $htaccess, $htaccess_content, FS_CHMOD_FILE );
        }

        // index.html for all servers (prevents directory listing)
        $index_html = $log_dir . '/index.html';
        if ( ! $wp_filesystem->exists( $index_html ) ) {
            $wp_filesystem->put_contents( $index_html, '', FS_CHMOD_FILE );
        }

        // index.php as additional protection
        $index_php = $log_dir . '/index.php';
        if ( ! $wp_filesystem->exists( $index_php ) ) {
            $wp_filesystem->put_contents( $index_php, "<?php\n// Silence is golden.\n", FS_CHMOD_FILE );
        }
    }

    /**
     * Fallback method for environments where WP_Filesystem is not available
     * 
     * Uses direct PHP functions as last resort.
     *
     * @since 2.0.0
     * @param string $log_dir Log directory path.
     * @return bool True on success.
     */
    private function ensure_log_directory_fallback( $log_dir ) {
        if ( ! is_dir( $log_dir ) ) {
            if ( ! wp_mkdir_p( $log_dir ) ) {
                return false;
            }
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
        if ( ! is_writable( $log_dir ) ) {
            return false;
        }

        // Create security files using direct PHP functions
        $htaccess = $log_dir . '/.htaccess';
        if ( ! file_exists( $htaccess ) ) {
            $htaccess_content = "# Apache 2.4\n<Files \"*\">\n    Require all denied\n</Files>\n\n# Apache 2.2\nOrder Allow,Deny\nDeny from all\n";
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            @file_put_contents( $htaccess, $htaccess_content );
        }

        $index_html = $log_dir . '/index.html';
        if ( ! file_exists( $index_html ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            @file_put_contents( $index_html, '' );
        }

        $index_php = $log_dir . '/index.php';
        if ( ! file_exists( $index_php ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            @file_put_contents( $index_php, "<?php\n// Silence is golden.\n" );
        }

        return true;
    }

    /**
     * Clean up old log files
     *
     * @since 2.0.0
     * @return void
     */
    private function cleanup_old_logs() {
        $log_dir = dirname( $this->log_file );
        if ( ! is_dir( $log_dir ) ) {
            return;
        }

        global $wp_filesystem;
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
    
        $credentials = false;
        if ( ! WP_Filesystem( $credentials ) ) {
            // Fallback: use glob() directly
            $files = glob( $log_dir . '/erapex-shipping.log.*' );
            if ( is_array( $files ) ) {
                usort( $files, function( $a, $b ) {
                    return filemtime( $b ) - filemtime( $a );
                });
                $keep = $this->max_files - 1;
                if ( count( $files ) > $keep ) {
                    $to_delete = array_slice( $files, $keep );
                    foreach ( $to_delete as $file ) {
                        if ( is_file( $file ) ) {
                            // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
                            @unlink( $file );
                        }
                    }
                }
            }
            return;
        }

        // Use WP_Filesystem to list files
        $files = $wp_filesystem->dirlist( $log_dir );
        if ( ! is_array( $files ) ) {
            return;
        }

        $log_files = array();
        foreach ( $files as $file => $info ) {
            if ( strpos( $file, 'erapex-shipping.log.' ) === 0 && isset( $info['lastmodunix'] ) ) {
                $log_files[] = array(
                    'name' => $file,
                    'time' => $info['lastmodunix'],
                );
            }
        }

        // Sort by modification time (newest first)
        usort( $log_files, function( $a, $b ) {
            return $b['time'] - $a['time'];
        });

        // Keep only max_files - 1 (current log is separate)
        $keep = $this->max_files - 1;
        if ( count( $log_files ) > $keep ) {
            $to_delete = array_slice( $log_files, $keep );
            foreach ( $to_delete as $file_info ) {
                $file_path = $log_dir . '/' . $file_info['name'];
                if ( $wp_filesystem->exists( $file_path ) ) {
                    $wp_filesystem->delete( $file_path );
                }
            }
        }
    }

    /**
     * Log a message
     *
     * @param string $message Log message.
     * @param string $level   Log level.
     * @param array  $context Additional context data.
     * @return bool
     */
    public function log( $message, $level = self::LEVEL_INFO, $context = array() ) {
        if ( ! $this->debug_enabled ) {
            if ( $level !== self::LEVEL_ERROR ) {
                return false;
            }
        }

        if ( $level === self::LEVEL_ERROR && ! $this->check_rate_limit() ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( 'Erapex Shipping: Rate limit exceeded for error logs' );
            }
            return false;
        }

        if ( $this->log_errors_only && $level !== self::LEVEL_ERROR && $level !== self::LEVEL_WARNING ) {
            return false;
        }

        // Add caller information for debugging (only when debug is enabled)
        $caller = array();
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            // phpcs:disable WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace
            $debug_backtrace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 3 );
            // phpcs:enable
            $caller = isset( $debug_backtrace[2] ) ? $debug_backtrace[2] : array();
        }

        $context = array_merge( $context, array(
            'caller_file'     => isset( $caller['file'] ) ? $caller['file'] : '',
            'caller_line'     => isset( $caller['line'] ) ? $caller['line'] : '',
            'caller_function' => isset( $caller['function'] ) ? $caller['function'] : '',
        ) );

        // Prepare log entry
        $entry = $this->format_entry( $message, $level, $context );

        // Rotate log if needed
        $this->rotate_logs();

        // Write to file
        return $this->write_to_log( $entry );
    }

    /**
     * Write entry to log file
     *
     * @param string $entry Log entry to write
     * @return bool True on success
     */
    private function write_to_log( $entry ) {
        $log_dir = dirname( $this->log_file );

        if ( ! is_dir( $log_dir ) ) {
            wp_mkdir_p( $log_dir );
        }

        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, WordPress.WP.AlternativeFunctions.file_system_operations_error_log
        return error_log( $entry, 3, $this->log_file );
    }

    /**
     * Format log entry
     *
     * @param string $message Log message.
     * @param string $level   Log level.
     * @param array  $context Context data.
     * @return string
     */
    private function format_entry( $message, $level, $context ) {
        $timestamp = current_time( 'Y-m-d H:i:s' );
        
        // Get and anonymize IP address
        $ip = 'CLI';
        if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $raw_ip = $_SERVER['REMOTE_ADDR'];
            $ip = $this->anonymize_ip( $raw_ip );
        }

        $entry = sprintf(
            "[%s] %s.%s: %s",
            $timestamp,
            strtoupper( $level ),
            $ip,
            $message
        );

        // Add context if provided
        if ( ! empty( $context ) ) {
            $entry .= " | Context: " . wp_json_encode( $context, JSON_UNESCAPED_SLASHES );
        }

        // Add trace for errors (only when debug is enabled)
        if ( $level === self::LEVEL_ERROR && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            // phpcs:disable WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace
            $trace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 5 );
            // phpcs:enable
            $entry .= " | Trace: " . wp_json_encode( array_slice( $trace, 2 ), JSON_UNESCAPED_SLASHES );
        }

        return $entry . PHP_EOL;
    }

    /**
     * Anonymize IP address for privacy
     *
     * @param string $ip Raw IP address
     * @return string Anonymized IP
     */
    private function anonymize_ip( $ip ) {
        if ( empty( $ip ) || $ip === 'CLI' ) {
            return $ip;
        }

        // IPv4
        if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
            $parts = explode( '.', $ip );
            $parts[3] = 'xxx';
            return implode( '.', $parts );
        }

        // IPv6
        if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
            return substr( $ip, 0, strrpos( $ip, ':' ) ) . ':xxxx';
        }

        return 'unknown';
    }

    /**
     * Rotate log files if too large
     */
    private function rotate_logs() {
        if ( ! file_exists( $this->log_file ) ) {
            return;
        }

        $file_size = filesize( $this->log_file );

        if ( $file_size >= $this->max_size ) {
            // Rotate existing logs
            for ( $i = $this->max_files - 1; $i >= 0; $i-- ) {
                $old_file = $this->log_file . '.' . $i;
                $new_file = $this->log_file . '.' . ( $i + 1 );

                if ( file_exists( $old_file ) ) {
                    if ( $i === $this->max_files - 1 ) {
                        // Delete oldest file
                        wp_delete_file( $old_file );
                    } else {
                        // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
                        rename( $old_file, $new_file );
                    }
                }
            }

            // Rotate current log
            // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
            rename( $this->log_file, $this->log_file . '.0' );

            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( 'Erapex Shipping: Log rotated at ' . $this->max_size . ' bytes' );
            }
        }
    }

    /**
     * Get current log file size
     *
     * @return int File size in bytes
     */
    public function get_log_size() {
        if ( ! file_exists( $this->log_file ) ) {
            return 0;
        }
        return filesize( $this->log_file );
    }

    /**
     * Get recent log entries
     *
     * Retrieves the most recent log lines, using an adaptive approach based on file size.
     * Small files are read directly into memory for speed.
     * Large files are streamed with a circular buffer to prevent memory issues.
     *
     * @since 1.0.0
     *
     * @param int $lines Number of lines to retrieve (max 1000)
     * @return array Array of log lines, empty array on failure
     */
    public function get_recent_logs( $lines = 100 ) {
        // Check if log file exists
        if ( ! file_exists( $this->log_file ) ) {
            return array();
        }

        // Validate and limit lines parameter
        $lines = min( abs( intval( $lines ) ), 1000 );
        if ( $lines === 0 ) {
            return array();
        }

        // Get file size, return empty on failure
        $fileSize = @filesize( $this->log_file );
        if ( $fileSize === false ) {
            return array();
        }

        // For small files (under 2MB), use direct file reading (fastest method)
        if ( $fileSize < 2 * 1024 * 1024 ) { // 2MB threshold
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file
            $file_content = @file( $this->log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
            if ( is_array( $file_content ) ) {
                return array_slice( $file_content, -$lines );
            }
            return array();
        }

        // For large files, use circular buffer with streaming (memory efficient)
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        $handle = @fopen( $this->log_file, 'r' );
        if ( ! $handle ) {
            return array();
        }

        $buffer = array();
        // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
        while ( ( $line = fgets( $handle ) ) !== false ) {
            $line = trim( $line );
            if ( $line !== '' ) {
                $buffer[] = $line;
                // Keep buffer size at exactly $lines by removing oldest entries
                if ( count( $buffer ) > $lines ) {
                    array_shift( $buffer );
                }
            }
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        fclose( $handle );
        return $buffer;
    }

    /**
     * Clear log file
     *
     * @return bool
     */
    public function clear_logs() {
        if ( file_exists( $this->log_file ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            return file_put_contents( $this->log_file, '' ) !== false;
        }
        return true;
    }

    /**
     * Get log file path
     *
     * @return string
     */
    public function get_log_path() {
        return $this->log_file;
    }

    /**
     * Log an error
     *
     * @param string $message Error message.
     * @param array  $context Context data.
     * @return bool
     */
    public function error( $message, $context = array() ) {
        return $this->log( $message, self::LEVEL_ERROR, $context );
    }

    /**
     * Log a warning
     *
     * @param string $message Warning message.
     * @param array  $context Context data.
     * @return bool
     */
    public function warning( $message, $context = array() ) {
        return $this->log( $message, self::LEVEL_WARNING, $context );
    }

    /**
     * Log info
     *
     * @param string $message Info message.
     * @param array  $context Context data.
     * @return bool
     */
    public function info( $message, $context = array() ) {
        return $this->log( $message, self::LEVEL_INFO, $context );
    }

    /**
     * Log debug info
     *
     * @param string $message Debug message.
     * @param array  $context Context data.
     * @return bool
     */
    public function debug( $message, $context = array() ) {
        return $this->log( $message, self::LEVEL_DEBUG, $context );
    }
}

/**
 * Helper function to log messages globally
 *
 * @param string $message Log message.
 * @param string $level   Log level.
 * @param array  $context Context data.
 * @return bool
 */
function erapex_shipping_log( $message, $level = 'info', $context = array() ) {
    static $logger = null;

    if ( null === $logger ) {
        $logger = new Erapex_Shipping_Logger();
    }

    return $logger->log( $message, $level, $context );
}