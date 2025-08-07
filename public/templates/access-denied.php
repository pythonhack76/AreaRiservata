<?php
/**
 * Template per pagina di accesso negato
 *
 * @package AreaRiservata
 * @since 1.0.0
 */

// Impedisce l'accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

get_header(); ?>

<div class="area-riservata-access-denied-page">
    <div class="container">
        <div class="access-denied-content">
            <div class="access-denied-icon">
                <span class="dashicons dashicons-lock" aria-hidden="true"></span>
            </div>
            
            <h1 class="access-denied-title">
                <?php esc_html_e('Accesso Negato', 'area-riservata'); ?>
            </h1>
            
            <div class="access-denied-message">
                <?php echo area_riservata_get_access_denied_message(); ?>
            </div>

            <?php if (!is_user_logged_in()): ?>
                <div class="access-denied-login">
                    <h3><?php esc_html_e('Effettua il login per accedere', 'area-riservata'); ?></h3>
                    <?php 
                    wp_login_form(array(
                        'redirect' => get_permalink(),
                        'form_id' => 'area-riservata-loginform',
                        'label_username' => __('Username o Email', 'area-riservata'),
                        'label_password' => __('Password', 'area-riservata'),
                        'label_submit' => __('Accedi', 'area-riservata'),
                    )); 
                    ?>
                    
                    <p class="login-links">
                        <?php if (get_option('users_can_register')): ?>
                            <a href="<?php echo wp_registration_url(); ?>">
                                <?php esc_html_e('Registrati', 'area-riservata'); ?>
                            </a>
                            <?php echo ' | '; ?>
                        <?php endif; ?>
                        
                        <a href="<?php echo wp_lostpassword_url(); ?>">
                            <?php esc_html_e('Password dimenticata?', 'area-riservata'); ?>
                        </a>
                    </p>
                </div>
            <?php else: ?>
                <div class="access-denied-user-info">
                    <?php
                    $current_user = wp_get_current_user();
                    $user_level = area_riservata_get_user_level();
                    $level_name = $user_level ? area_riservata_get_level_name($user_level) : __('Nessuno', 'area-riservata');
                    ?>
                    
                    <p>
                        <?php 
                        printf(
                            __('Sei collegato come: %s', 'area-riservata'),
                            '<strong>' . esc_html($current_user->display_name) . '</strong>'
                        ); 
                        ?>
                    </p>
                    
                    <p>
                        <?php 
                        printf(
                            __('Il tuo livello di accesso: %s', 'area-riservata'),
                            '<strong>' . esc_html($level_name) . '</strong>'
                        ); 
                        ?>
                    </p>
                    
                    <p>
                        <?php esc_html_e('Questo contenuto richiede un livello di accesso diverso dal tuo.', 'area-riservata'); ?>
                    </p>
                    
                    <p>
                        <a href="<?php echo wp_logout_url(home_url()); ?>" class="logout-link">
                            <?php esc_html_e('Logout', 'area-riservata'); ?>
                        </a>
                    </p>
                </div>
            <?php endif; ?>

            <div class="access-denied-navigation">
                <a href="<?php echo home_url(); ?>" class="button button-primary">
                    <?php esc_html_e('← Torna alla Home', 'area-riservata'); ?>
                </a>
                
                <?php if (wp_get_referer()): ?>
                    <a href="<?php echo esc_url(wp_get_referer()); ?>" class="button button-secondary">
                        <?php esc_html_e('← Pagina precedente', 'area-riservata'); ?>
                    </a>
                <?php endif; ?>
            </div>

            <?php
            // Hook per contenuto aggiuntivo
            do_action('area_riservata_access_denied_content');
            ?>
        </div>
    </div>
</div>

<style>
.area-riservata-access-denied-page {
    padding: 60px 0;
    text-align: center;
    background: #f8f9fa;
    min-height: 60vh;
}

.area-riservata-access-denied-page .container {
    max-width: 600px;
    margin: 0 auto;
    padding: 0 20px;
}

.access-denied-content {
    background: #ffffff;
    padding: 40px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.access-denied-icon {
    margin-bottom: 20px;
}

.access-denied-icon .dashicons {
    font-size: 60px;
    width: 60px;
    height: 60px;
    color: #dc3545;
}

.access-denied-title {
    color: #343a40;
    margin-bottom: 20px;
    font-size: 2.5em;
}

.access-denied-message {
    margin: 20px 0;
    font-size: 1.1em;
    color: #6c757d;
}

.access-denied-login {
    margin: 30px 0;
    text-align: left;
    max-width: 300px;
    margin-left: auto;
    margin-right: auto;
}

.access-denied-login h3 {
    text-align: center;
    margin-bottom: 20px;
    color: #495057;
}

.access-denied-login form {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 6px;
    border: 1px solid #dee2e6;
}

.access-denied-login .login-links {
    text-align: center;
    margin-top: 15px;
    font-size: 0.9em;
}

.access-denied-login .login-links a {
    color: #007cba;
    text-decoration: none;
}

.access-denied-login .login-links a:hover {
    text-decoration: underline;
}

.access-denied-user-info {
    background: #e9ecef;
    padding: 20px;
    border-radius: 6px;
    margin: 20px 0;
    text-align: left;
}

.access-denied-user-info p {
    margin: 10px 0;
}

.logout-link {
    color: #dc3545 !important;
    text-decoration: none;
}

.logout-link:hover {
    text-decoration: underline;
}

.access-denied-navigation {
    margin-top: 30px;
}

.access-denied-navigation .button {
    display: inline-block;
    padding: 12px 24px;
    margin: 5px;
    text-decoration: none;
    border-radius: 4px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.access-denied-navigation .button-primary {
    background: #007cba;
    color: #ffffff;
    border: 1px solid #007cba;
}

.access-denied-navigation .button-primary:hover {
    background: #005a87;
    border-color: #005a87;
    color: #ffffff;
}

.access-denied-navigation .button-secondary {
    background: #ffffff;
    color: #6c757d;
    border: 1px solid #6c757d;
}

.access-denied-navigation .button-secondary:hover {
    background: #6c757d;
    color: #ffffff;
}

/* Responsività */
@media (max-width: 768px) {
    .area-riservata-access-denied-page {
        padding: 30px 0;
    }
    
    .access-denied-content {
        padding: 20px;
        margin: 0 10px;
    }
    
    .access-denied-title {
        font-size: 2em;
    }
    
    .access-denied-icon .dashicons {
        font-size: 40px;
        width: 40px;
        height: 40px;
    }
}
</style>

<?php get_footer(); ?>