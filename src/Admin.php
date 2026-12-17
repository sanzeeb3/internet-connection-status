<?php
/**
 * Settings screen.
 *
 * @package InternetConnectionStatus
 */

namespace Sanzeeb3\InternetConnectionStatus;

defined( 'ABSPATH' ) || exit;

/**
 * Settings → Connection Status.
 */
final class Admin {

	const SLUG        = 'internet-connection-status';
	const HOOK_SUFFIX = 'settings_page_internet-connection-status';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( Settings::class, 'register' ) );
		add_action( 'admin_init', array( Settings::class, 'remove_legacy' ) );
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ICSTATUS_FILE ), array( self::class, 'action_links' ) );
	}

	/**
	 * Add the page.
	 *
	 * @return void
	 */
	public static function menu() {
		add_options_page(
			__( 'Internet Connection Status', 'internet-connection-status' ),
			__( 'Connection Status', 'internet-connection-status' ),
			'manage_options',
			self::SLUG,
			array( self::class, 'render' )
		);
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . self::SLUG ) ),
				esc_html__( 'Settings', 'internet-connection-status' )
			)
		);

		return $links;
	}

	/**
	 * Page assets.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public static function enqueue( $hook_suffix ) {
		if ( self::HOOK_SUFFIX !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'icstatus-admin',
			plugins_url( 'assets/css/admin.css', ICSTATUS_FILE ),
			array(),
			ICSTATUS_VERSION
		);

		wp_enqueue_script(
			'icstatus-admin',
			plugins_url( 'assets/js/admin.js', ICSTATUS_FILE ),
			array( Assets::HANDLE ),
			ICSTATUS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s = Settings::get();
		?>
		<div class="wrap icstatus-admin">
			<header class="icstatus-admin__header">
				<span class="icstatus-admin__logo" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M2.5 9a14 14 0 0 1 19 0"/><path d="M5.8 12.6a9.2 9.2 0 0 1 12.4 0"/><path d="M9.1 16.1a4.4 4.4 0 0 1 5.8 0"/><circle cx="12" cy="19.4" r="1.3" fill="currentColor" stroke="none"/></svg>
				</span>
				<div>
					<h1><?php esc_html_e( 'Internet Connection Status', 'internet-connection-status' ); ?></h1>
					<p><?php esc_html_e( 'Let people know the moment their connection drops, slows down or comes back.', 'internet-connection-status' ); ?></p>
				</div>
				<span class="icstatus-admin__version"><?php echo esc_html( 'v' . ICSTATUS_VERSION ); ?></span>
			</header>

			<?php settings_errors(); ?>

			<form method="post" action="options.php" class="icstatus-admin__layout" id="icstatus-form">
				<?php settings_fields( 'icstatus' ); ?>

				<div class="icstatus-admin__main">
					<section class="icstatus-card">
						<h2><?php esc_html_e( 'Where to show alerts', 'internet-connection-status' ); ?></h2>
						<?php
						self::toggle( 'show_frontend', $s, __( 'On the website', 'internet-connection-status' ), __( 'Visitors see alerts on every page of your site.', 'internet-connection-status' ) );
						self::toggle( 'show_admin', $s, __( 'In the dashboard and editor', 'internet-connection-status' ), __( 'Warns you and your editors before unsaved work is at risk.', 'internet-connection-status' ) );
						?>
					</section>

					<section class="icstatus-card">
						<h2><?php esc_html_e( 'Appearance', 'internet-connection-status' ); ?></h2>
						<div class="icstatus-grid">
							<?php
							self::select(
								'style',
								$s,
								__( 'Style', 'internet-connection-status' ),
								array(
									'toast'   => __( 'Toast', 'internet-connection-status' ),
									'bar'     => __( 'Full-width bar', 'internet-connection-status' ),
									'overlay' => __( 'Full-screen overlay', 'internet-connection-status' ),
								)
							);
							self::select(
								'position',
								$s,
								__( 'Position', 'internet-connection-status' ),
								array(
									'top-left'      => __( 'Top left', 'internet-connection-status' ),
									'top-center'    => __( 'Top center', 'internet-connection-status' ),
									'top-right'     => __( 'Top right', 'internet-connection-status' ),
									'bottom-left'   => __( 'Bottom left', 'internet-connection-status' ),
									'bottom-center' => __( 'Bottom center', 'internet-connection-status' ),
									'bottom-right'  => __( 'Bottom right', 'internet-connection-status' ),
								)
							);
							self::select(
								'theme',
								$s,
								__( 'Theme', 'internet-connection-status' ),
								array(
									'auto'  => __( 'Match visitor’s device', 'internet-connection-status' ),
									'light' => __( 'Light', 'internet-connection-status' ),
									'dark'  => __( 'Dark', 'internet-connection-status' ),
								)
							);
							?>
						</div>
						<div class="icstatus-grid icstatus-grid--colors">
							<?php
							self::color( 'offline_color', $s, __( 'Offline color', 'internet-connection-status' ) );
							self::color( 'online_color', $s, __( 'Back-online color', 'internet-connection-status' ) );
							self::color( 'slow_color', $s, __( 'Slow-connection color', 'internet-connection-status' ) );
							?>
						</div>
					</section>

					<section class="icstatus-card">
						<h2><?php esc_html_e( 'Messages', 'internet-connection-status' ); ?></h2>
						<div class="icstatus-messages">
							<?php
							self::message( 'offline', $s, __( 'When the connection drops', 'internet-connection-status' ) );
							self::message( 'online', $s, __( 'When it comes back', 'internet-connection-status' ) );
							self::message( 'slow', $s, __( 'When it is slow', 'internet-connection-status' ) );
							?>
						</div>
					</section>

					<section class="icstatus-card">
						<h2><?php esc_html_e( 'Behavior', 'internet-connection-status' ); ?></h2>
						<?php
						self::toggle( 'verify', $s, __( 'Double-check the connection', 'internet-connection-status' ), __( 'Browsers sometimes say “online” when nothing gets through, for example when the router has lost its connection. A tiny file from your own site is requested now and then to be sure. No third-party services are contacted.', 'internet-connection-status' ) );
						self::number( 'verify_interval', $s, __( 'Check every', 'internet-connection-status' ), __( 'seconds', 'internet-connection-status' ), 10, 300 );
						self::toggle( 'protect_forms', $s, __( 'Hold forms while offline', 'internet-connection-status' ), __( 'Stops forms from being submitted into the void, so comments, orders and messages are not lost.', 'internet-connection-status' ) );
						self::toggle( 'show_online', $s, __( 'Announce when the connection is back', 'internet-connection-status' ) );
						self::number( 'online_duration', $s, __( 'Hide it after', 'internet-connection-status' ), __( 'seconds', 'internet-connection-status' ), 1, 30 );
						self::toggle( 'detect_slow', $s, __( 'Warn about slow connections', 'internet-connection-status' ), __( 'Shown once per page when the browser reports a 2G-class connection or the site responds very slowly.', 'internet-connection-status' ) );
						self::toggle( 'show_timer', $s, __( 'Show how long the visitor has been offline', 'internet-connection-status' ) );
						self::toggle( 'show_retry', $s, __( 'Show a “Try now” button', 'internet-connection-status' ) );
						self::toggle( 'sound', $s, __( 'Play a short sound', 'internet-connection-status' ), __( 'Generated in the browser. Browsers only allow it after the visitor has interacted with the page.', 'internet-connection-status' ) );
						?>
					</section>

					<?php submit_button(); ?>
				</div>

				<aside class="icstatus-admin__side">
					<section class="icstatus-card icstatus-card--sticky">
						<h2><?php esc_html_e( 'Live preview', 'internet-connection-status' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Uses the settings on this page, even before you save.', 'internet-connection-status' ); ?></p>
						<div class="icstatus-preview-buttons">
							<button type="button" class="button" data-icstatus-preview="offline"><span class="icstatus-dot icstatus-dot--offline"></span><?php esc_html_e( 'Offline', 'internet-connection-status' ); ?></button>
							<button type="button" class="button" data-icstatus-preview="online"><span class="icstatus-dot icstatus-dot--online"></span><?php esc_html_e( 'Back online', 'internet-connection-status' ); ?></button>
							<button type="button" class="button" data-icstatus-preview="slow"><span class="icstatus-dot icstatus-dot--slow"></span><?php esc_html_e( 'Slow', 'internet-connection-status' ); ?></button>
						</div>
						<p class="description">
							<?php esc_html_e( 'Tip: to try the real thing, open your site, then switch your browser’s developer tools to “Offline”.', 'internet-connection-status' ); ?>
						</p>
					</section>
				</aside>
			</form>
		</div>
		<?php
	}

	/**
	 * Field name attribute.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private static function name( $key ) {
		return Settings::OPTION . '[' . $key . ']';
	}

	/**
	 * Switch-style checkbox.
	 *
	 * @param string               $key   Key.
	 * @param array<string, mixed> $s     Settings.
	 * @param string               $label Label.
	 * @param string               $help  Help text.
	 * @return void
	 */
	private static function toggle( $key, $s, $label, $help = '' ) {
		?>
		<label class="icstatus-toggle">
			<input type="checkbox" name="<?php echo esc_attr( self::name( $key ) ); ?>" value="1" data-key="<?php echo esc_attr( $key ); ?>" <?php checked( ! empty( $s[ $key ] ) ); ?>>
			<span class="icstatus-toggle__switch" aria-hidden="true"></span>
			<span class="icstatus-toggle__text">
				<strong><?php echo esc_html( $label ); ?></strong>
				<?php if ( $help ) : ?>
					<span><?php echo esc_html( $help ); ?></span>
				<?php endif; ?>
			</span>
		</label>
		<?php
	}

	/**
	 * Select.
	 *
	 * @param string                $key     Key.
	 * @param array<string, mixed>  $s       Settings.
	 * @param string                $label   Label.
	 * @param array<string, string> $choices Choices.
	 * @return void
	 */
	private static function select( $key, $s, $label, $choices ) {
		$id = 'icstatus-' . $key;
		?>
		<div class="icstatus-field">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::name( $key ) ); ?>" data-key="<?php echo esc_attr( $key ); ?>">
				<?php foreach ( $choices as $value => $text ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s[ $key ], $value ); ?>><?php echo esc_html( $text ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}

	/**
	 * Color input.
	 *
	 * @param string               $key   Key.
	 * @param array<string, mixed> $s     Settings.
	 * @param string               $label Label.
	 * @return void
	 */
	private static function color( $key, $s, $label ) {
		$id = 'icstatus-' . $key;
		?>
		<div class="icstatus-field icstatus-field--color">
			<input type="color" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::name( $key ) ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>" data-key="<?php echo esc_attr( $key ); ?>">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		</div>
		<?php
	}

	/**
	 * Number input with a unit.
	 *
	 * @param string               $key   Key.
	 * @param array<string, mixed> $s     Settings.
	 * @param string               $label Label.
	 * @param string               $unit  Unit.
	 * @param int                  $min   Minimum.
	 * @param int                  $max   Maximum.
	 * @return void
	 */
	private static function number( $key, $s, $label, $unit, $min, $max ) {
		$id = 'icstatus-' . $key;
		?>
		<div class="icstatus-field icstatus-field--inline">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="number" class="small-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::name( $key ) ); ?>" value="<?php echo esc_attr( (string) $s[ $key ] ); ?>" min="<?php echo esc_attr( (string) $min ); ?>" max="<?php echo esc_attr( (string) $max ); ?>" data-key="<?php echo esc_attr( $key ); ?>">
			<span><?php echo esc_html( $unit ); ?></span>
		</div>
		<?php
	}

	/**
	 * Title + text pair for one state.
	 *
	 * @param string               $state State.
	 * @param array<string, mixed> $s     Settings.
	 * @param string               $label Group label.
	 * @return void
	 */
	private static function message( $state, $s, $label ) {
		$title = $state . '_title';
		$text  = $state . '_text';
		?>
		<fieldset class="icstatus-message icstatus-message--<?php echo esc_attr( $state ); ?>">
			<legend><?php echo esc_html( $label ); ?></legend>
			<label class="screen-reader-text" for="icstatus-<?php echo esc_attr( $title ); ?>"><?php esc_html_e( 'Title', 'internet-connection-status' ); ?></label>
			<input type="text" class="widefat" id="icstatus-<?php echo esc_attr( $title ); ?>" name="<?php echo esc_attr( self::name( $title ) ); ?>" value="<?php echo esc_attr( $s[ $title ] ); ?>" data-key="<?php echo esc_attr( $title ); ?>">
			<label class="screen-reader-text" for="icstatus-<?php echo esc_attr( $text ); ?>"><?php esc_html_e( 'Message', 'internet-connection-status' ); ?></label>
			<textarea class="widefat" rows="2" id="icstatus-<?php echo esc_attr( $text ); ?>" name="<?php echo esc_attr( self::name( $text ) ); ?>" data-key="<?php echo esc_attr( $text ); ?>"><?php echo esc_textarea( $s[ $text ] ); ?></textarea>
		</fieldset>
		<?php
	}
}
