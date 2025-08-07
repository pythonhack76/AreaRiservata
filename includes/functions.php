<?php
/**
 * Funzioni di utilità per Area Riservata
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Controlla se l'utente corrente ha accesso a un determinato livello
 *
 * @param string $level_id ID del livello da controllare
 * @param int $user_id ID utente (opzionale, default utente corrente)
 * @return bool True se ha accesso, false altrimenti
 */
function area_riservata_user_can_access($level_id, $user_id = null) {
    return AreaRiservata_Permissions::user_has_access($level_id, $user_id);
}

/**
 * Controlla se l'utente ha accesso a uno qualsiasi dei livelli specificati
 *
 * @param array $level_ids Array di ID livelli
 * @param int $user_id ID utente (opzionale, default utente corrente)
 * @return bool True se ha accesso, false altrimenti
 */
function area_riservata_user_can_access_any($level_ids, $user_id = null) {
    return AreaRiservata_Permissions::user_has_access_to_any($level_ids, $user_id);
}

/**
 * Ottiene il livello di accesso dell'utente corrente
 *
 * @param int $user_id ID utente (opzionale, default utente corrente)
 * @return string|false Livello utente o false se non trovato
 */
function area_riservata_get_user_level($user_id = null) {
    return AreaRiservata_Permissions::get_user_level($user_id);
}

/**
 * Ottiene tutti i livelli di accesso configurati
 *
 * @return array Array associativo (id => nome) dei livelli
 */
function area_riservata_get_levels() {
    return get_option('area_riservata_levels', array());
}

/**
 * Ottiene il nome di un livello dal suo ID
 *
 * @param string $level_id ID del livello
 * @return string|false Nome del livello o false se non trovato
 */
function area_riservata_get_level_name($level_id) {
    $levels = area_riservata_get_levels();
    return isset($levels[$level_id]) ? $levels[$level_id] : false;
}

/**
 * Crea un nuovo livello di accesso
 *
 * @param string $level_id ID univoco del livello
 * @param string $level_name Nome del livello
 * @return bool True se creato con successo, false altrimenti
 */
function area_riservata_create_level($level_id, $level_name) {
    if (empty($level_id) || empty($level_name)) {
        return false;
    }

    $levels = area_riservata_get_levels();
    
    // Controlla se il livello esiste già
    if (isset($levels[$level_id])) {
        return false;
    }

    $levels[$level_id] = sanitize_text_field($level_name);
    update_option('area_riservata_levels', $levels);

    /**
     * Hook eseguito dopo la creazione di un nuovo livello
     *
     * @since 1.0.0
     * @param string $level_id ID del livello creato
     * @param string $level_name Nome del livello creato
     */
    do_action('area_riservata_level_created', $level_id, $level_name);

    return true;
}

/**
 * Elimina un livello di accesso
 *
 * @param string $level_id ID del livello da eliminare
 * @return bool True se eliminato con successo, false altrimenti
 */
function area_riservata_delete_level($level_id) {
    if (empty($level_id)) {
        return false;
    }

    $levels = area_riservata_get_levels();
    
    if (!isset($levels[$level_id])) {
        return false;
    }

    unset($levels[$level_id]);
    update_option('area_riservata_levels', $levels);

    // Rimuove il livello da tutti gli utenti che lo avevano
    global $wpdb;
    $wpdb->update(
        $wpdb->usermeta,
        array('meta_value' => ''),
        array('meta_key' => 'area_riservata_level', 'meta_value' => $level_id),
        array('%s'),
        array('%s', '%s')
    );

    /**
     * Hook eseguito dopo l'eliminazione di un livello
     *
     * @since 1.0.0
     * @param string $level_id ID del livello eliminato
     */
    do_action('area_riservata_level_deleted', $level_id);

    return true;
}

/**
 * Assegna un livello a un utente
 *
 * @param int $user_id ID dell'utente
 * @param string $level_id ID del livello (stringa vuota per rimuovere)
 * @return bool True se assegnato con successo, false altrimenti
 */
function area_riservata_assign_user_level($user_id, $level_id = '') {
    if (!$user_id || !get_userdata($user_id)) {
        return false;
    }

    // Se il livello non è vuoto, verifica che esista
    if (!empty($level_id)) {
        $levels = area_riservata_get_levels();
        if (!isset($levels[$level_id])) {
            return false;
        }
    }

    $result = update_user_meta($user_id, 'area_riservata_level', $level_id);

    if ($result) {
        /**
         * Hook eseguito dopo l'assegnazione di un livello a un utente
         *
         * @since 1.0.0
         * @param int $user_id ID dell'utente
         * @param string $level_id ID del livello assegnato
         */
        do_action('area_riservata_user_level_assigned', $user_id, $level_id);
    }

    return $result;
}

/**
 * Ottiene gli utenti per livello di accesso
 *
 * @param string $level_id ID del livello (opzionale, tutti se vuoto)
 * @param array $args Argomenti aggiuntivi per get_users()
 * @return array Array di oggetti utente
 */
function area_riservata_get_users_by_level($level_id = '', $args = array()) {
    $default_args = array(
        'meta_key' => 'area_riservata_level',
        'fields' => 'all'
    );

    if (!empty($level_id)) {
        $default_args['meta_value'] = $level_id;
    }

    $args = wp_parse_args($args, $default_args);
    return get_users($args);
}

