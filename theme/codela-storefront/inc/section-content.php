<?php
/** Content sections reuse the shared attachment, heading and Button contracts. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
function codela_sf_section_content( array $data, string $type, bool $first_section = false ): string {
    $agency = 'info' === $type && function_exists( 'get_queried_object' )
        && function_exists( 'codela_sf_agency_exclusive_page' )
        && get_queried_object() instanceof WP_Post
        && codela_sf_agency_exclusive_page( get_queried_object() );
    if ( $agency ) {
        $technology = codela_sf_agency_technology( $data );
        if ( '' !== $technology ) { return $technology; }
    }
    $body = '';
    if ( 'contact' === $type ) {
        $rows = codela_sections_contact_rows( $data );
        $body = $rows ? '<dl class="codela-contact-list">' . implode( '', $rows ) . '</dl>' : '';
        if ( $data['directions_url'] ) { $body .= codela_sf_ui_primary_link( $data['directions_url'], __( 'Yol tarifi al', 'codela-storefront' ) ); }
    } else {
        foreach ( $data['items'] as $item ) {
            if ( ! $item['enabled'] || ! $item['title'] && ! $item['body'] ) { continue; }
            $image = 'story' === $type ? codela_sf_section_image( $item, $first_section && '' === $body, '(max-width:700px) 100vw, 50vw' ) : '';
            $body .= '<article class="sf-content-card' . ( $image ? ' has-image' : '' ) . '">' . $image . '<div class="sf-content-copy">';
            $body .= ( $item['title'] ? '<h3>' . esc_html( $item['title'] ) . '</h3>' : '' ) . ( $item['body'] ? '<p>' . esc_html( $item['body'] ) . '</p>' : '' );
            if ( in_array( $type, [ 'story', 'info' ], true ) && ! empty( $item['button_url'] ) && ! empty( $item['button_label'] ) ) { $body .= codela_sf_ui_primary_link( $item['button_url'], $item['button_label'] ); }
            $body .= '</div></article>';
        }
        if ( $body ) { $body = '<div class="sf-content-cards">' . $body . '</div>'; }
    }
    if ( ! $body ) { return ''; }
    $content = codela_sf_section_heading( $data ) . $body;
    if ( $agency ) { $content = '<div class="sf-section-inner">' . $content . '</div>'; }
    $section = '<section class="sf-section sf-section--' . esc_attr( $type ) . ' sf-content--' . esc_attr( $data['variant'] ) . '">' . $content . '</section>';
    return $agency ? '<div class="sf-agency-widget sf-agency-widget--info">' . $section . '</div>' : $section;
}

/** Shared product vitrine for Agency pages; unrelated editor-owned info sections keep their renderer. */
function codela_sf_agency_technology( array $data ): string {
    $items = array_values( array_filter( $data['items'], static fn( $item ) => ! empty( $item['enabled'] ) && ( ! empty( $item['title'] ) || ! empty( $item['body'] ) ) ) );
    $names = [ 'Codela Commerce Toolkit' => 'toolkit', 'Codela Storefront' => 'storefront' ];
    if ( 2 !== count( $items ) || array_diff( array_keys( $names ), array_column( $items, 'title' ) ) ) { return ''; }
    $title = $data['title'] ?? '';
    $description = $data['description'] ?? '';
    $heading = 'Kendi teknolojimizi geliştiriyoruz.' === $title
        ? esc_html( __( 'Kendi teknolojimiz.', 'codela-storefront' ) ) . '<br><span>' . esc_html( __( 'Daha fazlasını yapmak için.', 'codela-storefront' ) ) . '</span>'
        : esc_html( $title );
    if ( 'Web projelerinde yalnızca hazır araçları kullanmıyor, ihtiyaçlarımıza uygun WordPress ve WooCommerce altyapıları da geliştiriyoruz.' === $description ) {
        $description = __( 'WordPress ve WooCommerce için kendi araçlarımızı geliştiriyor, projelerimize uyarlıyoruz.', 'codela-storefront' );
    }
    $html = '<div class="sf-agency-widget sf-agency-widget--info sf-agency-widget--technology"><section class="sf-section sf-section--info sf-content--grid"><div class="sf-section-inner">';
    $html .= '<p class="cdl-tech__eyebrow"><span aria-hidden="true"></span>' . esc_html( __( 'Teknolojilerimiz', 'codela-storefront' ) ) . '</p>';
    if ( $heading ) { $html .= '<h2>' . $heading . '</h2>'; }
    if ( $description ) { $html .= '<p class="sf-section-description">' . esc_html( $description ) . '</p>'; }
    $html .= '<div class="sf-content-cards">';
    foreach ( $items as $item ) {
        $kind = $names[ $item['title'] ];
        $toolkit = 'toolkit' === $kind;
        $label = $toolkit ? __( 'WordPress eklentisi', 'codela-storefront' ) : __( 'WordPress teması', 'codela-storefront' );
        $name = $toolkit ? 'Commerce<br>Toolkit' : 'Storefront';
        $copy = $item['body'] ?? '';
        if ( 'WooCommerce mağazaları için ödeme, kargo ve müşteri deneyimi araçları.' === $copy ) { $copy = __( 'Ödeme, kargo ve müşteri deneyimi araçları.', 'codela-storefront' ); }
        if ( 'Mobil öncelikli web ve e-ticaret deneyimleri için geliştirdiğimiz WordPress teması.' === $copy ) { $copy = __( 'Mobil öncelikli web ve e-ticaret deneyimi.', 'codela-storefront' ); }
        // Storefront has no dedicated product page. Never render the old
        // portfolio navigation as a product CTA; keep an explicitly configured
        // future product destination possible without rewriting stored content.
        $button_label = $item['button_label'] ?? '';
        $url = esc_url( $item['button_url'] ?? '' );
        $legacy_label = in_array( $button_label, [ 'Teknolojilerimizi keşfet', 'Kaynak kodu incele' ], true );
        $path = trim( (string) parse_url( html_entity_decode( $url, ENT_QUOTES ), PHP_URL_PATH ), '/' );
        $legacy_url = 'hakkimizda' === basename( $path )
            || 'https://github.com/muhammetdkaya/codela-storefront' === rtrim( $url, '/' );
        $link = $url && $button_label && ( $toolkit || ( ! $legacy_label && ! $legacy_url ) );
        $html .= '<article class="sf-content-card cdl-tech__card">';
        $html .= $link ? '<a class="cdl-tech__tile" href="' . $url . '" aria-label="' . esc_attr( $item['title'] . ' — ' . $item['button_label'] ) . '">' : '<div class="cdl-tech__tile">';
        $html .= '<p class="cdl-tech__kind">' . esc_html( $label ) . '</p>' . codela_sf_agency_technology_art( $toolkit );
        $html .= '<div class="cdl-tech__copy"><h3>' . $name . '</h3><p>' . esc_html( $copy ) . '</p></div>';
        if ( $link ) { $html .= '<span class="cdl-tech__arrow" aria-hidden="true">' . ( $toolkit ? '↗' : '→' ) . '</span>'; }
        $html .= ( $link ? '</a>' : '</div>' ) . '</article>';
    }
    return $html . '</div><p class="cdl-tech__foot">' . esc_html( __( 'Codela tarafından tasarlandı ve geliştirildi.', 'codela-storefront' ) ) . '</p></div></section></div>';
}

