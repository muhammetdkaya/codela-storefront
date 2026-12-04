<?php
/** Preview assets must follow the queried autosave, never the published original. */
define( 'ABSPATH', __DIR__ );
if ( in_array( '--render=agency-info', $argv, true ) ) { ob_start(); }
class WP_Post { public function __construct( public int $ID, public string $post_content ) {} }
function add_filter( ...$args ) {}
function codela_sections_validate_root( $root ) { return true; }
function is_wp_error( $value ) { return false; }
function is_front_page() { return false; }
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
    $data = $info;
    if ( 1 === $i ) {
        $data['title'] = 'Geliştirdiğimiz teknolojiler';
        $data['description'] = 'WordPress ve WooCommerce için geliştirdiğimiz açık kaynaklı ürünler, tasarım ve yazılım deneyimimizi birlikte gösteriyor.';
        $data['items'][1]['button_label'] = 'Kaynak kodu incele';
        $data['items'][1]['button_url'] = 'https://github.com/muhammetdkaya/codela-storefront';
    }
    $rendered = codela_sf_section_content( $data, 'info' );
    if ( str_contains( $rendered, 'sf-agency-widget--technology' ) !== $exclusive ) { throw new RuntimeException( 'Technology variant must be shared by both Agency pages only' ); }
    if ( $exclusive && ( 2 !== substr_count( $rendered, 'class="cdl-tech__art"' ) || 1 !== substr_count( $rendered, '<a ' ) || 1 !== substr_count( $rendered, 'class="cdl-tech__arrow"' ) || ! str_contains( $rendered, 'https://wordpress.org/plugins/codela-commerce-toolkit/' ) || str_contains( $rendered, '/hakkimizda/' ) || str_contains( $rendered, 'github.com/muhammetdkaya/codela-storefront' ) || ! str_contains( $rendered, '<div class="cdl-tech__tile">' ) ) ) { throw new RuntimeException( 'Both pages need two illustrations, a linked plugin and a non-interactive Storefront' ); }
    if ( 0 === $i && ! str_contains( $rendered, 'Daha fazlasını yapmak için.' ) ) { throw new RuntimeException( 'Approved home heading missing' ); }
    if ( 1 === $i && ! str_contains( $rendered, 'Geliştirdiğimiz teknolojiler' ) ) { throw new RuntimeException( 'About content must remain editor-owned' ); }
    if ( str_contains( $rendered, 'sf-agency-widget--info' ) !== $exclusive ) { throw new RuntimeException( 'Info presentation differs from its page shell in case ' . $i ); }
    if ( 0 === $i ) { $agency_info_html = $rendered; }
}
$GLOBALS['info_page'] = new WP_Post( 42, json_encode( $cases[1][0] ) );
$custom = $info;
$custom['items'][1]['button_url'] = '/storefront/';
$custom['items'][1]['button_label'] = 'Temayı incele';
if ( ! str_contains( codela_sf_section_content( $custom, 'info' ), 'href="/storefront/"' ) ) { throw new RuntimeException( 'A future editor-configured product URL must remain possible' ); }
$generic = $info;
$generic['items'][1]['title'] = 'Other product';
if ( str_contains( codela_sf_section_content( $generic, 'info' ), 'sf-agency-widget--technology' ) ) { throw new RuntimeException( 'Unrelated information cards must retain their renderer' ); }
echo "Agency technology cards share one renderer, preserve their content and omit obsolete links; unrelated information remains isolated.\n";
if ( in_array( '--render=agency-info', $argv, true ) ) {
    ob_end_clean();
    echo '<main><div class="codela-page-layout">' . $agency_info_html . '</div></main>';
}
