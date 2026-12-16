<?php
/**
 * Admin list columns for bookings and enquiries.
 *
 * @package JyothishiUncleCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JU_Admin_Lists {

	public static function hooks() {
		foreach ( array( 'customer_enquiry', 'website_registration', 'pooja_booking', 'product_enquiry', 'travel_booking', 'consultation_booking' ) as $type ) {
			add_filter( "manage_{$type}_posts_columns", array( __CLASS__, 'columns' ) );
			add_action( "manage_{$type}_posts_custom_column", array( __CLASS__, 'column' ), 10, 2 );
		}
		add_filter( 'manage_vendor_posts_columns', array( __CLASS__, 'vendor_columns' ) );
		add_action( 'manage_vendor_posts_custom_column', array( __CLASS__, 'vendor_column' ), 10, 2 );
		add_filter( 'manage_product_posts_columns', array( __CLASS__, 'product_columns' ) );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'product_column' ), 10, 2 );
		add_filter( 'manage_testimonial_posts_columns', array( __CLASS__, 'testimonial_columns' ) );
		add_action( 'manage_testimonial_posts_custom_column', array( __CLASS__, 'testimonial_column' ), 10, 2 );
		add_filter( 'manage_posts_columns', array( __CLASS__, 'article_columns' ) );
		add_action( 'manage_posts_custom_column', array( __CLASS__, 'article_column' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'block_customers' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
	}

	public static function vendor_columns( $columns ) {
		$next = array();
		foreach ( $columns as $key => $label ) {
			$next[ $key ] = $label;
			if ( 'title' === $key ) {
				$next['deity'] = 'Deity name';
			}
		}
		return $next;
	}

	public static function product_columns( $columns ) {
		$next = array();
		foreach ( $columns as $key => $label ) {
			$next[ $key ] = $label;
			if ( 'title' === $key ) {
				$next['card_label'] = 'Card label';
			}
		}
		return $next;
	}

	public static function product_column( $column, $post_id ) {
		if ( 'card_label' !== $column ) {
			return;
		}
		echo esc_html( (string) JU_REST_Serialize::meta( $post_id, 'card_label' ) );
	}

	public static function article_columns( $columns ) {
		$next = array();
		foreach ( $columns as $key => $label ) {
			$next[ $key ] = $label;
			if ( 'title' === $key ) {
				$next['action_label'] = 'Button';
			}
		}
		return $next;
	}

	public static function article_column( $column, $post_id ) {
		if ( 'action_label' !== $column ) {
			return;
		}
		echo esc_html( (string) JU_REST_Serialize::meta( $post_id, 'action_label' ) );
	}

	public static function testimonial_columns( $columns ) {
		$next = array();
		foreach ( $columns as $key => $label ) {
			$next[ $key ] = $label;
			if ( 'title' === $key ) {
				$next['location'] = 'Location';
				$next['service']  = 'Service';
			}
		}
		return $next;
	}

	public static function testimonial_column( $column, $post_id ) {
		if ( 'location' !== $column && 'service' !== $column ) {
			return;
		}
		echo esc_html( (string) JU_REST_Serialize::meta( $post_id, $column ) );
	}

	public static function vendor_column( $column, $post_id ) {
		if ( 'deity' !== $column ) {
			return;
		}
		echo esc_html( (string) JU_REST_Serialize::meta( $post_id, 'deity' ) );
	}

	public static function columns( $columns ) {
		$screen = get_current_screen();
		$type   = $screen ? $screen->post_type : '';
		$base   = array(
			'cb'     => $columns['cb'],
			'title'  => 'Record',
			'person' => 'Customer',
			'meta'   => 'Details',
			'status' => 'Status',
			'date'   => 'Date',
		);
		if ( 'pooja_booking' === $type ) {
			$base['meta'] = 'Pooja / date';
		}
		if ( 'product_enquiry' === $type ) {
			$base['meta'] = 'Product / qty';
		}
		if ( 'travel_booking' === $type ) {
			$base['meta'] = 'Yatra / dates';
		}
		if ( 'consultation_booking' === $type ) {
			$base['meta'] = 'Service / slot';
		}
		return $base;
	}

	public static function column( $column, $post_id ) {
		if ( 'person' === $column ) {
			echo esc_html( JU_REST_Serialize::meta( $post_id, 'customer_name' ) );
			echo '<br><span style="color:#646970;">' . esc_html( JU_REST_Serialize::meta( $post_id, 'email' ) ) . '</span>';
			return;
		}
		if ( 'status' === $column ) {
			$value = (string) JU_REST_Serialize::meta( $post_id, 'status', 'new' );
			if ( 'consultation_booking' === get_post_type( $post_id ) && isset( JU_Consultation_Schedule::status_choices()[ $value ] ) ) {
				echo esc_html( JU_Consultation_Schedule::status_choices()[ $value ] );
				return;
			}
			if ( 'pooja_booking' === get_post_type( $post_id ) && isset( JU_Pooja_Schedule::status_choices()[ $value ] ) ) {
				echo esc_html( JU_Pooja_Schedule::status_choices()[ $value ] );
				return;
			}
			if ( 'product_enquiry' === get_post_type( $post_id ) && isset( JU_Product_Schedule::status_choices()[ $value ] ) ) {
				echo esc_html( JU_Product_Schedule::status_choices()[ $value ] );
				return;
			}
			if ( 'travel_booking' === get_post_type( $post_id ) && isset( JU_Travel_Schedule::status_choices()[ $value ] ) ) {
				echo esc_html( JU_Travel_Schedule::status_choices()[ $value ] );
				return;
			}
			if ( 'customer_enquiry' === get_post_type( $post_id ) && isset( JU_Enquiry_Schedule::status_choices()[ $value ] ) ) {
				echo esc_html( JU_Enquiry_Schedule::status_choices()[ $value ] );
				return;
			}
			if ( 'website_registration' === get_post_type( $post_id ) && isset( JU_Registration_Schedule::status_choices()[ $value ] ) ) {
				echo esc_html( JU_Registration_Schedule::status_choices()[ $value ] );
				return;
			}
			echo esc_html( $value );
			return;
		}
		if ( 'meta' === $column ) {
			$type = get_post_type( $post_id );
			if ( 'pooja_booking' === $type ) {
				echo esc_html( JU_REST_Serialize::meta( $post_id, 'pooja_title' ) . ' · ' . JU_REST_Serialize::meta( $post_id, 'preferred_date' ) );
				$mode = (string) JU_REST_Serialize::meta( $post_id, 'offering_mode' );
				if ( $mode ) {
					echo '<br><span style="color:#646970;">' . esc_html( 'offline' === $mode ? 'Offline' : 'Online' );
					$vendor = (string) JU_REST_Serialize::meta( $post_id, 'vendor_name' );
					if ( $vendor ) {
						echo ' · ' . esc_html( $vendor );
					}
					echo '</span>';
				}
			} elseif ( 'product_enquiry' === $type ) {
				echo esc_html( JU_REST_Serialize::meta( $post_id, 'product_title' ) . ' × ' . JU_REST_Serialize::meta( $post_id, 'quantity' ) );
			} elseif ( 'travel_booking' === $type ) {
				echo esc_html( JU_REST_Serialize::meta( $post_id, 'travel_title' ) . ' · ' . JU_REST_Serialize::meta( $post_id, 'preferred_dates' ) );
			} elseif ( 'consultation_booking' === $type ) {
				$guide = JU_Consultation_Schedule::astrologer_label( (string) JU_REST_Serialize::meta( $post_id, 'astrologer_name' ) );
				$slot = (string) JU_REST_Serialize::meta( $post_id, 'slot_offer' );
				echo esc_html( $guide . ' · ' . JU_REST_Serialize::meta( $post_id, 'service_title' ) . ' · ' . JU_REST_Serialize::meta( $post_id, 'booking_date' ) . ' ' . JU_REST_Serialize::meta( $post_id, 'start_time' ) );
				if ( $slot ) {
					echo '<br><strong style="color:#8b6414;">' . esc_html( $slot ) . '</strong>';
				}
			} elseif ( 'customer_enquiry' === $type ) {
				$subject = JU_REST_Serialize::meta( $post_id, 'subject' );
				echo esc_html( $subject ? $subject : JU_REST_Serialize::meta( $post_id, 'mobile' ) );
			} elseif ( 'website_registration' === $type ) {
				$kind = (string) JU_REST_Serialize::meta( $post_id, 'account_type' );
				$source = JU_REST_Serialize::meta( $post_id, 'source' );
				$label = 'astrologer' === $kind ? 'Astrologer' : 'User';
				echo esc_html( $label . ( $source ? ' · ' . $source : '' ) );
			} else {
				echo esc_html( JU_REST_Serialize::meta( $post_id, 'mobile' ) );
			}
		}
	}

	public static function block_customers() {
		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}
		$user = wp_get_current_user();
		if ( $user && in_array( 'customer', (array) $user->roles, true ) && ! current_user_can( 'manage_options' ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
	}

	public static function admin_bar( $show ) {
		$user = wp_get_current_user();
		if ( $user && in_array( 'customer', (array) $user->roles, true ) ) {
			return false;
		}
		return $show;
	}
}
