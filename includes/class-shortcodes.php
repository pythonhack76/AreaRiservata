<?php
/**
 * Gestione degli shortcode
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Classe per la gestione degli shortcode
 */
class AreaRiservata_Shortcodes {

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
        $this->init_shortcodes();
    }

    /**
     * Inizializza gli shortcode
     */
    private function init_shortcodes() {
        add_shortcode('area_riservata', array($this, 'area_riservata_shortcode'));
        add_shortcode('ar_login_form', array($this, 'login_form_shortcode'));
        add_shortcode('ar_user_info', array($this, 'user_info_shortcode'));
    }

    /**
     * Shortcode principale per contenuti riservati
     *
     * @param array $atts Attributi shortcode
     * @param string $content Contenuto shortcode
     * @return string Output HTML
     */
    public function area_riservata_shortcode($atts, $content = null) {
        // Attributi di default
        $atts = shortcode_atts(array(
            'level' => '',
            'levels' => '', // Alternativa per più livelli
            'message' => '',
            'show_login' => 'true'
        ), $atts, 'area_riservata');

        // Se l'utente non è loggato
        if (!is_user_logged_in()) {
            return $this->render_login_required_message($atts);
        }

        // Determina i livelli richiesti
        $required_levels = $this->parse_required_levels($atts);

        // Se non ci sono livelli richiesti, mostra il contenuto
        if (empty($required_levels)) {
            return do_shortcode($content);
        }

        // Ottiene il livello dell'utente corrente
        $user_level = AreaRiservata_Permissions::get_user_level();

        // Controlla se l'utente ha accesso
        if (in_array($user_level, $required_levels)) {
            /**
             * Filtra il contenuto prima di mostrarlo
             *
             * @since 1.0.0
             * @param string $content Contenuto da mostrare
             * @param array $required_levels Livelli richiesti
             * @param string $user_level Livello utente corrente
             */
            $content = apply_filters('area_riservata_shortcode_content', $content, $required_levels, $user_level);
            
            return do_shortcode($content);
        }

        // L'utente non ha accesso
        return $this->render_access_denied_message($atts, $required_levels);
    }

    /**
     * Shortcode per form di login
     *
     * @param array $atts Attributi shortcode
     * @return string Output HTML
     */
    public function login_form_shortcode($atts) {
        // Se l'utente è già loggato
        if (is_user_logged_in()) {
            return $this->render_logged_in_message();
        }

        $atts = shortcode_atts(array(
            'redirect' => '',
            'label_username' => __('Username', 'area-riservata'),
            'label_password' => __('Password', 'area-riservata'),
            'label_submit' => __('Accedi', 'area-riservata'),
            'form_id' => 'area-riservata-login-form'
        ), $atts, 'ar_login_form');

        // Determina URL di redirect
        $redirect = $atts['redirect'] ? $atts['redirect'] : get_permalink();

        // Argomenti per wp_login_form
        $args = array(
            'form_id' => sanitize_key($atts['form_id']),
            'label_username' => esc_html($atts['label_username']),
            'label_password' => esc_html($atts['label_password']),
            'label_submit' => esc_html($atts['label_submit']),
            'redirect' => esc_url($redirect),
            'echo' => false
        );

        return '<div class="area-riservata-login-form">' . wp_login_form($args) . '</div>';
    }

    /**
     * Shortcode per informazioni utente
     *
     * @param array $atts Attributi shortcode
     * @return string Output HTML
     */
    public function user_info_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p class="area-riservata-notice">' . __('Devi effettuare il login per vedere queste informazioni.', 'area-riservata') . '</p>';
        }

        $atts = shortcode_atts(array(
            'show' => 'name', // name, email, level, all
            'format' => 'list' // list, inline
        ), $atts, 'ar_user_info');

        $current_user = wp_get_current_user();
        $user_level = AreaRiservata_Permissions::get_user_level();
        $levels = get_option('area_riservata_levels', array());
        $level_name = isset($levels[$user_level]) ? $levels[$user_level] : __('Nessuno', 'area-riservata');

        $info_items = array();

        // Determina quali informazioni mostrare
        $show_items = explode(',', $atts['show']);
        $show_items = array_map('trim', $show_items);

        if (in_array('name', $show_items) || in_array('all', $show_items)) {
            $info_items[] = sprintf(__('Nome: %s', 'area-riservata'), $current_user->display_name);
        }

        if (in_array('email', $show_items) || in_array('all', $show_items)) {
            $info_items[] = sprintf(__('Email: %s', 'area-riservata'), $current_user->user_email);
        }

        if (in_array('level', $show_items) || in_array('all', $show_items)) {
            $info_items[] = sprintf(__('Livello accesso: %s', 'area-riservata'), $level_name);
        }

        // Formatta l'output
        if ($atts['format'] === 'inline') {
            return '<span class="area-riservata-user-info">' . implode(' | ', $info_items) . '</span>';
        } else {
            $html = '<div class="area-riservata-user-info"><ul>';
            foreach ($info_items as $item) {
                $html .= '<li>' . esc_html($item) . '</li>';
            }
            $html .= '</ul></div>';
            return $html;
        }
    }

    /**
     * Analizza i livelli richiesti dagli attributi
     *
     * @param array $atts Attributi shortcode
     * @return array Array di livelli richiesti
     */
    private function parse_required_levels($atts) {
        $required_levels = array();

        // Supporta sia 'level' che 'levels'
        $levels_string = !empty($atts['levels']) ? $atts['levels'] : $atts['level'];

        if (!empty($levels_string)) {
            $levels = explode(',', $levels_string);
            $required_levels = array_map('trim', $levels);
        }

        return $required_levels;
    }

    /**
     * Renderizza il messaggio per utenti non loggati
     *
     * @param array $atts Attributi shortcode
     * @return string Output HTML
     */
    private function render_login_required_message($atts) {
        $message = !empty($atts['message']) 
            ? $atts['message'] 
            : __('Devi effettuare il login per visualizzare questo contenuto.', 'area-riservata');

        $html = '<div class="area-riservata-notice area-riservata-login-required">';
        $html .= '<p>' . esc_html($message) . '</p>';

        // Aggiunge link di login se richiesto
        if ($atts['show_login'] === 'true') {
            $login_url = wp_login_url(get_permalink());
            $html .= '<p><a href="' . esc_url($login_url) . '" class="area-riservata-login-link">' . 
                     __('Clicca qui per accedere', 'area-riservata') . '</a></p>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Renderizza il messaggio di accesso negato
     *
     * @param array $atts Attributi shortcode
     * @param array $required_levels Livelli richiesti
     * @return string Output HTML
     */
    private function render_access_denied_message($atts, $required_levels) {
        $message = !empty($atts['message']) 
            ? $atts['message'] 
            : __('Non hai i permessi necessari per visualizzare questo contenuto.', 'area-riservata');

        $html = '<div class="area-riservata-notice area-riservata-access-denied">';
        $html .= '<p>' . esc_html($message) . '</p>';
        $html .= '</div>';

        /**
         * Filtra il messaggio di accesso negato per shortcode
         *
         * @since 1.0.0
         * @param string $html HTML del messaggio
         * @param array $required_levels Livelli richiesti
         * @param array $atts Attributi shortcode
         */
        return apply_filters('area_riservata_shortcode_access_denied', $html, $required_levels, $atts);
    }

    /**
     * Renderizza il messaggio per utenti già loggati
     *
     * @return string Output HTML
     */
    private function render_logged_in_message() {
        $current_user = wp_get_current_user();
        $message = sprintf(
            __('Ciao %s, sei già collegato.', 'area-riservata'),
            $current_user->display_name
        );

        $html = '<div class="area-riservata-notice area-riservata-logged-in">';
        $html .= '<p>' . esc_html($message) . '</p>';
        $html .= '<p><a href="' . wp_logout_url(get_permalink()) . '">' . __('Logout', 'area-riservata') . '</a></p>';
        $html .= '</div>';

        return $html;
    }
}