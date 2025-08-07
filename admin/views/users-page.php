<?php
/**
 * Vista Gestione Utenti - VERSIONE CORRETTA
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

// ✅ FIX: Assicura che le funzioni admin siano caricate
if (!function_exists('wp_count_users')) {
    require_once(ABSPATH . 'wp-admin/includes/user.php');
}

// ✅ FIX: Assicura che le funzioni del plugin siano caricate
if (!function_exists('area_riservata_get_levels')) {
    require_once AREA_RISERVATA_PLUGIN_DIR . 'includes/functions.php';
}

// Gestione filtri e paginazione
$current_level_filter = isset($_GET['level']) ? sanitize_text_field($_GET['level']) : '';
$search_term = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
$paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 20;

// ✅ Ottieni conteggio totale utenti in modo sicuro
$user_count_data = wp_count_users();
$total_users_count = isset($user_count_data['total_users']) ? $user_count_data['total_users'] : 0;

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
                if ($level_id === 'none') {
                    delete_user_meta($user_id, 'area_riservata_level');
                } else {
                    update_user_meta($user_id, 'area_riservata_level', $assigned_level);
                }
                $updated_count++;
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

// ✅ Usa query ottimizzate per i conteggi
global $wpdb;
foreach ($levels as $level_id => $level_name) {
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->usermeta} 
         WHERE meta_key = 'area_riservata_level' 
         AND meta_value = %s",
        $level_id
    ));
    $level_counts[$level_id] = intval($count);
}

// Conta utenti senza livello
$no_level_count = $wpdb->get_var(
    "SELECT COUNT(u.ID) FROM {$wpdb->users} u
     LEFT JOIN {$wpdb->usermeta} um ON u.ID = um.user_id 
     AND um.meta_key = 'area_riservata_level'
     WHERE um.meta_value IS NULL OR um.meta_value = ''"
);
$no_level_count = intval($no_level_count);

$total_pages = ceil($total_users / $per_page);
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        <?php esc_html_e('Gestione Utenti Area Riservata', 'area-riservata'); ?>
    </h1>

    <hr class="wp-header-end">

    <?php echo $message; ?>

    <!-- Statistiche rapide -->
    <div class="area-riservata-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 20px 0;">
        <div class="stat-card" style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px; text-align: center;">
            <div class="stat-number" style="font-size: 2em; font-weight: bold; color: #0073aa; margin-bottom: 5px;">
                <?php echo number_format_i18n($total_users_count); ?>
            </div>
            <div class="stat-label" style="color: #666; font-size: 12px; text-transform: uppercase;">
                <?php esc_html_e('Totale Utenti', 'area-riservata'); ?>
            </div>
        </div>
        
        <div class="stat-card" style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px; text-align: center;">
            <div class="stat-number" style="font-size: 2em; font-weight: bold; color: #46b450; margin-bottom: 5px;">
                <?php echo number_format_i18n(array_sum($level_counts)); ?>
            </div>
            <div class="stat-label" style="color: #666; font-size: 12px; text-transform: uppercase;">
                <?php esc_html_e('Con Accesso', 'area-riservata'); ?>
            </div>
        </div>
        
        <div class="stat-card" style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px; text-align: center;">
            <div class="stat-number" style="font-size: 2em; font-weight: bold; color: #dc3232; margin-bottom: 5px;">
                <?php echo number_format_i18n($no_level_count); ?>
            </div>
            <div class="stat-label" style="color: #666; font-size: 12px; text-transform: uppercase;">
                <?php esc_html_e('Senza Accesso', 'area-riservata'); ?>
            </div>
        </div>
        
        <div class="stat-card" style="background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px; text-align: center;">
            <div class="stat-number" style="font-size: 2em; font-weight: bold; color: #f39c12; margin-bottom: 5px;">
                <?php echo count($levels); ?>
            </div>
            <div class="stat-label" style="color: #666; font-size: 12px; text-transform: uppercase;">
                <?php esc_html_e('Livelli Attivi', 'area-riservata'); ?>
            </div>
        </div>
    </div>

    <!-- Filtri utenti -->
    <ul class="subsubsub">
        <li class="all">
            <a href="<?php echo admin_url('admin.php?page=area-riservata-users'); ?>" 
               <?php echo empty($current_level_filter) && !isset($_GET['no_level']) ? 'class="current"' : ''; ?>>
                <?php esc_html_e('Tutti', 'area-riservata'); ?>
                <span class="count">(<?php echo number_format_i18n($total_users_count); ?>)</span>
            </a> |
        </li>

        <?php foreach ($levels as $level_id => $level_name): ?>
        <li class="level-<?php echo esc_attr($level_id); ?>">
            <a href="<?php echo admin_url('admin.php?page=area-riservata-users&level=' . urlencode($level_id)); ?>"
               <?php echo $current_level_filter === $level_id ? 'class="current"' : ''; ?>>
                <?php echo esc_html($level_name); ?>
                <span class="count">(<?php echo number_format_i18n($level_counts[$level_id]); ?>)</span>
            </a> |
        </li>
        <?php endforeach; ?>

        <li class="no-level">
            <a href="<?php echo admin_url('admin.php?page=area-riservata-users&no_level=1'); ?>"
               <?php echo isset($_GET['no_level']) ? 'class="current"' : ''; ?>>
                <?php esc_html_e('Senza accesso', 'area-riservata'); ?>
                <span class="count">(<?php echo number_format_i18n($no_level_count); ?>)</span>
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
                <div style="text-align: center; padding: 40px; background: #f9f9f9; border: 1px dashed #ddd; margin: 20px 0; border-radius: 8px;">
                    <span class="dashicons dashicons-admin-users" style="font-size: 48px; color: #ddd; margin-bottom: 15px;"></span>
                    
                    <?php if ($search_term): ?>
                        <h3 style="color: #666; margin-bottom: 10px;"><?php esc_html_e('Nessun utente trovato', 'area-riservata'); ?></h3>
                        <p style="color: #999;"><?php printf(__('La ricerca per "%s" non ha prodotto risultati.', 'area-riservata'), '<strong>' . esc_html($search_term) . '</strong>'); ?></p>
                        <p>
                            <a href="<?php echo admin_url('admin.php?page=area-riservata-users'); ?>" class="button">
                                <?php esc_html_e('Rimuovi filtri', 'area-riservata'); ?>
                            </a>
                        </p>
                    <?php elseif ($current_level_filter): ?>
                        <h3 style="color: #666; margin-bottom: 10px;"><?php esc_html_e('Nessun utente con questo livello', 'area-riservata'); ?></h3>
                        <p style="color: #999;"><?php printf(__('Non ci sono utenti con il livello "%s".', 'area-riservata'), '<strong>' . esc_html($levels[$current_level_filter]) . '</strong>'); ?></p>
                    <?php elseif (isset($_GET['no_level'])): ?>
                        <h3 style="color: #666; margin-bottom: 10px;"><?php esc_html_e('Tutti gli utenti hanno un livello', 'area-riservata'); ?></h3>
                        <p style="color: #999;"><?php esc_html_e('Ottimo! Tutti i tuoi utenti hanno un livello di accesso assegnato.', 'area-riservata'); ?></p>
                    <?php else: ?>
                        <h3 style="color: #666; margin-bottom: 10px;"><?php esc_html_e('Nessun utente registrato', 'area-riservata'); ?></h3>
                        <p style="color: #999;"><?php esc_html_e('Non ci sono ancora utenti registrati nel sistema.', 'area-riservata'); ?></p>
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
                        $user_level = AreaRiservata_Permissions::get_user_level($user->ID);
                        $user_roles = implode(', ', $user->roles);
                        
                        // ✅ Conta contenuti accessibili in modo ottimizzato
                        $accessible_content = 0;
                        if ($user_level) {
                            $accessible_content = intval($wpdb->get_var($wpdb->prepare(
                                "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
                                 INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
                                 WHERE pm.meta_key = '_area_riservata_levels'
                                 AND pm.meta_value LIKE %s
                                 AND p.post_status = 'publish'",
                                '%"' . $wpdb->esc_like($user_level) . '"%'
                            )));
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
                                <a href="<?php echo admin_url('edit.php?area_riservata_filter=level_' . urlencode($user_level)); ?>">
                                    <?php echo number_format_i18n($accessible_content); ?>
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

<script>
jQuery(document).ready(function($) {
    // Gestione select all
    $('#cb-select-all-1').on('change', function() {
        $('input[name="users[]"]').prop('checked', this.checked);
    });
    
    // Aggiorna select all quando cambiano le checkbox individuali
    $('input[name="users[]"]').on('change', function() {
        var total = $('input[name="users[]"]').length;
        var checked = $('input[name="users[]"]:checked').length;
        $('#cb-select-all-1').prop('checked', total === checked);
    });
    
    // Conferma azioni bulk
    $('input[name="doaction"]').on('click', function(e) {
        var action = $(this).prev('select').val();
        var selected = $('input[name="users[]"]:checked').length;
        
        if (action && selected === 0) {
            e.preventDefault();
            alert('<?php esc_js_e("Seleziona almeno un utente per continuare.", "area-riservata"); ?>');
            return false;
        }
        
        if (action && selected > 0) {
            var actionText = $(this).prev('select').find(':selected').text();
            var confirmMessage = '<?php esc_js_e("Applicare l\'azione", "area-riservata"); ?>' + 
                               ' "' + actionText + '" ' + 
                               '<?php esc_js_e("a", "area-riservata"); ?> ' + selected + 
                               ' <?php esc_js_e("utenti selezionati?", "area-riservata"); ?>';
            
            if (!confirm(confirmMessage)) {
                e.preventDefault();
                return false;
            }
        }
    });
});
</script>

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

.area-riservata-stats {
    margin: 20px 0;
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
    
    .area-riservata-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
}

@media (max-width: 480px) {
    .area-riservata-stats {
        grid-template-columns: 1fr;
    }
}
</style>