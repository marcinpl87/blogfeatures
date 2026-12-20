<?php
/**
 * Loaded by the Site Header must-use plugin, ../site-header.php.
 * WordPress only runs PHP files that sit directly in mu-plugins, not files in a subfolder.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'site_header_register_blocks' );
add_action( 'init', 'site_header_register_setting' );
add_action( 'wp_dashboard_setup', 'site_header_register_widget' );
add_action( 'admin_enqueue_scripts', 'site_header_admin_assets' );
add_action( 'admin_post_site_header_save', 'site_header_handle_post' );

/**
 * Text fields of the settings, in the order the dashboard form shows them.
 * The logo is stored separately as logo_id.
 *
 * @return array Key => array( label, input type ).
 */
function site_header_fields() {
	return array(
		'phone'     => array( 'Telefon', 'text' ),
		'address'   => array( 'Adres', 'text' ),
		'email'     => array( 'E-mail', 'email' ),
		'facebook'  => array( 'Facebook URL', 'url' ),
		'instagram' => array( 'Instagram URL', 'url' ),
		'youtube'   => array( 'YouTube URL', 'url' ),
		'spotify'   => array( 'Spotify URL', 'url' ),
	);
}

function site_header_settings() {
	$saved    = get_option( 'site_header_settings', array() );
	$saved    = is_array( $saved ) ? $saved : array();
	$settings = array( 'logo_id' => isset( $saved['logo_id'] ) ? absint( $saved['logo_id'] ) : 0 );
	foreach ( array_keys( site_header_fields() ) as $key ) {
		$settings[ $key ] = isset( $saved[ $key ] ) && is_string( $saved[ $key ] ) ? trim( $saved[ $key ] ) : '';
	}
	return $settings;
}

/**
 * Makes the settings readable and writable by administrators through the REST API
 * (/wp/v2/settings, key site_header_settings), so a site without SSH can be set up remotely.
 */
function site_header_register_setting() {
	$properties = array( 'logo_id' => array( 'type' => 'integer' ) );
	foreach ( site_header_fields() as $key => $field ) {
		$properties[ $key ] = array( 'type' => 'string' );
	}
	register_setting(
		'options',
		'site_header_settings',
		array(
			'type'              => 'object',
			'default'           => array(),
			'sanitize_callback' => 'site_header_sanitize',
			'show_in_rest'      => array(
				'schema' => array(
					'type'                 => 'object',
					'properties'           => $properties,
					'additionalProperties' => false,
				),
			),
		)
	);
}

/**
 * Used by the dashboard form and the REST API alike.
 *
 * @param mixed $input
 * @return array
 */
function site_header_sanitize( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$logo_id  = isset( $input['logo_id'] ) ? absint( $input['logo_id'] ) : 0;
	$settings = array( 'logo_id' => $logo_id && wp_attachment_is_image( $logo_id ) ? $logo_id : 0 );
	foreach ( site_header_fields() as $key => $field ) {
		$raw = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
		if ( $field[1] === 'url' ) {
			$settings[ $key ] = esc_url_raw( $raw );
		} elseif ( $field[1] === 'email' ) {
			$settings[ $key ] = sanitize_email( $raw );
		} else {
			$settings[ $key ] = sanitize_text_field( $raw );
		}
	}
	return $settings;
}

/* -------------------------------------------------------------------------
 * Blocks
 * ---------------------------------------------------------------------- */

