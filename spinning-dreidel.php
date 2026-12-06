<?php
/**
 * Plugin Name:       Spinning Dreidel
 * Description:       Adds a festive, lightweight spinning dreidel to your site for Hanukkah. Pure CSS animation, no external requests.
 * Version:           1.1
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Stacy M. Clements, Milepost 42
 * Author URI:        https://milepost42.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       spinning-dreidel
 *
 * Copyright (C) 2026 Stacy M. Clements / Milepost 42
 *
 * This program is free software; you can redistribute it and/or modify it
 * under the terms of the GNU General Public License as published by the Free
 * Software Foundation; either version 2 of the License, or (at your option)
 * any later version. It is distributed WITHOUT ANY WARRANTY; see the LICENSE
 * file or https://www.gnu.org/licenses/gpl-2.0.html for details.
 *
 * @package SpinningDreidel
 */

// No direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SPDR_VERSION', '1.1' );
define( 'SPDR_OPTION', 'spdr_settings' );
define( 'SPDR_URL', plugin_dir_url( __FILE__ ) );

/**
 * Default settings.
 *
 * @return array
 */
function spdr_defaults() {
	return array(
		'enabled'      => 1,
		'position'     => 'bottom-right',
		'size'         => 'medium',
		'color'        => 'blue',
		'backdrop'     => 'none',
		'pages'        => 'all',
		'page_ids'     => array(),
		'hide_mobile'  => 0,
		'game'         => 1,
		'closable'     => 1,
		'use_dates'    => 0,
		'start_date'   => '',
		'end_date'     => '',
	);
}

/**
 * Allowed values for select-type settings (whitelists).
 *
 * @return array
 */
function spdr_choices() {
	return array(
		'position' => array(
			'bottom-right' => __( 'Bottom right', 'spinning-dreidel' ),
			'bottom-left'  => __( 'Bottom left', 'spinning-dreidel' ),
			'top-right'    => __( 'Top right', 'spinning-dreidel' ),
			'top-left'     => __( 'Top left', 'spinning-dreidel' ),
		),
		'size'     => array(
			'small'  => __( 'Small', 'spinning-dreidel' ),
			'medium' => __( 'Medium', 'spinning-dreidel' ),
			'large'  => __( 'Large', 'spinning-dreidel' ),
		),
		'color'    => array(
			'blue'   => __( 'Blue and white', 'spinning-dreidel' ),
			'gold'   => __( 'Gold', 'spinning-dreidel' ),
			'silver' => __( 'Silver', 'spinning-dreidel' ),
		),
		'backdrop' => array(
			'none'   => __( 'Transparent', 'spinning-dreidel' ),
			'circle' => __( 'Soft circle', 'spinning-dreidel' ),
		),
		'pages'    => array(
			'all'   => __( 'Every page', 'spinning-dreidel' ),
			'front'    => __( 'Home page only', 'spinning-dreidel' ),
			'selected' => __( 'Only the pages I pick', 'spinning-dreidel' ),
			'none'  => __( 'Only where I use the [spinning_dreidel] shortcode', 'spinning-dreidel' ),
		),
	);
}

/**
 * Get settings merged with defaults. Cached per request.
 *
 * @return array
 */
function spdr_get_settings() {
	static $settings = null;
	if ( null === $settings ) {
		$saved    = get_option( SPDR_OPTION, array() );
		$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), spdr_defaults() );
	}
	return $settings;
}

