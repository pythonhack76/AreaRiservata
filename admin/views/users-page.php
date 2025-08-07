<?php
/**
 * Vista Gestione Utenti
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

// Gestione filtri e paginazione
$current_level_filter = isset($_GET['level']) ? sanitize_text_field($_GET['level']) : '';
$search_term = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
$paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 20;

// Gestione bulk actions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action']) && wp_verify_nonce($_POST['_wpnonce'], 'bulk_assign_levels')) {
    $action = sanitize_text_field($_POST['bulk_action']);
    $selected_users = isset($_POST['users']) ? array_map('intval', $_POST['users']) : array();
    
    if (!empty($selected_users) && strpos($action, 'assign_') === 0) {
        $level_id = str_replace('assign_', '', $action);
        $levels = area_riservata_get_levels();
        
        if (isset($levels[$level_id]) || $level_id === 'none') {
            $assigned_level = $level_id === 'none' ? '' : $level_id;
            $updated_count = 0;
            
            foreach ($selected_users as $user_id) {
                if (area_riservata_assign_user_level($user_id, $assigned_level)) {
                    $updated_count++;
                }
            }
            
            if ($level_id === 'none') {
                $message = '<div class="notice notice-success"><p>' . 
                          sprintf(_n('Accesso rimosso da %d utente.', 'Accesso rimosso da %d utenti.', $updated_count, 'area-riservata'), $updated_count) . 
                          '</p></div>';
            } else {
                $message = '<div class="notice notice-success"><p>' . 
                          sprintf(_n('Livello "%s" assegnato a %d utente.', 'Livello "%s" assegnato a %d utenti.', $updated_count, 'area-riservata'), 
                          esc_html($levels[$level_id]), $updated_count) . 
                          '</p></div>';
            }
        }
    }
}

// Costruisci query utenti
$user_args = array(
    'number' => $per_page,
    'offset' => ($paged - 1) * $per_page,
    'search_columns' => array('user_login', 'user_email', 'user_nicename', 'display_name')
);

if ($search_term) {
    $user_args['search'] = '*' . $search_term . '*';
}

if ($current_level_filter) {
    $user_args['meta_query'] = array(
        array(
            'key' => 'area_riservata_level',
            'value' => $current_level_filter,
            'compare' => '='
        )
    );
} elseif (isset($_GET['no_level'])) {
    $user_args['meta_query'] = array(
        'relation' => 'OR',
        array(
            'key' => 'area_riservata_level',
            'compare' => 'NOT EXISTS'
        ),
        array(
            'key' => 'area_riservata_level',
            'value' => '',
            'compare' => '='
        )
    );
}

// Ottieni utenti e conteggio totale
$users_query = new WP_User_Query($user_args);
$users = $users_query->get_results();
$total_users = $users_query->get_total();

// Ottieni conteggi per filtri
$levels = area_riservata_get_levels();
$level_counts = array();
foreach ($levels as $level_id => $level_name) {
    $count_query = new WP_User_Query(array(
        'meta_key' => 'area_riservata_level',
        'meta_value' => $level_id,
        'count_total' => true,
        'fields' => 'ID'
    ));
    $level_counts[$level_id] = $count_query->get_total();
}

// Conta utenti senza livello
$no_level_query = new WP_User_Query(array(
    'meta_query' => array(
        'relation' => 'OR',
        array(
            'key' => 'area_riservata_level',
            'compare' => 'NOT EXISTS'
        ),
        array(
            'key' => 'area_riservata_level',
            'value' => '',
            'compare' => '='
        )
    ),
    'count_total' => true,
    'fields' => 'ID'
));
$no_level_count = $no_level_query->get_total();

$total_pages = ceil($total_users / $per_page);
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        <?php esc_html_e('Gestione Utenti Area Riservata', 'area-riservata'); ?>
    </h1>

    <hr class="wp-header-end">

    <?php echo $message; ?>

    <!-- Filtri utenti -->
    <ul class="subsubsub">
        <li class="all">
            <a href="<?php echo admin_url('admin.php?page=area-riservata-users'); ?>" 
               <?php echo empty($current_level_filter) && !isset($_GET['no_level']) ? 'class="current"' : ''; ?>>
                <?php esc_html_e('Tutti', 'area-riservata'); ?>
                <span class="count">(<?php echo wp_count_users()['total_users']; ?>)</span>
            </a> |
        </li>

        <?php foreach ($levels as $level_id => $level_name): ?>
        <li class="level-<?php echo esc_attr($level_id); ?>">
            <a href="<?php echo admin_url('admin.php?page=area-riservata-users&level=' . urlencode($level_id)); ?>"
               <?php echo $current_level_filter === $level_id ? 'class="current"' : ''; ?>>
                <?php echo esc_html($level_name); ?>
                <span class="count">(<?php echo $level_counts[$level_id]; ?>)</span>
            </a> |
        </li>
        <?php endforeach; ?>

        <li class="no-level">
            <a href="<?php echo admin_url('admin.php?page=area-riservata-users&no_level=1'); ?>"
               <?php echo isset($_GET['no_level']) ? 'class="current"' : ''; ?>>
                <?php esc_html_e('Senza accesso', 'area-riservata'); ?>
                <span class="count">(<?php echo $no_level_count; ?>)</span>
            </a>
        </li>
    </ul>

    <form method="get" action="" class="search-form">
        <input type="hidden" name="page" value="area-riservata-users">
        <?php if ($current_level_filter): ?>
            <input type="hidden" name="level" value="<?php echo esc_attr($current_level_filter); ?>">
        <?php endif; ?>
        <?php if (isset($_GET['no_level'])): ?>
            <input type="hidden" name="no_level" value="1">
        <?php endif; ?>
        
        <p class="search-box">
            <label class="screen-reader-text" for="user-search-input">
                <?php esc_html_e('Cerca utenti:', 'area-riservata'); ?>
            </label>
            <input type="search" id="user-search-input" name="s" value="<?php echo esc_attr($search_term); ?>" 
                   placeholder="<?php esc_attr_e('Cerca utenti...', 'area-riservata'); ?>">
            <?php submit_button(__('Cerca utenti', 'area-riservata'), 'secondary', '', false, array('id' => 'search-submit')); ?>
        </p>
    </form>

    <form method="post" action="">
        <?php wp_nonce_field('bulk_assign_levels'); ?>
        
        <div class="tablenav top">
            <div class="alignleft actions bulkactions">
                <label for="bulk-action-selector-top" class="screen-reader-text">
                    <?php esc_html_e('Seleziona azione bulk', 'area-riservata'); ?>
                </label>
                <select name="bulk_action" id="bulk-action-selector-top">
                    <option value=""><?php esc_html_e('Azioni in massa', 'area-riservata'); ?></option>
                    <option value="assign_none"><?php esc_html_e('Rimuovi accesso', 'area-riservata'); ?></option>
                    <?php foreach ($levels as $level_id => $level_name): ?>
                        <option value="assign_<?php echo esc_attr($level_id); ?>">
                            <?php printf(__('Assegna: %s', 'area-riservata'), esc_html($level_name)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php submit_button(__('Applica', 'area-riservata'), 'secondary action', 'doaction', false); ?>
            </div>

            <div class="alignright">
                <span class="displaying-num">
                    <?php 
                    printf(
                        _n('%d utente', '%d utenti', $total_users, 'area-riservata'), 
                        number_format_i18n($total_users)
                    ); 
                    ?>
                </span>
            </div>
        </div>

        <?php if (empty($users)): ?>
            <div class="no-users-message">
                <div style="text-align: center; padding: 40px; background: #f9f9f9; border: 1px dashed #ddd; margin: 20px 0;">
                    <span class="dashicons dashicons-admin-users" style="font-size: 48px; color: #ddd; margin-bottom: 15px;"></span>
                    
                    <?php if ($search_term): ?>
                        <h3><?php esc_html_e('Nessun utente trovato', 'area-riservata'); ?></h3>
                        <p><?php printf(__('La ricerca per "%s" non ha prodotto risultati.', 'area-riservata'), esc_html($search_term)); ?></p>
                    <?php elseif ($current_level_filter): ?>
                        <h3><?php esc_html_e('Nessun utente con questo livello', 'area-riservata'); ?></h3>
                        <p><?php printf(__('Non ci sono utenti con il livello "%s".', 'area-riservata'), esc_html($levels[$current_level_filter])); ?></p>
                    <?php else: ?>
                        <h3><?php esc_html_e('Nessun utente registrato', 'area-riservata'); ?></h3>
                        <p><?php esc_html_e('Non ci sono ancora utenti registrati nel sistema.', 'area-riservata'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped users">
                <thead>
                    <tr>
                        <td id="cb" class="manage-column column-cb check-column">
                            <input id="cb-select-all-1" type="checkbox">
                        </td>
                        <th scope="col" class="manage-column column-username column-primary">
                            <?php esc_html_e('Nome utente', 'area-riservata'); ?>
                        </th>
                        <th scope="col" class="manage-column column-name">
                            <?php esc_html_e('Nome', 'area-riservata'); ?>
                        </th>
                        <th scope="col" class="manage-column column-email">
                            <?php esc_html_e('Email', 'area-riservata'); ?>
                        </th>
                        <th scope="col" class="manage-column column-role">
                            <?php esc_html_e('Ruolo', 'area-riservata'); ?>
                        </th>
                        <th scope="col" class="manage-column column-access-level">
                            <?php esc_html_e('Livello Accesso', 'area-riservata'); ?>
                        </th>
                        <th scope="col" class="manage-column column-posts">
                            <?php esc_html_e('Contenuti Accessibili', 'area-riservata'); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): 
                        $user_level = area_riservata_get_user_level($user->ID);
                        $user_roles = implode(', ', $user->roles);
                        $accessible_content = 0;
                        
                        if ($user_level) {
                            $content_query = area_riservata_get_protected_content($user_level, array('posts_per_page' => -1));
                            $accessible_content = $content_query->found_posts;
                        }
                    ?>
                    <tr>
                        <th scope="row" class="check-column">
                            <input type="checkbox" name="users[]" value="<?php echo $user->ID; ?>" id="user_<?php echo $user->ID; ?>">
                        </th>
                        
                        <td class="username column-username column-primary" data-colname="<?php esc_attr_e('Nome utente', 'area-riservata'); ?>">
                            <strong>
                                <a href="<?php echo get_edit_user_link($user->ID); ?>">
                                    <?php echo esc_html($user->user_login); ?>
                                </a>
                            </strong>
                            
                            <div class="row-actions">
                                <span class="edit">
                                    <a href="<?php echo get_edit_user_link($user->ID); ?>"><?php esc_html_e('Modifica', 'area-riservata'); ?></a> |
                                </span>
                                <span class="view">
                                    <a href="<?php echo get_author_posts_url($user->ID); ?>" target="_blank"><?php esc_html_e('Visualizza', 'area-riservata'); ?></a>
                                </span>
                            </div>
                            
                            <button type="button" class="toggle-row">
                                <span class="screen-reader-text"><?php esc_html_e('Mostra più dettagli', 'area-riservata'); ?></span>
                            </button>
                        </td>
                        
                        <td class="name column-name" data-colname="<?php esc_attr_e('Nome', 'area-riservata'); ?>">
                            <?php echo esc_html($user->display_name); ?>
                            <?php if ($user->first_name || $user->last_name): ?>
                                <br><small class="real-name">
                                    <?php echo esc_html(trim($user->first_name . ' ' . $user->last_name)); ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        
                        <td class="email column-email" data-colname="<?php esc_attr_e('Email', 'area-riservata'); ?>">
                            <a href="mailto:<?php echo esc_attr($user->user_email); ?>">
                                <?php echo esc_html($user->user_email); ?>
                            </a>
                        </td>
                        
                        <td class="role column-role" data-colname="<?php esc_attr_e('Ruolo', 'area-riservata'); ?>">
                            <?php echo esc_html($user_roles); ?>
                        </td>
                        
                        <td class="access-level column-access-level" data-colname="<?php esc_attr_e('Livello Accesso', 'area-riservata'); ?>">
                            <?php if ($user_level && isset($levels[$user_level])): ?>
                                <span class="level-badge level-<?php echo esc_attr($user_level); ?>">
                                    <span class="dashicons dashicons-lock"></span>
                                    <?php echo esc_html($levels[$user_level]); ?>
                                </span>
                            <?php else: ?>
                                <span class="no-access"><?php esc_html_e('Nessun accesso', 'area-riservata'); ?></span>
                            <?php endif; ?>
                        </td>
                        
                        <td class="posts column-posts" data-colname="<?php esc_attr_e('Contenuti Accessibili', 'area-riservata'); ?>">
                            <?php if ($accessible_content > 0): ?>
                                <a href="<?php echo admin_url('admin.php?page=area-riservata-content&level=' . urlencode($user_level)); ?>">
                                    <?php echo $accessible_content; ?>
                                </a>
                            <?php else: ?>
                                <span class="count-zero">0</span>
                            <?php endif; ?>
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
                        
                        $query_params = array();
                        if ($current_level_filter) $query_params['level'] = $current_level_filter;
                        if (isset($_GET['no_level'])) $query_params['no_level'] = '1';
                        if ($search_term) $query_params['s'] = $search_term;
                        
                        if (!empty($query_params)) {
                            $pagination_args['base'] = add_query_arg(array_merge($query_params, array('paged' => '%#%')));
                        }
                        
                        echo paginate_links($pagination_args);
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </form>
</div>

<style>
.level-badge {
    background: #0073aa;
    color: white;
    padding: 4px 8px;
    border-radius: 3px;
    font-size: 0.8em;
    display: inline-flex;
    align-items: center;
    gap: 3px;
    white-space: nowrap;
}

.level-badge .dashicons {
    font-size: 12px;
    width: 12px;
    height: 12px;
}

.no-access {
    color: #999;
    font-style: italic;
}

.count-zero {
    color: #999;
}

.real-name {
    color: #666;
    font-style: italic;
}

.search-form {
    float: right;
    margin: 10px 0;
}

@media (max-width: 782px) {
    .level-badge {
        font-size: 11px;
        padding: 3px 6px;
    }
    
    .search-form {
        float: none;
        margin: 15px 0;
    }
}
</style>