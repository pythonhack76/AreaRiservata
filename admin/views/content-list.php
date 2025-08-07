<?php
/**
 * Vista Contenuti Protetti
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

$levels = area_riservata_get_levels();
$current_level_filter = isset($_GET['level']) ? sanitize_text_field($_GET['level']) : '';
$current_type_filter = isset($_GET['post_type']) ? sanitize_text_field($_GET['post_type']) : '';
$paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;

// Ottieni contenuti protetti
$args = array(
    'paged' => $paged,
    'posts_per_page' => 20
);

if ($current_type_filter) {
    $args['post_type'] = array($current_type_filter);
}

$results = AreaRiservata_Meta_Boxes::get_protected_content($args);
$protected_content = $results['posts'];
$total_pages = $results['pages'];
$total_posts = $results['total'];

// Filtra per livello specifico se necessario
if ($current_level_filter && !empty($protected_content)) {
    $filtered_content = array();
    foreach ($protected_content as $post) {
        $post_levels = area_riservata_get_content_levels($post->ID);
        if (in_array($current_level_filter, $post_levels)) {
            $filtered_content[] = $post;
        }
    }
    $protected_content = $filtered_content;
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        <?php esc_html_e('Contenuti Protetti', 'area-riservata'); ?>
    </h1>

    <hr class="wp-header-end">

    <!-- Filtri -->
    <div class="tablenav top">
        <div class="alignleft actions">
            <form method="get" action="">
                <input type="hidden" name="page" value="area-riservata-content">
                
                <select name="level" id="level-filter">
                    <option value=""><?php esc_html_e('Tutti i livelli', 'area-riservata'); ?></option>
                    <?php foreach ($levels as $level_id => $level_name): ?>
                        <option value="<?php echo esc_attr($level_id); ?>" <?php selected($current_level_filter, $level_id); ?>>
                            <?php echo esc_html($level_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="post_type" id="type-filter">
                    <option value=""><?php esc_html_e('Tutti i tipi', 'area-riservata'); ?></option>
                    <option value="post" <?php selected($current_type_filter, 'post'); ?>>
                        <?php esc_html_e('Post', 'area-riservata'); ?>
                    </option>
                    <option value="page" <?php selected($current_type_filter, 'page'); ?>>
                        <?php esc_html_e('Pagine', 'area-riservata'); ?>
                    </option>
                </select>

                <?php submit_button(__('Filtra', 'area-riservata'), 'secondary', 'filter_action', false); ?>
                
                <?php if ($current_level_filter || $current_type_filter): ?>
                    <a href="<?php echo admin_url('admin.php?page=area-riservata-content'); ?>" class="button">
                        <?php esc_html_e('Rimuovi filtri', 'area-riservata'); ?>
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="alignright">
            <span class="displaying-num">
                <?php 
                printf(
                    _n('%d elemento', '%d elementi', $total_posts, 'area-riservata'), 
                    number_format_i18n($total_posts)
                ); 
                ?>
            </span>
        </div>
    </div>

    <?php if (empty($protected_content)): ?>
        <!-- Stato vuoto -->
        <div class="no-content-message">
            <div class="no-content-icon">
                <span class="dashicons dashicons-lock" style="font-size: 60px; color: #ddd;"></span>
            </div>
            
            <?php if (empty($levels)): ?>
                <h3><?php esc_html_e('Nessun livello configurato', 'area-riservata'); ?></h3>
                <p><?php esc_html_e('Devi prima creare dei livelli di accesso per proteggere i contenuti.', 'area-riservata'); ?></p>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=area-riservata'); ?>" class="button button-primary">
                        <?php esc_html_e('Crea il tuo primo livello', 'area-riservata'); ?>
                    </a>
                </p>
            <?php elseif ($current_level_filter || $current_type_filter): ?>
                <h3><?php esc_html_e('Nessun contenuto trovato', 'area-riservata'); ?></h3>
                <p><?php esc_html_e('Non ci sono contenuti protetti che corrispondono ai filtri selezionati.', 'area-riservata'); ?></p>
            <?php else: ?>
                <h3><?php esc_html_e('Nessun contenuto protetto', 'area-riservata'); ?></h3>
                <p><?php esc_html_e('Non hai ancora protetto nessun contenuto. Inizia modificando una pagina o un post!', 'area-riservata'); ?></p>
                <p>
                    <a href="<?php echo admin_url('post-new.php'); ?>" class="button button-primary">
                        <?php esc_html_e('Crea nuovo post', 'area-riservata'); ?>
                    </a>
                    <a href="<?php echo admin_url('post-new.php?post_type=page'); ?>" class="button">
                        <?php esc_html_e('Crea nuova pagina', 'area-riservata'); ?>
                    </a>
                </p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Tabella contenuti -->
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
                <?php foreach ($protected_content as $post): 
                    $post_levels = area_riservata_get_content_levels($post->ID);
                    $post_type_obj = get_post_type_object($post->post_type);
                    $edit_link = get_edit_post_link($post->ID);
                    $view_link = get_permalink($post->ID);
                ?>
                <tr>
                    <td class="title column-title column-primary">
                        <strong>
                            <?php if ($edit_link): ?>
                                <a href="<?php echo esc_url($edit_link); ?>" title="<?php esc_attr_e('Modifica questo contenuto', 'area-riservata'); ?>">
                                    <?php echo esc_html($post->post_title ?: __('(Senza titolo)', 'area-riservata')); ?>
                                </a>
                            <?php else: ?>
                                <?php echo esc_html($post->post_title ?: __('(Senza titolo)', 'area-riservata')); ?>
                            <?php endif; ?>
                        </strong>
                        
                        <div class="row-actions">
                            <?php if ($edit_link): ?>
                                <span class="edit">
                                    <a href="<?php echo esc_url($edit_link); ?>"><?php esc_html_e('Modifica', 'area-riservata'); ?></a> | 
                                </span>
                            <?php endif; ?>
                            
                            <?php if ($post->post_status === 'publish'): ?>
                                <span class="view">
                                    <a href="<?php echo esc_url($view_link); ?>" target="_blank"><?php esc_html_e('Visualizza', 'area-riservata'); ?></a> | 
                                </span>
                            <?php endif; ?>
                            
                            <span class="remove-protection">
                                <a href="#" class="remove-protection-link" data-post-id="<?php echo $post->ID; ?>" 
                                   data-confirm="<?php esc_attr_e('Rimuovere la protezione da questo contenuto?', 'area-riservata'); ?>">
                                    <?php esc_html_e('Rimuovi protezione', 'area-riservata'); ?>
                                </a>
                            </span>
                        </div>
                        
                        <button type="button" class="toggle-row">
                            <span class="screen-reader-text"><?php esc_html_e('Mostra più dettagli', 'area-riservata'); ?></span>
                        </button>
                    </td>
                    
                    <td class="type column-type" data-colname="<?php esc_attr_e('Tipo', 'area-riservata'); ?>">
                        <span class="post-type-badge post-type-<?php echo esc_attr($post->post_type); ?>">
                            <?php echo esc_html($post_type_obj ? $post_type_obj->labels->singular_name : $post->post_type); ?>
                        </span>
                    </td>
                    
                    <td class="levels column-levels" data-colname="<?php esc_attr_e('Livelli Richiesti', 'area-riservata'); ?>">
                        <?php if (!empty($post_levels)): ?>
                            <div class="levels-list">
                                <?php foreach ($post_levels as $level_id): ?>
                                    <?php if (isset($levels[$level_id])): ?>
                                        <span class="level-badge level-<?php echo esc_attr($level_id); ?>">
                                            <span class="dashicons dashicons-lock"></span>
                                            <?php echo esc_html($levels[$level_id]); ?>
                                        </span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <span class="no-levels"><?php esc_html_e('Errore: nessun livello', 'area-riservata'); ?></span>
                        <?php endif; ?>
                    </td>
                    
                    <td class="status column-status" data-colname="<?php esc_attr_e('Stato', 'area-riservata'); ?>">
                        <?php
                        $status_obj = get_post_status_object($post->post_status);
                        $status_class = $post->post_status === 'publish' ? 'status-publish' : 'status-draft';
                        ?>
                        <span class="status-indicator <?php echo esc_attr($status_class); ?>">
                            <?php echo esc_html($status_obj ? $status_obj->label : $post->post_status); ?>
                        </span>
                    </td>
                    
                    <td class="date column-date" data-colname="<?php esc_attr_e('Data', 'area-riservata'); ?>">
                        <?php
                        $post_date = get_post_time('Y/m/d', false, $post);
                        $post_time = get_post_time('H:i', false, $post);
                        ?>
                        <abbr title="<?php echo get_post_time('c', false, $post); ?>">
                            <?php echo $post_date; ?><br>
                            <small><?php echo $post_time; ?></small>
                        </abbr>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Paginazione -->
        <?php if ($total_pages > 1): ?>
            <div class="tablenav bottom">
                <div class="tablenav-pages">
                    <?php
                    $pagination_args = array(
                        'base' => add_query_arg('paged', '%#%'),
                        'format' => '',
                        'prev_text' => __('&laquo;'),
                        'next_text' => __('&raquo;'),
                        'total' => $total_pages,
                        'current' => $paged
                    );
                    
                    if ($current_level_filter) {
                        $pagination_args['base'] = add_query_arg(array('paged' => '%#%', 'level' => $current_level_filter));
                    }
                    
                    echo paginate_links($pagination_args);
                    ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.no-content-message {
    text-align: center;
    padding: 60px 20px;
    background: #fafafa;
    border: 1px dashed #ddd;
    border-radius: 4px;
    margin: 20px 0;
}

.no-content-icon {
    margin-bottom: 20px;
}

.post-type-badge {
    background: #f0f0f1;
    color: #50575e;
    padding: 4px 8px;
    border-radius: 3px;
    font-size: 0.85em;
    text-transform: capitalize;
}

.levels-list {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}

.level-badge {
    background: #0073aa;
    color: white;
    padding: 4px 8px;
    border-radius: 3px;
    font-size: 0.8em;
    display: inline-flex;
    align-items: center;
    gap: 3px;
}

.level-badge .dashicons {
    font-size: 12px;
    width: 12px;
    height: 12px;
}

.status-indicator {
    padding: 4px 8px;
    border-radius: 3px;
    font-size: 0.85em;
}

.status-publish {
    background: #00a32a;
    color: white;
}

.status-draft {
    background: #dba617;
    color: white;
}

.no-levels {
    color: #dc3232;
    font-style: italic;
}

.remove-protection-link {
    color: #b32d2e;
}

.remove-protection-link:hover {
    color: #dc3232;
}

@media (max-width: 782px) {
    .levels-list {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .level-badge {
        margin-bottom: 2px;
    }
}
</style>