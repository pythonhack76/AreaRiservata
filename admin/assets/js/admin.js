/**
 * Area Riservata - Admin JavaScript
 * 
 * @package AreaRiservata
 * @since 1.0.0
 */

jQuery(document).ready(function($) {
    'use strict';

    /**
     * Oggetto principale per la gestione admin
     */
    var AreaRiservataAdmin = {
        
        /**
         * Inizializza tutti i componenti
         */
        init: function() {
            this.initLevelManagement();
            this.initMetaBoxes();
            this.initBulkActions();
            this.initTooltips();
            this.initConfirmDialogs();
        },

        /**
         * Gestione dei livelli di accesso
         */
        initLevelManagement: function() {
            var self = this;

            // Aggiunta nuovo livello
            $('#add-new-level-form').on('submit', function(e) {
                var $form = $(this);
                var $submit = $form.find('input[type="submit"]');
                var $nameField = $form.find('input[name="level_name"]');
                
                if ($nameField.val().trim() === '') {
                    e.preventDefault();
                    self.showNotice('error', 'Il nome del livello è obbligatorio');
                    $nameField.focus();
                    return;
                }

                $submit.prop('disabled', true).val(areaRiservataAdmin.strings.saving);
            });

            // Eliminazione livello
            $('.delete-level').on('click', function(e) {
                e.preventDefault();
                
                if (!confirm(areaRiservataAdmin.strings.confirmDelete)) {
                    return;
                }

                var $link = $(this);
                var levelId = $link.data('level-id');
                var $row = $link.closest('tr');

                $row.css('opacity', '0.5');

                $.ajax({
                    url: areaRiservataAdmin.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'area_riservata_delete_level',
                        level_id: levelId,
                        nonce: areaRiservataAdmin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            $row.fadeOut(300, function() {
                                $(this).remove();
                                self.updateLevelCount();
                            });
                            self.showNotice('success', response.data.message);
                        } else {
                            self.showNotice('error', response.data.message);
                            $row.css('opacity', '1');
                        }
                    },
                    error: function() {
                        self.showNotice('error', areaRiservataAdmin.strings.deleteError);
                        $row.css('opacity', '1');
                    }
                });
            });

            // Validazione in tempo reale nome livello
            $('input[name="level_name"]').on('input', function() {
                var $field = $(this);
                var value = $field.val().trim();
                var $feedback = $field.next('.validation-feedback');

                if ($feedback.length === 0) {
                    $feedback = $('<div class="validation-feedback"></div>');
                    $field.after($feedback);
                }

                if (value === '') {
                    $feedback.removeClass('valid').addClass('invalid')
                             .text('Il nome del livello è obbligatorio');
                } else if (value.length < 3) {
                    $feedback.removeClass('valid').addClass('invalid')
                             .text('Il nome deve contenere almeno 3 caratteri');
                } else {
                    $feedback.removeClass('invalid').addClass('valid')
                             .text('Nome valido');
                }
            });
        },

        /**
         * Gestione dei meta box nei post
         */
        initMetaBoxes: function() {
            // Seleziona/Deseleziona tutti i livelli
            $('#ar-select-all').on('click', function(e) {
                e.preventDefault();
                $('.area-riservata-levels-list input[type="checkbox"]').prop('checked', true).trigger('change');
            });

            $('#ar-select-none').on('click', function(e) {
                e.preventDefault();
                $('.area-riservata-levels-list input[type="checkbox"]').prop('checked', false).trigger('change');
            });

            // Aggiornamento anteprima restrizioni
            $('.area-riservata-levels-list input[type="checkbox"]').on('change', function() {
                this.updateRestrictionsPreview();
            }.bind(this));

            // Avviso se si sta per pubblicare senza restrizioni
            $('#publish').on('click', function(e) {
                var checkedLevels = $('.area-riservata-levels-list input[type="checkbox"]:checked').length;
                
                if (checkedLevels === 0) {
                    var confirmed = confirm(
                        'Attenzione: stai per pubblicare questo contenuto senza restrizioni di accesso. ' +
                        'Sarà visibile a tutti i visitatori. Continuare?'
                    );
                    
                    if (!confirmed) {
                        e.preventDefault();
                        return false;
                    }
                }
            });
        },

        /**
         * Aggiorna l'anteprima delle restrizioni nel meta box
         */
        updateRestrictionsPreview: function() {
            var $checkedBoxes = $('.area-riservata-levels-list input[type="checkbox"]:checked');
            var $preview = $('.area-riservata-current-restrictions');
            
            if ($checkedBoxes.length === 0) {
                $preview.hide();
                return;
            }

            var levelsList = $checkedBoxes.map(function() {
                return '<li><span class="dashicons dashicons-lock"></span>' + 
                       $(this).next('span').text() + '</li>';
            }).get().join('');

            $preview.find('ul').html(levelsList);
            $preview.show();
        },

        /**
         * Azioni in massa per utenti
         */
        initBulkActions: function() {
            var self = this;

            $('#doaction, #doaction2').on('click', function(e) {
                var $button = $(this);
                var action = $button.prev('select').val();
                
                if (action.indexOf('area_riservata_assign_') === 0) {
                    e.preventDefault();
                    
                    var levelId = action.replace('area_riservata_assign_', '');
                    var selectedUsers = [];
                    
                    $('input[name="users[]"]:checked').each(function() {
                        selectedUsers.push($(this).val());
                    });

                    if (selectedUsers.length === 0) {
                        alert('Seleziona almeno un utente');
                        return;
                    }

                    if (!confirm('Assegnare il livello selezionato a ' + selectedUsers.length + ' utenti?')) {
                        return;
                    }

                    self.bulkAssignLevel(selectedUsers, levelId);
                }
            });
        },

        /**
         * Assegnazione di massa dei livelli
         */
        bulkAssignLevel: function(userIds, levelId) {
            var self = this;

            $.ajax({
                url: areaRiservataAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'area_riservata_bulk_assign_level',
                    user_ids: userIds,
                    level_id: levelId,
                    nonce: areaRiservataAdmin.nonce
                },
                beforeSend: function() {
                    $('.tablenav .spinner').addClass('is-active');
                },
                success: function(response) {
                    $('.tablenav .spinner').removeClass('is-active');
                    
                    if (response.success) {
                        self.showNotice('success', response.data.message);
                        // Ricarica la pagina per mostrare i cambiamenti
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    } else {
                        self.showNotice('error', response.data.message);
                    }
                },
                error: function() {
                    $('.tablenav .spinner').removeClass('is-active');
                    self.showNotice('error', 'Errore durante l\'operazione');
                }
            });
        },

        /**
         * Inizializza i tooltip
         */
        initTooltips: function() {
            // Tooltip semplici per elementi con attributo title
            $('[title]').hover(function() {
                var $element = $(this);
                var title = $element.attr('title');
                
                if (title) {
                    $element.attr('data-original-title', title)
                           .removeAttr('title');
                    
                    var $tooltip = $('<div class="ar-tooltip">' + title + '</div>');
                    $('body').append($tooltip);
                    
                    var elementOffset = $element.offset();
                    var elementHeight = $element.outerHeight();
                    
                    $tooltip.css({
                        position: 'absolute',
                        top: elementOffset.top + elementHeight + 5,
                        left: elementOffset.left,
                        zIndex: 9999
                    }).fadeIn(200);
                }
            }, function() {
                var $element = $(this);
                var originalTitle = $element.attr('data-original-title');
                
                if (originalTitle) {
                    $element.attr('title', originalTitle)
                           .removeAttr('data-original-title');
                }
                
                $('.ar-tooltip').fadeOut(200, function() {
                    $(this).remove();
                });
            });
        },

        /**
         * Dialog di conferma personalizzati
         */
        initConfirmDialogs: function() {
            $('[data-confirm]').on('click', function(e) {
                var message = $(this).attr('data-confirm');
                
                if (!confirm(message)) {
                    e.preventDefault();
                    return false;
                }
            });
        },

        /**
         * Mostra notice amministrative
         */
        showNotice: function(type, message) {
            var $notice = $('<div class="notice notice-' + type + ' is-dismissible">' +
                           '<p>' + message + '</p>' +
                           '<button type="button" class="notice-dismiss"></button>' +
                           '</div>');

            $('.wrap h1').after($notice);

            // Auto-dismiss dopo 5 secondi
            setTimeout(function() {
                $notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);

            // Gestione click dismiss
            $notice.find('.notice-dismiss').on('click', function() {
                $notice.fadeOut(300, function() {
                    $(this).remove();
                });
            });
        },

        /**
         * Aggiorna il contatore dei livelli
         */
        updateLevelCount: function() {
            var count = $('.levels-table tbody tr').length;
            $('.level-count').text(count);
            
            if (count === 0) {
                $('.no-levels-message').show();
                $('.levels-table').hide();
            }
        },

        /**
         * Salvataggio automatico delle impostazioni
         */
        initAutoSave: function() {
            var saveTimeout;
            
            $('.auto-save-field').on('change input', function() {
                clearTimeout(saveTimeout);
                
                saveTimeout = setTimeout(function() {
                    // Implementa qui il salvataggio automatico se necessario
                    console.log('Auto-salvataggio...');
                }, 2000);
            });
        },

        /**
         * Gestione tabs nelle impostazioni
         */
        initTabs: function() {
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
                $('.nav-tab:first').click();
            }
        }
    };

    /**
     * Utility functions
     */
    window.AreaRiservataUtils = {
        
        /**
         * Debounce function
         */
        debounce: function(func, wait, immediate) {
            var timeout;
            return function() {
                var context = this, args = arguments;
                var later = function() {
                    timeout = null;
                    if (!immediate) func.apply(context, args);
                };
                var callNow = immediate && !timeout;
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
                if (callNow) func.apply(context, args);
            };
        },

        /**
         * Sanitizza stringa per ID
         */
        sanitizeId: function(str) {
            return str.toLowerCase()
                      .replace(/[^\w\s-]/g, '')
                      .replace(/[-\s]+/g, '-')
                      .trim();
        },

        /**
         * Formatta numeri
         */
        numberFormat: function(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }
    };

    // Inizializza quando il documento è pronto
    AreaRiservataAdmin.init();

    // Espone l'oggetto globalmente per eventuali estensioni
    window.AreaRiservataAdmin = AreaRiservataAdmin;
});

