<?php
/**
 * Gestione dell'interfaccia amministrativa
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
        // Menu amministrativo
        add_action('admin_menu', array($this, 'add_admin_menu'));

        // Enqueue scripts e styles admin
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // AJAX handlers
        add_action('wp_ajax_area_riservata_delete_level', array($this, 'ajax_delete_level'));
        add_action('wp_ajax_area_riservata_bulk_assign_level', array($this, 'ajax_bulk_assign_level'));
        add_action('wp_ajax_area_riservata_cleanup_database', array($this, 'ajax_cleanup_database'));
        add_action('wp_ajax_area_riservata_import_settings', array($this, 'ajax_import_settings'));
        add_action('wp_ajax_area_riservata_reset_all_data', array($this, 'ajax_reset_all_data'));

        // Azioni bulk per utenti
        add_filter('bulk_actions-users', array($this, 'add_user_bulk_actions'));
        add_filter('handle_bulk_actions-users', array($this, 'handle_user_bulk_actions'), 10, 3);

        // Notice amministrative
        add_action('admin_notices', array($this, 'show_admin_notices'));
        
        // Gestione export
        add_action('admin_init', array($this, 'handle_export_settings'));
    }

    /**
     * Aggiunge il menu amministrativo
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

        // Sottomenu: Gestione livelli (stesso della pagina principale)
        add_submenu_page(
            'area-riservata',
            __('Gestione Livelli', 'area-riservata'),
            __('Gestione Livelli', 'area-riservata'),
            'manage_options',
            'area-riservata',
            array($this, 'render_main_page')
        );

        // Sottomenu: Gestione utenti
        add_submenu_page(
            'area-riservata',
            __('Gestione Utenti', 'area-riservata'),
            __('Gestione Utenti', 'area-riservata'),
            'manage_options',
            'area-riservata-users',
            array($this, 'render_users_page')
        );

        // Sottomenu: Contenuti protetti
        add_submenu_page(
            'area-riservata',
            __('Contenuti Protetti', 'area-riservata'),
            __('Contenuti Protetti', 'area-riservata'),
            'manage_options',
            'area-riservata-content',
            array($this, 'render_content_page')
        );

        // Sottomenu: Impostazioni
        add_submenu_page(
            'area-riservata',
            __('Impostazioni', 'area-riservata'),
            __('Impostazioni', 'area-riservata'),
            'manage_options',
            'area-riservata-settings',
            array($this, 'render_settings_page')
        );

        // Sottomenu: Aiuto
        add_submenu_page(
            'area-riservata',
            __('Aiuto e Documentazione', 'area-riservata'),
            __('Aiuto', 'area-riservata'),
            'manage_options',
            'area-riservata-help',
            array($this, 'render_help_page')
        );
    }

    /**
     * Carica gli asset amministrativi
     */
    public function enqueue_admin_assets($hook) {
        // Carica solo nelle pagine del plugin
        if (strpos($hook, 'area-riservata') === false) {
            return;
        }

        // CSS
        wp_enqueue_style(
            'area-riservata-admin',
            AREA_RISERVATA_PLUGIN_URL . 'admin/assets/css/admin.css',
            array(),
            AREA_RISERVATA_VERSION
        );

        // JavaScript
        wp_enqueue_script(
            'area-riservata-admin',
            AREA_RISERVATA_PLUGIN_URL . 'admin/assets/js/admin.js',
            array('jquery'),
            AREA_RISERVATA_VERSION,
            true
        );

        // Localizzazione JavaScript
        wp_localize_script('area-riservata-admin', 'areaRiservataAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('area_riservata_admin'),
            'strings' => array(
                'confirmDelete' => __('Sei sicuro di voler eliminare questo livello? Questa azione non può essere annullata.', 'area-riservata'),
                'deleteError' => __('Errore durante l\'eliminazione del livello.', 'area-riservata'),
                'saving' => __('Salvataggio...', 'area-riservata'),
            )
        ));
    }

    /**
     * Renderizza la pagina principale (gestione livelli)
     */
    public function render_main_page() {
        // Assicura che le funzioni siano caricate
        $this->ensure_functions_loaded();
        
        // Gestisce l'aggiunta di nuovi livelli
        if (isset($_POST['add_level']) && wp_verify_nonce($_POST['_wpnonce'], 'add_area_riservata_level')) {
            $this->handle_add_level();
        }

        // Carica la vista
        include AREA_RISERVATA_PLUGIN_DIR . 'admin/views/levels-management.php';
    }

    /**
     * Renderizza la pagina gestione utenti
     */
    public function render_users_page() {
        // Assicura che le funzioni siano caricate
        $this->ensure_functions_loaded();

        include AREA_RISERVATA_PLUGIN_DIR . 'admin/views/users-page.php';
    }

    /**
     * Renderizza la pagina contenuti protetti
     */
    public function render_content_page() {
        // Assicura che le funzioni siano caricate
        $this->ensure_functions_loaded();
        
        include AREA_RISERVATA_PLUGIN_DIR . 'admin/views/content-list.php';
    }

    /**
     * Renderizza la pagina impostazioni
     */
    public function render_settings_page() {
        // Assicura che le funzioni siano caricate
        $this->ensure_functions_loaded();
        
        // Gestisce il salvataggio delle impostazioni
        if (isset($_POST['save_settings']) && wp_verify_nonce($_POST['_wpnonce'], 'area_riservata_settings')) {
            $this->handle_save_settings();
        }

        include AREA_RISERVATA_PLUGIN_DIR . 'admin/views/settings-page.php';
    }

    /**
     * Renderizza la pagina aiuto
     */
    public function render_help_page() {
        // Assicura che le funzioni siano caricate
        $this->ensure_functions_loaded();
        
        include AREA_RISERVATA_PLUGIN_DIR . 'admin/views/help-page.php';
    }

    /**
     * Assicura che tutte le funzioni necessarie siano caricate
     */
    private function ensure_functions_loaded() {
        // Carica funzioni admin WordPress se non già caricate
        if (!function_exists('wp_count_users')) {
            require_once(ABSPATH . 'wp-admin/includes/user.php');
        }
        
        // Verifica che le funzioni del plugin siano disponibili
        if (!function_exists('area_riservata_get_levels')) {
            // Forza il caricamento del file functions.php se non è già stato caricato
            require_once AREA_RISERVATA_PLUGIN_DIR . 'includes/functions.php';
        }
    }

    /**
     * Gestisce l'aggiunta di nuovi livelli
     */
    private function handle_add_level() {
        $level_name = sanitize_text_field($_POST['level_name']);
        $level_description = sanitize_textarea_field($_POST['level_description']);

        if (empty($level_name)) {
            add_settings_error('area_riservata', 'empty_name', __('Il nome del livello è obbligatorio.', 'area-riservata'));
            return;
        }

        $levels = get_option('area_riservata_levels', array());
        $level_id = sanitize_title($level_name);

        // Controlla se il livello esiste già
        if (isset($levels[$level_id])) {
            add_settings_error('area_riservata', 'duplicate_level', __('Un livello con questo nome esiste già.', 'area-riservata'));
            return;
        }

        // Aggiunge il nuovo livello
        $levels[$level_id] = $level_name;
        update_option('area_riservata_levels', $levels);

        // Salva anche la descrizione se fornita
        if (!empty($level_description)) {
            $descriptions = get_option('area_riservata_level_descriptions', array());
            $descriptions[$level_id] = $level_description;
            update_option('area_riservata_level_descriptions', $descriptions);
        }

        add_settings_error('area_riservata', 'level_added', __('Livello aggiunto con successo.', 'area-riservata'), 'updated');
    }

    /**
     * Gestisce il salvataggio delle impostazioni
     */
    private function handle_save_settings() {
        $options = area_riservata_get_option();

        // Aggiorna le opzioni
        $options['redirect_after_login'] = isset($_POST['redirect_after_login']) ? 
            esc_url_raw($_POST['redirect_after_login']) : home_url();
        
        $options['show_login_link'] = isset($_POST['show_login_link']);
        
        $options['custom_denied_message'] = isset($_POST['custom_denied_message']) ? 
            sanitize_textarea_field($_POST['custom_denied_message']) : '';
        
        $options['enable_logging'] = isset($_POST['enable_logging']);
        
        $options['remove_data_on_delete'] = isset($_POST['remove_data_on_delete']);

        // Salva le opzioni
        update_option('area_riservata_options', $options);

        add_settings_error('area_riservata', 'settings_saved', __('Impostazioni salvate con successo.', 'area-riservata'), 'updated');
    }

    /**
     * Handler AJAX per eliminazione livelli
     */
    public function ajax_delete_level() {
        // Verifica nonce
        if (!wp_verify_nonce($_POST['nonce'], 'area_riservata_admin')) {
            wp_die(__('Errore di sicurezza.', 'area-riservata'));
        }

        // Verifica permessi
        if (!current_user_can('manage_options')) {
            wp_die(__('Non hai i permessi per questa azione.', 'area-riservata'));
        }

        $level_id = sanitize_text_field($_POST['level_id']);
        $levels = get_option('area_riservata_levels', array());

        if (!isset($levels[$level_id])) {
            wp_send_json_error(array('message' => __('Livello non trovato.', 'area-riservata')));
        }

        // Rimuove il livello
        unset($levels[$level_id]);
        update_option('area_riservata_levels', $levels);

        // Rimuove anche la descrizione se esiste
        $descriptions = get_option('area_riservata_level_descriptions', array());
        if (isset($descriptions[$level_id])) {
            unset($descriptions[$level_id]);
            update_option('area_riservata_level_descriptions', $descriptions);
        }

        // Rimuove il livello da tutti gli utenti
        global $wpdb;
        $wpdb->delete(
            $wpdb->usermeta,
            array(
                'meta_key' => 'area_riservata_level',
                'meta_value' => $level_id
            ),
            array('%s', '%s')
        );

        wp_send_json_success(array('message' => __('Livello eliminato con successo.', 'area-riservata')));
    }

    /**
     * Handler AJAX per assegnazione di massa livelli
     */
    public function ajax_bulk_assign_level() {
        // Verifica nonce
        if (!wp_verify_nonce($_POST['nonce'], 'area_riservata_admin')) {
            wp_die(__('Errore di sicurezza.', 'area-riservata'));
        }

        // Verifica permessi
        if (!current_user_can('edit_users')) {
            wp_die(__('Non hai i permessi per questa azione.', 'area-riservata'));
        }

        $user_ids = array_map('intval', $_POST['user_ids']);
        $level_id = sanitize_text_field($_POST['level_id']);

        $levels = get_option('area_riservata_levels', array());
        if (!isset($levels[$level_id])) {
            wp_send_json_error(array('message' => __('Livello non valido.', 'area-riservata')));
        }

        $updated = 0;
        foreach ($user_ids as $user_id) {
            if (update_user_meta($user_id, 'area_riservata_level', $level_id)) {
                $updated++;
            }
        }

        $message = sprintf(
            _n('Livello assegnato a %d utente.', 'Livello assegnato a %d utenti.', $updated, 'area-riservata'),
            $updated
        );

        wp_send_json_success(array('message' => $message));
    }

    /**
     * Handler AJAX per pulizia database
     */
    public function ajax_cleanup_database() {
        // Verifica nonce
        if (!wp_verify_nonce($_POST['nonce'], 'area_riservata_admin')) {
            wp_die(__('Errore di sicurezza.', 'area-riservata'));
        }

        // Verifica permessi
        if (!current_user_can('manage_options')) {
            wp_die(__('Non hai i permessi per questa azione.', 'area-riservata'));
        }

        $results = area_riservata_cleanup_orphaned_data();
        
        $message = sprintf(
            __('Pulizia completata: %d metadati post, %d metadati utenti, %d livelli non validi rimossi.', 'area-riservata'),
            $results['orphaned_post_meta'],
            $results['orphaned_user_meta'],
            $results['invalid_levels']
        );

        wp_send_json_success(array('message' => $message));
    }

    /**
     * Handler AJAX per import impostazioni
     */
    public function ajax_import_settings() {
        // Verifica nonce
        if (!wp_verify_nonce($_POST['nonce'], 'area_riservata_admin')) {
            wp_die(__('Errore di sicurezza.', 'area-riservata'));
        }

        // Verifica permessi
        if (!current_user_can('manage_options')) {
            wp_die(__('Non hai i permessi per questa azione.', 'area-riservata'));
        }

        $settings = json_decode(stripslashes($_POST['settings']), true);
        $result = area_riservata_import_settings($settings);

        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Configurazione importata con successo.', 'area-riservata')));
    }

    /**
     * Handler AJAX per reset completo
     */
    public function ajax_reset_all_data() {
        // Verifica nonce
        if (!wp_verify_nonce($_POST['nonce'], 'area_riservata_admin')) {
            wp_die(__('Errore di sicurezza.', 'area-riservata'));
        }

        // Verifica permessi
        if (!current_user_can('manage_options')) {
            wp_die(__('Non hai i permessi per questa azione.', 'area-riservata'));
        }

        global $wpdb;

        try {
            // Rimuove tutte le opzioni
            delete_option('area_riservata_levels');
            delete_option('area_riservata_level_descriptions');
            delete_option('area_riservata_options');

            // Rimuove tutti i metadati utenti
            $wpdb->delete(
                $wpdb->usermeta,
                array('meta_key' => 'area_riservata_level'),
                array('%s')
            );

            // Rimuove tutti i metadati post
            $wpdb->delete(
                $wpdb->postmeta,
                array('meta_key' => '_area_riservata_levels'),
                array('%s')
            );

            // Ricrea le opzioni predefinite
            update_option('area_riservata_levels', array());
            update_option('area_riservata_options', array(
                'redirect_after_login' => home_url(),
                'show_login_link' => true,
                'custom_denied_message' => '',
                'enable_logging' => false,
                'remove_data_on_delete' => false
            ));

            wp_send_json_success(array('message' => __('Reset completato con successo.', 'area-riservata')));
        } catch (Exception $e) {
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }

    /**
     * Gestione export configurazione
     */
    public function handle_export_settings() {
        if (isset($_GET['action']) && $_GET['action'] === 'export' && isset($_GET['page']) && $_GET['page'] === 'area-riservata-settings') {
            if (!current_user_can('manage_options')) {
                wp_die(__('Non hai i permessi per questa azione.', 'area-riservata'));
            }

            $settings = area_riservata_export_settings();
            $filename = 'area-riservata-settings-' . date('Y-m-d-H-i-s') . '.json';

            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-cache, must-revalidate');
            header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');

            echo json_encode($settings, JSON_PRETTY_PRINT);
            exit;
        }
    }

    /**
     * Aggiunge azioni bulk per gli utenti
     */
    public function add_user_bulk_actions($actions) {
        $levels = get_option('area_riservata_levels', array());

        foreach ($levels as $level_id => $level_name) {
            $actions['area_riservata_assign_' . $level_id] = sprintf(
                __('Assegna livello: %s', 'area-riservata'),
                $level_name
            );
        }

        // Azione per rimuovere livelli
        $actions['area_riservata_remove_level'] = __('Rimuovi livello accesso', 'area-riservata');

        return $actions;
    }

    /**
     * Gestisce le azioni bulk per gli utenti
     */
    public function handle_user_bulk_actions($redirect_to, $doaction, $user_ids) {
        if (strpos($doaction, 'area_riservata_assign_') === 0) {
            $level_id = str_replace('area_riservata_assign_', '', $doaction);
            
            foreach ($user_ids as $user_id) {
                update_user_meta($user_id, 'area_riservata_level', $level_id);
            }

            $redirect_to = add_query_arg('area_riservata_assigned', count($user_ids), $redirect_to);
        }

        if ($doaction === 'area_riservata_remove_level') {
            foreach ($user_ids as $user_id) {
                delete_user_meta($user_id, 'area_riservata_level');
            }

            $redirect_to = add_query_arg('area_riservata_removed', count($user_ids), $redirect_to);
        }

        return $redirect_to;
    }

    /**
     * Mostra notice amministrative
     */
    public function show_admin_notices() {
        // Notice per assegnazioni bulk
        if (isset($_GET['area_riservata_assigned'])) {
            $count = intval($_GET['area_riservata_assigned']);
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                sprintf(
                    _n('Livello assegnato a %d utente.', 'Livello assegnato a %d utenti.', $count, 'area-riservata'),
                    $count
                )
            );
        }

        if (isset($_GET['area_riservata_removed'])) {
            $count = intval($_GET['area_riservata_removed']);
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                sprintf(
                    _n('Livello rimosso da %d utente.', 'Livello rimosso da %d utenti.', $count, 'area-riservata'),
                    $count
                )
            );
        }

        // Mostra errori/successi dalle impostazioni
        settings_errors('area_riservata');
    }
}