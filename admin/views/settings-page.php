<?php
/**
 * Vista Impostazioni
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

// ✅ FIX: Assicura che le funzioni siano caricate
if (!function_exists('area_riservata_get_option')) {
    require_once AREA_RISERVATA_PLUGIN_DIR . 'includes/functions.php';
}

if (!function_exists('wp_count_users')) {
    require_once(ABSPATH . 'wp-admin/includes/user.php');
}

// Ottieni le opzioni correnti
$options = area_riservata_get_option();
$levels = area_riservata_get_levels();
?>

<div class="wrap">
    <h1><?php esc_html_e('Impostazioni Area Riservata', 'area-riservata'); ?></h1>

    <?php settings_errors('area_riservata'); ?>

    <form method="post" action="">
        <?php wp_nonce_field('area_riservata_settings'); ?>

        <!-- Impostazioni Generali -->
        <div class="card">
            <h2><?php esc_html_e('Impostazioni Generali', 'area-riservata'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="redirect_after_login">
                            <?php esc_html_e('Redirect dopo il login', 'area-riservata'); ?>
                        </label>
                    </th>
                    <td>
                        <input type="url" 
                               id="redirect_after_login" 
                               name="redirect_after_login" 
                               value="<?php echo esc_attr($options['redirect_after_login']); ?>" 
                               class="regular-text">
                        <p class="description">
                            <?php esc_html_e('URL dove reindirizzare gli utenti dopo il login. Lascia vuoto per la homepage.', 'area-riservata'); ?>
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <?php esc_html_e('Mostra link di login', 'area-riservata'); ?>
                    </th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="checkbox" 
                                       name="show_login_link" 
                                       value="1" 
                                       <?php checked($options['show_login_link']); ?>>
                                <?php esc_html_e('Mostra il link "Accedi" nei messaggi di accesso negato', 'area-riservata'); ?>
                            </label>
                        </fieldset>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="custom_denied_message">
                            <?php esc_html_e('Messaggio personalizzato', 'area-riservata'); ?>
                        </label>
                    </th>
                    <td>
                        <textarea id="custom_denied_message" 
                                  name="custom_denied_message" 
                                  rows="3" 
                                  class="large-text"><?php echo esc_textarea($options['custom_denied_message']); ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Messaggio da mostrare quando l\'accesso è negato. Lascia vuoto per il messaggio predefinito.', 'area-riservata'); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Impostazioni Avanzate -->
        <div class="card">
            <h2><?php esc_html_e('Impostazioni Avanzate', 'area-riservata'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <?php esc_html_e('Logging e Debug', 'area-riservata'); ?>
                    </th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="checkbox" 
                                       name="enable_logging" 
                                       value="1" 
                                       <?php checked($options['enable_logging']); ?>>
                                <?php esc_html_e('Abilita logging degli accessi negati', 'area-riservata'); ?>
                            </label>
                            <p class="description">
                                <?php esc_html_e('Registra nel log di WordPress quando un utente tenta di accedere a contenuti protetti.', 'area-riservata'); ?>
                            </p>
                        </fieldset>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <?php esc_html_e('Rimozione dati', 'area-riservata'); ?>
                    </th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="checkbox" 
                                       name="remove_data_on_delete" 
                                       value="1" 
                                       <?php checked($options['remove_data_on_delete']); ?>>
                                <?php esc_html_e('Rimuovi tutti i dati quando il plugin viene disinstallato', 'area-riservata'); ?>
                            </label>
                            <p class="description">
                                <strong><?php esc_html_e('Attenzione:', 'area-riservata'); ?></strong>
                                <?php esc_html_e('Se attivata, questa opzione eliminerà tutti i livelli, le assegnazioni utenti e le restrizioni quando disinstalli il plugin.', 'area-riservata'); ?>
                            </p>
                        </fieldset>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Statistiche Sistema -->
        <div class="card">
            <h2><?php esc_html_e('Statistiche Sistema', 'area-riservata'); ?></h2>
            
            <?php
            // Calcola statistiche
            $stats = array(
                'levels_count' => count($levels),
                'users_with_access' => area_riservata_count_users_by_level(),
                'protected_content' => area_riservata_count_protected_content(),
                'total_users' => wp_count_users()['total_users']
            );
            $total_users_with_access = array_sum($stats['users_with_access']);
            ?>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0;">
                <div class="stat-box" style="background: #f8f9fa; padding: 20px; border-left: 4px solid #007cba; border-radius: 4px;">
                    <div class="stat-number" style="font-size: 2.5em; font-weight: bold; color: #007cba; margin-bottom: 5px;">
                        <?php echo $stats['levels_count']; ?>
                    </div>
                    <div class="stat-label" style="color: #666; font-size: 14px;">
                        <?php esc_html_e('Livelli Configurati', 'area-riservata'); ?>
                    </div>
                </div>
                
                <div class="stat-box" style="background: #f8f9fa; padding: 20px; border-left: 4px solid #46b450; border-radius: 4px;">
                    <div class="stat-number" style="font-size: 2.5em; font-weight: bold; color: #46b450; margin-bottom: 5px;">
                        <?php echo $total_users_with_access; ?>
                    </div>
                    <div class="stat-label" style="color: #666; font-size: 14px;">
                        <?php esc_html_e('Utenti con Accesso', 'area-riservata'); ?>
                    </div>
                </div>
                
                <div class="stat-box" style="background: #f8f9fa; padding: 20px; border-left: 4px solid #f39c12; border-radius: 4px;">
                    <div class="stat-number" style="font-size: 2.5em; font-weight: bold; color: #f39c12; margin-bottom: 5px;">
                        <?php echo $stats['protected_content']; ?>
                    </div>
                    <div class="stat-label" style="color: #666; font-size: 14px;">
                        <?php esc_html_e('Contenuti Protetti', 'area-riservata'); ?>
                    </div>
                </div>
                
                <div class="stat-box" style="background: #f8f9fa; padding: 20px; border-left: 4px solid #dc3545; border-radius: 4px;">
                    <div class="stat-number" style="font-size: 2.5em; font-weight: bold; color: #dc3545; margin-bottom: 5px;">
                        <?php echo $stats['total_users'] - $total_users_with_access; ?>
                    </div>
                    <div class="stat-label" style="color: #666; font-size: 14px;">
                        <?php esc_html_e('Utenti Senza Accesso', 'area-riservata'); ?>
                    </div>
                </div>
            </div>

            <?php if (!empty($levels)): ?>
            <h3><?php esc_html_e('Distribuzione per Livello', 'area-riservata'); ?></h3>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Livello', 'area-riservata'); ?></th>
                        <th><?php esc_html_e('Utenti Assegnati', 'area-riservata'); ?></th>
                        <th><?php esc_html_e('Contenuti Protetti', 'area-riservata'); ?></th>
                        <th><?php esc_html_e('Azioni', 'area-riservata'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($levels as $level_id => $level_name): 
                        $users_count = isset($stats['users_with_access'][$level_id]) ? $stats['users_with_access'][$level_id] : 0;
                        $content_count = area_riservata_count_protected_content($level_id);
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html($level_name); ?></strong></td>
                        <td>
                            <a href="<?php echo admin_url('admin.php?page=area-riservata-users&level=' . urlencode($level_id)); ?>">
                                <?php echo number_format_i18n($users_count); ?>
                            </a>
                        </td>
                        <td>
                            <a href="<?php echo admin_url('edit.php?area_riservata_filter=level_' . urlencode($level_id)); ?>">
                                <?php echo number_format_i18n($content_count); ?>
                            </a>
                        </td>
                        <td>
                            <a href="<?php echo admin_url('admin.php?page=area-riservata'); ?>" class="button button-small">
                                <?php esc_html_e('Gestisci', 'area-riservata'); ?>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Manutenzione Sistema -->
        <div class="card">
            <h2><?php esc_html_e('Manutenzione Sistema', 'area-riservata'); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <?php esc_html_e('Pulizia Database', 'area-riservata'); ?>
                    </th>
                    <td>
                        <p class="description">
                            <?php esc_html_e('Rimuove dati orfani e ottimizza il database del plugin.', 'area-riservata'); ?>
                        </p>
                        <button type="button" class="button" id="cleanup-database">
                            <?php esc_html_e('Avvia Pulizia', 'area-riservata'); ?>
                        </button>
                        <span id="cleanup-result" style="margin-left: 10px;"></span>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <?php esc_html_e('Export/Import', 'area-riservata'); ?>
                    </th>
                    <td>
                        <p class="description">
                            <?php esc_html_e('Esporta o importa la configurazione del plugin.', 'area-riservata'); ?>
                        </p>
                        <p>
                            <a href="<?php echo admin_url('admin.php?page=area-riservata-settings&action=export'); ?>" 
                               class="button">
                                <?php esc_html_e('Esporta Configurazione', 'area-riservata'); ?>
                            </a>
                            <button type="button" class="button" id="import-config">
                                <?php esc_html_e('Importa Configurazione', 'area-riservata'); ?>
                            </button>
                        </p>
                        <input type="file" id="import-file" style="display: none;" accept=".json">
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <?php esc_html_e('Reset Completo', 'area-riservata'); ?>
                    </th>
                    <td>
                        <p class="description">
                            <strong style="color: #dc3545;"><?php esc_html_e('ATTENZIONE:', 'area-riservata'); ?></strong>
                            <?php esc_html_e('Questa azione eliminerà tutti i livelli, le assegnazioni utenti e le restrizioni. Non può essere annullata.', 'area-riservata'); ?>
                        </p>
                        <button type="button" class="button button-secondary" id="reset-all-data">
                            <?php esc_html_e('Reset Completo', 'area-riservata'); ?>
                        </button>
                    </td>
                </tr>
            </table>
        </div>

        <?php submit_button(__('Salva Impostazioni', 'area-riservata'), 'primary', 'save_settings'); ?>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    // Pulizia database
    $('#cleanup-database').on('click', function() {
        var $button = $(this);
        var $result = $('#cleanup-result');
        
        $button.prop('disabled', true).text('<?php esc_js_e("Pulizia in corso...", "area-riservata"); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'area_riservata_cleanup_database',
                nonce: '<?php echo wp_create_nonce("area_riservata_admin"); ?>'
            },
            success: function(response) {
                if (response.success) {
                    $result.html('<span style="color: #46b450;">✓ ' + response.data.message + '</span>');
                } else {
                    $result.html('<span style="color: #dc3545;">✗ ' + response.data.message + '</span>');
                }
            },
            error: function() {
                $result.html('<span style="color: #dc3545;">✗ <?php esc_js_e("Errore durante la pulizia", "area-riservata"); ?></span>');
            },
            complete: function() {
                $button.prop('disabled', false).text('<?php esc_js_e("Avvia Pulizia", "area-riservata"); ?>');
            }
        });
    });
    
    // Import configurazione
    $('#import-config').on('click', function() {
        $('#import-file').click();
    });
    
    $('#import-file').on('change', function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                try {
                    var config = JSON.parse(e.target.result);
                    if (confirm('<?php esc_js_e("Importare questa configurazione? I dati attuali verranno sovrascritti.", "area-riservata"); ?>')) {
                        // Invia configurazione al server
                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'area_riservata_import_settings',
                                nonce: '<?php echo wp_create_nonce("area_riservata_admin"); ?>',
                                settings: JSON.stringify(config)
                            },
                            success: function(response) {
                                if (response.success) {
                                    alert('<?php esc_js_e("Configurazione importata con successo!", "area-riservata"); ?>');
                                    location.reload();
                                } else {
                                    alert('<?php esc_js_e("Errore durante l\'importazione:", "area-riservata"); ?> ' + response.data.message);
                                }
                            }
                        });
                    }
                } catch (e) {
                    alert('<?php esc_js_e("File di configurazione non valido.", "area-riservata"); ?>');
                }
            };
            reader.readAsText(file);
        }
    });
    
    // Reset completo
    $('#reset-all-data').on('click', function() {
        if (confirm('<?php esc_js_e("ATTENZIONE: Questa azione eliminerà tutti i dati del plugin. Continuare?", "area-riservata"); ?>')) {
            if (confirm('<?php esc_js_e("Sei VERAMENTE sicuro? Questa azione NON PUÒ essere annullata!", "area-riservata"); ?>')) {
                var $button = $(this);
                $button.prop('disabled', true).text('<?php esc_js_e("Reset in corso...", "area-riservata"); ?>');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'area_riservata_reset_all_data',
                        nonce: '<?php echo wp_create_nonce("area_riservata_admin"); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('<?php esc_js_e("Reset completato con successo!", "area-riservata"); ?>');
                            location.reload();
                        } else {
                            alert('<?php esc_js_e("Errore durante il reset:", "area-riservata"); ?> ' + response.data.message);
                        }
                    },
                    complete: function() {
                        $button.prop('disabled', false).text('<?php esc_js_e("Reset Completo", "area-riservata"); ?>');
                    }
                });
            }
        }
    });
});
</script>

<style>
.card {
    background: #fff;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}

.card h2 {
    margin-top: 0;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.stat-box {
    text-align: center;
    transition: transform 0.2s ease;
}

.stat-box:hover {
    transform: translateY(-2px);
}

@media (max-width: 768px) {
    .stat-box {
        margin-bottom: 15px;
    }
}
</style>