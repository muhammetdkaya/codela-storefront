<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once __DIR__ . '/inc/account-contract.php';
require_once __DIR__ . '/inc/script-modules.php';
function codela_sf_ready(): bool {
    $core = defined( 'CODELA_VERSION' ) && version_compare( CODELA_VERSION, '1.2.0', '>=' )
        && defined( 'CODELA_THEME_API_VERSION' ) && version_compare( CODELA_THEME_API_VERSION, '1.0.0', '>=' )
        && function_exists( 'wp_interactivity_state' );
    if ( ! $core ) { return false; }
    if ( defined( 'WC_VERSION' ) ) { return version_compare( WC_VERSION, '9.0', '>=' ); }
    // Standalone support requires the new plugin contract and a non-commerce profile.
    return function_exists( 'codela_account_provider' ) && function_exists( 'codela_theme_settings' )
        && 'agency' === ( codela_theme_settings()['site_experience'] ?? 'commerce' );
}
/** Guest storefront panels load account enhancements only when requested. */
function codela_sf_guest_auth_lazy_allowed(): bool {
    return ! is_user_logged_in() && ( ! codela_sf_is_account_context() );
}
add_action( 'after_setup_theme', function() {
    load_theme_textdomain( 'codela-storefront', get_template_directory() . '/languages' );
    add_theme_support( 'woocommerce' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );
    add_theme_support( 'codela-storefront', [ 'api' => '1.0.0' ] );
    add_theme_support( 'title-tag' );
    add_theme_support( 'codela-page-sections', [ 'api' => '1.0.0' ] );
    add_theme_support( 'codela-info-card-links' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'custom-logo', [ 'height' => 80, 'width' => 240, 'flex-width' => true, 'flex-height' => true ] );
    register_nav_menus( [ 'primary' => __( 'Main menu', 'codela-storefront' ) ] );
} );
// The desktop projection uses the same native menu and shared link feedback.
add_filter( 'nav_menu_link_attributes', function( $attributes, $item, $args ) {
    if ( 'sf-desktop-menu' === ( $args->menu_class ?? '' ) ) {
        $attributes['class'] = trim( ( $attributes['class'] ?? '' ) . ' sf-ui-pressable' );
    }
    return $attributes;
}, 10, 3 );
add_filter( 'nav_menu_item_id', static function( $id, $item, $args ) {
    return 'sf-desktop-menu' === ( $args->menu_class ?? '' ) ? 'sf-desktop-item-' . absint( $item->ID ) : $id;
}, 10, 3 );
add_action( 'admin_notices', function() {
    if ( current_user_can( 'manage_options' ) && ! defined( 'CODELA_PAGE_SECTIONS_VERSION' ) ) {
        echo '<div class="notice notice-warning"><p>' . esc_html__( 'Update Codela to 1.2.0+ to enable theme settings and page sections.', 'codela-storefront' ) . '</p></div>';
    }
    if ( codela_sf_ready() ) { return; }
    echo '<div class="notice notice-error"><p>' . esc_html__( 'Codela Storefront requires the current Codela Commerce Toolkit plugin with theme support and WooCommerce 9.0+. Activate or update these plugins, or switch to another theme.', 'codela-storefront' ) . '</p></div>';
} );
add_action( 'template_redirect', function() {
    if ( ! codela_sf_ready() ) {
        wp_die( esc_html__( 'The store is temporarily unavailable. Please try again later.', 'codela-storefront' ), esc_html( get_bloginfo( 'name' ) ), [ 'response' => 503 ] );
    }
}, 1 );
/**
 * Opt-in header glass material. Existing storefront, WooCommerce and theme
 * component materials are unchanged when the setting is absent or disabled.
 */
function codela_sf_glass_v2_enabled(): bool {
    if ( ! function_exists( 'codela_theme_settings' ) ) { return false; }
    $settings = codela_theme_settings();
    return is_array( $settings )
        && in_array( $settings['glass_v2_enabled'] ?? false, [ true, 1, '1', 'on' ], true );
}
require_once get_template_directory() . '/inc/presentation.php';
add_filter( 'body_class', static function( $classes ) {
    if ( 'editorial' === codela_sf_presentation( 'account' ) ) { $classes[] = 'sf-account-editorial'; }
    if ( codela_sf_glass_v2_enabled() ) {
        $classes[] = 'sf-glass-v2';
        if ( wp_style_is( 'codela-agency-materials', 'enqueued' ) ) { $classes[] = 'cdl-shared-agency'; }
    }
    $settings = function_exists( 'codela_theme_settings' ) ? codela_theme_settings() : [];
    if ( 'agency' === ( $settings['site_experience'] ?? 'commerce' ) ) { $classes[] = 'sf-site-agency'; }
    if ( 'plain' !== codela_sf_shop_style() ) { $classes[] = 'sf-style-' . codela_sf_shop_style(); }
    return $classes;
} );

/**
 * Unified stylesheet cache key. WordPress caches the theme's Version metadata
 * and every registered/enqueued CSS handle receives the same release key.
 */
