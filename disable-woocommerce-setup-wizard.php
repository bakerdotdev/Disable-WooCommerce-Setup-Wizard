<?php
/**
 * Plugin Name: Disable WooCommerce Setup Wizard
 * Description: Disables WooCommerce’s setup wizard and wc-admin task list (onboarding) — cleanly and persistently.
 * Version: 1.0.0
 * Author: Josh Baker
 * License: GPL-2.0-or-later
 */

if (!defined('ABSPATH')) exit;

/** Early feature switches */
add_action('plugins_loaded', function () {
    add_filter('woocommerce_enable_setup_wizard', '__return_false', 0);
    add_filter('woocommerce_prevent_automatic_wizard_redirect', '__return_true', 0);

    add_filter('woocommerce_task_list_hidden', '__return_true', 0);
    add_filter('woocommerce_admin_features', function ($features) {
        if (!is_array($features)) return $features;
        $kill = ['onboarding','tasklist','homescreen','remote-free-extensions'];
        return array_values(array_diff($features, $kill));
    }, 0);

    // If wc-admin tries to push users to its Home screen on first load, kill that.
    if (function_exists('remove_action')) {
        remove_action('admin_init', 'wc_admin_redirect_to_home', 20);
    }
}, 0);

/** Kill activation redirect transient ASAP */
add_action('init', function () {
    delete_transient('_wc_activation_redirect');
}, 0);

/** Persist finished/onboarded state + cleanup */
add_action('admin_init', function () {
    if (!is_admin()) return;

    update_option('woocommerce_task_list_hidden', 'yes', true);

    $hidden = get_option('woocommerce_task_list_hidden_lists');
    if (!is_array($hidden)) $hidden = [];
    $targets = array_unique(array_merge($hidden, ['*','onboarding','setup','extended']));
    update_option('woocommerce_task_list_hidden_lists', $targets, true);

    if (!get_option('woocommerce_admin_install_timestamp')) {
        update_option('woocommerce_admin_install_timestamp', time(), true);
    }

    $profile = get_option('woocommerce_onboarding_profile');
    if (!is_array($profile)) $profile = [];
    if (empty($profile['completed'])) {
        $profile['completed'] = true;
        update_option('woocommerce_onboarding_profile', $profile, true);
    }

    update_option('woocommerce_allow_tracking', 'no', true);

    remove_action('admin_notices', 'woocommerce_admin_install_notice');
}, 0);

/** Helpers */
function dwsw_wcadmin_path(): string {
    $path = isset($_GET['path']) ? (string)$_GET['path'] : '';
    return strtolower(rawurldecode($path));
}
function dwsw_starts_with(string $s, string $prefix): bool {
    return strncmp($s, $prefix, strlen($prefix)) === 0;
}
function dwsw_is_classic_products_screen(): bool {
    // Classic "All Products" list table
    if (isset($_GET['post_type']) && $_GET['post_type'] === 'product' && (!isset($_GET['page']) || $_GET['page'] !== 'wc-admin')) {
        return true;
    }
    return false;
}
function dwsw_is_wcadmin_products_screen(): bool {
    if (isset($_GET['page']) && $_GET['page'] === 'wc-admin') {
        $p = dwsw_wcadmin_path();
        return ($p === '/products' || dwsw_starts_with($p, '/products/') || $p === '/catalog' || dwsw_starts_with($p, '/catalog/'));
    }
    return false;
}

/** Only block true onboarding URLs; never block Products.
 *  Also: if we've already redirected (guard param/cookie), do not redirect again.
 */
function dwsw_is_setup_request(): bool {
    if (!is_admin()) return false;

    // Bypass if we already redirected this request chain
    if (isset($_GET['dwsw']) && $_GET['dwsw'] === '1') return false;
    if (!empty($_COOKIE['dwsw_bypass']) && $_COOKIE['dwsw_bypass'] === '1') return false;

    // Always allow classic and wc-admin Products/Catalog views
    if (dwsw_is_classic_products_screen() || dwsw_is_wcadmin_products_screen()) return false;

    // Legacy wizard
    if (isset($_GET['page']) && $_GET['page'] === 'wc-setup') return true;

    // wc-admin onboarding routes we want to block
    if (isset($_GET['page']) && $_GET['page'] === 'wc-admin') {
        $p = dwsw_wcadmin_path();

        // Explicit onboarding/home/setup paths
        $block_exact = ['/onboarding','/setup-wizard','/home','/task-list','/profiler','/welcome'];
        if (in_array($p, $block_exact, true)) return true;

        // “Task” param kicks onboarding flows
        $task = isset($_GET['task']) ? sanitize_text_field((string)$_GET['task']) : '';
        if ($task) {
            $onboarding_tasks = ['payments','tax','shipping','marketing','appearance','products','purchase'];
            if (in_array($task, $onboarding_tasks, true)) return true;
        }
    }
    return false;
}

/**
 * If Woo tries to open onboarding, send them to the **classic All Products** list once,
 * tagging the URL and dropping a short-lived cookie so we never loop.
 */
add_action('admin_init', function () {
    if (dwsw_is_setup_request()) {
        // Set a 30s bypass cookie to prevent any ping-pong redirects
        setcookie('dwsw_bypass', '1', time() + 30, ADMIN_COOKIE_PATH ?: '/', COOKIE_DOMAIN ?: '', is_ssl(), true);

        // Only redirect if we're not already on the classic products page
        if (!dwsw_is_classic_products_screen()) {
            $target = admin_url('edit.php?post_type=product&dwsw=1');
            wp_safe_redirect($target);
            exit;
        }
    }
}, 0);

/**
 * Force the “All Products” menu to point at the classic list table,
 * not the wc-admin SPA, across Woo versions.
 */
add_action('admin_menu', function () {
    global $submenu;

    // Products submenu: normalize any wc-admin products links back to classic list
    if (isset($submenu['edit.php?post_type=product'])) {
        foreach ($submenu['edit.php?post_type=product'] as &$item) {
            if (isset($item[2]) && is_string($item[2]) &&
                strpos($item[2], 'admin.php?page=wc-admin') === 0 &&
                (strpos($item[2], '%2Fproducts') !== false || strpos($item[2], '%2Fcatalog') !== false)) {
                $item[2] = 'edit.php?post_type=product';
            }
        }
    }

    // WooCommerce > Products submenu sometimes mirrors the SPA routes
    if (isset($submenu['woocommerce'])) {
        foreach ($submenu['woocommerce'] as &$item) {
            if (is_array($item) && isset($item[2]) && is_string($item[2])) {
                if (strpos($item[2], 'admin.php?page=wc-admin') === 0 &&
                    (strpos($item[2], '%2Fproducts') !== false || strpos($item[2], '%2Fcatalog') !== false)) {
                    $item[2] = 'edit.php?post_type=product';
                }
            }
        }
    }
}, 100);