/**
 * Validate a Y-m-d date string. Returns '' when invalid.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function spdr_clean_date( $value ) {
	$value = is_string( $value ) ? trim( $value ) : '';
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
		return '';
	}
	list( $y, $m, $d ) = array_map( 'intval', explode( '-', $value ) );
	return checkdate( $m, $d, $y ) ? $value : '';
}

/**
 * Sanitize callback for the settings array. Every key is whitelisted.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function spdr_sanitize( $input ) {
	$input   = is_array( $input ) ? $input : array();
	$choices = spdr_choices();
	$out     = spdr_defaults();

	foreach ( array( 'enabled', 'hide_mobile', 'game', 'closable', 'use_dates' ) as $key ) {
		$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
	}

	foreach ( $choices as $key => $allowed ) {
		$value       = isset( $input[ $key ] ) ? sanitize_key( $input[ $key ] ) : '';
		$out[ $key ] = array_key_exists( $value, $allowed ) ? $value : $out[ $key ];
	}

	// Picked pages: 'front' (the home page) or IDs of published pages. Anything else is dropped.
	$out['page_ids'] = array();
	$picked          = isset( $input['page_ids'] ) && is_array( $input['page_ids'] ) ? $input['page_ids'] : array();
	foreach ( $picked as $value ) {
		if ( 'front' === $value ) {
			$out['page_ids'][] = 'front';
			continue;
		}
		$id = is_scalar( $value ) ? absint( $value ) : 0;
		if ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			$out['page_ids'][] = (string) $id;
		}
	}
	$out['page_ids'] = array_values( array_unique( array_slice( $out['page_ids'], 0, 500 ) ) );
	if ( 'selected' === $out['pages'] && ! $out['page_ids'] ) {
		add_settings_error( SPDR_OPTION, 'spdr_pages', __( 'You chose "Only the pages I pick" but did not pick any pages, so the dreidel will only show where you use the shortcode.', 'spinning-dreidel' ), 'warning' );
	}

	$out['start_date'] = spdr_clean_date( isset( $input['start_date'] ) ? $input['start_date'] : '' );
	$out['end_date']   = spdr_clean_date( isset( $input['end_date'] ) ? $input['end_date'] : '' );

	if ( $out['start_date'] && $out['end_date'] && $out['start_date'] > $out['end_date'] ) {
		add_settings_error( SPDR_OPTION, 'spdr_dates', __( 'The start date was after the end date, so the two were swapped.', 'spinning-dreidel' ), 'warning' );
		$tmp               = $out['start_date'];
		$out['start_date'] = $out['end_date'];
		$out['end_date']   = $tmp;
	}

	return $out;
}

/**
 * Whether today (site time zone) is inside the configured date window.
 *
 * @param array $s Settings.
 * @return bool
 */
function spdr_in_date_window( $s ) {
	if ( empty( $s['use_dates'] ) ) {
		return true;
	}
	$today = current_time( 'Y-m-d' );
	if ( $s['start_date'] && $today < $s['start_date'] ) {
		return false;
	}
	if ( $s['end_date'] && $today > $s['end_date'] ) {
		return false;
	}
	return true;
}

/**
 * Whether the floating dreidel should appear on the current request.
 *
 * @return bool
 */
function spdr_should_float() {
	if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	$s = spdr_get_settings();
	if ( empty( $s['enabled'] ) || 'none' === $s['pages'] || ! spdr_in_date_window( $s ) ) {
		return false;
	}
	if ( 'front' === $s['pages'] && ! is_front_page() ) {
		return false;
	}
	if ( 'selected' === $s['pages'] && ! spdr_on_picked_page( $s ) ) {
		return false;
	}
	/**
	 * Filter whether the floating dreidel shows on this page.
	 *
	 * @param bool $show Whether to show it.
	 */
	return (bool) apply_filters( 'spdr_show_dreidel', true );
}

/**
 * Whether the current request is one of the pages picked in the settings.
 *
 * @param array $s Settings.
 * @return bool
 */
function spdr_on_picked_page( $s ) {
	$picked = is_array( $s['page_ids'] ) ? $s['page_ids'] : array();
	if ( in_array( 'front', $picked, true ) && is_front_page() ) {
		return true;
	}
	$ids = array_values( array_filter( array_map( 'absint', $picked ) ) );
	return $ids && is_page( $ids );
}

/**
 * Register (not enqueue) front-end assets.
 */