function codela_sf_style_version(): string {
    static $version = null;
    if ( null === $version ) {
        $version = (string) wp_get_theme()->get( 'Version' );
        // codela.dev hotfixes must invalidate stylesheet URLs without publishing
        // a WordPress update to every Storefront installation.
        $deployment_marker = get_template_directory() . '/.codela-deploy-manifest.json';
        if ( is_file( $deployment_marker ) ) {
            $marker_hash = hash_file( 'sha256', $deployment_marker );
            if ( false !== $marker_hash ) {
                $version .= '-' . substr( $marker_hash, 0, 12 );
            }
        }
    }
    return $version;
}
/** Static, audited Codela SVGs for zero-request header transitions. */
function codela_sf_transition_icon( string $name ): string {
    static $cached = [];
    if ( ! in_array( $name, [ 'house', 'shopping-bag', 'menu', 'sliders-horizontal', 'search', 'user-round' ], true ) ) { return ''; }
    if ( isset( $cached[ $name ] ) ) { return $cached[ $name ]; }
    $file = get_template_directory() . '/assets/icons/' . $name . '.svg';
    if ( ! is_file( $file ) ) { return ''; }
    $svg = file_get_contents( $file );
    return $cached[ $name ] = is_string( $svg )
        ? str_replace( '<svg ', '<svg class="sf-icon" aria-hidden="true" focusable="false" ', $svg ) : '';
}
require_once get_template_directory() . '/inc/agency-media.php';
require_once get_template_directory() . '/inc/agency.php';
add_action( 'admin_init', static function() {
    require_once get_template_directory() . '/inc/agency-blog-import.php';
} );
require_once get_template_directory() . '/inc/agency-streaming.php';
require_once get_template_directory() . '/inc/typography.php';
require_once get_template_directory() . '/inc/render.php';
require_once get_template_directory() . '/inc/cart-shipping.php';
require_once get_template_directory() . '/inc/product-mobile-media.php';
require_once get_template_directory() . '/inc/media.php';
require_once get_template_directory() . '/inc/navigation.php';
require_once get_template_directory() . '/inc/document-continuity.php';
require_once get_template_directory() . '/inc/media-optimization.php';
require_once get_template_directory() . '/inc/product.php';
require_once get_template_directory() . '/inc/catalog.php';
require_once get_template_directory() . '/inc/search.php';
require_once get_template_directory() . '/inc/sections.php';
// Account credentials, forms and device enrollment have one maintained provider.
if ( codela_sf_commerce_available() ) {
    require_once get_template_directory() . '/inc/account.php';
    require_once get_template_directory() . '/inc/quick-login.php';
    require_once get_template_directory() . '/inc/passkeys.php';
    require_once get_template_directory() . '/inc/google-auth.php';
}
/**
 * Fixed file paths only; hash once per request. Stable module identifiers in
 * the import map let independently changed child files receive new URLs.
 */
function codela_sf_script_module_version( string $relative_file ): string {
    static $versions = [];
    if ( ! isset( $versions[ $relative_file ] ) ) {
        $path = get_template_directory() . '/assets/' . $relative_file;
        // Optional unreadable assets must not produce a fatal TypeError.
        $hash = is_file( $path ) && is_readable( $path ) ? hash_file( 'sha256', $path ) : false;
        $versions[ $relative_file ] = is_string( $hash ) ? substr( $hash, 0, 20 ) : 'missing';
    }
    return $versions[ $relative_file ];
}

add_action( 'init', function() {
    if ( ! codela_sf_ready() ) { return; }
    $asset_url = get_template_directory_uri() . '/assets/';
    // Native loops can request this during block-template rendering before wp_head.
    wp_register_style( 'codela-storefront-catalog', $asset_url . 'styles/catalog.css', [ 'codela-storefront-components' ], codela_sf_style_version() );
    // All statically imported modules are registered in dependency order.
    // Native modules only; no vendor runtime, Node or post-6.5 API is needed.
    $modules = codela_sf_script_module_graph( codela_sf_commerce_available() );
    foreach ( $modules as $id => [ $file, $deps ] ) {
        wp_register_script_module( $id, $asset_url . $file, $deps, codela_sf_script_module_version( $file ) );
    }
    // Core 6.9+ marks non-block script modules explicitly for router reuse.
    if ( codela_sf_seamless_core_supported() ) {
        wp_interactivity()->add_client_navigation_support_to_script_module( 'codela-storefront/navigation' );
    }
    register_block_type( 'codela/storefront-header', [ 'api_version' => 3, 'render_callback' => 'codela_sf_header', 'supports' => [ 'interactivity' => true, 'html' => false, 'inserter' => false ] ] );
    register_block_type( 'codela/storefront-home', [ 'api_version' => 3, 'render_callback' => 'codela_sf_home', 'supports' => [ 'html' => false, 'inserter' => false ] ] );
    register_block_type( 'codela/storefront-search', [ 'api_version' => 3, 'render_callback' => 'codela_sf_search_results', 'supports' => [ 'html' => false, 'inserter' => false ] ] );
    register_block_type( 'codela/storefront-footer', [ 'api_version' => 3, 'render_callback' => 'codela_sf_footer', 'supports' => [ 'html' => false, 'inserter' => false ] ] );
} );
/**
 * Tiny guest/customer diagnostics loader: no performance sampler, network call
 * or extra stylesheet for ordinary visitors. Only the explicitly opted-in
 * browser tab loads the existing privacy-scrubbed timing instrument.
 * A PHP-only query check would fail on cached pages and lose measurements
 * when the user navigates away from ?codela_debug=1.
 */