/**
 * Ottiene i contenuti protetti per livello
 *
 * @param string $level_id ID del livello (opzionale)
 * @param array $args Argomenti query aggiuntivi
 * @return WP_Query Oggetto query
 */
function area_riservata_get_protected_content($level_id = '', $args = array()) {
    $default_args = array(
        'post_type' => array('post', 'page'),
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'meta_query' => array(
            array(
                'key' => '_area_riservata_levels',
                'compare' => 'EXISTS'
            )
        )
    );

    // Filtra per livello specifico se richiesto
    if (!empty($level_id)) {
        $default_args['meta_query'][] = array(
            'key' => '_area_riservata_levels',
            'value' => $level_id,
            'compare' => 'LIKE'
        );
    }

    $args = wp_parse_args($args, $default_args);
    return new WP_Query($args);
}

/**
 * Controlla se un contenuto è protetto
 *
 * @param int $post_id ID del post
 * @return bool True se protetto, false altrimenti
 */
function area_riservata_is_content_protected($post_id) {
    $levels = get_post_meta($post_id, '_area_riservata_levels', true);
    return !empty($levels) && is_array($levels);
}

/**
 * Ottiene i livelli richiesti per un contenuto
 *
 * @param int $post_id ID del post
 * @return array Array dei livelli richiesti
 */
function area_riservata_get_content_levels($post_id) {
    $levels = get_post_meta($post_id, '_area_riservata_levels', true);
    return is_array($levels) ? $levels : array();
}

/**
 * Renderizza il messaggio di accesso negato personalizzabile
 *
 * @param array $args Argomenti per personalizzare il messaggio
 * @return string HTML del messaggio
 */
function area_riservata_get_access_denied_message($args = array()) {
    $defaults = array(
        'message' => '',
        'show_login_link' => true,
        'login_text' => __('Effettua il login', 'area-riservata'),
        'css_class' => 'area-riservata-access-denied'
    );

    $args = wp_parse_args($args, $defaults);

    // Usa messaggio personalizzato dalle opzioni se non fornito
    if (empty($args['message'])) {
        $options = get_option('area_riservata_options', array());
        $args['message'] = !empty($options['custom_denied_message']) 
            ? $options['custom_denied_message']
            : __('Non hai i permessi necessari per visualizzare questo contenuto.', 'area-riservata');
    }

    $html = '<div class="' . esc_attr($args['css_class']) . '">';
    $html .= '<p>' . wp_kses_post($args['message']) . '</p>';

    // Aggiunge link di login se richiesto e utente non loggato
    if ($args['show_login_link'] && !is_user_logged_in()) {
        $login_url = wp_login_url(get_permalink());
        $html .= '<p><a href="' . esc_url($login_url) . '">' . esc_html($args['login_text']) . '</a></p>';
    }

    $html .= '</div>';

    /**
     * Filtra il messaggio di accesso negato
     *
     * @since 1.0.0
     * @param string $html HTML del messaggio
     * @param array $args Argomenti utilizzati
     */
    return apply_filters('area_riservata_access_denied_message', $html, $args);
}

/**
 * Ottiene statistiche di utilizzo del plugin
 *
 * @return array Array con le statistiche
 */
function area_riservata_get_stats() {
    return AreaRiservata_Admin::get_plugin_stats();
}

/**
 * Genera un ID univoco per un nuovo livello
 *
 * @param string $name Nome del livello
 * @return string ID univoco
 */
function area_riservata_generate_level_id($name) {
    $id = sanitize_title($name);
    $levels = area_riservata_get_levels();
    
    // Se l'ID esiste già, aggiunge un numero
    $original_id = $id;
    $counter = 1;
    
    while (isset($levels[$id])) {
        $id = $original_id . '-' . $counter;
        $counter++;
    }
    
    return $id;
}

/**
 * Importa livelli da un array
 *
 * @param array $levels Array di livelli (nome => descrizione)
 * @param bool $overwrite Se sovrascrivere livelli esistenti
 * @return array Risultato dell'importazione
 */
function area_riservata_import_levels($levels, $overwrite = false) {
    if (!is_array($levels) || empty($levels)) {
        return array('success' => false, 'message' => __('Dati non validi', 'area-riservata'));
    }

    $existing_levels = area_riservata_get_levels();
    $imported = 0;
    $skipped = 0;

    foreach ($levels as $name => $description) {
        $level_id = area_riservata_generate_level_id($name);
        
        if (isset($existing_levels[$level_id]) && !$overwrite) {
            $skipped++;
            continue;
        }

        $existing_levels[$level_id] = sanitize_text_field($description ?: $name);
        $imported++;
    }

    update_option('area_riservata_levels', $existing_levels);

    return array(
        'success' => true,
        'imported' => $imported,
        'skipped' => $skipped,
        'message' => sprintf(
            __('Importazione completata: %d livelli importati, %d ignorati.', 'area-riservata'),
            $imported,
            $skipped
        )
    );
}

/**
 * Esporta i livelli in formato JSON
 *
 * @return string JSON dei livelli
 */
function area_riservata_export_levels() {
    $levels = area_riservata_get_levels();
    
    $export_data = array(
        'version' => AREA_RISERVATA_VERSION,
        'export_date' => current_time('mysql'),
        'levels' => $levels
    );

    return wp_json_encode($export_data, JSON_PRETTY_PRINT);
}