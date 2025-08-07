<?php
/**
 * Vista Contenuti Protetti - VERSIONE SICURA
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

// ✅ FIX: Caricamento sicuro delle funzioni
if (!function_exists('wp_count_users')) {
    require_once(ABSPATH . 'wp-admin/includes/user.php');
}

if (!function_exists('area_riservata_get_levels')) {
    if (file_exists(AREA_RISERVATA_PLUGIN_DIR . 'includes/functions.php')) {
        require_once AREA_RISERVATA_PLUGIN_DIR . 'includes/functions.php';
    }
}

// ✅ FIX: Ottieni contenuti protetti in modo sicuro
$levels = function_exists('area_riservata_get_levels') ? 
    area_riservata_get_levels() : 
    get_option('area_riservata_levels', array());

$current_level_filter = isset($_GET['level']) ? sanitize_text_field($_GET['level']) : '';

// ✅ FIX: Query sicura per contenuti protetti
if (function_exists('area_riservata_get_protected_content')) {
    $protected_content = area_riservata_get_protected_content();
} else {
    // Fallback con WP_Query diretta
    $query_args = array(
        'post_type' => array('post', 'page'),
        'post_status' => array('publish', 'private'),
        'meta_query' => array(
            array(
                'key' => '_area_riservata_levels',
                'compare' => 'EXISTS'
            )
        ),
        'posts_per_page' => -1
    );
    
    $query = new WP_Query($query_args);
    $protected_content = $query->posts; // ✅ FIX: Usa ->posts invece di WP_Query direttamente
}

// ✅ FIX: Conteggio sicuro
$total_protected = is_array($protected_content) ? count($protected_content) : 0;

// Statistiche per livello
$level_stats = array();
global $wpdb;

foreach ($levels as $level_id => $level_name) {
    if (function_exists('area_riservata_count_protected_content')) {
        $level_stats[$level_id] = area_riservata_count_protected_content($level_id);
    } else {
        // Fallback con query diretta
        $count = intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
             WHERE pm.meta_key = '_area_riservata_levels'
             AND pm.meta_value LIKE %s
             AND p.post_status = 'publish'",
            '%"' . $wpdb->esc_like($level_id) . '"%'
        )));
        $level_stats[$level_id] = $count;
    }
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        <?php esc_html_e('Contenuti Protetti', 'area-riservata'); ?>
    </h1>

    <hr class="wp-header-end">

    <!-- Statistiche rapide -->
    <div class="area-riservata-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 20px 0;">
        <div class="stat-card" style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px; text-align: center;">
            <div class="stat-number" style="font-size: 2em; font-weight: bold; color: #0073aa; margin-bottom: 5px;">
                <?php echo number_format_i18n($total_protected); ?>
            </div>
            <div class="stat-label" style="color: #666; font-size: 12px; text-transform: uppercase;">
                <?php esc_html_e('Totale Protetti', 'area-riservata'); ?>
            </div>
        </div>
        
        <?php foreach ($levels as $level_id => $level_name): ?>
        <div class="stat-card" style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px; text-align: center;">
            <div class="stat-number" style="font-size: 2em; font-weight: bold; color: #46b450; margin-bottom: 5px;">
                <?php echo number_format_i18n($level_stats[$level_id]); ?>
            </div>
            <div class="stat-label" style="color: #666; font-size: 12px; text-transform: uppercase;">
                <?php echo esc_html($level_name); ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Filtri contenuti -->
    <ul class="subsubsub">
        <li class="all">
            <a href="<?php echo admin_url('admin.php?page=area-riservata-content'); ?>" 
               <?php echo empty($current_level_filter) ? 'class="current"' : ''; ?>>
                <?php esc_html_e('Tutti', 'area-riservata'); ?>
                <span class="count">(<?php echo number_format_i18n($total_protected); ?>)</span>
            </a> |
        </li>

        <?php foreach ($levels as $level_id => $level_name): ?>
        <li class="level-<?php echo esc_attr($level_id); ?>">
            <a href="<?php echo admin_url('admin.php?page=area-riservata-content&level=' . urlencode($level_id)); ?>"
               <?php echo $current_level_filter === $level_id ? 'class="current"' : ''; ?>>
                <?php echo esc_html($level_name); ?>
                <span class="count">(<?php echo number_format_i18n($level_stats[$level_id]); ?>)</span>
            </a> |
        </li>
        <?php endforeach; ?>
    </ul>

    <?php if (empty($protected_content)): ?>
        <div class="no-content-message">
            <div style="text-align: center; padding: 40px; background: #f9f9f9; border: 1px dashed #ddd; margin: 20px 0; border-radius: 8px;">
                <span class="dashicons dashicons-lock" style="font-size: 48px; color: #ddd; margin-bottom: 15px;"></span>
                <h3 style="color: #666; margin-bottom: 10px;"><?php esc_html_e('Nessun contenuto protetto', 'area-riservata'); ?></h3>
                <p style="color: #999; margin-bottom: 20px;"><?php esc_html_e('Non hai ancora protetto alcun contenuto con Area Riservata.', 'area-riservata'); ?></p>
                <p>
                    <a href="<?php echo admin_url('edit.php'); ?>" class="button button-primary">
                        <?php esc_html_e('Proteggi Post', 'area-riservata'); ?>
                    </a>
                    <a href="<?php echo admin_url('edit.php?post_type=page'); ?>" class="button">
                        <?php esc_html_e('Proteggi Pagine', 'area-riservata'); ?>
                    </a>
                </p>
            </div>
        </div>
    <?php else: ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th scope="col" class="manage-column column-title column-primary">
                        <?php esc_html_e('Titolo', 'area-riservata'); ?>
                    </th>
                    <th scope="col" class="manage-column column-type">
                        <?php esc_html_e('Tipo', 'area-riservata'); ?>
                    </th>
                    <th scope="col" class="manage-column column-levels">
                        <?php esc_html_e('Livelli Richiesti', 'area-riservata'); ?>
                    </th>
                    <th scope="col" class="manage-column column-status">
                        <?php esc_html_e('Stato', 'area-riservata'); ?>
                    </th>
                    <th scope="col" class="manage-column column-date">
                        <?php esc_html_e('Data', 'area-riservata'); ?>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $filtered_content = array();
                
                foreach ($protected_content as $post): 
                    $required_levels = get_post_meta($post->ID, '_area_riservata_levels', true);
                    $level_names = array();
                    
                    if (is_array($required_levels)) {
                        foreach ($required_levels as $level_id) {
                            if (isset($levels[$level_id])) {
                                $level_names[] = $levels[$level_id];
                            }
                        }
                    }

                    // Filtra se necessario
                    if ($current_level_filter && (!is_array($required_levels) || !in_array($current_level_filter, $required_levels))) {
                        continue;
                    }
                    
                    $filtered_content[] = $post;
                ?>
                <tr>
                    <td class="title column-title column-primary" data-colname="<?php esc_attr_e('Titolo', 'area-riservata'); ?>">
                        <strong>
                            <a href="<?php echo get_edit_post_link($post->ID); ?>">
                                <?php echo esc_html($post->post_title ? $post->post_title : __('(Nessun titolo)', 'area-riservata')); ?>
                            </a>
                        </strong>
                        <div class="row-actions">
                            <span class="edit">
                                <a href="<?php echo get_edit_post_link($post->ID); ?>"><?php esc_html_e('Modifica', 'area-riservata'); ?></a> |
                            </span>
                            <span class="view">
                                <a href="<?php echo get_permalink($post->ID); ?>" target="_blank"><?php esc_html_e('Visualizza', 'area-riservata'); ?></a> |
                            </span>
                            <span class="remove-protection">
                                <a href="<?php echo get_edit_post_link($post->ID); ?>#area-riservata-access-control"><?php esc_html_e('Rimuovi Protezione', 'area-riservata'); ?></a>
                            </span>
                        </div>
                        <button type="button" class="toggle-row">
                            <span class="screen-reader-text"><?php esc_html_e('Mostra più dettagli', 'area-riservata'); ?></span>
                        </button>
                    </td>
                    
                    <td class="type column-type" data-colname="<?php esc_attr_e('Tipo', 'area-riservata'); ?>">
                        <?php 
                        $post_type_obj = get_post_type_object($post->post_type);
                        echo esc_html($post_type_obj ? $post_type_obj->labels->singular_name : $post->post_type); 
                        ?>
                    </td>
                    
                    <td class="levels column-levels" data-colname="<?php esc_attr_e('Livelli Richiesti', 'area-riservata'); ?>">
                        <?php if (!empty($level_names)): ?>
                            <?php foreach ($level_names as $level_name): ?>
                                <span class="level-badge" style="background: #0073aa; color: white; padding: 2px 6px; border-radius: 3px; font-size: 0.8em; margin-right: 3px; display: inline-block; margin-bottom: 2px;">
                                    <?php echo esc_html($level_name); ?>
                                </span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <em style="color: #dc3232;"><?php esc_html_e('Livelli non validi', 'area-riservata'); ?></em>
                        <?php endif; ?>
                    </td>
                    
                    <td class="status column-status" data-colname="<?php esc_attr_e('Stato', 'area-riservata'); ?>">
                        <?php if ($post->post_status === 'publish'): ?>
                            <span style="color: #46b450;">● <?php esc_html_e('Pubblicato', 'area-riservata'); ?></span>
                        <?php elseif ($post->post_status === 'draft'): ?>
                            <span style="color: #f39c12;">● <?php esc_html_e('Bozza', 'area-riservata'); ?></span>
                        <?php elseif ($post->post_status === 'private'): ?>
                            <span style="color: #dc3232;">● <?php esc_html_e('Privato', 'area-riservata'); ?></span>
                        <?php else: ?>
                            <span style="color: #666;">● <?php echo esc_html(ucfirst($post->post_status)); ?></span>
                        <?php endif; ?>
                    </td>
                    
                    <td class="date column-date" data-colname="<?php esc_attr_e('Data', 'area-riservata'); ?>">
                        <?php echo get_the_date('', $post->ID); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if (empty($filtered_content) && !empty($current_level_filter)): ?>
            <div style="text-align: center; padding: 30px; background: #f9f9f9; border: 1px dashed #ddd; margin: 20px 0; border-radius: 8px;">
                <h3 style="color: #666;"><?php esc_html_e('Nessun contenuto per questo livello', 'area-riservata'); ?></h3>
                <p style="color: #999;"><?php printf(__('Non ci sono contenuti protetti per il livello "%s".', 'area-riservata'), esc_html($levels[$current_level_filter])); ?></p>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=area-riservata-content'); ?>" class="button">
                        <?php esc_html_e('Mostra Tutti', 'area-riservata'); ?>
                    </a>
                </p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Guida rapida -->
    <div class="card" style="margin-top: 30px; background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 4px;">
        <h2><?php esc_html_e('Come proteggere i contenuti', 'area-riservata'); ?></h2>
        <p><?php esc_html_e('Hai due modi per proteggere i tuoi contenuti:', 'area-riservata'); ?></p>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 15px;">
            <div>
                <h3><?php esc_html_e('📝 Protezione Completa', 'area-riservata'); ?></h3>
                <p><?php esc_html_e('Nell\'editor di post/pagine, usa il meta box "Controllo Accesso" nella sidebar per proteggere tutto il contenuto.', 'area-riservata'); ?></p>
                <p>
                    <a href="<?php echo admin_url('edit.php'); ?>" class="button">
                        <?php esc_html_e('Modifica Post', 'area-riservata'); ?>
                    </a>
                    <a href="<?php echo admin_url('edit.php?post_type=page'); ?>" class="button">
                        <?php esc_html_e('Modifica Pagine', 'area-riservata'); ?>
                    </a>
                </p>
            </div>
            
            <div>
                <h3><?php esc_html_e('🔗 Shortcode Specifici', 'area-riservata'); ?></h3>
                <p><?php esc_html_e('Usa gli shortcode per proteggere solo parti specifiche dei contenuti.', 'area-riservata'); ?></p>
                <p>
                    <code>[area_riservata level="Clienti"]Contenuto riservato[/area_riservata]</code>
                </p>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=area-riservata-help#shortcodes'); ?>" class="button">
                        <?php esc_html_e('Vedi Esempi Shortcode', 'area-riservata'); ?>
                    </a>
                </p>
            </div>
        </div>
    </div>

    <!-- Debug info per sviluppatori -->
    <?php if (defined('WP_DEBUG') && WP_DEBUG): ?>
    <div style="margin-top: 20px; padding: 10px; background: #f0f0f0; border-radius: 4px; font-family: monospace; font-size: 12px;">
        <strong>Debug Info:</strong><br>
        - Contenuti trovati: <?php echo $total_protected; ?><br>
        - Filtro corrente: <?php echo esc_html($current_level_filter ?: 'nessuno'); ?><br>
        - Livelli disponibili: <?php echo count($levels); ?><br>
        - Funzioni caricate: <?php echo function_exists('area_riservata_get_levels') ? 'Sì' : 'No'; ?>
    </div>
    <?php endif; ?>
</div>

<style>
.stat-card {
    transition: transform 0.2s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
}

.level-badge {
    display: inline-block;
    margin-bottom: 2px;
}

.no-content-message h3 {
    margin: 10px 0;
}

.card h2 {
    margin-top: 0;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.card h3 {
    color: #0073aa;
    margin: 15px 0 10px 0;
}

@media (max-width: 768px) {
    .card > div {
        display: block !important;
        gap: 0 !important;
    }
    
    .card > div > div {
        margin-bottom: 20px;
    }
    
    .area-riservata-stats {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 10px !important;
    }
}

@media (max-width: 480px) {
    .area-riservata-stats {
        grid-template-columns: 1fr !important;
    }
}
</style>