<?php
/**
 * Admin settings screen (Settings > Spinning Dreidel).
 *
 * Uses the Settings API, which handles the nonce and saves through options.php.
 *
 * @package SpinningDreidel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the setting with a strict sanitize callback.
 */
function spdr_admin_init() {
	register_setting(
		'spdr_settings_group',
		SPDR_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'spdr_sanitize',
			'default'           => spdr_defaults(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'spdr_admin_init' );

/**
 * Only administrators (manage_options) may change these settings.
 */
add_filter(
	'option_page_capability_spdr_settings_group',
	static function () {
		return 'manage_options';
	}
);

/**
 * Add the settings page.
 */
function spdr_admin_menu() {
	add_options_page(
		__( 'Spinning Dreidel', 'spinning-dreidel' ),
		__( 'Spinning Dreidel', 'spinning-dreidel' ),
		'manage_options',
		'spinning-dreidel',
		'spdr_render_settings_page'
	);
}
add_action( 'admin_menu', 'spdr_admin_menu' );

/**
 * Settings link on the Plugins screen.
 *
 * @param array $links Links.
 * @return array
 */
function spdr_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=spinning-dreidel' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'spinning-dreidel' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( dirname( __DIR__ ) . '/spinning-dreidel.php' ), 'spdr_action_links' );

/**
 * Render a checkbox row.
 *
 * @param array  $s     Settings.
 * @param string $key   Setting key.
 * @param string $label Label.
 */
function spdr_checkbox( $s, $key, $label ) {
	printf(
		'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s /> %4$s</label>',
		esc_attr( SPDR_OPTION ),
		esc_attr( $key ),
		checked( 1, (int) $s[ $key ], false ),
		esc_html( $label )
	);
}

/**
 * Render a select row.
 *
 * @param array  $s   Settings.
 * @param string $key Setting key.
 */
function spdr_select( $s, $key ) {
	$choices = spdr_choices();
	printf( '<select id="spdr-%1$s" name="%2$s[%1$s]">', esc_attr( $key ), esc_attr( SPDR_OPTION ) );
	foreach ( $choices[ $key ] as $value => $label ) {
		printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $s[ $key ], $value, false ), esc_html( $label ) );
	}
	echo '</select>';
}

/**
 * Render the checklist of pages for "Only the pages I pick".
 *
 * @param array $s Settings.
 */
function spdr_page_picker( $s ) {
	$picked = is_array( $s['page_ids'] ) ? $s['page_ids'] : array();
	$pages  = get_pages(
		array(
			'post_status' => 'publish',
			'sort_column' => 'menu_order,post_title',
			'number'      => 500,
		)
	);
	$name   = SPDR_OPTION . '[page_ids][]';
	echo '<fieldset id="spdr-page-picker" style="margin-top:10px;max-height:260px;overflow:auto;padding:8px 12px;background:#fff;border:1px solid #dcdcde;border-radius:4px;max-width:420px">';
	echo '<legend class="screen-reader-text">' . esc_html__( 'Pages to show the dreidel on', 'spinning-dreidel' ) . '</legend>';
	printf(
		'<label style="display:block;margin:4px 0"><input type="checkbox" name="%1$s" value="front" %2$s /> <strong>%3$s</strong></label>',
		esc_attr( $name ),
		checked( in_array( 'front', $picked, true ), true, false ),
		esc_html__( 'Home page', 'spinning-dreidel' )
	);
	foreach ( $pages as $page ) {
		$depth = count( get_post_ancestors( $page ) );
		printf(
			'<label style="display:block;margin:4px 0 4px %1$dpx"><input type="checkbox" name="%2$s" value="%3$d" %4$s /> %5$s</label>',
			(int) ( $depth * 18 ),
			esc_attr( $name ),
			(int) $page->ID,
			checked( in_array( (string) $page->ID, $picked, true ), true, false ),
			esc_html( '' !== $page->post_title ? $page->post_title : __( '(no title)', 'spinning-dreidel' ) )
		);
	}
	echo '</fieldset>';
	echo '<p class="description">' . esc_html__( 'Used when "Only the pages I pick" is chosen.', 'spinning-dreidel' ) . '</p>';
}

/**
 * Render the settings page.
 */
function spdr_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'spinning-dreidel' ) );
	}
	$s = spdr_get_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Spinning Dreidel', 'spinning-dreidel' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'spdr_settings_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Show the dreidel', 'spinning-dreidel' ); ?></th>
					<td><?php spdr_checkbox( $s, 'enabled', __( 'Turn the dreidel on', 'spinning-dreidel' ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="spdr-pages"><?php esc_html_e( 'Where', 'spinning-dreidel' ); ?></label></th>
					<td><?php spdr_select( $s, 'pages' ); ?>
						<?php spdr_page_picker( $s ); ?>
						<p class="description"><?php esc_html_e( 'You can also place one inside any post or page with the [spinning_dreidel] shortcode.', 'spinning-dreidel' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="spdr-position"><?php esc_html_e( 'Corner', 'spinning-dreidel' ); ?></label></th>
					<td><?php spdr_select( $s, 'position' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="spdr-size"><?php esc_html_e( 'Size', 'spinning-dreidel' ); ?></label></th>
					<td><?php spdr_select( $s, 'size' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="spdr-color"><?php esc_html_e( 'Colors', 'spinning-dreidel' ); ?></label></th>
					<td><?php spdr_select( $s, 'color' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="spdr-backdrop"><?php esc_html_e( 'Background', 'spinning-dreidel' ); ?></label></th>
					<td><?php spdr_select( $s, 'backdrop' ); ?>
						<p class="description"><?php esc_html_e( 'A soft circle helps the dreidel stand out on busy or dark pages.', 'spinning-dreidel' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Extras', 'spinning-dreidel' ); ?></th>
					<td>
						<?php spdr_checkbox( $s, 'game', __( 'Visitors can click the dreidel to spin it and see which letter it lands on', 'spinning-dreidel' ) ); ?><br />
						<?php spdr_checkbox( $s, 'closable', __( 'Show a small × so visitors can hide it', 'spinning-dreidel' ) ); ?><br />
						<?php spdr_checkbox( $s, 'hide_mobile', __( 'Hide on small screens (phones)', 'spinning-dreidel' ) ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Dates', 'spinning-dreidel' ); ?></th>
					<td>
						<?php spdr_checkbox( $s, 'use_dates', __( 'Only show between these dates (site time zone)', 'spinning-dreidel' ) ); ?><br />
						<label><?php esc_html_e( 'From', 'spinning-dreidel' ); ?>
							<input type="date" name="<?php echo esc_attr( SPDR_OPTION ); ?>[start_date]" value="<?php echo esc_attr( $s['start_date'] ); ?>" /></label>
						<label><?php esc_html_e( 'to', 'spinning-dreidel' ); ?>
							<input type="date" name="<?php echo esc_attr( SPDR_OPTION ); ?>[end_date]" value="<?php echo esc_attr( $s['end_date'] ); ?>" /></label>
						<p class="description"><?php esc_html_e( 'Hanukkah 2026 runs from the evening of December 4 to December 12.', 'spinning-dreidel' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