add_action( 'wp_head', static function() {
    if ( ! codela_sf_ready() || current_user_can( 'manage_options' ) ) { return; }
    $url = get_template_directory_uri() . '/assets/scripts/interaction-diagnostics.js?ver='
        . rawurlencode( codela_sf_script_module_version( 'scripts/interaction-diagnostics.js' ) );
    ?>
    <script id="codela-storefront-guest-performance-optin">
    (function(){
        try {
            var query = new URLSearchParams(location.search).get('codela_debug');
            if (query === '0') {
                sessionStorage.removeItem('codela-performance-debug');
                sessionStorage.removeItem('codela-performance-debug-history');
                return;
            }
            if (query !== '1' &&
                sessionStorage.getItem('codela-performance-debug') !== '1') return;
            var script = document.createElement('script');
            script.src = <?php echo wp_json_encode( $url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
            script.async = true;
            document.head.appendChild(script);
        } catch (_) {}
    }());
    </script>
    <?php
}, 2 );

/**
 * Checkout payment/thank-you endpoints must remain completely untouched.
 * Only the native checkout form document receives an inert loading preview.
 */
function codela_sf_checkout_skeleton_allowed(): bool {
    return function_exists( 'is_checkout' ) && is_checkout()
        && ! ( function_exists( 'is_wc_endpoint_url' )
            && ( is_wc_endpoint_url( 'order-pay' ) || is_wc_endpoint_url( 'order-received' ) ) );
}

/** The order received page shows its tick only for an order that stands: not for one that failed, was cancelled or still waits for its card. */
add_filter( 'body_class', static function( array $classes ): array {
    if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) { return $classes; }
    $order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
    $key   = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The order's own key, compared only.
    if ( $order && '' !== $key && hash_equals( $order->get_order_key(), $key ) && ! $order->has_status( [ 'failed', 'cancelled', 'refunded', 'pending', 'checkout-draft' ] ) ) { $classes[] = 'sf-order-taken'; }
    return $classes;
} );

/**
 * This is the SAME HTML fragment used by navigation-feedback.js. A skeleton
 * is server-rendered before the shell, without introducing a second Woo form.
 * With JS disabled no awaiting class is set and the native Woo page is shown.
 */
add_action( 'wp_body_open', static function() {
    if ( ! codela_sf_ready() ) { return; }
    $kind = function_exists( 'is_cart' ) && is_cart() ? 'cart'
        : ( codela_sf_checkout_skeleton_allowed() ? 'checkout' : '' );
    if ( ! $kind ) { return; }
    echo '<section class="sf-commerce-entry sf-commerce-entry--' . esc_attr( $kind ) . ' sf-skeleton" role="status" aria-live="polite">'
        . '<span class="sf-skeleton-status">' . esc_html__( 'Loading…', 'codela-storefront' ) . '</span>'
        . '<div class="sf-skeleton-layout" aria-hidden="true">'
        . codela_sf_commerce_skeleton_markup( $kind )
        . '</div></section>';
}, 1 );

/**
 * Critical cart first paint: avoid rendering the old Woo cart for a frame
 * before the shared Store API view has mounted. The marker is created only by
 * JavaScript, so with JS disabled native WooCommerce remains visible. A short
 * watchdog reveals native Woo if the script or API never finishes.
 *
 * wp_head priority 0 is intentionally earlier than the blocking theme CSS:
 * the initial frame has a stable loading silhouette, never a legacy CTA.
 */
