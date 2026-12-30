<?php
/**
 * Authoritative display service.
 *
 * @package QuixWP\FreeShippingProgress
 */

namespace QuixWP\FreeShippingProgress\Shipping;

use QuixWP\FreeShippingProgress\Core\Settings;
defined( 'ABSPATH' ) || exit;

/** Read-only projection of WooCommerce's shipping configuration and rates. */
final class Progress {
	/**
	 * Calculate without initiating sessions, calculating totals or changing rates.
	 *
	 * @return array Public display data; never includes addresses or coupon codes.
	 */
	public function calculate() {
		$settings = Settings::get();
		$result   = array(
			'visible'  => false,
			'state'    => 'hidden',
			'items'    => array(),
			'currency' => get_woocommerce_currency(),
		);
		$cart     = WC()->cart;
		if ( ! $settings['enabled'] || ! $cart ) {
			return $result;
		}
		if ( $cart->is_empty() ) {
			if ( ! $settings['hide_empty'] ) {
				$result['items'][] = $this->neutral( __( 'Add items to see free shipping progress.', 'quixwp-free-shipping-progress' ) );
			}
			return $this->finish( $result );
		}
		if ( ! $cart->needs_shipping() ) {
			return $result;
		}
		$packages   = $cart->get_shipping_packages();
		$calculated = WC()->shipping()->get_packages();
		$chosen     = WC()->session ? WC()->session->get( 'chosen_shipping_methods', array() ) : array();
		$has_coupon = false;
		foreach ( $cart->get_coupons() as $coupon ) {
			if ( $coupon->is_valid() && $coupon->get_free_shipping() ) {
				$has_coupon = true;
				break;
			}
		}
		$zones = array();
		foreach ( $packages as $index => $package ) {
			// Blocks can calculate shipping without setting the classic customer flag.
			// A default country and state alone do not confirm a destination.
			$destination = $package['destination'] ?? array();
			$address_set = ! empty( $destination['postcode'] ) || ! empty( $destination['address_1'] ) || ! empty( $destination['city'] );
			$rated       = method_exists( $cart, 'has_calculated_shipping' ) ? $cart->has_calculated_shipping() : isset( $calculated[ $index ]['rates'] );
			$confirmed   = WC()->customer && ( WC()->customer->has_calculated_shipping() || ( $address_set && $rated ) );
			if ( ! $confirmed || empty( $destination['country'] ) ) {
				$result['items'][] = $this->neutral( __( 'Enter your shipping address to check free shipping availability.', 'quixwp-free-shipping-progress' ) );
				break;
			}
			$zone = \WC_Shipping_Zones::get_zone_matching_package( $package );
			$id   = $zone->get_id();
			if ( ! isset( $zones[ $id ] ) ) {
				$zones[ $id ] = $zone->get_shipping_methods( true );
			}
			$best = null;
			foreach ( $zones[ $id ] as $method ) {
				if ( 'free_shipping' !== $method->id || ! $method instanceof \WC_Shipping_Free_Shipping ) {
					continue;
				}
				$threshold = (float) $method->min_amount;
				// Converted amounts require an explicit integration contract. Never guess rates.
				$currency_safe = Currency::is_native();
				/**
				 * Confirm that the method threshold and cart totals use the same currency.
				 *
				 * @param bool $currency_safe Safe by default only in the base currency.
				 * @param object $method Native shipping method.
				 */
				$currency_safe = (bool) apply_filters( 'quixwp_free_shipping_progress_currency_supported', $currency_safe, $method );
				/**
				 * Supply a converted native threshold after confirming currency support.
				 *
				 * @param float $threshold Native threshold.
				 * @param object $method Native shipping method.
				 */
				$threshold = apply_filters( 'quixwp_free_shipping_progress_threshold', $threshold, $method );
				if ( ! $currency_safe || ! is_numeric( $threshold ) || ! is_finite( (float) $threshold ) || $threshold < 0 ) {
					$candidate = $this->neutral( __( 'Check shipping options at checkout for free shipping availability.', 'quixwp-free-shipping-progress' ) );
				} else {
					$candidate = Rule::evaluate( $method->requires, (float) $threshold, $cart->get_displayed_subtotal(), $cart->get_discount_total(), $cart->get_discount_tax(), $cart->display_prices_including_tax(), $method->ignore_discounts, $has_coupon, wc_get_price_decimals() );
					$available = false;
					$selected  = false;
					// Only inspect rates belonging to the current destination AND contents.
					$current = isset( $calculated[ $index ] ) && $this->same_package( $package, $calculated[ $index ] );
					if ( $current ) {
						foreach ( $calculated[ $index ]['rates'] ?? array() as $rate_id => $rate ) {
							if ( 'free_shipping' === $rate->get_method_id() && (int) $method->instance_id === (int) $rate->get_instance_id() && 0.0 === (float) $rate->get_cost() && 0.0 === (float) array_sum( $rate->get_taxes() ) ) {
								$available = true;
								$selected  = isset( $chosen[ $index ] ) && $chosen[ $index ] === $rate_id;
							}
						}
					}
					$candidate['state']     = $available ? ( $selected ? 'selected' : 'available' ) : ( $candidate['eligible'] ? 'conditional' : 'progress' );
					$candidate['available'] = $available;
					$candidate['selected']  = $selected;
					$candidate['message']   = $this->message( $candidate, $settings );
				}
				// Prefer confirmed availability, otherwise the least remaining spend.
				if ( null === $best || ( ! empty( $candidate['available'] ) && empty( $best['available'] ) ) || ( empty( $best['available'] ) && isset( $candidate['remaining'] ) && ( ! isset( $best['remaining'] ) || $candidate['remaining'] < $best['remaining'] ) ) ) {
					$best = $candidate;
				}
			}
			if ( null !== $best ) {
				$best['label']     = count( $packages ) > 1 ? sprintf( /* translators: %d: package position. */ __( 'Shipping package %d', 'quixwp-free-shipping-progress' ), count( $result['items'] ) + 1 ) : '';
				$result['items'][] = $best;
			} elseif ( count( $packages ) > 1 ) {
				$result['items'][] = $this->neutral( __( 'Free shipping is not configured for this package.', 'quixwp-free-shipping-progress' ) );
			}
		}
		return $this->finish( $result );
	}
	/**
	 * Compare shipping inputs without causing a shipping calculation.
	 *
	 * @param array $a Current package.
	 * @param array $b Calculated package.
	 * @return bool Whether shipping inputs match.
	 */
	private function same_package( $a, $b ) {
		unset( $a['rates'], $b['rates'] );
		return $a == $b; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- WC package data includes equivalent numeric strings.
	}
	/**
	 * Create a nonmonetary state.
	 *
	 * @param string $message Customer message.
	 * @return array Safe neutral item.
	 */
	private function neutral( $message ) {
		return array(
			'state'      => 'neutral',
			'progress'   => null,
			'threshold'  => null,
			'remaining'  => null,
			'cart_total' => null,
			'available'  => false,
			'selected'   => false,
			'message'    => $message,
			'label'      => '',
		);
	}
	/**
	 * Format monetary tokens as plain text using WooCommerce formatting.
	 *
	 * @param array $item Rule result.
	 * @param array $settings Settings.
	 * @return string Message.
	 */
	private function message( $item, $settings ) {
		if ( $item['available'] ) {
			$message = $item['selected'] ? __( 'Free shipping is selected for this package.', 'quixwp-free-shipping-progress' ) : $settings['success_message'];
		} elseif ( '' === $item['requires'] || ( 'coupon' === $item['requires'] && $item['has_coupon'] ) ) {
			$message = __( 'Check shipping options for free shipping availability.', 'quixwp-free-shipping-progress' );
		} elseif ( 'coupon' === $item['requires'] ) {
			$message = $settings['coupon_message'];
		} elseif ( $item['remaining'] > 0 ) {
			$message = $settings['progress_message'];
			if ( 'both' === $item['requires'] && ! $item['has_coupon'] ) {
				$message .= ' ' . $settings['coupon_message'];
			}
		} elseif ( $item['coupon_required'] && ! $item['has_coupon'] ) {
			$message = $settings['coupon_message'];
		} else {
			$message = __( 'The spending minimum is met. Check shipping options for availability.', 'quixwp-free-shipping-progress' );
		}
		$tokens = array();
		foreach ( array( 'remaining', 'threshold', 'cart_total' ) as $key ) {
			$tokens[ '{' . $key . '}' ] = null === $item[ $key ] ? '' : html_entity_decode( wp_strip_all_tags( wc_price( $item[ $key ] ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		}
		/**
		 * Filter customer-facing text only; does not alter qualification.
		 *
		 * @param string $message Expanded message.
		 * @param array $item Read-only rule data.
		 */
		return sanitize_text_field( apply_filters( 'quixwp_free_shipping_progress_message', strtr( $message, $tokens ), $item ) );
	}
	/**
	 * Finalize visibility without allowing filters to manufacture eligibility.
	 *
	 * @param array $result Calculated data.
	 * @return array Public model.
	 */
	private function finish( $result ) {
		/**
		 * Customize display text only. Numeric and eligibility fields are immutable.
		 *
		 * @param array $result Public display model.
		 */
		$display = apply_filters( 'quixwp_free_shipping_progress_display_data', $result );
		if ( is_array( $display ) && isset( $display['items'] ) && is_array( $display['items'] ) ) {
			foreach ( $result['items'] as $index => &$item ) {
				foreach ( array( 'message', 'label' ) as $key ) {
					if ( isset( $display['items'][ $index ][ $key ] ) && is_string( $display['items'][ $index ][ $key ] ) ) {
						$item[ $key ] = sanitize_text_field( $display['items'][ $index ][ $key ] );
					}
				}
			}
			unset( $item );
		}
		$result['visible'] = ! empty( $result['items'] );
		$result['state']   = $result['visible'] ? 'ready' : 'hidden';
		/**
		 * Observe calculated display data; eligibility fields are immutable here.
		 *
		 * @param array $result Public display data.
		 */
		do_action( 'quixwp_free_shipping_progress_calculated', $result );
		/**
		 * Suppress the indicator. Cannot reveal unavailable data.
		 *
		 * @param bool $visible Visibility.
		 * @param array $result Public model.
		 */
		$result['visible'] = $result['visible'] && (bool) apply_filters( 'quixwp_free_shipping_progress_visible', $result['visible'], $result );
		return $result;
	}
}
