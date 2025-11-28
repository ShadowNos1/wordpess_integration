<?php
/**
 * Plugin Name: WP Lead Capture to n8n
 * Plugin URI: https://example.com
 * Description: Сбор лидов на WordPress и отправка в n8n/EspoCRM (шорткод: [lead_capture_form])
 * Version: 0.1.0
 * Author: Your Name
 * Text Domain: wp-lead-capture
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Защита от прямого доступа
}

class WP_Lead_Capture {

    const OPTION_NAME = 'wp_lead_capture_options';

    public function __construct() {
        add_action( 'init', array( $this, 'init' ) );
        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );

        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_shortcode( 'lead_capture_form', array( $this, 'render_form' ) );

        add_action( 'rest_api_init', array( $this, 'register_endpoint' ) );
    }

    public function init() {
        load_plugin_textdomain( 'wp-lead-capture', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
    }

    public function admin_menu() {
        add_options_page( 'Lead Capture', 'Lead Capture', 'manage_options', 'wp-lead-capture', array( $this, 'settings_page' ) );
    }

    public function register_settings() {
        register_setting( 'wp_lead_capture_group', self::OPTION_NAME );

        add_settings_section( 'wp_lead_capture_section', __('n8n & EspoCRM settings', 'wp-lead-capture'), function() {
            echo '<p>' . __('Configure where to send captured leads (n8n webhook URL) and manager email address.', 'wp-lead-capture') . '</p>';
        }, 'wp_lead_capture_group' );

        add_settings_field( 'webhook_url', __('n8n Webhook URL', 'wp-lead-capture'), array( $this, 'render_webhook_field' ), 'wp_lead_capture_group', 'wp_lead_capture_section' );
        add_settings_field( 'manager_email', __('Manager Email', 'wp-lead-capture'), array( $this, 'render_manager_email_field' ), 'wp_lead_capture_group', 'wp_lead_capture_section' );
        add_settings_field( 'webhook_secret', __('n8n Webhook Secret', 'wp-lead-capture'), array( $this, 'render_webhook_secret_field' ), 'wp_lead_capture_group', 'wp_lead_capture_section' );
    }

    public function render_webhook_field() {
        $opts = get_option( self::OPTION_NAME, array() );
        $url = isset( $opts['webhook_url'] ) ? esc_attr( $opts['webhook_url'] ) : '';
        echo "<input type='url' name='" . self::OPTION_NAME . "[webhook_url]' value='{$url}' class='regular-text' placeholder='https://n8n.example/webhook/...'>";
    }

    public function render_manager_email_field() {
        $opts = get_option( self::OPTION_NAME, array() );
        $email = isset( $opts['manager_email'] ) ? esc_attr( $opts['manager_email'] ) : '';
        echo "<input type='email' name='" . self::OPTION_NAME . "[manager_email]' value='{$email}' class='regular-text' placeholder='manager@example.com'>";
    }
    public function render_webhook_secret_field() {
        $opts = get_option( self::OPTION_NAME, array() );
        $secret = isset( $opts['webhook_secret'] ) ? esc_attr( $opts['webhook_secret'] ) : '';
        echo "<input type='text' name='" . self::OPTION_NAME . "[webhook_secret]' value='{$secret}' class='regular-text' placeholder='secret-token'>";
    }

    public function settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php _e( 'Lead Capture Settings', 'wp-lead-capture' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'wp_lead_capture_group' );
                do_settings_sections( 'wp_lead_capture_group' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    public function enqueue_scripts() {
        wp_enqueue_script( 'wp-lead-capture-js', plugin_dir_url( __FILE__ ) . 'frontend.js', array( 'jquery' ), '0.1.0', true );
        $opts = get_option( self::OPTION_NAME, array() );
        wp_localize_script( 'wp-lead-capture-js', 'WPLC_Settings', array(
            'ajax_url' => esc_url( rest_url( 'wp-lead-capture/v1/submit' ) ),
            'nonce' => wp_create_nonce( 'wp_lead_capture_nonce' ),
            'webhook_url' => isset( $opts['webhook_url'] ) ? esc_url( $opts['webhook_url'] ) : '',
            'webhook_secret' => isset( $opts['webhook_secret'] ) ? esc_attr( $opts['webhook_secret'] ) : '',
        ) );
        wp_enqueue_style( 'wp-lead-capture-css', plugin_dir_url( __FILE__ ) . 'style.css' );
    }

    public function render_form( $atts = array() ) {
        $atts = shortcode_atts( array( 'title' => __('Contact us', 'wp-lead-capture') ), $atts );

        ob_start();
        ?>
        <form id="wp-lead-capture-form" class="wp-lead-capture-form">
            <h3><?php echo esc_html( $atts['title'] ); ?></h3>

            <label for="wplc-name"><?php _e('Name', 'wp-lead-capture') ?></label>
            <input type="text" name="name" id="wplc-name" required>

            <label for="wplc-email"><?php _e('Email', 'wp-lead-capture') ?></label>
            <input type="email" name="email" id="wplc-email" required>

            <label for="wplc-phone"><?php _e('Phone', 'wp-lead-capture') ?></label>
            <input type="tel" name="phone" id="wplc-phone">

            <label for="wplc-message"><?php _e('Message', 'wp-lead-capture') ?></label>
            <textarea name="message" id="wplc-message"></textarea>

            <input type="hidden" name="page_url" value="<?php echo esc_url( home_url( add_query_arg( array(), $_SERVER['REQUEST_URI'] ) ) ); ?>">

            <div class="wplc-feedback" aria-live="polite"></div>
            <button type="submit" class="wplc-submit"><?php _e('Send', 'wp-lead-capture') ?></button>
        </form>
        <?php
        return ob_get_clean();
    }

    public function register_endpoint() {
        register_rest_route( 'wp-lead-capture/v1', '/submit', array(
            'methods' => 'POST',
            'callback' => array( $this, 'handle_submit' ),
            'permission_callback' => function() { return true; },
        ) );
    }

    public function handle_submit( WP_REST_Request $request ) {
        $params = $request->get_json_params();

        // Серверная валидация
        // Проверка nonce (X-WP-Nonce)
        $nonce_header = isset( $_SERVER['HTTP_X_WP_NONCE'] ) ? $_SERVER['HTTP_X_WP_NONCE'] : '';
        if ( empty( $nonce_header ) || ! wp_verify_nonce( $nonce_header, 'wp_lead_capture_nonce' ) ) {
            return new WP_REST_Response( array( 'success' => false, 'message' => 'Invalid nonce' ), 403 );
        }
        $name = isset( $params['name'] ) ? sanitize_text_field( $params['name'] ) : '';
        $email = isset( $params['email'] ) ? sanitize_email( $params['email'] ) : '';
        $phone = isset( $params['phone'] ) ? sanitize_text_field( $params['phone'] ) : '';
        $message = isset( $params['message'] ) ? sanitize_textarea_field( $params['message'] ) : '';
        $page_url = isset( $params['page_url'] ) ? esc_url_raw( $params['page_url'] ) : '';

        $errors = array();
        if ( empty( $name ) ) {
            $errors[] = 'name';
        }
        if ( empty( $email ) || ! is_email( $email ) ) {
            $errors[] = 'email';
        }
        // Телефон: допустимые символы (+, -, скобки, пробелы) и цифры
        if ( ! empty( $phone ) && ! preg_match( '/^[0-9\+\-\s\(\)]+$/', $phone ) ) {
            $errors[] = 'phone';
        }

        if ( ! empty( $errors ) ) {
            return new WP_REST_Response( array( 'success' => false, 'errors' => $errors ), 400 );
        }

        $payload = array(
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'message' => $message,
            'page_url' => $page_url,
            'source' => 'Website',
            'received_at' => gmdate( 'c' ),
        );

        // Отправка на n8n webhook, если настроен
        $opts = get_option( self::OPTION_NAME, array() );
        $webhook = isset( $opts['webhook_url'] ) ? $opts['webhook_url'] : '';

        if ( empty( $webhook ) ) {
            return new WP_REST_Response( array( 'success' => false, 'message' => 'Webhook not configured' ), 500 );
        }

        $headers = array( 'Content-Type' => 'application/json' );
        if ( ! empty( $opts['webhook_secret'] ) ) {
            $headers['X-Lead-Secret'] = $opts['webhook_secret'];
        }
        $response = wp_remote_post( $webhook, array(
            'headers' => $headers,
            'body' => wp_json_encode( $payload ),
            'timeout' => 10,
        ) );

        if ( is_wp_error( $response ) ) {
            return new WP_REST_Response( array( 'success' => false, 'message' => 'Webhook request failed', 'error' => $response->get_error_message() ), 502 );
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code >= 200 && $code < 300 ) {
            return new WP_REST_Response( array( 'success' => true, 'message' => 'Lead sent' ) );
        }

        return new WP_REST_Response( array( 'success' => false, 'message' => 'Webhook return status ' . $code ), 502 );
    }
}

new WP_Lead_Capture();
