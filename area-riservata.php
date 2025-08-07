<?php
/**
 * Plugin Name: Area Riservata
 * Plugin URI: https://wordpress.org/plugins/area-riservata/
 * Description: Crea aree riservate nel tuo sito WordPress tramite livelli di accesso personalizzati. Proteggi pagine, post e contenuti con sistema di permessi utente.
 * Version: 1.0.3
 * Author: Luca Rulvoni
 * Author URI: https://posizionamentoweb.com
 * Text Domain: area-riservata
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Network: false
 * 
 * @package AreaRiservata
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

// Definisce le costanti del plugin
if (!defined('AREA_RISERVATA_VERSION')) {
    define('AREA_RISERVATA_VERSION', '1.0.3');
}
if (!defined('AREA_RISERVATA_PLUGIN_DIR')) {
    define('AREA_RISERVATA_PLUGIN_DIR', plugin_dir_path(__FILE__));
}
if (!defined('AREA_RISERVATA_PLUGIN_URL')) {
    define('AREA_RISERVATA_PLUGIN_URL', plugin_dir_url(__FILE__));
}
if (!defined('AREA_RISERVATA_BASENAME')) {
    define('AREA_RISERVATA_BASENAME', plugin_basename(__FILE__));
}

/**
 * Classe principale del plugin Area Riservata
 */
class AreaRiservata {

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
     * Costruttore privato per singleton
     */
    private function __construct() {
        $this->init();
    }

    /**
     * Inizializza il plugin
     */
    private function init() {
        // Carica le traduzioni
        add_action('plugins_loaded', array($this, 'load_textdomain'));

        // Carica i file del plugin
        $this->load_dependencies();

        // Hook di attivazione e disattivazione
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        register_uninstall_hook(__FILE__, array('AreaRiservata', 'uninstall'));

        // Inizializza componenti
        add_action('init', array($this, 'init_components'));
        
        // Aggiunge link nelle azioni del plugin
        add_filter('plugin_action_links_' . AREA_RISERVATA_BASENAME, array($this, 'add_plugin_links'));
    }

    /**
     * Carica le dipendenze del plugin
     */
    private function load_dependencies() {
        // File core
        require_once AREA_RISERVATA_PLUGIN_DIR . 'includes/functions.php';
        require_once AREA_RISERVATA_PLUGIN_DIR . 'includes/class-permissions.php';
        require_once AREA_RISERVATA_PLUGIN_DIR . 'includes/class-meta-boxes.php';
        require_once AREA_RISERVATA_PLUGIN_DIR . 'includes/class-shortcodes.php';

        // File admin (solo se in backend)
        if (is_admin()) {
            require_once AREA_RISERVATA_PLUGIN_DIR . 'admin/class-admin.php';
        }
    }

    /**
     * Carica le traduzioni del plugin
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'area-riservata',
            false,
            dirname(AREA_RISERVATA_BASENAME) . '/languages/'
        );
    }

    /**
     * Inizializza i componenti del plugin
     */
    public function init_components() {
        // Inizializza le classi
        AreaRiservata_Permissions::get_instance();
        AreaRiservata_Meta_Boxes::get_instance();
        AreaRiservata_Shortcodes::get_instance();

        if (is_admin()) {
            AreaRiservata_Admin::get_instance();
        }
    }

    /**
     * Attivazione del plugin
     */
    public function activate() {
        // Crea livelli predefiniti se non esistono
        if (!get_option('area_riservata_levels')) {
            update_option('area_riservata_levels', array(
                'clienti' => __('Clienti', 'area-riservata'),
                'partner' => __('Partner', 'area-riservata')
            ));
        }

        // Crea opzioni predefinite
        if (!get_option('area_riservata_options')) {
            update_option('area_riservata_options', array(
                'redirect_after_login' => home_url(),
                'show_login_link' => true,
                'custom_denied_message' => ''
            ));
        }

        // Flush delle regole di rewrite
        flush_rewrite_rules();
    }

    /**
     * Disattivazione del plugin
     */
    public function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Disinstallazione del plugin
     */
    public static function uninstall() {
        // Rimuove i dati solo se l'opzione è attivata
        if (get_option('area_riservata_remove_data_on_delete')) {
            // Rimuove le opzioni
            delete_option('area_riservata_levels');
            delete_option('area_riservata_options');

            // Rimuove i metadati degli utenti
            global $wpdb;
            $wpdb->delete(
                $wpdb->usermeta,
                array('meta_key' => 'area_riservata_level'),
                array('%s')
            );

            // Rimuove i metadati dei post
            $wpdb->delete(
                $wpdb->postmeta,
                array('meta_key' => '_area_riservata_levels'),
                array('%s')
            );
        }
    }

    /**
     * Aggiunge link nella pagina dei plugin
     */
    public function add_plugin_links($links) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('admin.php?page=area-riservata'),
            __('Impostazioni', 'area-riservata')
        );

        $support_link = sprintf(
            '<a href="https://wordpress.org/support/plugin/area-riservata/" target="_blank">%s</a>',
            __('Supporto', 'area-riservata')
        );

        array_unshift($links, $settings_link, $support_link);
        return $links;
    }
}

/**
 * Inizializza il plugin
 */
function area_riservata_init() {
    return AreaRiservata::get_instance();
}

// Avvia il plugin
area_riservata_init();