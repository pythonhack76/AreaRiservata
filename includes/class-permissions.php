<?php
/**
 * Gestione dei permessi di accesso
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Classe per la gestione dei permessi
 */
class AreaRiservata_Permissions {

    /**
     * Istanza singleton
     */
    private static $instance = null;

    /**
     * Ottiene l'istanza singleton
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Costruttore
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Inizializza gli hook
     */
    private function init_hooks() {
        // Controlla l'accesso ai contenuti
        add_action('template_redirect', array($this, 'check_content_access'));

        // Aggiunge campi al profilo utente
        add_action('show_user_profile', array($this, 'show_user_level_field'));
        add_action('edit_user_profile', array($this, 'show_user_level_field'));

        // Salva i campi del profilo utente
        add_action('personal_options_update', array($this, 'save_user_level_field'));
        add_action('edit_user_profile_update', array($this, 'save_user_level_field'));

        // Enqueue stili frontend
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_styles'));
    }

    /**
     * Controlla l'accesso ai contenuti
     */
    public function check_content_access() {
        if (!is_singular()) {
            return;
        }

        global $post;

        // Ottiene i livelli richiesti per il contenuto
        $required_levels = get_post_meta($post->ID, '_area_riservata_levels', true);

        if (empty($required_levels) || !is_array($required_levels)) {
            return; // Nessuna restrizione
        }

        // Controlla se l'utente è loggato
        if (!is_user_logged_in()) {
            $this->deny_access();
            return;
        }

        // Ottiene il livello dell'utente corrente
        $current_user = wp_get_current_user();
        $user_level = get_user_meta($current_user->ID, 'area_riservata_level', true);

        // Controlla se l'utente ha il permesso
        if (!in_array($user_level, $required_levels)) {
            $this->deny_access();
        }
    }

    /**
     * Nega l'accesso e mostra il template appropriato
     */
    private function deny_access() {
        /**
         * Hook eseguito prima di negare l'accesso
         *
         * @since 1.0.0
         */
        do_action('area_riservata_before_access_denied');

        // Imposta status HTTP 403
        status_header(403);
        nocache_headers();

        // Carica template personalizzato se esiste
        $template = locate_template('area-riservata/access-denied.php');
        if ($template) {
            include $template;
        } else {
            include AREA_RISERVATA_PLUGIN_DIR . 'public/templates/access-denied.php';
        }

        /**
         * Hook eseguito dopo aver negato l'accesso
         *
         * @since 1.0.0
         */
        do_action('area_riservata_after_access_denied');

        exit;
    }

    /**
     * Mostra il campo livello nel profilo utente
     */
    public function show_user_level_field($user) {
        // Solo admin e il proprietario del profilo possono vedere/modificare
        if (!current_user_can('edit_users', $user->ID)) {
            return;
        }

        $current_level = get_user_meta($user->ID, 'area_riservata_level', true);
        $levels = get_option('area_riservata_levels', array());

        ?>
        <h2><?php esc_html_e('Area Riservata', 'area-riservata'); ?></h2>
        <table class="form-table">
            <tr>
                <th>
                    <label for="area_riservata_level">
                        <?php esc_html_e('Livello di Accesso', 'area-riservata'); ?>
                    </label>
                </th>
                <td>
                    <select name="area_riservata_level" id="area_riservata_level">
                        <option value=""><?php esc_html_e('-- Nessun accesso --', 'area-riservata'); ?></option>
                        <?php foreach ($levels as $level_id => $level_name): ?>
                            <option value="<?php echo esc_attr($level_id); ?>" <?php selected($current_level, $level_id); ?>>
                                <?php echo esc_html($level_name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description">
                        <?php esc_html_e('Seleziona il livello di accesso per questo utente.', 'area-riservata'); ?>
                    </p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Salva il campo livello del profilo utente
     */
    public function save_user_level_field($user_id) {
        if (!current_user_can('edit_users', $user_id)) {
            return;
        }

        $level = isset($_POST['area_riservata_level']) ? sanitize_text_field($_POST['area_riservata_level']) : '';
        update_user_meta($user_id, 'area_riservata_level', $level);
    }

    /**
     * Carica gli stili frontend
     */
    public function enqueue_frontend_styles() {
        wp_enqueue_style(
            'area-riservata-frontend',
            AREA_RISERVATA_PLUGIN_URL . 'public/css/frontend.css',
            array(),
            AREA_RISERVATA_VERSION
        );
    }

    /**
     * Ottiene il livello dell'utente corrente
     *
     * @param int $user_id ID utente (opzionale, default utente corrente)
     * @return string|false Livello utente o false se non trovato
     */
    public static function get_user_level($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }

        if (!$user_id) {
            return false;
        }

        return get_user_meta($user_id, 'area_riservata_level', true);
    }

    /**
     * Controlla se l'utente ha accesso a un determinato livello
     *
     * @param string $required_level Livello richiesto
     * @param int $user_id ID utente (opzionale)
     * @return bool True se ha accesso, false altrimenti
     */
    public static function user_has_access($required_level, $user_id = null) {
        if (!is_user_logged_in()) {
            return false;
        }

        $user_level = self::get_user_level($user_id);
        
        if (!$user_level) {
            return false;
        }

        // Permette l'accesso se il livello corrisponde
        return $user_level === $required_level;
    }

    /**
     * Controlla se l'utente ha accesso a uno dei livelli specificati
     *
     * @param array $required_levels Array di livelli richiesti
     * @param int $user_id ID utente (opzionale)
     * @return bool True se ha accesso, false altrimenti
     */
    public static function user_has_access_to_any($required_levels, $user_id = null) {
        if (!is_array($required_levels) || empty($required_levels)) {
            return true; // Nessuna restrizione
        }

        if (!is_user_logged_in()) {
            return false;
        }

        $user_level = self::get_user_level($user_id);

        if (!$user_level) {
            return false;
        }

        return in_array($user_level, $required_levels);
    }
}