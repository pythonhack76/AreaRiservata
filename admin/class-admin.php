<?php
/**
 * Gestione dell'area amministrativa
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Classe per la gestione dell'admin
 */
class AreaRiservata_Admin {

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
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('admin_notices', array($this, 'show_admin_notices'));
        
        // AJAX handlers
        add_action('wp_ajax_area_riservata_delete_level', array($this, 'ajax_delete_level'));
        add_action('wp_ajax_area_riservata_bulk_assign_level', array($this, 'ajax_bulk_assign_level'));
    }

    /**
     * Aggiunge le voci di menu nell'admin
     */
    public function add_admin_menu() {
        // Menu principale
        add_menu_page(
            __('Area Riservata', 'area-riservata'),
            __('Area Riservata', 'area-riservata'),
            'manage_options',
            'area-riservata',
            array($this, 'render_main_page'),
            'dashicons-lock',
            30
        );

        // Sottomenu - Gestione Livelli
        add_submenu_page(
            'area-riservata',
            __('Gestione Livelli', 'area-riservata'),
            __('Gestione Livelli', 'area-riservata'),
            'manage_options',
            'area-riservata',
            array($this, 'render_main_page')
        );

        // Sottomenu - Contenuti Protetti
        add_submenu_page(
            'area-riservata',
            __('Contenuti Protetti', 'area-riservata'),
            __('Contenuti Protetti', 'area-riservata'),
            'manage_options',
            'area-riservata-content',
            array($this, 'render_content_page')
        );

        // Sottomenu - Utenti
        add_submenu_page(
            'area-riservata',
            __('Gestione Utenti', 'area-riservata'),
            __('Gestione Utenti', 'area-riservata'),
            'manage_options',
            'area-riservata-users',
            array($this, 'render_users_page')
        );

        // Sottomenu - Impostazioni
        add_submenu_page(
            'area-riservata',
            __('Impostazioni', 'area-riservata'),
            __('Impostazioni', 'area-riservata'),
            'manage_options',
            'area-riservata-settings',
            array($this, 'render_settings_page')
        );

        // Sottomenu - Aiuto
        add_submenu_page(
            'area-riservata',
            __('Aiuto & Documentazione', 'area-riservata'),
            __('Aiuto', 'area-riservata'),
            'manage_options',
            'area-riservata-help',
            array($this, 'render_help_page')
        );
    }

    /**
     * Registra le impostazioni del plugin
     */
    public function register_settings() {
        // Gruppo di impostazioni principali
        register_setting(
            'area_riservata_settings',
            'area_riservata_options',
            array($this, 'sanitize_options')
        );

        // Sezione generale
        add_settings_section(
            'area_riservata_general',
            __('Impostazioni Generali', 'area-riservata'),
            array($this, 'render_general_section'),
            'area_riservata_settings'
        );

        // Campo: Redirect dopo login
        add_settings_field(
            'redirect_after_login',
            __('Redirect dopo login', 'area-riservata'),
            array($this, 'render_redirect_field'),
            'area_riservata_settings',
            'area_riservata_general'
        );

        // Campo: Mostra link login
        add_settings_field(
            'show_login_link',
            __('Mostra link di login', 'area-riservata'),
            array($this, 'render_show_login_field'),
            'area_riservata_settings',
            'area_riservata_general'
        );

        // Campo: Messaggio personalizzato
        add_settings_field(
            'custom_denied_message',
            __('Messaggio accesso negato', 'area-riservata'),
            array($this, 'render_denied_message_field'),
            'area_riservata_settings',
            'area_riservata_general'
        );
    }

    /**
     * Sanitizza le opzioni prima del salvataggio
     *
     * @param array $input Dati in input
     * @return array Dati sanitizzati
     */
    public function sanitize_options($input) {
        $sanitized = array();

        $sanitized['redirect_after_login'] = esc_url_raw($input['redirect_after_login']);
        $sanitized['show_login_link'] = isset($input['show_login_link']) ? 1 : 0;
        $sanitized['custom_denied_message'] = wp_kses_post($input['custom_denied_message']);
        $sanitized['remove_data_on_delete'] = isset($input['remove_data_on_delete']) ? 1 : 0;

        return $sanitized;
    }

    /**
     * Carica gli asset per l'admin
     *
     * @param string $hook_suffix Hook suffix della pagina corrente
     */
    public function enqueue_admin_assets($hook_suffix) {
        // Carica solo nelle pagine del plugin
        if (strpos($hook_suffix, 'area-riservata') === false) {
            return;
        }

        // CSS admin
        wp_enqueue_style(
            'area-riservata-admin',
            AREA_RISERVATA_PLUGIN_URL . 'admin/assets/css/admin.css',
            array(),
            AREA_RISERVATA_VERSION
        );

        // JavaScript admin
        wp_enqueue_script(
            'area-riservata-admin',
            AREA_RISERVATA_PLUGIN_URL . 'admin/assets/js/admin.js',
            array('jquery', 'wp-util'),
            AREA_RISERVATA_VERSION,
            true
        );

        // Localizzazione JavaScript
        wp_localize_script('area-riservata-admin', 'areaRiservataAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('area_riservata_admin'),
            'strings' => array(
                'confirmDelete' => __('Sei sicuro di voler eliminare questo livello?', 'area-riservata'),
                'deleteSuccess' => __('Livello eliminato con successo', 'area-riservata'),
                'deleteError' => __('Errore durante l\'eliminazione', 'area-riservata'),
                'saving' => __('Salvataggio in corso...', 'area-riservata'),
            )
        ));

        // Enqueue WordPress media se necessario
        if ($hook_suffix === 'toplevel_page_area-riservata-settings') {
            wp_enqueue_media();
        }
    }

    /**
     * Mostra notice amministrative
     */
    public function show_admin_notices() {
        // Notice di benvenuto per nuove installazioni
        if (get_transient('area_riservata_activation_notice')) {
            ?>
            <div class="notice notice-success is-dismissible">
                <p>
                    <?php esc_html_e('Grazie per aver installato Area Riservata!', 'area-riservata'); ?>
                    <a href="<?php echo admin_url('admin.php?page=area-riservata'); ?>">
                        <?php esc_html_e('Inizia configurando i tuoi livelli di accesso', 'area-riservata'); ?>
                    </a>
                </p>
            </div>
            <?php
            delete_transient('area_riservata_activation_notice');
        }

        // Notice se non ci sono livelli configurati
        $levels = get_option('area_riservata_levels', array());
        if (empty($levels)) {
            $screen = get_current_screen();
            if ($screen && strpos($screen->id, 'area-riservata') !== false) {
                ?>
                <div class="notice notice-warning">
                    <p>
                        <?php esc_html_e('Non hai ancora configurato nessun livello di accesso.', 'area-riservata'); ?>
                        <a href="<?php echo admin_url('admin.php?page=area-riservata'); ?>">
                            <?php esc_html_e('Crea il tuo primo livello', 'area-riservata'); ?>
                        </a>
                    </p>
                </div>
                <?php
            }
        }
    }

    /**
     * Renderizza la pagina principale (gestione livelli)
     */
    public function render_main_page() {
        include AREA_RISERVATA_PLUGIN_DIR . 'admin/views/settings-page.php';
    }

    /**
     * Renderizza la pagina dei contenuti protetti
     */
    public function render_content_page() {
        include AREA_RISERVATA_PLUGIN_DIR . 'admin/views/content-list.php';
    }

    /**
     * Renderizza la pagina di gestione utenti
     */
    public function render_users_page() {
        include AREA_RISERVATA_PLUGIN_DIR . 'admin/views/users-page.php';
    }

    /**
     * Renderizza la pagina delle impostazioni
     */
    public function render_settings_page() {
        include AREA_RISERVATA_PLUGIN_DIR . 'admin/views/settings-options.php';
    }

    /**
     * Renderizza la pagina di aiuto
     */
    public function render_help_page() {
        include AREA_RISERVATA_PLUGIN_DIR . 'admin/views/help-page.php';
    }

    /**
     * Renderizza la sezione generale delle impostazioni
     */
    public function render_general_section() {
        echo '<p>' . __('Configura le impostazioni generali per il controllo degli accessi.', 'area-riservata') . '</p>';
    }

    /**
     * Renderizza il campo redirect dopo login
     */
    public function render_redirect_field() {
        $options = get_option('area_riservata_options', array());
        $value = isset($options['redirect_after_login']) ? $options['redirect_after_login'] : home_url();
        ?>
        <input 
            type="url" 
            name="area_riservata_options[redirect_after_login]" 
            value="<?php echo esc_attr($value); ?>" 
            class="regular-text"
        />
        <p class="description">
            <?php esc_html_e('URL dove reindirizzare gli utenti dopo il login (lascia vuoto per la pagina corrente).', 'area-riservata'); ?>
        </p>
        <?php
    }

    /**
     * Renderizza il campo mostra link login
     */
    public function render_show_login_field() {
        $options = get_option('area_riservata_options', array());
        $checked = isset($options['show_login_link']) ? $options['show_login_link'] : 1;
        ?>
        <label>
            <input 
                type="checkbox" 
                name="area_riservata_options[show_login_link]" 
                value="1"
                <?php checked($checked, 1); ?>
            />
            <?php esc_html_e('Mostra link "Effettua il login" nei messaggi di accesso negato', 'area-riservata'); ?>
        </label>
        <?php
    }

    /**
     * Renderizza il campo messaggio personalizzato
     */
    public function render_denied_message_field() {
        $options = get_option('area_riservata_options', array());
        $value = isset($options['custom_denied_message']) ? $options['custom_denied_message'] : '';
        ?>
        <textarea 
            name="area_riservata_options[custom_denied_message]" 
            rows="3" 
            cols="50" 
            class="large-text"
            placeholder="<?php esc_attr_e('Non hai i permessi per visualizzare questo contenuto.', 'area-riservata'); ?>"
        ><?php echo esc_textarea($value); ?></textarea>
        <p class="description">
            <?php esc_html_e('Messaggio personalizzato da mostrare quando l\'accesso viene negato (lascia vuoto per il messaggio predefinito).', 'area-riservata'); ?>
        </p>
        <?php
    }

    /**
     * AJAX: Elimina un livello
     */
    public function ajax_delete_level() {
        check_ajax_referer('area_riservata_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Permessi insufficienti', 'area-riservata'));
        }

        $level_id = sanitize_text_field($_POST['level_id']);
        $levels = get_option('area_riservata_levels', array());

        if (isset($levels[$level_id])) {
            unset($levels[$level_id]);
            update_option('area_riservata_levels', $levels);

            // Rimuove il livello dagli utenti che lo avevano
            global $wpdb;
            $wpdb->update(
                $wpdb->usermeta,
                array('meta_value' => ''),
                array('meta_key' => 'area_riservata_level', 'meta_value' => $level_id),
                array('%s'),
                array('%s', '%s')
            );

            wp_send_json_success(array(
                'message' => __('Livello eliminato con successo', 'area-riservata')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Livello non trovato', 'area-riservata')
            ));
        }
    }

    /**
     * AJAX: Assegnazione in massa dei livelli
     */
    public function ajax_bulk_assign_level() {
        check_ajax_referer('area_riservata_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Permessi insufficienti', 'area-riservata'));
        }

        $user_ids = array_map('intval', $_POST['user_ids']);
        $level_id = sanitize_text_field($_POST['level_id']);

        if (empty($user_ids)) {
            wp_send_json_error(array(
                'message' => __('Nessun utente selezionato', 'area-riservata')
            ));
        }

        $updated_count = 0;
        foreach ($user_ids as $user_id) {
            if (update_user_meta($user_id, 'area_riservata_level', $level_id)) {
                $updated_count++;
            }
        }

        wp_send_json_success(array(
            'message' => sprintf(
                _n(
                    'Livello assegnato a %d utente',
                    'Livello assegnato a %d utenti',
                    $updated_count,
                    'area-riservata'
                ),
                $updated_count
            )
        ));
    }

    /**
     * Ottiene statistiche del plugin
     *
     * @return array Statistiche
     */
    public static function get_plugin_stats() {
        $levels = get_option('area_riservata_levels', array());
        $protected_content = AreaRiservata_Meta_Boxes::get_protected_content_stats();
        
        // Conta utenti per livello
        global $wpdb;
        $user_stats = $wpdb->get_results(
            "SELECT meta_value as level, COUNT(*) as count 
             FROM {$wpdb->usermeta} 
             WHERE meta_key = 'area_riservata_level' 
             AND meta_value != '' 
             GROUP BY meta_value",
            OBJECT_K
        );

        return array(
            'total_levels' => count($levels),
            'protected_posts' => array_sum($protected_content),
            'protected_content_by_type' => $protected_content,
            'users_by_level' => $user_stats,
            'total_restricted_users' => array_sum(array_column($user_stats, 'count'))
        );
    }
}