function spdr_register_assets() {
	wp_register_style( 'spinning-dreidel', SPDR_URL . 'assets/dreidel.css', array(), SPDR_VERSION );
	wp_register_script(
		'spinning-dreidel',
		SPDR_URL . 'assets/dreidel.js',
		array(),
		SPDR_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'spdr_register_assets', 5 );

/**
 * Enqueue assets only on pages that show the floating dreidel.
 */
function spdr_enqueue_assets() {
	if ( spdr_should_float() ) {
		spdr_enqueue();
	}
}
add_action( 'wp_enqueue_scripts', 'spdr_enqueue_assets' );

/**
 * Enqueue the style, plus the small script only when a feature needs it.
 */
function spdr_enqueue() {
	$s = spdr_get_settings();
	wp_enqueue_style( 'spinning-dreidel' );
	if ( ! empty( $s['game'] ) || ! empty( $s['closable'] ) ) {
		wp_enqueue_script( 'spinning-dreidel' );
	}
}

/**
 * Build the dreidel markup. All dynamic values are whitelisted and escaped.
 *
 * @param bool $floating Whether this is the floating, fixed-position version.
 * @return string
 */
function spdr_markup( $floating ) {
	$s       = spdr_get_settings();
	$classes = array(
		'spdr',
		'spdr--' . $s['size'],
		'spdr--' . $s['color'],
	);
	if ( 'circle' === $s['backdrop'] ) {
		$classes[] = 'spdr--circle';
	}
	if ( $floating ) {
		$classes[] = 'spdr--float';
		$classes[] = 'spdr--' . $s['position'];
		if ( ! empty( $s['hide_mobile'] ) ) {
			$classes[] = 'spdr--hide-mobile';
		}
	}

	// The four Hebrew letters: Nun, Gimel, Hei, Shin.
	$faces = array( 'נ', 'ג', 'ה', 'ש' );

	$cube = '';
	foreach ( $faces as $i => $letter ) {
		$cube .= '<span class="spdr__face spdr__face--' . (int) $i . '">' . esc_html( $letter ) . '</span>';
	}

	$html  = '<div class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', $classes ) ) ) . '"';
	$html .= ! empty( $s['closable'] ) && $floating ? ' data-spdr-closable="1"' : '';
	$html .= '>';

	$label = __( 'A spinning dreidel. Happy Hanukkah!', 'spinning-dreidel' );
	$tip = '';
	for ( $i = 0; $i < 4; $i++ ) {
		$tip .= '<span class="spdr__tip spdr__tip--' . $i . '"></span>';
	}

	$scene = '<span class="spdr__scene" aria-hidden="true"><span class="spdr__shadow"></span><span class="spdr__tilt"><span class="spdr__spin"><span class="spdr__handle"></span><span class="spdr__handle spdr__handle--x"></span><span class="spdr__top"></span>' . $cube . $tip . '</span></span></span>';

	if ( ! empty( $s['game'] ) ) {
		$html .= '<button type="button" class="spdr__btn" aria-label="' . esc_attr__( 'Spin the dreidel', 'spinning-dreidel' ) . '" title="' . esc_attr__( 'Click to spin!', 'spinning-dreidel' ) . '">' . $scene . '</button>';
		$html .= '<span class="spdr__result" role="status" aria-live="polite"></span>';
	} else {
		$html .= '<span role="img" aria-label="' . esc_attr( $label ) . '">' . $scene . '</span>';
	}

	if ( ! empty( $s['closable'] ) && $floating ) {
		$html .= '<button type="button" class="spdr__close" aria-label="' . esc_attr__( 'Hide the dreidel', 'spinning-dreidel' ) . '">&times;</button>';
	}

	$html .= '</div>';
	return $html;
}

/**
 * Print the floating dreidel in the footer.
 */
function spdr_render_floating() {
	if ( spdr_should_float() ) {
		echo spdr_markup( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in spdr_markup().
	}
}
add_action( 'wp_footer', 'spdr_render_floating' );

/**
 * Shortcode: [spinning_dreidel] places an inline dreidel in content.
 *
 * @return string
 */
function spdr_shortcode() {
	$s = spdr_get_settings();
	if ( empty( $s['enabled'] ) || ! spdr_in_date_window( $s ) ) {
		return '';
	}
	spdr_enqueue();
	return spdr_markup( false );
}
add_shortcode( 'spinning_dreidel', 'spdr_shortcode' );

/**
 * Translations for the small script, printed only when it is enqueued.
 */
function spdr_script_strings() {
	if ( ! wp_script_is( 'spinning-dreidel', 'enqueued' ) ) {
		return;
	}
	wp_add_inline_script(
		'spinning-dreidel',
		'window.spdrL10n=' . wp_json_encode(
			array(
				'nun'   => __( 'Nun: nothing happens.', 'spinning-dreidel' ),
				'gimel' => __( 'Gimel: you win the whole pot!', 'spinning-dreidel' ),
				'hei'   => __( 'Hei: you win half the pot.', 'spinning-dreidel' ),
				'shin'  => __( 'Shin: put one in the pot.', 'spinning-dreidel' ),
			),
			JSON_HEX_TAG | JSON_HEX_AMP
		) . ';',
		'before'
	);
}
add_action( 'wp_print_footer_scripts', 'spdr_script_strings', 1 );

if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin.php';
}