/**
 * CSS per tooltip e altri elementi dinamici
 */
jQuery(document).ready(function($) {
    if (!$('#area-riservata-admin-styles').length) {
        $('head').append(`
            <style id="area-riservata-admin-styles">
                .ar-tooltip {
                    background: #333;
                    color: #fff;
                    padding: 5px 8px;
                    border-radius: 3px;
                    font-size: 12px;
                    max-width: 200px;
                    word-wrap: break-word;
                    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
                }
                
                .validation-feedback {
                    font-size: 12px;
                    margin-top: 3px;
                }
                
                .validation-feedback.valid {
                    color: #46b450;
                }
                
                .validation-feedback.invalid {
                    color: #dc3232;
                }
                
                .area-riservata-meta-box .area-riservata-level-item {
                    transition: background-color 0.2s ease;
                }
                
                .area-riservata-meta-box .area-riservata-level-item:hover {
                    background-color: #f0f0f1;
                }
                
                .levels-table .level-actions {
                    opacity: 0;
                    transition: opacity 0.2s ease;
                }
                
                .levels-table tr:hover .level-actions {
                    opacity: 1;
                }
                
                .no-levels-message {
                    text-align: center;
                    padding: 40px 20px;
                    background: #f9f9f9;
                    border: 1px dashed #ddd;
                    border-radius: 4px;
                }
            </style>
        `);
    }
});