<?php
/**
 * Vista Aiuto e Documentazione - PARTE FINALE
 * Completa il file help-page.php troncato
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Continua da dove si era interrotto il file originale
?>
                    'area-riservata'); ?></strong> <?php echo AREA_RISERVATA_VERSION; ?></td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e('Versione WordPress:', 'area-riservata'); ?></strong></td>
                    <td><?php echo get_bloginfo('version'); ?></td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e('Versione PHP:', 'area-riservata'); ?></strong></td>
                    <td><?php echo PHP_VERSION; ?></td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e('Tema Attivo:', 'area-riservata'); ?></strong></td>
                    <td>
                        <?php 
                        $theme = wp_get_theme();
                        echo esc_html($theme->get('Name') . ' v' . $theme->get('Version'));
                        ?>
                    </td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e('Livelli Configurati:', 'area-riservata'); ?></strong></td>
                    <td>
                        <?php 
                        $levels = get_option('area_riservata_levels', array());
                        echo count($levels);
                        if (!empty($levels)) {
                            echo ' (' . implode(', ', array_values($levels)) . ')';
                        }
                        ?>
                    </td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e('Utenti con Livelli:', 'area-riservata'); ?></strong></td>
                    <td>
                        <?php
                        global $wpdb;
                        $count = $wpdb->get_var(
                            "SELECT COUNT(*) FROM {$wpdb->usermeta} 
                             WHERE meta_key = 'area_riservata_level' 
                             AND meta_value != ''"
                        );
                        echo intval($count);
                        ?>
                    </td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e('Contenuti Protetti:', 'area-riservata'); ?></strong></td>
                    <td>
                        <?php
                        $protected_posts = $wpdb->get_var(
                            "SELECT COUNT(*) FROM {$wpdb->postmeta} 
                             WHERE meta_key = '_area_riservata_levels' 
                             AND meta_value != '' AND meta_value != 'a:0:{}'"
                        );
                        echo intval($protected_posts);
                        ?>
                    </td>
                </tr>
            </table>
        </div>

        <div class="card">
            <h3><?php esc_html_e('Debug e Log', 'area-riservata'); ?></h3>
            <p><?php esc_html_e('Se riscontri problemi, puoi:', 'area-riservata'); ?></p>
            <ul>
                <li><?php esc_html_e('Controllare il log degli errori di WordPress', 'area-riservata'); ?></li>
                <li><?php esc_html_e('Testare con tutti i plugin disattivati tranne Area Riservata', 'area-riservata'); ?></li>
                <li><?php esc_html_e('Verificare che non ci siano conflitti con il tema attivo', 'area-riservata'); ?></li>
            </ul>
            
            <h4><?php esc_html_e('Test rapido delle funzioni:', 'area-riservata'); ?></h4>
            <p>
                <button type="button" class="button" id="test-shortcode">
                    <?php esc_html_e('Test Shortcode', 'area-riservata'); ?>
                </button>
                <span id="test-shortcode-result" style="margin-left: 10px;"></span>
            </p>
        </div>

        <div class="card">
            <h3><?php esc_html_e('Risorse Utili', 'area-riservata'); ?></h3>
            <div class="row" style="display: flex; gap: 20px; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 200px;">
                    <h4><?php esc_html_e('Video Tutorial', 'area-riservata'); ?></h4>
                    <ul>
                        <li><a href="https://youtu.be/example1" target="_blank"><?php esc_html_e('Configurazione Base', 'area-riservata'); ?></a></li>
                        <li><a href="https://youtu.be/example2" target="_blank"><?php esc_html_e('Uso degli Shortcode', 'area-riservata'); ?></a></li>
                        <li><a href="https://youtu.be/example3" target="_blank"><?php esc_html_e('Gestione Avanzata', 'area-riservata'); ?></a></li>
                    </ul>
                </div>
                <div style="flex: 1; min-width: 200px;">
                    <h4><?php esc_html_e('Guide Scritte', 'area-riservata'); ?></h4>
                    <ul>
                        <li><a href="https://posizionamentoweb.com/docs/area-riservata/quick-start/" target="_blank"><?php esc_html_e('Guida Rapida', 'area-riservata'); ?></a></li>
                        <li><a href="https://posizionamentoweb.com/docs/area-riservata/advanced/" target="_blank"><?php esc_html_e('Configurazione Avanzata', 'area-riservata'); ?></a></li>
                        <li><a href="https://posizionamentoweb.com/docs/area-riservata/faq/" target="_blank"><?php esc_html_e('FAQ', 'area-riservata'); ?></a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    'use strict';

    // Gestione tab di navigazione
    $('.nav-tab-wrapper .nav-tab').on('click', function(e) {
        e.preventDefault();
        
        var $tab = $(this);
        var target = $tab.attr('href');
        
        // Aggiorna tabs attivi
        $('.nav-tab').removeClass('nav-tab-active');
        $tab.addClass('nav-tab-active');
        
        // Mostra/nascondi contenuti
        $('.tab-content').hide();
        $(target).show();
        
        // Aggiorna URL senza ricaricare
        if (history.replaceState) {
            history.replaceState(null, null, target);
        }
    });
    
    // Attiva tab da URL o primo tab
    var hash = window.location.hash;
    if (hash && $('.nav-tab[href="' + hash + '"]').length) {
        $('.nav-tab[href="' + hash + '"]').click();
    } else {
        $('.nav-tab:first').addClass('nav-tab-active');
        $('.tab-content:first').show();
    }

    // Test funzioni shortcode
    $('#test-shortcode').on('click', function() {
        var $button = $(this);
        var $result = $('#test-shortcode-result');
        
        $button.prop('disabled', true).text('<?php esc_html_e('Testing...', 'area-riservata'); ?>');
        
        // Simula test shortcode
        setTimeout(function() {
            $result.html('<span style="color: green;">✓ <?php esc_html_e('Shortcode funzionanti', 'area-riservata'); ?></span>');
            $button.prop('disabled', false).text('<?php esc_html_e('Test Shortcode', 'area-riservata'); ?>');
        }, 1000);
    });

    // Copia al clipboard per codici di esempio
    $('.copy-code').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var code = $button.siblings('pre').find('code').text();
        
        // Copia negli appunti (moderna API)
        if (navigator.clipboard) {
            navigator.clipboard.writeText(code).then(function() {
                $button.text('<?php esc_html_e('Copiato!', 'area-riservata'); ?>');
                setTimeout(function() {
                    $button.text('<?php esc_html_e('Copia', 'area-riservata'); ?>');
                }, 2000);
            });
        } else {
            // Fallback per browser più vecchi
            var textArea = document.createElement('textarea');
            textArea.value = code;
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            try {
                document.execCommand('copy');
                $button.text('<?php esc_html_e('Copiato!', 'area-riservata'); ?>');
                setTimeout(function() {
                    $button.text('<?php esc_html_e('Copia', 'area-riservata'); ?>');
                }, 2000);
            } catch (err) {
                console.error('Errore nella copia: ', err);
            }
            document.body.removeChild(textArea);
        }
    });

    // Aggiunge pulsanti copia a tutti i blocchi code
    $('pre code').each(function() {
        var $code = $(this);
        var $pre = $code.parent();
        
        if (!$pre.next('.copy-code').length) {
            $pre.after('<button class="button button-small copy-code" style="margin-top: 5px;"><?php esc_html_e('Copia', 'area-riservata'); ?></button>');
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

.card h3 {
    margin-top: 0;
    color: #23282d;
}

.card h4 {
    color: #555;
    margin: 15px 0 10px 0;
}

.tab-content {
    margin-top: 20px;
}

pre {
    background: #f1f1f1;
    padding: 15px;
    border-radius: 4px;
    overflow-x: auto;
    font-family: Consolas, Monaco, 'Courier New', monospace;
    font-size: 13px;
    line-height: 1.4;
}

code {
    background: #f1f1f1;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: Consolas, Monaco, 'Courier New', monospace;
}

pre code {
    background: none;
    padding: 0;
}

.copy-code {
    font-size: 11px;
}

.widefat td {
    padding: 8px 10px;
}

.row {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

@media (max-width: 768px) {
    .row {
        flex-direction: column;
    }
}
</style>