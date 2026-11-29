<?php
/**
 * Plugin Name: Cookie Consent
 * Description: Gray bar at the bottom of the site until the visitor accepts cookies. Banner text, learn-more link, and button label are set on the dashboard.
 * Version: 1.1.0
 * Author: Marcin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_dashboard_setup', 'cookie_consent_register_widget' );
add_action( 'plugins_loaded', 'cookie_consent_handle_post', 0 );
add_action( 'wp_head', 'cookie_consent_head', 1 );
add_action( 'wp_footer', 'cookie_consent_render' );

function cookie_consent_defaults() {
	return array(
		'text'      => 'This site uses cookies. By using the site, you agree to the use of cookies.',
		'more_text' => 'Learn more',
		'more_url'  => '',
		'button'    => 'OK, I understand',
	);
}

function cookie_consent_settings() {
	$defaults = cookie_consent_defaults();
	$saved    = get_option( 'cookie_consent_settings', null );
	if ( ! is_array( $saved ) ) {
		$saved  = array();
		$legacy = get_option( 'cookie_consent_url', null );
		if ( is_string( $legacy ) && $legacy !== '' ) {
			$saved['more_url'] = $legacy;
		}
	}

	$settings = $defaults;
	foreach ( $defaults as $key => $default ) {
		if ( ! isset( $saved[ $key ] ) || ! is_string( $saved[ $key ] ) ) {
			continue;
		}
		$value = trim( $saved[ $key ] );
		if ( $key === 'more_url' || $value !== '' ) {
			$settings[ $key ] = $value;
		}
	}
	return $settings;
}

function cookie_consent_register_widget() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_add_dashboard_widget( 'cookie_consent_widget', 'Cookie consent', 'cookie_consent_widget' );
}

function cookie_consent_widget() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = cookie_consent_settings();
	$status   = isset( $_GET['cookie_consent'] ) ? sanitize_key( wp_unslash( $_GET['cookie_consent'] ) ) : '';
	if ( $status === 'saved' ) {
		echo '<div class="notice notice-success inline"><p>Saved.</p></div>';
	} elseif ( $status === 'expired' ) {
		echo '<div class="notice notice-error inline"><p>The form expired. Refresh the dashboard and save again.</p></div>';
	}
	?>
	<p>The bar stays until the visitor clicks the button, then it stays hidden for a year. The learn-more link is shown only when a URL is set. Empty text fields fall back to the English defaults.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<p>
			<label for="cookie_consent_text">Banner text</label><br />
			<textarea class="widefat" rows="3" id="cookie_consent_text" name="cookie_consent_text"><?php echo esc_textarea( $settings['text'] ); ?></textarea>
		</p>
		<p>
			<label for="cookie_consent_more_text">Learn more link text</label><br />
			<input type="text" class="widefat" id="cookie_consent_more_text" name="cookie_consent_more_text" value="<?php echo esc_attr( $settings['more_text'] ); ?>" />
		</p>
		<p>
			<label for="cookie_consent_more_url">Learn more URL</label><br />
			<input type="url" class="widefat" id="cookie_consent_more_url" name="cookie_consent_more_url" value="<?php echo esc_attr( $settings['more_url'] ); ?>" placeholder="https://" />
		</p>
		<p>
			<label for="cookie_consent_button">Button text</label><br />
			<input type="text" class="widefat" id="cookie_consent_button" name="cookie_consent_button" value="<?php echo esc_attr( $settings['button'] ); ?>" />
		</p>
		<?php wp_nonce_field( 'cookie_consent_save', 'cookie_consent_nonce' ); ?>
		<input type="hidden" name="action" value="cookie_consent_save" />
		<p class="submit">
			<button type="submit" class="button button-primary">Save</button>
		</p>
	</form>
	<?php
}

function cookie_consent_handle_post() {
	if ( ! isset( $_POST['action'] ) || $_POST['action'] !== 'cookie_consent_save' ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You do not have permission to do this.', 403 );
	}
	$nonce = isset( $_POST['cookie_consent_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['cookie_consent_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'cookie_consent_save' ) ) {
		wp_safe_redirect( admin_url( 'index.php?cookie_consent=expired' ) );
		exit;
	}

	$settings = array(
		'text'      => isset( $_POST['cookie_consent_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cookie_consent_text'] ) ) : '',
		'more_text' => isset( $_POST['cookie_consent_more_text'] ) ? sanitize_text_field( wp_unslash( $_POST['cookie_consent_more_text'] ) ) : '',
		'more_url'  => isset( $_POST['cookie_consent_more_url'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['cookie_consent_more_url'] ) ) ) : '',
		'button'    => isset( $_POST['cookie_consent_button'] ) ? sanitize_text_field( wp_unslash( $_POST['cookie_consent_button'] ) ) : '',
	);
	update_option( 'cookie_consent_settings', $settings );
	delete_option( 'cookie_consent_url' );
	wp_safe_redirect( admin_url( 'index.php?cookie_consent=saved' ) );
	exit;
}

function cookie_consent_message( $settings ) {
	$html = nl2br( esc_html( $settings['text'] ) );
	if ( $settings['more_url'] === '' || $settings['more_text'] === '' ) {
		return $html;
	}
	return $html . ' <a href="' . esc_url( $settings['more_url'] ) . '">' . esc_html( $settings['more_text'] ) . '</a>';
}

function cookie_consent_head() {
	if ( is_admin() || is_feed() ) {
		return;
	}
	?>
	<style id="cookie-consent-css">
		.cookie-consent {
			display: none;
			position: fixed;
			z-index: 99999;
			left: 0;
			right: 0;
			bottom: 0;
			box-sizing: border-box;
			align-items: center;
			justify-content: center;
			gap: 20px;
			margin: 0;
			padding: 12px 20px;
			background: #464646;
			color: #ddd;
			font-family: Arial, Helvetica, sans-serif;
			font-size: 15px;
			line-height: 1.35;
			text-align: center;
		}
		html.cookie-consent-needed .cookie-consent {
			display: flex;
		}
		.cookie-consent p {
			margin: 0;
		}
		.cookie-consent a {
			color: inherit;
		}
		.cookie-consent button {
			flex: 0 0 auto;
			-webkit-appearance: none;
			appearance: none;
			margin: 0;
			padding: 9px 16px;
			border: 0;
			border-radius: 3px;
			background: #222;
			color: #fff;
			font-family: inherit;
			font-size: 14px;
			font-weight: 700;
			line-height: 1.2;
			cursor: pointer;
		}
		.cookie-consent a:focus,
		.cookie-consent button:focus {
			outline: 2px solid #fff;
			outline-offset: 2px;
		}
		@media (max-width: 600px) {
			.cookie-consent {
				flex-direction: column;
				gap: 12px;
			}
		}
	</style>
	<script>
		(function () {
			if (!/(?:^|; )cookie_consent=1(?:;|$)/.test(document.cookie)) {
				document.documentElement.classList.add('cookie-consent-needed');
			}
		})();
	</script>
	<?php
}

function cookie_consent_render() {
	if ( is_admin() || is_feed() ) {
		return;
	}
	$settings = cookie_consent_settings();
	?>
	<div class="cookie-consent" id="cookie-consent" role="region" aria-label="Cookie consent">
		<p><?php echo cookie_consent_message( $settings ); ?></p>
		<button type="button" id="cookie-consent-accept"><?php echo esc_html( $settings['button'] ); ?></button>
	</div>
	<script>
		(function () {
			var button = document.getElementById('cookie-consent-accept');
			if (!button) {
				return;
			}
			button.addEventListener('click', function () {
				var secure = location.protocol === 'https:' ? '; Secure' : '';
				document.cookie = 'cookie_consent=1; Max-Age=31536000; Path=/; SameSite=Lax' + secure;
				document.documentElement.classList.remove('cookie-consent-needed');
			});
		})();
	</script>
	<?php
}