/** Small inline decorative illustrations, no images, script or runtime dependencies. */
function codela_sf_agency_technology_art( bool $toolkit ): string {
    static $count = 0;
    $id = 'cdl-tech-material-' . ++$count;
    $svg = '<svg class="cdl-tech__art" viewBox="0 0 190 180" fill="none" aria-hidden="true" focusable="false"><defs><linearGradient id="' . $id . '" x2="1" y2="1"><stop stop-color="#625e59"/><stop offset=".55" stop-color="#29292d"/><stop offset="1" stop-color="#15161a"/></linearGradient></defs><ellipse cx="104" cy="149" rx="71" ry="16" fill="#050507" opacity=".65"/>';
    $material = ' fill="url(#' . $id . ')" stroke="#a68a6c"';
    if ( $toolkit ) {
        $svg .= '<g transform="translate(96 0)">';
        foreach ( [ 109, 84, 58 ] as $y ) {
            $svg .= '<path d="M-72 ' . $y . 'L0 ' . ( $y + 37 ) . ' 72 ' . $y . ' 72 ' . ( $y + 10 ) . ' 0 ' . ( $y + 47 ) . ' -72 ' . ( $y + 10 ) . 'Z" fill="#1b1b20" stroke="#615446"/>';
            $svg .= '<path d="M-72 ' . $y . 'L0 ' . ( $y - 37 ) . ' 72 ' . $y . ' 0 ' . ( $y + 37 ) . 'Z"' . $material . '/>';
        }
        $svg .= '<path d="M-36 58L0 39 36 58 0 77Z" fill="#17181b" stroke="#b38d67"/><path d="M-19 61L0 51 19 61M0 51V67" stroke="#d8ad81" stroke-width="1.5"/><circle cx="0" cy="67" r="2" fill="#f4c38e"/></g>';
    } else {
        $svg .= '<g transform="translate(21 31) skewY(-7)"><rect x="5" y="5" width="120" height="93" rx="8" fill="#09090b" stroke="#4b4540"/><rect width="120" height="93" rx="8"' . $material . '/><rect x="6" y="7" width="108" height="79" rx="4" fill="#15161a"/><path d="M12 18H108" stroke="#ffffff" opacity=".15"/><circle cx="14" cy="13" r="2" fill="#d5a678"/><rect x="12" y="25" width="96" height="30" rx="3" fill="#51483e"/><path d="M18 43H45M18 48H36" stroke="#d1b49b" stroke-width="2" opacity=".7"/><rect x="12" y="61" width="29" height="19" rx="3" fill="#302f32"/><rect x="46" y="61" width="29" height="19" rx="3" fill="#383438"/><rect x="80" y="61" width="28" height="19" rx="3" fill="#26272a"/></g><g transform="translate(112 67) skewY(6)"><rect x="4" y="3" width="47" height="83" rx="8" fill="#08090b" stroke="#4e4840"/><rect width="47" height="83" rx="8"' . $material . '/><rect x="4" y="5" width="39" height="73" rx="5" fill="#15161a"/><rect x="8" y="17" width="31" height="27" rx="3" fill="#51483e"/><path d="M9 50H32M9 55H27" stroke="#bcb0a4" opacity=".6"/><rect x="8" y="60" width="31" height="9" rx="4" fill="#a77d55"/><path d="M18 74H29" stroke="#d2c6ba" opacity=".5"/></g>';
    }
    return $svg . '</svg>';
}
