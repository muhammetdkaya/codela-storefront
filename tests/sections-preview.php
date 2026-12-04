<?php
/** Preview assets must follow the queried autosave, never the published original. */
define( 'ABSPATH', __DIR__ );
if ( in_array( '--render=agency-info', $argv, true ) ) { ob_start(); }
class WP_Post { public function __construct( public int $ID, public string $post_content ) {} }
function add_filter( ...$args ) {}
function codela_sections_validate_root( $root ) { return true; }
function is_wp_error( $value ) { return false; }
function is_front_page() { return $GLOBALS['is_home_technology'] ?? false; }
function is_singular( $type ) { return 'page' === $type; }
function get_queried_object_id() { return 42; }
function get_queried_object() { return $GLOBALS['info_page'] ?? new WP_Post( 42, 'native-text' ); }
function get_post( $id ) { throw new RuntimeException( 'Published original must not replace preview content' ); }
function codela_sections_page_content( $post ) { if ( str_starts_with( $post->post_content, '[' ) ) { return $post->post_content; } if ( 'native-text' !== $post->post_content ) { throw new RuntimeException( 'Native text must be preserved' ); } return 'preview-layout'; }
function has_block( $name, $post ) { return 'codela/page-layout' === $name && 'preview-layout' === $post; }
function parse_blocks( $content ) {
    if ( str_starts_with( $content, '[' ) ) { return json_decode( $content, true ); }
    if ( 'preview-layout' !== $content ) { throw new RuntimeException( 'Wrong content scanned' ); }
    return [ [ 'blockName' => 'codela/page-layout', 'innerBlocks' => [
        [ 'blockName' => 'codela/section-hero', 'attrs' => [ 'data' => [ 'enabled' => true, 'items' => [ [], [] ] ] ] ],
        [ 'blockName' => 'codela/section-products', 'attrs' => [ 'data' => [ 'enabled' => true ] ] ],
    ] ] ];
}
require __DIR__ . '/../theme/codela-storefront/inc/sections.php';
$caps = codela_sf_sections_capabilities();
if ( [ 'layout' => true, 'gallery' => true, 'products' => true, 'managed' => true ] !== $caps ) { throw new RuntimeException( 'Preview must load layout, gallery and Woo assets' ); }
echo "Queried autosave drives section capabilities and preview assets.\n";


function __( $v, $domain = '' ) { return $v; }
function esc_html( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES ); }
function esc_attr( $v ) { return esc_html( $v ); }
function esc_url( $v ) { return esc_attr( $v ); }
function sanitize_html_class( $v ) { return preg_replace( '/[^a-zA-Z0-9_-]/', '', $v ); }
function codela_sf_icon( $name ) { return '<svg class="sf-icon" width="24" height="24" aria-hidden="true"></svg>'; }
require __DIR__ . '/../theme/codela-storefront/inc/ui.php';
$info = [ 'title'=>'Technology','description'=>'', 'variant'=>'grid', 'items'=>[
    [ 'enabled'=>true, 'title'=>'Toolkit','body'=>'WooCommerce tools','button_url'=>'https://wordpress.org/plugins/codela-commerce-toolkit/','button_label'=>'View plugin' ],
    [ 'enabled'=>true, 'title'=>'Storefront','body'=>'Theme' ],
] ];
$html = codela_sf_section_content( $info, 'info' );
if ( ! str_contains( $html, 'https://wordpress.org/plugins/codela-commerce-toolkit/' ) || 2 !== substr_count( $html, '<article class="sf-content-card' ) || 1 !== substr_count( $html, '<a ' ) ) { throw new RuntimeException( 'Info renders optional links and stays compatible with older card data' ); }
echo "Info cards use the existing content renderer and Button contract.\n";

function add_action( ...$args ) {}
require __DIR__ . '/../theme/codela-storefront/inc/agency.php';
$info['title'] = 'Kendi teknolojimizi geliştiriyoruz.';
$info['description'] = 'Web projelerinde yalnızca hazır araçları kullanmıyor, ihtiyaçlarımıza uygun WordPress ve WooCommerce altyapıları da geliştiriyoruz.';
$info['items'][0]['title'] = 'Codela Commerce Toolkit';
$info['items'][0]['body'] = 'WooCommerce mağazaları için ödeme, kargo ve müşteri deneyimi araçları.';
$info['items'][0]['button_label'] = 'WordPress.org’da incele';
$info['items'][1]['title'] = 'Codela Storefront';
$info['items'][1]['body'] = 'Mobil öncelikli web ve e-ticaret deneyimleri için geliştirdiğimiz WordPress teması.';
$info['items'][1]['button_label'] = 'Teknolojilerimizi keşfet';
$info['items'][1]['button_url'] = '/hakkimizda/';
$child = static fn( $type, $enabled = true ) => [ 'blockName' => 'codela/section-' . $type, 'attrs' => [ 'data' => [ 'enabled' => $enabled ] ] ];
$layout = static fn( $children ) => [ 'blockName' => 'codela/page-layout', 'innerBlocks' => $children ];
$cases = [
    [ [ $layout( [ $child('agency-studio'), $child('agency-bento'), $child('info'), $child('agency-process') ] ) ], true ],
    [ [ $layout( [ $child('agency-about'), $child('info') ] ) ], true ],
    [ [ $layout( [ $child('info') ] ) ], false ],
    [ [ $layout( [ $child('agency-studio', false), $child('info') ] ) ], false ],
    [ [ $layout( [ $child('agency-studio'), $child('info'), $child('products') ] ) ], false ],
    [ [ $layout( [ $child('agency-studio'), $child('info') ] ), [ 'blockName'=>'core/paragraph', 'innerHTML'=>'Native content' ] ], false ],
];
foreach ( $cases as $i => [ $blocks, $exclusive ] ) {
    $GLOBALS['info_page'] = new WP_Post( 42, json_encode( $blocks ) );
    if ( codela_sf_agency_exclusive_page( get_queried_object() ) !== $exclusive ) { throw new RuntimeException( 'Agency shell ownership changed in case ' . $i ); }
    $GLOBALS['is_home_technology'] = 0 === $i || $i > 1;
    $rendered = codela_sf_section_content( $info, 'info' );
    if ( str_contains( $rendered, 'sf-agency-widget--technology' ) !== ( 0 === $i ) ) { throw new RuntimeException( 'Technology variant escaped home scope' ); }
    if ( 0 === $i && ( 2 !== substr_count( $rendered, 'class="cdl-tech__art"' ) || 2 !== substr_count( $rendered, '<a ' ) || ! str_contains( $rendered, 'Daha fazlasını yapmak için.' ) || ! str_contains( $rendered, '/hakkimizda/' ) ) ) { throw new RuntimeException( 'Approved technology design or links missing' ); }
    if ( str_contains( $rendered, 'sf-agency-widget--info' ) !== $exclusive ) { throw new RuntimeException( 'Info presentation differs from its page shell in case ' . $i ); }
    if ( 0 === $i ) { $agency_info_html = $rendered; }
}
echo "Agency informational cards preserve the full shell; standalone, disabled and mixed content stay isolated.\n";
if ( in_array( '--render=agency-info', $argv, true ) ) {
    ob_end_clean();
    echo '<main><div class="codela-page-layout">' . $agency_info_html . '</div></main>';
}