function site_header_register_blocks() {
	$url = plugin_dir_url( __FILE__ );
	$ver = '1.0.0';

	wp_register_style( 'site-header-style', $url . 'site-header.css', array(), $ver );
	wp_register_script(
		'site-header-editor',
		$url . 'editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-server-side-render' ),
		$ver,
		true
	);

	$blocks = array(
		'header-contact' => array( 'Nagłówek: kontakt', 'phone', 'Telefon, adres i e-mail z kokpitu.' ),
		'header-logo'    => array( 'Nagłówek: logo', 'format-image', 'Logo wybrane w kokpicie, z linkiem do strony głównej.' ),
		'header-social'  => array( 'Nagłówek: media społecznościowe', 'share', 'Przyciski Facebook, Instagram, YouTube i Spotify z kokpitu.' ),
	);
	foreach ( $blocks as $slug => $meta ) {
		register_block_type(
			'blogfeatures/' . $slug,
			array(
				'api_version'     => 3,
				'title'           => $meta[0],
				'icon'            => $meta[1],
				'description'     => $meta[2],
				'category'        => 'theme',
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
				'editor_script'   => 'site-header-editor',
				'style'           => 'site-header-style',
				'render_callback' => 'site_header_render_' . str_replace( '-', '_', $slug ),
			)
		);
	}
}

/**
 * Icons for the contact bar: Material Icons paths (Apache 2.0).
 *
 * @param string $name phone, place or email.
 * @return string
 */
function site_header_icon( $name ) {
	$paths = array(
		'phone' => 'M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z',
		'place' => 'M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z',
		'email' => 'M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z',
	);
	return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $paths[ $name ] . '"/></svg>';
}

/**
 * Shown instead of an empty block in the editor, so the block can still be selected.
 *
 * @param string $text
 * @return string
 */
function site_header_editor_hint( $text ) {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<p class="bf-hdr-hint">' . esc_html( $text ) . '</p>';
	}
	return '';
}

function site_header_render_header_contact() {
	$s     = site_header_settings();
	$items = '';
	if ( $s['phone'] !== '' ) {
		$tel    = preg_replace( '/[^\d+]/', '', $s['phone'] );
		$items .= '<a class="bf-hdr-item bf-hdr-phone" href="' . esc_attr( 'tel:' . $tel ) . '">' . site_header_icon( 'phone' ) . '<span>' . esc_html( $s['phone'] ) . '</span></a>';
	}
	if ( $s['address'] !== '' ) {
		$items .= '<span class="bf-hdr-item bf-hdr-address">' . site_header_icon( 'place' ) . '<span>' . esc_html( $s['address'] ) . '</span></span>';
	}
	if ( $s['email'] !== '' ) {
		$items .= '<a class="bf-hdr-item bf-hdr-email" href="' . esc_attr( 'mailto:' . $s['email'] ) . '">' . site_header_icon( 'email' ) . '<span>' . esc_html( $s['email'] ) . '</span></a>';
	}
	if ( $items === '' ) {
		return site_header_editor_hint( 'Wpisz telefon, adres lub e-mail w kokpicie (widżet Nagłówek strony).' );
	}
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bf-hdr-contact' ) ) . '>' . $items . '</div>';
}

function site_header_render_header_logo() {
	$s = site_header_settings();
	if ( ! $s['logo_id'] || ! wp_attachment_is_image( $s['logo_id'] ) ) {
		return site_header_editor_hint( 'Wybierz logo w kokpicie (widżet Nagłówek strony).' );
	}
	$name = get_bloginfo( 'name' );
	$img  = wp_get_attachment_image(
		$s['logo_id'],
		'medium',
		false,
		array(
			'alt'     => $name,
			'loading' => false,
		)
	);
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bf-hdr-logo' ) ) . '><a href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $img . '</a></div>';
}

function site_header_render_header_social() {
	$s        = site_header_settings();
	$services = array(
		'facebook'  => 'Facebook',
		'instagram' => 'Instagram',
		'youtube'   => 'YouTube',
		'spotify'   => 'Spotify',
	);
	$links    = '';
	foreach ( $services as $key => $label ) {
		if ( $s[ $key ] === '' ) {
			continue;
		}
		// Core's Social Icons block ships these brand icons.
		$icon   = function_exists( 'block_core_social_link_get_icon' ) ? block_core_social_link_get_icon( $key ) : esc_html( $label[0] );
		$links .= '<a href="' . esc_url( $s[ $key ] ) . '" aria-label="' . esc_attr( $label ) . '" target="_blank" rel="noopener">' . $icon . '</a>';
	}
	if ( $links === '' ) {
		return site_header_editor_hint( 'Wpisz adresy Facebook, Instagram, YouTube lub Spotify w kokpicie (widżet Nagłówek strony).' );
	}
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bf-hdr-social' ) ) . '><span class="bf-hdr-social-label">Śledź nas:</span>' . $links . '</div>';
}

