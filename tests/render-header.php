<?php
// Render the real PHP header with deterministic WP/Woo boundary stubs.
// This is a DOM contract fixture, not a substitute for full WordPress integration.
define('ABSPATH', __DIR__);
class Walker_Nav_Menu {
    public function start_el(&$output,$item,$depth=0,$args=null,$current_object_id=0) {
        $output .= '<li class="'.esc_attr(implode(' ',$item->classes)).'"><a class="sf-ui-pressable" href="'.esc_url($item->url).'"'.(in_array('current-menu-item',$item->classes,true)?' aria-current="page"':'').'>'.esc_html($item->title).'</a>';
    }
}
function codela_public_contact() { return getenv('FIXTURE_PUBLIC_CONTACT') === '1' ? ['phone'=>'+905551234567','whatsapp'=>'+905551234567','email'=>'hello@example.test'] : []; }
function codela_sf_ready() { return true; }
function codela_theme_settings() { return ['menu_id'=>0, 'brand'=>'CODELA'] + (getenv('FIXTURE_DOCK') === false ? [] : ['mobile_dock_enabled'=>getenv('FIXTURE_DOCK')]) + (getenv('FIXTURE_EXPERIENCE') === false ? [] : ['site_experience'=>getenv('FIXTURE_EXPERIENCE')]); }
function __( $s, ...$args ) { return $s; }
function esc_html__( $s, ...$args ) { return htmlspecialchars($s, ENT_QUOTES); }
function esc_html_e( $s, ...$args ) { echo esc_html__($s); }
function esc_attr_e( $s, ...$args ) { echo esc_html__($s); }
function esc_attr( $s ) { return esc_html__($s); }
function esc_attr__( $s, ...$args ) { return esc_attr($s); }
function sanitize_html_class( $value ) { return preg_replace('/[^A-Za-z0-9_-]/', '', (string)$value); }
function esc_html( $s ) { return esc_html__($s); }
function esc_url( $s ) { return esc_html__($s); }
function esc_url_raw( $s ) { return $s; }
function absint( $n ) { return abs((int)$n); }
function get_nav_menu_locations() { return []; }
function get_template_directory_uri() { return 'https://store.test/theme'; }
function home_url( $s ) { return 'https://store.test'.$s; }
function codela_sf_agency_contact_link(): string { return home_url('/iletisim/'); }
function wc_get_page_permalink( $s ) { return home_url('/'.$s.'/'); }
function wc_get_cart_url() { return home_url('/cart/'); }
function wc_get_checkout_url() { return home_url('/checkout/'); }
function rest_url( $s ) { return home_url('/wp-json/'.$s); }
function admin_url( $s ) { return home_url('/wp-admin/'.$s); }
function wp_interactivity_state( ...$args ) {}
function get_option( ...$args ) { return ($args[0]??'') === 'page_for_posts' ? 22 : ''; }
function get_permalink($id){return home_url('/blog/');}
function is_singular($type){return $type==='post' && getenv('FIXTURE_POST')==='1';}
function is_home(){return getenv('FIXTURE_BLOG')==='1';}
function get_bloginfo( ...$args ) { return 'CODELA'; }
function has_custom_logo() { return getenv('FIXTURE_CUSTOM_LOGO') === '1'; }
function the_custom_logo() { echo '<a class="custom-logo-link" href="https://store.test/"><img class="custom-logo" src="/logo.svg" alt="CODELA"></a>'; }
function is_product() { return getenv('FIXTURE_PRODUCT') === '1'; }
function is_checkout() { return getenv('FIXTURE_CHECKOUT') === '1'; }
function is_front_page() { return getenv('FIXTURE_CATALOG_FRONT') === '1' || getenv('FIXTURE_PAGE') !== '1' && getenv('FIXTURE_ACCOUNT') !== '1' && getenv('FIXTURE_GUEST_ACCOUNT') !== '1' && getenv('FIXTURE_PRODUCT') !== '1' && getenv('FIXTURE_POST') !== '1' && getenv('FIXTURE_BLOG') !== '1' && !getenv('FIXTURE_CATALOG'); }
function is_account_page() { return getenv('FIXTURE_ACCOUNT') === '1' || getenv('FIXTURE_GUEST_ACCOUNT') === '1'; }
function is_user_logged_in() { return getenv('FIXTURE_LOGGED_IN') === '1' || getenv('FIXTURE_ACCOUNT') === '1' && getenv('FIXTURE_GUEST_ACCOUNT') !== '1'; }
function get_privacy_policy_url() { return ''; }
function add_query_arg($args,$url,$target=null) {
 if($target!==null){$args=[$args=>$url];$url=$target;}
 $parts=parse_url($url);$query=[];parse_str($parts['query']??'',$query);
 foreach($args as $key=>$value){if($value===false)unset($query[$key]);else $query[$key]=$value;}
 $base=explode('?',explode('#',$url)[0])[0];$encoded=http_build_query($query);
 return $base.($encoded?'?'.$encoded:'').(isset($parts['fragment'])?'#'.$parts['fragment']:'');
}
function get_terms( ...$args ) { return [(object)['parent'=>0,'term_id'=>1,'name'=>'Collection','count'=>3],(object)['parent'=>1,'term_id'=>2,'name'=>'Shoes','count'=>2]]; }
function get_term_link( $term ) { return home_url('/category/'.$term->term_id.'/'); }
function is_wp_error( ...$args ) { return false; }
function add_action(...$args) {}
function add_filter(...$args) {}
function wc_get_template( $name ) {
    if ( $name !== 'myaccount/form-login.php' ) { throw new RuntimeException('Unexpected template'); }
    // Render the real theme greeting so browser checks cover its icon and typography.
    codela_sf_account_intro();
    echo '<div class="woocommerce"><form class="woocommerce-form woocommerce-form-login" method="post">'
        . '<p class="woocommerce-form-row form-row"><label for="test-login-username">Email address</label><input id="test-login-username" class="input-text" type="email" name="username"></p>'
        . '<p class="woocommerce-form-row form-row"><label for="test-login-password">Password</label><span class="password-input"><input id="test-login-password" class="input-text" type="password" name="password"></span></p>'
        . '<p class="form-row"><label class="woocommerce-form-login__rememberme"><input type="checkbox" name="rememberme">Remember me</label><button type="submit" name="login">Log in</button></p>'
        . '<p class="woocommerce-LostPassword lost_password"><a href="/account/lost-password/">Lost password?</a></p>'
        . '</form></div>';
}
require __DIR__.'/../theme/codela-storefront/inc/account.php';
if (getenv('FIXTURE_CATALOG')) { require __DIR__.'/catalog-filter-fixture.php'; }
// Simulate only the plugin navigation contract; real route permissions are tested in Codela.
function codela_workspace_links($context='site') {
    return $context==='site' && is_user_logged_in() && getenv('FIXTURE_BRAIN_ADMIN')==='1'
        ? ['brain'=>['label'=>'Codela Brain','url'=>home_url('/brain/')]] : [];
}
require __DIR__.'/../theme/codela-storefront/inc/render.php';
$header = codela_sf_header();
if ( getenv('FIXTURE_EXPERIENCE') === 'agency' ) {
    $expected_workspace = getenv('FIXTURE_LOGGED_IN') === '1' && getenv('FIXTURE_BRAIN_ADMIN') === '1';
    if ( str_contains($header, 'class="sf-workspace-link"') !== $expected_workspace ) {
        throw new RuntimeException('Workspace shortcut must reflect the shared authorization result');
    }
}
if ( getenv('FIXTURE_CUSTOM_LOGO') === '1' && getenv('FIXTURE_EXPERIENCE') !== 'agency' && is_front_page() && !is_product() && !is_checkout() ) {
    if ( !str_contains($header, 'class="custom-logo"') || str_contains($header, 'class="sf-agency-header-wordmark"') ) {
        throw new RuntimeException('Commerce header must show the custom logo without a duplicate site name');
    }
}
echo $header;