add_action( 'wp_head', static function() {
    if ( ! codela_sf_ready() || ! function_exists( 'is_cart' ) || ! is_cart() ) { return; }
    ?>
    <style id="codela-cart-first-paint">
    html.sf-cart-awaiting body.woocommerce-cart .sf-cart-page .wp-block-post-content,
    html.sf-cart-awaiting body.woocommerce-cart .wp-block-post-content:has(.wc-block-cart),
    html.sf-cart-awaiting body.woocommerce-cart .wp-block-post-content:has(.woocommerce-cart-form),
    html.sf-cart-awaiting body.woocommerce-cart main > .woocommerce:has(.woocommerce-cart-form) {
        visibility:hidden!important;pointer-events:none!important;
    }
    /* Legacy pseudo silhouette only when a custom cart template omits
       wp_body_open; the real first paint uses the shared HTML fragment. */
    html.sf-cart-awaiting body.woocommerce-cart:has(.sf-commerce-entry) .sf-cart-page::before {
        display:none!important;
    }
    html.sf-cart-awaiting body.woocommerce-cart .sf-cart-page::before {
        content:"";display:block;max-width:780px;width:100%;
        height:238px;margin:2px auto 0;pointer-events:none;
        background:
            linear-gradient(#e7e7e4,#e7e7e4) left 0 top 12px/82px 82px no-repeat,
            linear-gradient(#e7e7e4,#e7e7e4) left 100px top 20px/59% 17px no-repeat,
            linear-gradient(#ebebe8,#ebebe8) left 100px top 51px/38% 16px no-repeat,
            linear-gradient(#e7e7e4,#e7e7e4) left 0 top 130px/82px 82px no-repeat,
            linear-gradient(#e7e7e4,#e7e7e4) left 100px top 138px/55% 17px no-repeat,
            linear-gradient(#ebebe8,#ebebe8) left 100px top 169px/35% 16px no-repeat;
        border-radius:14px;opacity:.82;
    }
    </style>
    <script id="codela-cart-first-paint-script">
    (function () {
        var root = document.documentElement;
        root.classList.add('sf-cart-awaiting');
        function revealNative() {
            root.classList.remove('sf-cart-awaiting');
            root.classList.add('sf-cart-fallback');
            var pending = document.querySelector('.sf-cart-page-panel:not(.is-ready)');
            if (pending) {
                pending.hidden = true;
                pending.setAttribute('aria-hidden', 'true');
            }
        }
        var timer = setTimeout(revealNative, 8000);
        window.codelaSFCartBoot = {
            ready: function () {
                clearTimeout(timer);
                root.classList.remove('sf-cart-awaiting', 'sf-cart-fallback');
            },
            fallback: function () {
                clearTimeout(timer);
                revealNative();
            }
        };
    }());
    </script>
    <?php
}, 0 );

/* Checkout uses the exact same early first-paint handshake as Cart. No legacy
 * form or gateway surface is hidden on order-pay/order-received endpoints. */
add_action( 'wp_head', static function() {
    if ( ! codela_sf_ready() || ! codela_sf_checkout_skeleton_allowed() ) { return; }
    ?>
    <style id="codela-checkout-first-paint">
    html.sf-checkout-awaiting body.woocommerce-checkout .sf-checkout-page .wp-block-post-content,
    html.sf-checkout-awaiting body.woocommerce-checkout .sf-checkout-page > .woocommerce {
        visibility:hidden!important;pointer-events:none!important;
    }
    </style>
    <script id="codela-checkout-first-paint-script">
    (function () {
        var root = document.documentElement;
        root.classList.add('sf-checkout-awaiting');
        function clear() { root.classList.remove('sf-checkout-awaiting'); }
        var timer = setTimeout(clear, 8000);
        window.codelaSFCheckoutBoot = {
            ready: function () { clearTimeout(timer); clear(); },
            fallback: function () { clearTimeout(timer); clear(); }
        };
    }());
    </script>
    <?php
}, 0 );

/** One shared opt-out for the existing non-commerce Agency script reductions. */
function codela_sf_woo_lightweight_enabled(): bool {
    $settings = codela_theme_settings();
    // Missing value preserves the existing Agency behavior on upgrade.
    return 'agency' === ( $settings['site_experience'] ?? 'commerce' )
        && in_array( $settings['woo_lightweight_enabled'] ?? true, [ true, 1, '1' ], true );
}

add_action( 'wp_enqueue_scripts', function() {
    if ( ! codela_sf_ready() ) { return; }
    $root_uri = get_template_directory_uri() . '/assets/';
    $style_version = codela_sf_style_version();
    $debug_assets = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG;
    // One blocking stylesheet in production; original handles remain native
    // dependency/inline-style anchors. Debug mode serves the editable sources.
    $shared_styles = [
        'codela-storefront-tokens' => 'styles/tokens.css',
        'codela-storefront-theme' => 'storefront.css',
        'codela-storefront-overlay' => 'styles/overlay.css',
        'codela-storefront-navigation' => 'styles/navigation.css',
        'codela-storefront-components' => 'styles/components.css',
    ];
    $dependencies = [];
    foreach ( $shared_styles as $handle => $file ) {
        $source = $debug_assets ? $root_uri . $file : ( $dependencies ? false : $root_uri . 'styles/storefront-base.css' );
        wp_register_style( $handle, $source, $dependencies, $style_version );
        wp_enqueue_style( $handle );
        $dependencies = [ $handle ];
    }
    if ( 'plain' !== codela_sf_shop_style() ) {
        wp_enqueue_style( 'codela-storefront-shop-style', $root_uri . 'styles/shop-style.css', [ 'codela-storefront-components' ], $style_version );
    }
    if ( is_home() || is_singular( 'post' ) || ( is_archive() && ! ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) ) ) {
        wp_enqueue_style( 'codela-storefront-journal', $root_uri . 'styles/journal.css', [ 'codela-storefront-components' ], $style_version );
    }
    $sections = codela_sf_sections_capabilities();
    if ( ! $sections['managed'] || $sections['products'] || is_search()
        || ( function_exists( 'is_woocommerce' ) && is_woocommerce() )
        || codela_sf_is_cart_context() || codela_sf_is_checkout_context() || codela_sf_is_account_context() ) {
        wp_enqueue_style( 'codela-storefront-catalog' );
    }
    if ( $sections['layout'] ) {
        wp_enqueue_style( 'codela-storefront-sections', $root_uri . 'styles/sections.css', [ 'codela-storefront-components' ], $style_version );
    }
    if ( $sections['gallery'] ) {
        wp_enqueue_style( 'codela-storefront-gallery' );
        wp_enqueue_script( 'codela-storefront-gallery-horizontal', $root_uri . 'scripts/gallery-horizontal.js', [], codela_sf_script_module_version( 'scripts/gallery-horizontal.js' ), true );
    }
    if ( codela_sf_commerce_available() && ( $sections['products'] || is_search() ) ) { wp_enqueue_script( 'wc-add-to-cart' ); }
    // Only known, managed Agency content without commerce blocks: preserve Woo
    // account, checkout, mixed/unknown content and all actual store documents.
    if ( codela_sf_woo_lightweight_enabled()
        && $sections['managed'] && ! $sections['products'] && ! is_search()
        && ! codela_sf_is_cart_context() && ! codela_sf_is_checkout_context() && ! codela_sf_is_account_context()
        && ! ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) ) {
        wp_dequeue_script( 'wc-cart-fragments' );
        wp_dequeue_script( 'wc-add-to-cart' );
    }
    $continuity_allowed = codela_sf_document_continuity_allowed();
    if ( codela_sf_commerce_available() && $continuity_allowed ) {
        $permalinks = wc_get_permalink_structure();
        $account_items = wc_get_account_menu_items();
        wp_enqueue_style( 'codela-storefront-document-continuity', $root_uri . ( $debug_assets ? 'styles/document-continuity.css' : 'styles/document-navigation.css' ), [ 'codela-storefront-components' ], $style_version );
        wp_register_style( 'codela-storefront-navigation-feedback', $debug_assets ? $root_uri . 'styles/navigation-feedback.css' : false, [ 'codela-storefront-document-continuity' ], $style_version );
        wp_enqueue_style( 'codela-storefront-navigation-feedback' );
        $feedback_file = $debug_assets ? 'scripts/navigation-feedback.js' : 'scripts/document-navigation.js';
        wp_enqueue_script( 'codela-storefront-navigation-feedback', $root_uri . $feedback_file, [], codela_sf_script_module_version( $feedback_file ), false );
        // Managed public Agency home can defer the browsing bundle; its
        // entry overlay is already inline and Agency snapshots are not needed.
        // All commerce/account and other documents keep the original strategy.
        $agency_first_paint = codela_sf_agency_first_paint_assets();
        if ( $agency_first_paint ) {
            wp_script_add_data( 'codela-storefront-navigation-feedback', 'strategy', 'defer' );
        }
        wp_register_script( 'codela-storefront-document-continuity', $debug_assets ? $root_uri . 'scripts/document-continuity.js' : false, [ 'codela-storefront-navigation-feedback' ], codela_sf_script_module_version( 'scripts/document-continuity.js' ), false );
        wp_enqueue_script( 'codela-storefront-document-continuity' );
        if ( $agency_first_paint ) {
            wp_script_add_data( 'codela-storefront-document-continuity', 'strategy', 'defer' );
        }
        wp_add_inline_script( 'codela-storefront-navigation-feedback', 'window.codelaSFDocument=' . wp_json_encode( [
            'home' => home_url( '/' ),
            'agencyRoutes' => function_exists( 'codela_sf_agency_navigation_routes' ) ? codela_sf_agency_navigation_routes() : [],
            'shop' => codela_sf_shop_url(),
            // Use the store's configured permalink bases, including translated slugs.
            'productBase' => home_url( '/' . trim( explode( '%', $permalinks['product_rewrite_slug'] )[0], '/' ) . '/' ),
            'catalogBases' => [ home_url( '/' . $permalinks['category_rewrite_slug'] . '/' ), home_url( '/' . $permalinks['tag_rewrite_slug'] . '/' ) ],
            'account' => codela_sf_account_url(),
            'cart' => codela_sf_cart_url(),
            'checkout' => codela_sf_checkout_url(),
            'commerceSkeletons' => [
                'cart' => codela_sf_commerce_skeleton_markup( 'cart' ),
                'checkout' => codela_sf_commerce_skeleton_markup( 'checkout' ),
            ],
            'cartLabel' => __( 'Cart', 'codela-storefront' ),
            'checkoutLabel' => __( 'Checkout', 'woocommerce' ),
            'loading' => __( 'Loading…', 'codela-storefront' ),
            // Static target layout only: no price, product ID, form or cart action.
            'purchasePreview' => codela_sf_navigation_purchase_preview(),
            'accountLabel' => __( 'My account', 'codela-storefront' ),
            // Trusted bundled SVG is available before the navigation response or icon request.
            'backIcon' => str_replace( [ '<svg ', 'width="56"', 'height="56"' ], [ '<svg class="sf-icon" aria-hidden="true" focusable="false" ', 'width="24"', 'height="24"' ], file_get_contents( __DIR__ . '/assets/icons/chevron-left.svg' ) ),
            // Header icons are real, preloaded SVG markup. Only the page BODY
            // uses skeleton; destination header paints immediately on click.
            'brandMarkup' => has_custom_logo() ? get_custom_logo() : '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span>',
            'homeIcon' => codela_sf_transition_icon( 'house' ),
            'cartIcon' => codela_sf_transition_icon( 'shopping-bag' ),
            'menuIcon' => codela_sf_transition_icon( 'menu' ),
            'filterIcon' => codela_sf_transition_icon( 'sliders-horizontal' ),
            'searchIcon' => codela_sf_transition_icon( 'search' ),
            'accountIcon' => codela_sf_transition_icon( 'user-round' ),
            'shopLabel' => __( 'Shop', 'woocommerce' ),
            'accountParents' => [
                [ 'url' => wc_get_account_endpoint_url( 'view-order' ), 'back' => wc_get_account_endpoint_url( 'orders' ), 'label' => $account_items['orders'] ?? __( 'My account', 'codela-storefront' ) ],
                [ 'url' => wc_get_account_endpoint_url( 'edit-address' ), 'back' => wc_get_account_endpoint_url( 'edit-address' ), 'label' => $account_items['edit-address'] ?? __( 'My account', 'codela-storefront' ), 'childOnly' => true ],
            ],
            'excluded' => [ codela_sf_cart_url(), codela_sf_checkout_url(), wc_get_account_endpoint_url( 'customer-logout' ) ],
        ] ) . ';', 'before' );
    }
    // Cart and Checkout must preserve native Woo navigation and forms, but
    // loading feedback must begin at the TAP, not in the destination document.
    // Their lightweight click bridge shares the existing feedback renderer;
    // it never initializes Core Router or intercepts a payment POST.
    if ( ( function_exists( 'is_cart' ) && is_cart() || codela_sf_checkout_skeleton_allowed() )
        && ! $continuity_allowed ) {
        wp_enqueue_style( 'codela-storefront-commerce-navigation-feedback',
            $root_uri . 'styles/navigation-feedback.css', [ 'codela-storefront-components' ], $style_version );
        wp_enqueue_script( 'codela-storefront-commerce-navigation-feedback',
            $root_uri . 'scripts/navigation-feedback.js', [], codela_sf_script_module_version( 'scripts/navigation-feedback.js' ), false );
        wp_add_inline_script( 'codela-storefront-commerce-navigation-feedback', 'window.codelaSFDocument=' . wp_json_encode( [
            'home' => home_url( '/' ),
            'account' => codela_sf_account_url(),
            'cart' => codela_sf_cart_url(),
            'checkout' => codela_sf_checkout_url(),
            'commerceSkeletons' => [
                'cart' => codela_sf_commerce_skeleton_markup( 'cart' ),
                'checkout' => codela_sf_commerce_skeleton_markup( 'checkout' ),
            ],
            'cartLabel' => __( 'Cart', 'codela-storefront' ),
            'checkoutLabel' => __( 'Checkout', 'woocommerce' ),
            'loading' => __( 'Loading…', 'codela-storefront' ),
            'backIcon' => codela_sf_transition_icon( 'chevron-left' ),
            'menuIcon' => codela_sf_transition_icon( 'menu' ),
            'homeIcon' => codela_sf_transition_icon( 'house' ),
            'cartIcon' => codela_sf_transition_icon( 'shopping-bag' ),
            'accountIcon' => codela_sf_transition_icon( 'user-round' ),
            'brandMarkup' => has_custom_logo() ? get_custom_logo() : '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span>',
        ] ) . ';', 'before' );
        wp_enqueue_script( 'codela-storefront-commerce-links', $root_uri . 'scripts/commerce-links.js',
            [ 'codela-storefront-commerce-navigation-feedback' ], codela_sf_script_module_version( 'scripts/commerce-links.js' ), false );
    }
    if ( function_exists( 'is_product' ) && is_product() ) {
        wp_enqueue_style( 'codela-storefront-gallery' );
        // Product-only layout; WooCommerce gallery, variations and cart stay native.
        wp_enqueue_style( 'codela-storefront-product', $root_uri . 'styles/product.css', [ 'codela-storefront-components', 'codela-storefront-gallery' ], $style_version );
        wp_enqueue_script( 'codela-storefront-product-information', $root_uri . 'scripts/product-information.js', [], codela_sf_script_module_version( 'scripts/product-information.js' ), true );
        // The adapter removes the prepaint state after mounting; the head bootstrap owns failure fallback.
        // Reuse Woo's PhotoSwipe; preserve native responsive photo loading.
        wp_enqueue_script( 'codela-storefront-gallery-defer', $root_uri . 'scripts/gallery-defer.js', [ 'wc-single-product', 'photoswipe-ui-default' ], $style_version, true );
    }
    if ( function_exists( 'is_cart' ) && is_cart() || codela_sf_checkout_skeleton_allowed() ) {
        // Source pages bundle the same CSS with navigation feedback; commerce
        // documents load only this tiny shape stylesheet, not router scripts.
        wp_enqueue_style( 'codela-storefront-commerce-skeleton', $root_uri . 'styles/commerce-skeleton.css', [ 'codela-storefront-components' ], $style_version );
    }
    if ( function_exists( 'is_cart' ) && is_cart() ) {
        // Native Woo Cart Block or classic shortcode remains fully authoritative.
        // Only the assigned Cart page receives popup-matched presentation.
        wp_enqueue_style( 'codela-storefront-cart-page', $root_uri . 'styles/cart-page.css', [ 'codela-storefront-components' ], $style_version );
    }
    if ( function_exists( 'is_checkout' ) && is_checkout() ) {
        // Native Woo keeps the only checkout form, AJAX, coupon and gateway.
        wp_enqueue_style( 'codela-storefront-checkout', $root_uri . 'styles/checkout.css', [ 'codela-storefront-components' ], $style_version );
        wp_enqueue_script( 'codela-storefront-checkout-steps', $root_uri . 'scripts/checkout-steps.js', [ 'jquery' ], codela_sf_script_module_version( 'scripts/checkout-steps.js' ), true );
        wp_add_inline_script( 'codela-storefront-checkout-steps', 'window.codelaSFCheckoutSteps=' . wp_json_encode( [
            'details' => __( 'Customer details', 'codela-storefront' ),
            'delivery' => __( 'Delivery preferences', 'codela-storefront' ),
            'orderNote' => __( 'Order note', 'codela-storefront' ),
            'payment' => __( 'Payment', 'codela-storefront' ),
            'steps' => __( 'Checkout progress', 'codela-storefront' ),
            'step' => __( 'Step', 'codela-storefront' ),
            'back' => __( 'Previous step', 'codela-storefront' ),
            'continue' => __( 'Continue', 'codela-storefront' ),
            'toPayment' => __( 'Continue to payment', 'codela-storefront' ),
            'next' => __( 'Checkout action', 'codela-storefront' ),
            'total' => __( 'Total', 'woocommerce' ),
            'estimated' => __( 'Estimated total', 'codela-storefront' ),
            'required' => __( 'Please complete the required fields before continuing.', 'codela-storefront' ),
            'coupon' => __( 'Add discount code', 'codela-storefront' ),
            'couponHint' => __( 'Have a code? Apply it here.', 'codela-storefront' ),
            'couponField' => __( 'Discount code', 'codela-storefront' ),
            'privacyUrl' => function_exists( 'get_privacy_policy_url' ) ? esc_url_raw( (string) get_privacy_policy_url() ) : '',
        ] + codela_sf_basket_kind() ) . ';', 'before' );
    }
    if ( codela_sf_is_account_context() ) {
        wp_enqueue_style( 'codela-storefront-account', $root_uri . 'styles/account.css', [ 'codela-storefront-components' ], $style_version );
        if ( is_user_logged_in() ) {
            wp_enqueue_script( 'codela-storefront-account-notice', $root_uri . 'scripts/account-notice.js', [], codela_sf_script_module_version( 'scripts/account-notice.js' ), true );
        }
    }
    if ( codela_sf_commerce_available() && ! is_user_logged_in() ) {
        if ( codela_sf_guest_auth_lazy_allowed() ) {
            // The Woo login form is present in the inert, hidden panel, but its
            // 3 feature styles and 4 scripts need not delay a guest's first paint.
            // The tiny bridge loads them in their original dependency order on
            // account intent; /my-account/ retains the eager, native fallback.
            $asset = static function( string $path, string $version ) use ( $root_uri ): string {
                return add_query_arg( 'ver', $version, $root_uri . $path );
            };
            wp_enqueue_script( 'codela-storefront-auth-loader',
                $root_uri . 'scripts/auth-loader.js', [], codela_sf_script_module_version( 'scripts/auth-loader.js' ), true );
            wp_localize_script( 'codela-storefront-auth-loader', 'CodelaSFAuthLoader', [
                'styles' => [
                    $asset( 'styles/account-overlay.css', $style_version ),
                    $asset( 'styles/auth-smart.css', codela_sf_script_module_version( 'styles/auth-smart.css' ) ),
                    $asset( 'styles/quick-login.css', $style_version ),
                    // Only Standard Agency uses the legacy dark Account overlay.
                    ...( 'agency' === ( codela_theme_settings()['site_experience'] ?? 'commerce' )
                        && 'standard' === codela_sf_presentation( 'account' )
                        ? [ $asset( 'styles/agency-auth.css', $style_version ) ] : [] ),
                    // The editorial skin follows existing lazy native auth CSS.
                    ...( 'editorial' === codela_sf_presentation( 'account' )
                        ? [ $asset( 'styles/editorial-account.css', $style_version ) ] : [] ),
                ],
                'scripts' => [
                    $asset( 'scripts/auth.js', $style_version ),
                    $asset( 'scripts/auth-smart.js', codela_sf_script_module_version( 'scripts/auth-smart.js' ) ),
                    $asset( 'scripts/quick-login.js', codela_sf_script_module_version( 'scripts/quick-login.js' ) ),
                    $asset( 'scripts/passkeys.js', codela_sf_script_module_version( 'scripts/passkeys.js' ) ),
                ],
                'account' => codela_sf_account_url(),
                'loading' => __( 'Loading…', 'codela-storefront' ),
                'fallback' => __( 'Open my account', 'codela-storefront' ),
            ] );
        } else {
            // Direct Account loads must preserve the old ready-before-first-paint
            // behavior, native Woo registration and all remembered PIN/passkeys.
            wp_enqueue_script( 'codela-storefront-auth', $root_uri . 'scripts/auth.js', [], $style_version, true );
            wp_enqueue_style( 'codela-storefront-auth-smart', $root_uri . 'styles/auth-smart.css',
                [ 'codela-storefront-account' ],
                codela_sf_script_module_version( 'styles/auth-smart.css' ) );
            wp_enqueue_script( 'codela-storefront-auth-smart', $root_uri . 'scripts/auth-smart.js',
                [ 'codela-storefront-auth' ], codela_sf_script_module_version( 'scripts/auth-smart.js' ), true );
        }
    }
    // Every Account document, including after ?loggedout=true, uses the same
    // four-tab store shell and working menu/cart/search module as the shop.
    // WooCommerce still owns its native guest login form and auth processing.
    wp_enqueue_script_module( 'codela-storefront' );
    // Administrator-only, explicit opt-in performance recorder. The small
    // bootstrap is inert unless ?codela_debug=1 has enabled this tab's session.
    // No public visitor receives the asset, and reports never leave the device.
    if ( function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) {
        wp_enqueue_script(
            'codela-storefront-interaction-diagnostics',
            $root_uri . 'scripts/interaction-diagnostics.js',
            [], codela_sf_script_module_version( 'scripts/interaction-diagnostics.js' ), false
        );
    }
    // Header, dock and soft controls use Codela's native UI Kit.
    // Do not mount decorative framework layers during guest menu transitions.
    if ( codela_sf_seamless_allowed() ) {
        wp_enqueue_script_module( 'codela-storefront/navigation' );
    }
    if ( function_exists( 'codela_storefront_design_enqueue' ) ) { codela_storefront_design_enqueue( 'codela-storefront-theme' ); }
    $accent = class_exists( '\Codela\Includes\StoreAppearance' ) ? \Codela\Includes\StoreAppearance::get_accent_color() : '#720eec';
    wp_add_inline_style( 'codela-storefront-theme', ':root{--sf-accent:' . $accent . ';}' );
} );




/**
 * The plugin's Advanced Checkout stylesheet is only needed on checkout and
 * account pages. Dequeue the known plugin handle from catalog/product pages;
 * do not remove WooCommerce base styles or alter any checkout JS.
 */
add_action( 'wp_print_styles', function() {
    if ( ( function_exists( 'is_checkout' ) && is_checkout() )
        || ( codela_sf_is_account_context() ) ) {
        return;
    }
    wp_dequeue_style( 'codela-checkout-pro' );
}, 100 );


/**
 * Glass V2 is opt-in. Its tiny overlay stylesheet runs after the existing
 * production bundle, keeping shared tokens and commerce UI untouched.
 */
add_action( 'wp_enqueue_scripts', static function() {
    if ( ! codela_sf_ready() || ! codela_sf_glass_v2_enabled() ) { return; }
    wp_enqueue_style(
        'codela-storefront-glass-v2',
        get_template_directory_uri() . '/assets/styles/glass-v2.css',
        [ 'codela-storefront-components' ],
        codela_sf_style_version()
    );
    // Shared Agency shell material must exist on all editorial routes, even
    // when a new page, post, archive or error template has no Agency widget.
    // Keep the heavier content CSS conditional and preserve native commerce.
    if ( function_exists( 'codela_sf_agency_asset_flags' ) ) {
        $agency_flags = codela_sf_agency_asset_flags();
        $settings = codela_theme_settings();
        $agency_content = ! empty( $agency_flags['pattern'] ) || ! empty( $agency_flags['widgets'] );
        if ( codela_sf_uses_agency_header( $settings ) || $agency_content ) {
            $dependencies = [ 'codela-storefront-glass-v2' ];
            if ( wp_style_is( 'codela-storefront-agency', 'enqueued' ) ) { $dependencies[] = 'codela-storefront-agency'; }
            wp_enqueue_style(
                'codela-storefront-agency-glass',
                get_template_directory_uri() . '/assets/styles/agency-glass.css',
                $dependencies,
                codela_sf_style_version()
            );
            if ( function_exists( 'codela_agency_materials_enqueue' ) ) {
                codela_agency_materials_enqueue( [ 'codela-storefront-agency-glass' ] );
            }
        }
    }
}, 100 );

/** Remove only the general Woo frontend script on verified, non-commerce Agency pages.
 * WordPress may still load it as a dependency of another active plugin.
 * Never deregister Woo or remove jQuery, account, checkout or store styles.
 */
add_action( 'wp_enqueue_scripts', static function() {
    if ( ! codela_sf_ready() || ! codela_sf_woo_lightweight_enabled() || ! is_singular( 'page' )
        || is_search() || codela_sf_is_cart_context() || codela_sf_is_checkout_context() || codela_sf_is_account_context()
        || ( function_exists( 'is_woocommerce' ) && is_woocommerce() )
        || is_preview() ) { return; }
    $caps = codela_sf_sections_capabilities();
    $flags = codela_sf_agency_asset_flags();
    if ( ! $caps['managed'] || $caps['products'] || ! $flags['widgets'] ) { return; }
    wp_dequeue_script( 'woocommerce' );
    wp_dequeue_script( 'wc-cart-fragments' );
    wp_dequeue_script( 'wc-add-to-cart' );
}, 110 );

/** Enqueue only the selected optional skins, after the production base bundle.
 * Standalone /my-account/ uses its existing eager security/ready-state gate.
 * All other guest pages lazy-load Account CSS on actual account intent. */
add_action( 'wp_enqueue_scripts', static function() {
    if ( ! codela_sf_ready() ) { return; }
    $uri = get_template_directory_uri() . '/assets/styles/';
    if ( 'editorial' === codela_sf_presentation( 'menu' ) ) {
        wp_enqueue_style( 'codela-storefront-editorial-menu', $uri . 'editorial-menu.css',
            [ 'codela-storefront-components' ], codela_sf_style_version() );
    }
    if ( 'editorial' === codela_sf_presentation( 'account' ) ) {
        wp_enqueue_style( 'codela-storefront-editorial-account-shell', $uri . 'editorial-account-shell.css',
            [ 'codela-storefront-components' ], codela_sf_style_version() );
    }
    if ( 'editorial' === codela_sf_presentation( 'account' )
        && codela_sf_is_account_context() && ! is_user_logged_in() ) {
        wp_enqueue_style( 'codela-storefront-editorial-account', $uri . 'editorial-account.css',
            [ 'codela-storefront-account' ], codela_sf_style_version() );
    }
}, 95 );

// Expose the core menu manager even though this block theme uses a fixed shell.
add_action( 'admin_menu', static function() {
    add_submenu_page( 'themes.php', __( 'Menus', 'default' ), __( 'Menus', 'default' ), 'edit_theme_options', 'nav-menus.php' );
} );


// Use the plugin's existing Theme appearance mode. WooCommerce and Codela
// endpoint modules keep their data/hooks; the optional standalone account
// layout, CSS and fullscreen/navigation script never start on this theme.
add_filter( 'codela_store_appearance_surface_mode', static function( $mode, $surface ) {
    return 'account' === $surface ? 'theme' : $mode;
}, 10, 2 );


/**
 * Thumbnail alongside each product in Woo's classic order-review template.
 * The hook runs during AJAX fragment updates too; the Cart and Blocks paths
 * keep their own rendering, validation and item meta.
 */
add_filter( 'woocommerce_cart_item_name', static function ( $name, $item ) {
    if ( ! did_action( 'woocommerce_review_order_before_cart_contents' ) ) { return $name; }
    $product = $item['data'] ?? null;
    if ( ! $product instanceof WC_Product ) { return $name; }
    $thumbnail = $product->get_image( 'woocommerce_thumbnail', [
        'class' => 'sf-checkout-product-image',
        'loading' => 'lazy',
        'decoding' => 'async',
    ] );
    return '<span class="sf-checkout-product-main">' . $thumbnail
        . '<span class="sf-checkout-product-label">' . $name . '</span></span>';
}, 30, 2 );