/* -------------------------------------------------------------------------
 * Dashboard widget
 * ---------------------------------------------------------------------- */

function site_header_register_widget() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_add_dashboard_widget( 'site_header_widget', 'Nagłówek strony', 'site_header_widget' );
}

function site_header_admin_assets( $hook ) {
	if ( $hook !== 'index.php' || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'site-header-admin', plugin_dir_url( __FILE__ ) . 'admin.js', array( 'jquery' ), '1.0.0', true );
}

function site_header_widget() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s      = site_header_settings();
	$status = isset( $_GET['site_header'] ) ? sanitize_key( wp_unslash( $_GET['site_header'] ) ) : '';
	if ( $status === 'saved' ) {
		echo '<div class="notice notice-success inline"><p>Zapisano.</p></div>';
	} elseif ( $status === 'expired' ) {
		echo '<div class="notice notice-error inline"><p>Formularz wygasł. Odśwież kokpit i zapisz ponownie.</p></div>';
	}
	$logo = $s['logo_id'] ? wp_get_attachment_image( $s['logo_id'], 'medium', false, array( 'style' => 'max-height:64px;width:auto' ) ) : '';
	?>
	<p>Wartości pokazują się w nagłówku strony. Puste pole ukrywa dany element. Układ i kolory pasków zmienisz w Wygląd → Edytor → Wzorce.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<p>
			<span>Logo</span><br />
			<span id="site-header-logo-preview" style="display:block;margin:4px 0"><?php echo $logo; ?></span>
			<input type="hidden" id="site_header_logo_id" name="site_header_logo_id" value="<?php echo esc_attr( $s['logo_id'] ? $s['logo_id'] : '' ); ?>" />
			<button type="button" class="button" id="site-header-logo-choose">Wybierz z biblioteki mediów</button>
			<button type="button" class="button-link" id="site-header-logo-remove"<?php echo $logo ? '' : ' hidden'; ?>>Usuń logo</button>
		</p>
		<?php foreach ( site_header_fields() as $key => $field ) : ?>
			<p>
				<label for="site_header_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label><br />
				<input type="<?php echo esc_attr( $field[1] ); ?>" class="widefat" id="site_header_<?php echo esc_attr( $key ); ?>" name="site_header_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>"<?php echo $field[1] === 'url' ? ' placeholder="https://"' : ''; ?> />
			</p>
		<?php endforeach; ?>
		<?php wp_nonce_field( 'site_header_save', 'site_header_nonce' ); ?>
		<input type="hidden" name="action" value="site_header_save" />
		<p class="submit">
			<button type="submit" class="button button-primary">Zapisz</button>
		</p>
	</form>
	<?php
}

function site_header_handle_post() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Nie masz uprawnień do tej operacji.', 403 );
	}
	$nonce = isset( $_POST['site_header_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['site_header_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'site_header_save' ) ) {
		wp_safe_redirect( admin_url( 'index.php?site_header=expired' ) );
		exit;
	}

	$input = array( 'logo_id' => isset( $_POST['site_header_logo_id'] ) ? wp_unslash( $_POST['site_header_logo_id'] ) : 0 );
	foreach ( array_keys( site_header_fields() ) as $key ) {
		$input[ $key ] = isset( $_POST[ 'site_header_' . $key ] ) ? wp_unslash( $_POST[ 'site_header_' . $key ] ) : '';
	}
	// register_setting() runs site_header_sanitize() on update.
	update_option( 'site_header_settings', $input );
	wp_safe_redirect( admin_url( 'index.php?site_header=saved' ) );
	exit;
}