function has_nav_menu($location){return getenv('FIXTURE_MENU') === '1';}
function wp_nav_menu($args){
    $desktop = $args['menu_class'] === 'sf-desktop-menu';
    $walker = $args['walker'] ?? new Walker_Nav_Menu();
    $items = '';
    $labels = ['Mağaza','Yeni koleksiyon','Hakkımızda','İletişim','Uzun kategori başlığı örneği','Diğer ürünler','Üst kategori'];
    foreach ($labels as $i=>$label) {
        $item = (object)['ID'=>$i+1,'title'=>$label,'url'=>$i===0?'/shop/':($i===6?'/parent/':'/category/7/'),'classes'=>$i===0?['current-menu-item']:($i===6?['menu-item-has-children']:[])];
        $walker->start_el($items,$item,0,(object)$args);
        if ($i===6) {
            if($desktop)$walker->start_lvl($items,0,(object)$args);else $items.='<ul class="sub-menu">';
            $walker->start_el($items,(object)['ID'=>8,'title'=>'Alt kategori','url'=>'/nested/','classes'=>[]],1,(object)$args);
            $items.='</li></ul>';
        }
        $items.='</li>';
    }
    return '<ul id="'.$args['menu_id'].'" class="'.$args['menu_class'].'">'.$items.'</ul>';
}

function is_page(){return getenv('FIXTURE_PAGE') === '1';}
function get_queried_object_id(){return 19;}
function get_the_title($id){return $id === 24 ? 'Mağaza' : (getenv('FIXTURE_PAGE_TITLE') ?: 'Hakkımızda');}
function wc_get_page_id($name){return $name === 'shop' ? 24 : 0;}
function wc_get_account_menu_items(){return ['orders'=>'Siparişlerim','edit-address'=>'Adreslerim'];}
function WC(){return (object)['query'=>new class {
 function get_current_endpoint(){return getenv('FIXTURE_ENDPOINT') ?: '';}
 function get_endpoint_title($endpoint){return 'Sipariş detayları';}
}];}


function wc_get_account_endpoint_url($endpoint){return home_url('/myaccount/'.$endpoint.'/');}
function get_query_var($name){return $name==='edit-address'?(getenv('FIXTURE_ADDRESS')?:''):'';}
