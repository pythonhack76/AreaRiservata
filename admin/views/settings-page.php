<?php
/**
 * Vista principale - Gestione Livelli
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

// Gestione form
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_level']) && wp_verify_nonce($_POST['_wpnonce'], 'add_level')) {
        $level_name = sanitize_text_field($_POST['level_name']);
        $level_id = area_riservata_generate_level_id($level_name);
        
        if (area_riservata_create_level($level_id, $level_name)) {
            $message = '<div class="notice notice-success"><p>' . 
                      sprintf(__('Livello "%s" creato con successo!', 'area-riservata'), esc_html($level_name)) . 
                      '</p></div>';
        } else {
            $message = '<div class="notice notice-error"><p>' . 
                      __('Errore nella creazione del livello. Potrebbe già esistere.', 'area-riservata') . 
                      '</p></div>';
        }
    }
}

$levels = area_riservata_get_levels();
$stats = area_riservata_get_stats();
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        <?php esc_html_e('Gestione Livelli di Accesso', 'area-riservata'); ?>
    </h1>
    
    <?php if (!empty($levels)): ?>
        <a href="#add-level" class="page-title-action"><?php esc_html_e('Aggiungi Nuovo', 'area-riservata'); ?></a>
    <?php endif; ?>

    <hr class="wp-header-end">

    <?php echo $message; ?>

    <?php if (empty($levels)): ?>
        <!-- Messaggio di benvenuto per primo utilizzo -->
        <div class="welcome-panel">
            <div class="welcome-panel-content">
                <h2><?php esc_html_e('Benvenuto in Area Riservata!', 'area-riservata'); ?></h2>
                <p class="about-description">
                    <?php esc_html_e('Crea il tuo primo livello di accesso per iniziare a proteggere i contenuti del tuo sito.', 'area-riservata'); ?>
                </p>
                <div class="welcome-panel-column-container">
                    <div class="welcome-panel-column">
                        <h3><?php esc_html_e('Primi passi', 'area-riservata'); ?></h3>
                        <ul>
                            <li><?php esc_html_e('Crea i tuoi livelli di accesso (es: Clienti, Partner)', 'area-riservata'); ?></li>
                            <li><?php esc_html_e('Assegna i livelli agli utenti nei loro profili', 'area-riservata'); ?></li>
                            <li><?php esc_html_e('Proteggi i contenuti con i metabox o shortcode', 'area-riservata'); ?></li>
                        </ul>
                    </div>
                    <div class="welcome-panel-column">
                        <h3><?php esc_html_e('Esempi di livelli', 'area-riservata'); ?></h3>
                        <ul>
                            <li><strong>Clienti</strong> - Per clienti dell'azienda</li>
                            <li><strong>Partner</strong> - Per partner commerciali</li>
                            <li><strong>Staff</strong> - Per dipendenti interni</li>
                            <li><strong>VIP</strong> - Per utenti premium</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div id="col-container" class="wp-clearfix">
        <div id="col-left">
            <div class="col-wrap">
                <div class="form-wrap">
                    <h2><?php esc_html_e('Aggiungi Nuovo Livello', 'area-riservata'); ?></h2>
                    
                    <form id="add-new-level-form" method="post" action="" class="validate">
                        <?php wp_nonce_field('add_level'); ?>
                        
                        <div class="form-field form-required">
                            <label for="level_name"><?php esc_html_e('Nome del Livello', 'area-riservata'); ?></label>
                            <input name="level_name" id="level_name" type="text" value="" size="40" aria-required="true" 
                                   placeholder="<?php esc_attr_e('Es: Clienti Premium', 'area-riservata'); ?>" />
                            <p class="description">
                                <?php esc_html_e('Scegli un nome descrittivo per il livello di accesso. Sarà visibile agli amministratori.', 'area-riservata'); ?>
                            </p>
                        </div>
                        
                        <?php submit_button(__('Aggiungi Nuovo Livello', 'area-riservata'), 'primary', 'add_level'); ?>
                    </form>
                </div>
            </div>
        </div>

        <div id="col-right">
            <div class="col-wrap">
                
                <?php if (!empty($levels)): ?>
                <!-- Tabella livelli esistenti -->
                <div class="form-wrap">
                    <h2>
                        <?php esc_html_e('Livelli Esistenti', 'area-riservata'); ?>
                        <span class="count level-count">(<?php echo count($levels); ?>)</span>
                    </h2>
                    
                    <table class="wp-list-table widefat fixed striped levels-table">
                        <thead>
                            <tr>
                                <th scope="col" class="manage-column column-name">
                                    <?php esc_html_e('Nome Livello', 'area-riservata'); ?>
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
                            <?php foreach ($levels as $level_id => $level_name): 
                                $users_count = count(area_riservata_get_users_by_level($level_id));
                                $content_query = area_riservata_get_protected_content($level_id, array('posts_per_page' => -1));
                                $content_count = $content_query->found_posts;
                            ?>
                            <tr>
                                <td class="name column-name">
                                    <strong><?php echo esc_html($level_name); ?></strong>
                                    <div class="row-actions">
                                        <span class="edit">
                                            <a href="#edit-<?php echo esc_attr($level_id); ?>" class="edit-level" data-level-id="<?php echo esc_attr($level_id); ?>">
                                                <?php esc_html_e('Modifica', 'area-riservata'); ?>
                                            </a> | 
                                        </span>
                                        <span class="delete">
                                            <a href="#" class="delete-level level-actions" 
                                               data-level-id="<?php echo esc_attr($level_id); ?>"
                                               data-confirm="<?php esc_attr_e('Sei sicuro di voler eliminare questo livello? Tutti gli utenti perderanno questo accesso.', 'area-riservata'); ?>">
                                                <?php esc_html_e('Elimina', 'area-riservata'); ?>
                                            </a>
                                        </span>
                                    </div>
                                </td>
                                <td class="users column-users">
                                    <?php if ($users_count > 0): ?>
                                        <a href="<?php echo admin_url('admin.php?page=area-riservata-users&level=' . urlencode($level_id)); ?>">
                                            <?php echo $users_count; ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="count-0"><?php esc_html_e('0', 'area-riservata'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="content column-content">
                                    <?php if ($content_count > 0): ?>
                                        <a href="<?php echo admin_url('admin.php?page=area-riservata-content&level=' . urlencode($level_id)); ?>">
                                            <?php echo $content_count; ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="count-0"><?php esc_html_e('0', 'area-riservata'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions column-actions">
                                    <button type="button" class="button button-small assign-users" 
                                            data-level-id="<?php echo esc_attr($level_id); ?>"
                                            title="<?php esc_attr_e('Assegna utenti in massa', 'area-riservata'); ?>">
                                        <?php esc_html_e('Assegna Utenti', 'area-riservata'); ?>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- Box statistiche -->
                <div class="form-wrap">
                    <h2><?php esc_html_e('Statistiche', 'area-riservata'); ?></h2>
                    
                    <div class="stats-grid">
                        <div class="stat-box">
                            <div class="stat-number"><?php echo $stats['total_levels']; ?></div>
                            <div class="stat-label"><?php esc_html_e('Livelli Totali', 'area-riservata'); ?></div>
                        </div>
                        
                        <div class="stat-box">
                            <div class="stat-number"><?php echo $stats['total_restricted_users']; ?></div>
                            <div class="stat-label"><?php esc_html_e('Utenti con Accesso', 'area-riservata'); ?></div>
                        </div>
                        
                        <div class="stat-box">
                            <div class="stat-number"><?php echo $stats['protected_posts']; ?></div>
                            <div class="stat-label"><?php esc_html_e('Contenuti Protetti', 'area-riservata'); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Box aiuto -->
                <div class="form-wrap">
                    <h2><?php esc_html_e('Serve Aiuto?', 'area-riservata'); ?></h2>
                    <p><?php esc_html_e('Consulta la documentazione per guide dettagliate e esempi pratici.', 'area-riservata'); ?></p>
                    <p>
                        <a href="<?php echo admin_url('admin.php?page=area-riservata-help'); ?>" class="button">
                            <?php esc_html_e('Vai alla Documentazione', 'area-riservata'); ?>
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 15px;
    margin: 15px 0;
}

.stat-box {
    background: #f7f7f7;
    padding: 20px;
    border-radius: 4px;
    text-align: center;
    border-left: 4px solid #0073aa;
}

.stat-number {
    font-size: 2em;
    font-weight: bold;
    color: #0073aa;
    line-height: 1;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.9em;
    color: #666;
}

.count-0 {
    color: #999;
}

.level-actions {
    color: #a00;
}

.level-actions:hover {
    color: #dc3232;
}
</style>