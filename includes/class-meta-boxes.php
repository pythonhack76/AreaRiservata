<?php
/**
 * Gestione dei meta box per post e pagine
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Classe per la gestione dei meta box
 */
class AreaRiservata_Meta_Boxes {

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
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_box_data'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }

    /**
     * Aggiunge i meta box
     */
    public function add_meta_boxes() {
        $post_types = $this->get_supported_post_types();

        foreach ($post_types as $post_type) {
            add_meta_box(
                'area-riservata-access-control',
                __('Controllo Accesso Area Riservata', 'area-riservata'),
                array($this, 'render_access_control_meta_box'),
                $post_type,
                'side',
                'high'
            );
        }
    }

    /**
     * Renderizza il meta box di controllo accesso
     *
     * @param WP_Post $post Post object
     */
    public function render_access_control_meta_box($post) {
        // Nonce per sicurezza
        wp_nonce_field('area_riservata_meta_box', 'area_riservata_meta_box_nonce');

        // Ottiene i livelli salvati per questo post
        $saved_levels = get_post_meta($post->ID, '_area_riservata_levels', true);
        $saved_levels = is_array($saved_levels) ? $saved_levels : array();

        // Ottiene tutti i livelli disponibili
        $available_levels = get_option('area_riservata_levels', array());

        ?>
        <div class="area-riservata-meta-box">
            <p class="description">
                <?php esc_html_e('Seleziona i livelli di accesso autorizzati a visualizzare questo contenuto. Se nessun livello è selezionato, il contenuto sarà pubblico.', 'area-riservata'); ?>
            </p>

            <?php if (empty($available_levels)): ?>
                <p class="notice notice-warning inline">
                    <?php 
                    printf(
                        __('Non ci sono livelli di accesso configurati. <a href="%s">Crea i tuoi livelli</a> prima di utilizzare questa funzionalità.', 'area-riservata'),
                        admin_url('admin.php?page=area-riservata')
                    ); 
                    ?>
                </p>
            <?php else: ?>
                <div class="area-riservata-levels-list">
                    <?php foreach ($available_levels as $level_id => $level_name): ?>
                        <label class="area-riservata-level-item">
                            <input 
                                type="checkbox" 
                                name="area_riservata_levels[]" 
                                value="<?php echo esc_attr($level_id); ?>"
                                <?php checked(in_array($level_id, $saved_levels)); ?>
                            />
                            <span><?php echo esc_html($level_name); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="area-riservata-meta-actions">
                    <button type="button" class="button button-small" id="ar-select-all">
                        <?php esc_html_e('Seleziona tutti', 'area-riservata'); ?>
                    </button>
                    <button type="button" class="button button-small" id="ar-select-none">
                        <?php esc_html_e('Deseleziona tutti', 'area-riservata'); ?>
                    </button>
                </div>

                <?php if (!empty($saved_levels)): ?>
                    <div class="area-riservata-current-restrictions">
                        <h4><?php esc_html_e('Restrizioni attive:', 'area-riservata'); ?></h4>
                        <ul>
                            <?php foreach ($saved_levels as $level_id): ?>
                                <?php if (isset($available_levels[$level_id])): ?>
                                    <li>
                                        <span class="dashicons dashicons-lock"></span>
                                        <?php echo esc_html($available_levels[$level_id]); ?>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="area-riservata-preview-section">
                <h4><?php esc_html_e('Anteprima Accesso', 'area-riservata'); ?></h4>
                <p class="description">
                    <?php esc_html_e('Come appare agli utenti senza permessi:', 'area-riservata'); ?>
                </p>
                <div class="area-riservata-preview">
                    <div class="notice notice-error inline">
                        <p><?php esc_html_e('🔒 Non hai i permessi necessari per visualizzare questo contenuto.', 'area-riservata'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <style>
        .area-riservata-meta-box .area-riservata-levels-list {
            margin: 10px 0;
        }
        .area-riservata-level-item {
            display: block;
            margin: 5px 0;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 3px;
            background: #f9f9f9;
        }
        .area-riservata-level-item:hover {
            background: #f0f0f0;
        }
        .area-riservata-level-item input {
            margin-right: 8px;
        }
        .area-riservata-meta-actions {
            margin: 10px 0;
        }
        .area-riservata-current-restrictions ul {
            margin: 5px 0;
            padding-left: 20px;
        }
        .area-riservata-current-restrictions li {
            margin: 3px 0;
        }
        .area-riservata-current-restrictions .dashicons {
            color: #ca4a1f;
            font-size: 14px;
            margin-right: 3px;
        }
        .area-riservata-preview {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 3px;
            padding: 10px;
            margin: 10px 0;
        }
        </style>
        <?php
    }

    /**
     * Salva i dati del meta box
     *
     * @param int $post_id ID del post
     */
    public function save_meta_box_data($post_id) {
        // Verifica nonce
        if (!isset($_POST['area_riservata_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['area_riservata_meta_box_nonce'], 'area_riservata_meta_box')) {
            return;
        }

        // Controlli di sicurezza
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Verifica che sia un post type supportato
        if (!in_array(get_post_type($post_id), $this->get_supported_post_types())) {
            return;
        }

        // Ottiene e sanitizza i livelli selezionati
        $selected_levels = isset($_POST['area_riservata_levels']) ? $_POST['area_riservata_levels'] : array();
        $selected_levels = array_map('sanitize_text_field', $selected_levels);

        // Verifica che i livelli esistano
        $available_levels = get_option('area_riservata_levels', array());
        $valid_levels = array();
        
        foreach ($selected_levels as $level) {
            if (isset($available_levels[$level])) {
                $valid_levels[] = $level;
            }
        }

        // Salva i dati
        if (!empty($valid_levels)) {
            update_post_meta($post_id, '_area_riservata_levels', $valid_levels);
            
            /**
             * Hook eseguito dopo aver salvato le restrizioni
             *
             * @since 1.0.0
             * @param int $post_id ID del post
             * @param array $valid_levels Livelli salvati
             */
            do_action('area_riservata_restrictions_saved', $post_id, $valid_levels);
        } else {
            delete_post_meta($post_id, '_area_riservata_levels');
            
            /**
             * Hook eseguito dopo aver rimosso le restrizioni
             *
             * @since 1.0.0
             * @param int $post_id ID del post
             */
            do_action('area_riservata_restrictions_removed', $post_id);
        }
    }

    /**
     * Carica gli script admin per i meta box
     *
     * @param string $hook_suffix Hook suffix corrente
     */
    public function enqueue_admin_scripts($hook_suffix) {
        // Carica solo nelle pagine di editing
        if (!in_array($hook_suffix, array('post.php', 'post-new.php'))) {
            return;
        }

        // Verifica che sia un post type supportato
        global $post;
        if (!$post || !in_array($post->post_type, $this->get_supported_post_types())) {
            return;
        }

        wp_enqueue_script(
            'area-riservata-meta-box',
            AREA_RISERVATA_PLUGIN_URL . 'admin/assets/js/meta-box.js',
            array('jquery'),
            AREA_RISERVATA_VERSION,
            true
        );

        // Localizzazione per JavaScript
        wp_localize_script('area-riservata-meta-box', 'areaRiservataMetaBox', array(
            'selectAll' => __('Seleziona tutti', 'area-riservata'),
            'selectNone' => __('Deseleziona tutti', 'area-riservata'),
            'confirmRemove' => __('Sei sicuro di voler rimuovere tutte le restrizioni?', 'area-riservata')
        ));
    }

    /**
     * Ottiene i post types supportati
     *
     * @return array Array di post types
     */
    private function get_supported_post_types() {
        $default_post_types = array('post', 'page');

        /**
         * Filtra i post types supportati per le restrizioni
         *
         * @since 1.0.0
         * @param array $post_types Array di post types supportati
         */
        return apply_filters('area_riservata_supported_post_types', $default_post_types);
    }

    /**
     * Ottiene le statistiche dei contenuti protetti
     *
     * @return array Statistiche
     */
    public static function get_protected_content_stats() {
        global $wpdb;

        $stats = array();

        // Conta i contenuti per tipo
        $query = "
            SELECT p.post_type, COUNT(*) as count 
            FROM {$wpdb->posts} p 
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id 
            WHERE pm.meta_key = '_area_riservata_levels' 
            AND p.post_status = 'publish'
            GROUP BY p.post_type
        ";

        $results = $wpdb->get_results($query);

        foreach ($results as $result) {
            $stats[$result->post_type] = $result->count;
        }

        return $stats;
    }

    /**
     * Ottiene i contenuti protetti con paginazione
     *
     * @param array $args Argomenti query
     * @return array Array con risultati e info paginazione
     */
    public static function get_protected_content($args = array()) {
        $defaults = array(
            'post_type' => array('post', 'page'),
            'posts_per_page' => 20,
            'paged' => 1,
            'level_filter' => '',
            'post_status' => 'any'
        );

        $args = wp_parse_args($args, $defaults);

        // Query base
        $query_args = array(
            'post_type' => $args['post_type'],
            'posts_per_page' => $args['posts_per_page'],
            'paged' => $args['paged'],
            'post_status' => $args['post_status'],
            'meta_query' => array(
                array(
                    'key' => '_area_riservata_levels',
                    'compare' => 'EXISTS'
                )
            )
        );

        // Filtra per livello specifico se richiesto
        if (!empty($args['level_filter'])) {
            $query_args['meta_query'][] = array(
                'key' => '_area_riservata_levels',
                'value' => serialize($args['level_filter']),
                'compare' => 'LIKE'
            );
        }

        $query = new WP_Query($query_args);

        return array(
            'posts' => $query->posts,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages,
            'current_page' => $args['paged']
        );
    }
}