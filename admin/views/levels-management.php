<?php
/**
 * Vista Gestione Livelli (Pagina Principale) - VERSIONE SICURA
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

// ✅ FIX: Caricamento forzato del file functions.php
if (!function_exists('area_riservata_get_levels')) {
    if (file_exists(AREA_RISERVATA_PLUGIN_DIR . 'includes/functions.php')) {
        require_once AREA_RISERVATA_PLUGIN_DIR . 'includes/functions.php';
    }
}

// ✅ FIX: Controllo che le funzioni siano disponibili prima di usarle
if (function_exists('area_riservata_get_levels')) {
    $levels = area_riservata_get_levels();
} else {
    $levels = get_option('area_riservata_levels', array());
}

$level_descriptions = get_option('area_riservata_level_descriptions', array());
?>

<div class="wrap area-riservata-admin">
    <h1 class="wp-heading-inline">
        <?php esc_html_e('Area Riservata', 'area-riservata'); ?>
        <span style="font-size: 0.6em; color: #666; margin-left: 10px;">v<?php echo defined('AREA_RISERVATA_VERSION') ? AREA_RISERVATA_VERSION : '1.0.0'; ?></span>
    </h1>
    
    <a href="<?php echo admin_url('admin.php?page=area-riservata-help'); ?>" class="page-title-action">
        <?php esc_html_e('Guida Rapida', 'area-riservata'); ?>
    </a>

    <hr class="wp-header-end">

    <?php settings_errors('area_riservata'); ?>

    <!-- Panoramica rapida -->
    <div class="area-riservata-stats">
        <?php
        $total_levels = count($levels);
        
        // ✅ FIX: Conteggio sicuro utenti con accesso
        $users_with_access = 0;
        if (function_exists('area_riservata_count_users_by_level')) {
            $user_counts = area_riservata_count_users_by_level();
            $users_with_access = is_array($user_counts) ? array_sum($user_counts) : 0;
        } else {
            // Fallback con query diretta
            global $wpdb;
            $users_with_access = intval($wpdb->get_var(
                "SELECT COUNT(*) FROM {$wpdb->usermeta} 
                 WHERE meta_key = 'area_riservata_level' 
                 AND meta_value != ''"
            ));
        }
        
        // ✅ FIX: Conteggio sicuro contenuti protetti
        $protected_content = 0;
        if (function_exists('area_riservata_count_protected_content')) {
            $protected_content = area_riservata_count_protected_content();
        } else {
            // Fallback con query diretta
            global $wpdb;
            $protected_content = intval($wpdb->get_var(
                "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
                 INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
                 WHERE pm.meta_key = '_area_riservata_levels'
                 AND pm.meta_value != ''
                 AND pm.meta_value != 'a:0:{}'
                 AND p.post_status = 'publish'"
            ));
        }
        
        // ✅ FIX: Conteggio sicuro utenti totali
        $total_users = 0;
        if (function_exists('wp_count_users')) {
            $user_data = wp_count_users();
            $total_users = isset($user_data['total_users']) ? $user_data['total_users'] : 0;
        } else {
            global $wpdb;
            $total_users = intval($wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}"));
        }
        ?>
        
        <div class="area-riservata-stat-card">
            <span class="stat-number"><?php echo $total_levels; ?></span>
            <span class="stat-label"><?php esc_html_e('Livelli Attivi', 'area-riservata'); ?></span>
        </div>
        
        <div class="area-riservata-stat-card">
            <span class="stat-number"><?php echo $users_with_access; ?></span>
            <span class="stat-label"><?php esc_html_e('Utenti con Accesso', 'area-riservata'); ?></span>
        </div>
        
        <div class="area-riservata-stat-card">
            <span class="stat-number"><?php echo $protected_content; ?></span>
            <span class="stat-label"><?php esc_html_e('Contenuti Protetti', 'area-riservata'); ?></span>
        </div>
        
        <div class="area-riservata-stat-card">
            <span class="stat-number"><?php echo $total_users - $users_with_access; ?></span>
            <span class="stat-label"><?php esc_html_e('Utenti Senza Accesso', 'area-riservata'); ?></span>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 300px; gap: 20px; align-items: start;">
        <!-- Gestione Livelli -->
        <div class="levels-management">
            <div class="inside">
                <h2><?php esc_html_e('Gestione Livelli di Accesso', 'area-riservata'); ?></h2>
                
                <!-- Form aggiunta nuovo livello -->
                <form method="post" action="" id="add-new-level-form" class="add-level-form">
                    <?php wp_nonce_field('add_area_riservata_level'); ?>
                    
                    <div class="form-field">
                        <label for="level_name"><?php esc_html_e('Nome Livello', 'area-riservata'); ?> *</label>
                        <input type="text" 
                               id="level_name" 
                               name="level_name" 
                               required 
                               maxlength="100"
                               placeholder="<?php esc_attr_e('es. Clienti VIP', 'area-riservata'); ?>">
                    </div>
                    
                    <div class="form-field">
                        <label for="level_description"><?php esc_html_e('Descrizione', 'area-riservata'); ?></label>
                        <textarea id="level_description" 
                                  name="level_description" 
                                  rows="2" 
                                  maxlength="255"
                                  placeholder="<?php esc_attr_e('Descrizione opzionale del livello...', 'area-riservata'); ?>"></textarea>
                    </div>
                    
                    <?php submit_button(__('Aggiungi Livello', 'area-riservata'), 'primary', 'add_level', false); ?>
                </form>

                <!-- Lista livelli esistenti -->
                <?php if (empty($levels)): ?>
                    <div class="no-levels-message">
                        <h3><?php esc_html_e('Nessun livello configurato', 'area-riservata'); ?></h3>
                        <p><?php esc_html_e('Inizia creando il tuo primo livello di accesso usando il form sopra.', 'area-riservata'); ?></p>
                    </div>
                <?php else: ?>
                    <table class="wp-list-table widefat fixed striped levels-table">
                        <thead>
                            <tr>
                                <th scope="col" class="manage-column column-name column-primary">
                                    <?php esc_html_e('Nome', 'area-riservata'); ?>
                                </th>
                                <th scope="col" class="manage-column column-description">
                                    <?php esc_html_e('Descrizione', 'area-riservata'); ?>
                                </th>
                                <th scope="col" class="manage-column column-users">
                                    <?php esc_html_e('Utenti', 'area-riservata'); ?>
                                </th>
                                <th scope="col" class="manage-column column-content">
                                    <?php esc_html_e('Contenuti', 'area-riservata'); ?>
                                </th>
                                <th scope="col" class="manage-column column-actions">
                                    <?php esc_html_e('Azioni', 'area-riservata'); ?>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // ✅ FIX: Conteggio sicuro per livelli
                            $level_counts = array();
                            global $wpdb;
                            
                            foreach ($levels as $level_id => $level_name): 
                                // Conta utenti per questo livello
                                $users_count = intval($wpdb->get_var($wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->usermeta} 
                                     WHERE meta_key = 'area_riservata_level' 
                                     AND meta_value = %s",
                                    $level_id
                                )));
                                
                                // Conta contenuti per questo livello
                                $content_count = intval($wpdb->get_var($wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
                                     INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
                                     WHERE pm.meta_key = '_area_riservata_levels'
                                     AND pm.meta_value LIKE %s
                                     AND p.post_status = 'publish'",
                                    '%"' . $wpdb->esc_like($level_id) . '"%'
                                )));
                                
                                $description = isset($level_descriptions[$level_id]) ? $level_descriptions[$level_id] : '';
                            ?>
                            <tr data-level-id="<?php echo esc_attr($level_id); ?>">
                                <td class="name column-name column-primary" data-colname="<?php esc_attr_e('Nome', 'area-riservata'); ?>">
                                    <strong class="level-name"><?php echo esc_html($level_name); ?></strong>
                                    <div class="row-actions level-actions">
                                        <span class="edit">
                                            <a href="#" class="edit-level" data-level-id="<?php echo esc_attr($level_id); ?>">
                                                <?php esc_html_e('Modifica', 'area-riservata'); ?>
                                            </a> |
                                        </span>
                                        <span class="delete">
                                            <a href="#" class="delete-level" data-level-id="<?php echo esc_attr($level_id); ?>" 
                                               data-confirm="<?php esc_attr_e('Sei sicuro di voler eliminare questo livello?', 'area-riservata'); ?>">
                                                <?php esc_html_e('Elimina', 'area-riservata'); ?>
                                            </a>
                                        </span>
                                    </div>
                                    <button type="button" class="toggle-row">
                                        <span class="screen-reader-text"><?php esc_html_e('Mostra più dettagli', 'area-riservata'); ?></span>
                                    </button>
                                </td>
                                
                                <td class="description column-description" data-colname="<?php esc_attr_e('Descrizione', 'area-riservata'); ?>">
                                    <?php if ($description): ?>
                                        <span class="level-description"><?php echo esc_html($description); ?></span>
                                    <?php else: ?>
                                        <em class="description-empty"><?php esc_html_e('Nessuna descrizione', 'area-riservata'); ?></em>
                                    <?php endif; ?>
                                </td>
                                
                                <td class="users column-users level-users-count" data-colname="<?php esc_attr_e('Utenti', 'area-riservata'); ?>">
                                    <?php if ($users_count > 0): ?>
                                        <a href="<?php echo admin_url('admin.php?page=area-riservata-users&level=' . urlencode($level_id)); ?>">
                                            <strong><?php echo number_format_i18n($users_count); ?></strong>
                                        </a>
                                    <?php else: ?>
                                        <span class="count-zero">0</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td class="content column-content" data-colname="<?php esc_attr_e('Contenuti', 'area-riservata'); ?>">
                                    <?php if ($content_count > 0): ?>
                                        <a href="<?php echo admin_url('edit.php?area_riservata_filter=level_' . urlencode($level_id)); ?>">
                                            <strong><?php echo number_format_i18n($content_count); ?></strong>
                                        </a>
                                    <?php else: ?>
                                        <span class="count-zero">0</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td class="actions column-actions" data-colname="<?php esc_attr_e('Azioni', 'area-riservata'); ?>">
                                    <a href="<?php echo admin_url('admin.php?page=area-riservata-users&level=' . urlencode($level_id)); ?>" 
                                       class="button button-small">
                                        <?php esc_html_e('Gestisci Utenti', 'area-riservata'); ?>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <p class="description">
                        <span class="level-count"><?php echo count($levels); ?></span>
                        <?php esc_html_e('livelli configurati.', 'area-riservata'); ?>
                        <a href="<?php echo admin_url('admin.php?page=area-riservata-users'); ?>">
                            <?php esc_html_e('Gestisci assegnazioni utenti', 'area-riservata'); ?>
                        </a>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar con info e azioni rapide -->
        <div class="area-riservata-sidebar">
            <!-- Quick Start -->
            <div class="postbox">
                <h3 class="hndle"><?php esc_html_e('Guida Rapida', 'area-riservata'); ?></h3>
                <div class="inside">
                    <ol>
                        <li><?php esc_html_e('Crea i tuoi livelli di accesso', 'area-riservata'); ?></li>
                        <li><a href="<?php echo admin_url('admin.php?page=area-riservata-users'); ?>"><?php esc_html_e('Assegna livelli agli utenti', 'area-riservata'); ?></a></li>
                        <li><?php esc_html_e('Proteggi contenuti con i meta box', 'area-riservata'); ?></li>
                        <li><?php esc_html_e('Usa gli shortcode per contenuti specifici', 'area-riservata'); ?></li>
                    </ol>
                    <p>
                        <a href="<?php echo admin_url('admin.php?page=area-riservata-help'); ?>" class="button button-secondary">
                            <?php esc_html_e('Documentazione Completa', 'area-riservata'); ?>
                        </a>
                    </p>
                </div>
            </div>

            <!-- Esempi di Livelli -->
            <div class="postbox">
                <h3 class="hndle"><?php esc_html_e('Esempi di Livelli', 'area-riservata'); ?></h3>
                <div class="inside">
                    <ul>
                        <li><strong>Clienti</strong> - Documenti e fatture</li>
                        <li><strong>Partner</strong> - Materiali commerciali</li>
                        <li><strong>Staff</strong> - Documenti interni</li>
                        <li><strong>VIP</strong> - Contenuti premium</li>
                        <li><strong>Studenti</strong> - Materiale didattico</li>
                    </ul>
                </div>
            </div>

            <!-- Azioni Rapide -->
            <div class="postbox">
                <h3 class="hndle"><?php esc_html_e('Azioni Rapide', 'area-riservata'); ?></h3>
                <div class="inside">
                    <p>
                        <a href="<?php echo admin_url('admin.php?page=area-riservata-users'); ?>" class="button button-primary" style="width: 100%; text-align: center; margin-bottom: 10px;">
                            <?php esc_html_e('Gestisci Utenti', 'area-riservata'); ?>
                        </a>
                    </p>
                    <p>
                        <a href="<?php echo admin_url('edit.php'); ?>" class="button" style="width: 100%; text-align: center; margin-bottom: 10px;">
                            <?php esc_html_e('Proteggi Post', 'area-riservata'); ?>
                        </a>
                    </p>
                    <p>
                        <a href="<?php echo admin_url('admin.php?page=area-riservata-settings'); ?>" class="button" style="width: 100%; text-align: center; margin-bottom: 10px;">
                            <?php esc_html_e('Impostazioni', 'area-riservata'); ?>
                        </a>
                    </p>
                </div>
            </div>

            <!-- Supporto -->
            <div class="postbox">
                <h3 class="hndle"><?php esc_html_e('Hai bisogno di aiuto?', 'area-riservata'); ?></h3>
                <div class="inside">
                    <p><?php esc_html_e('Consulta la documentazione o contatta il supporto.', 'area-riservata'); ?></p>
                    <p>
                        <a href="https://wordpress.org/support/plugin/area-riservata/" target="_blank" class="button">
                            <?php esc_html_e('Forum di Supporto', 'area-riservata'); ?>
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.area-riservata-sidebar {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.area-riservata-sidebar .postbox {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.area-riservata-sidebar .postbox .hndle {
    background: #f8f9fa;
    padding: 12px 15px;
    margin: 0;
    border-bottom: 1px solid #e5e5e5;
    font-size: 14px;
    font-weight: 600;
    color: #23282d;
}

.area-riservata-sidebar .postbox .inside {
    padding: 15px;
}

.area-riservata-sidebar ol {
    margin-left: 20px;
}

.area-riservata-sidebar ul {
    list-style-type: none;
    padding: 0;
}

.area-riservata-sidebar li {
    padding: 5px 0;
    border-bottom: 1px solid #f0f0f1;
}

.area-riservata-sidebar li:last-child {
    border-bottom: none;
}

.count-zero {
    color: #999;
    font-style: italic;
}

.description-empty {
    color: #999;
}

@media (max-width: 1200px) {
    .wrap > div[style*="grid-template-columns"] {
        display: block !important;
    }
    
    .area-riservata-sidebar {
        margin-top: 20px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 15px;
    }
}

@media (max-width: 768px) {
    .area-riservata-sidebar {
        grid-template-columns: 1fr;
    }
    
    .add-level-form {
        flex-direction: column;
    }
    
    .add-level-form .form-field {
        min-width: auto;
    }
}
</style>