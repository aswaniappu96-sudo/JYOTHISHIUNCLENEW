<?php
/**
 * Shape WordPress content for the public API. Never expose prices or private contacts.
 *
 * @package JyothishiUncleCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JU_REST_Serialize {

	public static function public_text( $text ) {
		$next = preg_replace( '/\bAnjoor[\s\-–—]*Kalarikkal\b/iu', '', (string) $text );
		if ( null === $next ) {
			return (string) $text;
		}
		$next = preg_replace( '/\s{2,}/u', ' ', $next );
		$next = preg_replace( '/^[\s,·–—\-]+|[\s,·]+$/u', '', (string) $next );
		return trim( (string) $next );
	}

	public static function title( WP_Post $post ) {
		return self::public_text( html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	public static function pooja( WP_Post $post ) {
		return array_merge(
			self::card( $post ),
			array(
				'full_description' => self::html_meta( $post->ID, 'full_description', $post->post_content ),
				'deity'            => (string) self::meta( $post->ID, 'deity' ),
				'duration_minutes' => (int) self::meta( $post->ID, 'duration_minutes', 0 ),
				'card_note'        => (string) self::meta( $post->ID, 'card_note' ),
				'benefits'         => self::html_meta( $post->ID, 'benefits' ),
				'requirements'     => self::html_meta( $post->ID, 'requirements' ),
				'gallery'          => self::gallery( $post->ID ),
				'booking_enabled'  => (bool) self::meta( $post->ID, 'booking_enabled', true ),
				'categories'       => self::post_terms( $post->ID, 'pooja_category' ),
				'whatsapp_message' => (string) self::meta( $post->ID, 'whatsapp_message', 'Hello, I am interested in ' . $post->post_title . '.' ),
				'i18n'             => self::i18n_pack(
					$post->ID,
					array( 'title', 'deity', 'card_note', 'short_description', 'full_description', 'benefits', 'requirements' ),
					array( 'full_description', 'benefits', 'requirements' )
				),
			)
		);
	}

	public static function vendor( WP_Post $post ) {
		return array_merge(
			self::card( $post ),
			array(
				'location'         => self::public_text( (string) self::meta( $post->ID, 'location' ) ),
				'deity'            => self::public_text( (string) self::meta( $post->ID, 'deity' ) ),
				'full_description' => self::html_meta( $post->ID, 'full_description', $post->post_content ),
				'pooja_ids'        => self::temple_pooja_ids( $post->ID ),
				'i18n'             => self::i18n_pack(
					$post->ID,
					array( 'title', 'deity', 'location', 'short_description', 'full_description' ),
					array( 'full_description' )
				),
			)
		);
	}

	public static function product( WP_Post $post ) {
		return array_merge(
			self::card( $post ),
			array(
				'full_description' => self::html_meta( $post->ID, 'full_description', $post->post_content ),
				'card_label'       => (string) self::meta( $post->ID, 'card_label' ),
				'product_info'     => self::html_meta( $post->ID, 'product_info' ),
				'availability'     => (string) self::meta( $post->ID, 'availability', 'in_stock' ),
				'categories'       => self::post_terms( $post->ID, 'product_category' ),
				'gallery'          => self::gallery( $post->ID ),
				'whatsapp_message' => (string) self::meta( $post->ID, 'whatsapp_message', 'Hello, I am interested in ' . $post->post_title . '.' ),
				'i18n'             => self::i18n_pack(
					$post->ID,
					array( 'title', 'card_label', 'short_description', 'full_description', 'product_info' ),
					array( 'full_description', 'product_info' )
				),
			)
		);
	}

	public static function service( WP_Post $post ) {
		return array_merge(
			self::card( $post ),
			array(
				'full_description'  => self::html_meta( $post->ID, 'full_description', $post->post_content ),
				'duration_minutes'  => (int) self::meta( $post->ID, 'duration_minutes', 30 ),
				'booking_enabled'   => (bool) self::meta( $post->ID, 'booking_enabled', true ),
				'whatsapp_message'  => (string) self::meta( $post->ID, 'whatsapp_message', 'Hello, I would like to book an astrology consultation.' ),
				'i18n'              => self::i18n_pack(
					$post->ID,
					array( 'title', 'short_description', 'full_description' ),
					array( 'full_description' )
				),
			)
		);
	}

	public static function astrologer( WP_Post $post ) {
		return array_merge(
			self::card( $post ),
			array(
				'specialty'          => (string) self::meta( $post->ID, 'specialty' ),
				'location'           => (string) self::meta( $post->ID, 'location' ),
				'full_description'   => self::html_meta( $post->ID, 'full_description', $post->post_content ),
				'first_session_note' => (string) self::meta( $post->ID, 'first_session_note', 'First call and chat are free.' ),
				'i18n'               => self::i18n_pack(
					$post->ID,
					array( 'title', 'specialty', 'location', 'short_description', 'full_description', 'first_session_note' ),
					array( 'full_description' )
				),
			)
		);
	}

	public static function travel( WP_Post $post ) {
		return array_merge(
			self::card( $post ),
			array(
				'location'           => (string) self::meta( $post->ID, 'location' ),
				'full_description'   => self::html_meta( $post->ID, 'full_description', $post->post_content ),
				'travel_information' => self::html_meta( $post->ID, 'travel_information' ),
				'phone'              => (string) self::meta( $post->ID, 'phone' ),
				'gallery'            => self::gallery( $post->ID ),
				'whatsapp_message'   => (string) self::meta( $post->ID, 'whatsapp_message', 'Hello, I need guidance for ' . $post->post_title . '.' ),
				'i18n'               => self::i18n_pack(
					$post->ID,
					array( 'title', 'location', 'short_description', 'full_description', 'travel_information' ),
					array( 'full_description', 'travel_information' )
				),
			)
		);
	}

	public static function faq( WP_Post $post ) {
		return array(
			'id'            => $post->ID,
			'slug'          => $post->post_name,
			'question'      => self::title( $post ),
			'answer'        => wp_kses_post( $post->post_content ),
			'display_order' => (int) self::meta( $post->ID, 'display_order', 10 ),
		);
	}

	public static function testimonial( WP_Post $post ) {
		return array(
			'id'            => $post->ID,
			'name'          => self::title( $post ),
			'location'      => (string) self::meta( $post->ID, 'location' ),
			'service'       => (string) self::meta( $post->ID, 'service' ),
			'review'        => (string) self::meta( $post->ID, 'review' ),
			'rating'        => (int) self::meta( $post->ID, 'rating', 5 ),
			'image'         => self::image( get_post_thumbnail_id( $post ) ),
			'display_order' => (int) self::meta( $post->ID, 'display_order', 10 ),
			'i18n'          => self::i18n_pack(
				$post->ID,
				array( 'name', 'location', 'service', 'review' )
			),
		);
	}

	public static function article( WP_Post $post ) {
		$cats = wp_get_post_terms( $post->ID, 'category', array( 'fields' => 'names' ) );
		$tags = wp_get_post_terms( $post->ID, 'post_tag', array( 'fields' => 'names' ) );

		return array(
			'id'            => $post->ID,
			'slug'          => $post->post_name,
			'title'         => self::title( $post ),
			'excerpt'       => wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 24 ) ),
			'content'       => wp_kses_post( apply_filters( 'the_content', $post->post_content ) ),
			'date'          => get_post_time( 'c', true, $post ),
			'featured_image'=> self::image( get_post_thumbnail_id( $post ) ),
			'categories'    => is_wp_error( $cats ) ? array() : array_values( $cats ),
			'tags'          => is_wp_error( $tags ) ? array() : array_values( $tags ),
			'writer_name'   => sanitize_text_field( (string) self::meta( $post->ID, 'writer_name' ) ),
			'category_name' => sanitize_text_field( (string) self::meta( $post->ID, 'category_name' ) ),
			'action_label'  => sanitize_text_field( (string) self::meta( $post->ID, 'action_label' ) ),
			'action_kind'   => sanitize_key( (string) self::meta( $post->ID, 'action_kind' ) ),
			'i18n'          => self::i18n_pack(
				$post->ID,
				array( 'title', 'excerpt', 'writer_name', 'category_name', 'action_label', 'content' ),
				array( 'content' )
			),
		);
	}

	public static function page( WP_Post $post ) {
		$about_body = (string) self::meta( $post->ID, 'about_body' );
		if ( $about_body !== '' ) {
			$about_body = wp_kses_post( apply_filters( 'the_content', $about_body ) );
		}
		$text_keys = array(
			'eyebrow',
			'hero_copy',
			'root_1_title',
			'root_1_copy',
			'root_2_title',
			'root_2_copy',
			'root_3_title',
			'root_3_copy',
			'root_4_title',
			'root_4_copy',
			'about_eyebrow',
			'about_lead',
			'about_accent',
			'portrait_name',
			'portrait_caption',
			'tantric_eyebrow',
			'tantric_lead',
			'tantric_accent',
			'tantric_copy',
			'list_eyebrow',
			'list_title',
			'list_copy',
			'list2_eyebrow',
			'list2_title',
			'list2_copy',
			'photos_eyebrow',
			'photos_lead',
			'photos_copy',
			'photo1_badge',
			'photo1_title',
			'photo1_copy',
			'photo2_badge',
			'cta_eyebrow',
			'cta_title',
			'cta_copy',
			'cta_button',
			'cta_button_2',
			'cta_button_3',
			'proof_1_title',
			'proof_1_copy',
			'proof_2_title',
			'proof_2_copy',
			'proof_3_title',
			'proof_3_copy',
			'unique_eyebrow',
			'unique_title',
			'unique_copy',
			'unique_1_title',
			'unique_1_copy',
			'unique_1_note',
			'unique_2_title',
			'unique_2_copy',
			'unique_2_note',
			'unique_3_title',
			'unique_3_copy',
			'unique_3_note',
			'unique_4_title',
			'unique_4_copy',
			'unique_4_note',
			'stat_1_value',
			'stat_1_note',
			'stat_2_value',
			'stat_2_note',
			'stat_3_value',
			'stat_3_note',
			'stat_4_value',
			'stat_4_note',
			'wisdom_eyebrow',
			'wisdom_title',
			'wisdom_copy',
			'wisdom_1_kicker',
			'wisdom_1_title',
			'wisdom_1_copy',
			'wisdom_1_left',
			'wisdom_1_right',
			'wisdom_2_kicker',
			'wisdom_2_title',
			'wisdom_2_copy',
			'wisdom_2_left',
			'wisdom_2_right',
			'wisdom_3_kicker',
			'wisdom_3_title',
			'wisdom_3_copy',
			'wisdom_3_left',
			'wisdom_3_right',
			'image_1_title',
			'image_1_copy',
			'image_2_title',
			'image_2_copy',
		);
		$data = array(
			'id'             => $post->ID,
			'slug'           => $post->post_name,
			'title'          => self::title( $post ),
			'content'        => wp_kses_post( apply_filters( 'the_content', $post->post_content ) ),
			'about_body'     => $about_body,
			'featured_image' => self::image( get_post_thumbnail_id( $post ) ),
			'image_1'        => self::field_image( $post->ID, 'image_1' ),
			'image_2'        => self::field_image( $post->ID, 'image_2' ),
		);
		foreach ( $text_keys as $key ) {
			$data[ $key ] = (string) self::meta( $post->ID, $key );
		}
		$data['i18n'] = self::i18n_pack(
			$post->ID,
			array_merge( array( 'title', 'content', 'about_body' ), $text_keys ),
			array( 'content', 'about_body' )
		);
		return $data;
	}

	public static function card( WP_Post $post ) {
		return array(
			'id'                => $post->ID,
			'slug'              => $post->post_name,
			'title'             => self::title( $post ),
			'short_description' => (string) self::meta( $post->ID, 'short_description', $post->post_excerpt ),
			'featured_image'    => self::image( get_post_thumbnail_id( $post ) ),
			'display_order'     => (int) self::meta( $post->ID, 'display_order', 10 ),
			'show_on_homepage'  => self::bool_meta( $post->ID, 'show_on_homepage' ),
		);
	}

	public static function i18n_pack( $post_id, $keys, $html_keys = array() ) {
		$out     = array();
		$locales = class_exists( 'JU_I18n' ) ? JU_I18n::content_locales() : array();
		if ( ! $locales ) {
			$locales = array(
				array( 'id' => 'hi' ),
				array( 'id' => 'ta' ),
				array( 'id' => 'ml' ),
				array( 'id' => 'kn' ),
				array( 'id' => 'te' ),
			);
		}

		foreach ( $locales as $locale ) {
			$id   = sanitize_key( $locale['id'] );
			$pack = array();
			foreach ( $keys as $key ) {
				$raw = self::meta( $post_id, $key . '_' . $id, '' );
				if ( '' === $raw || null === $raw || false === $raw ) {
					continue;
				}
				$text = (string) $raw;
				if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
					continue;
				}
				$pack[ $key ] = self::public_text( in_array( $key, $html_keys, true ) ? wp_kses_post( $text ) : $text );
			}
			if ( $pack ) {
				$out[ $id ] = $pack;
			}
		}

		return $out;
	}

	public static function temple_pooja_ids( $post_id ) {
		$raw = self::meta( $post_id, 'temple_poojas', array() );
		if ( ! is_array( $raw ) ) {
			$raw = $raw ? array( $raw ) : array();
		}
		$ids = array();
		foreach ( $raw as $id ) {
			$id = (int) $id;
			if ( $id > 0 && 'pooja' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
				$ids[] = $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	public static function meta( $post_id, $key, $default = '' ) {
		if ( function_exists( 'get_field' ) ) {
			$value = get_field( $key, $post_id );
			if ( null !== $value && false !== $value && '' !== $value ) {
				return $value;
			}
		}

		$value = get_post_meta( $post_id, $key, true );
		return ( '' === $value || null === $value ) ? $default : $value;
	}

	public static function bool_meta( $post_id, $key ) {
		$raw = null;
		if ( function_exists( 'get_field' ) ) {
			$raw = get_field( $key, $post_id );
			if ( is_bool( $raw ) ) {
				return $raw;
			}
		}
		if ( null === $raw || '' === $raw ) {
			$raw = get_post_meta( $post_id, $key, true );
		}
		if ( is_bool( $raw ) ) {
			return $raw;
		}
		if ( is_numeric( $raw ) ) {
			return 1 === (int) $raw;
		}
		return in_array( strtolower( trim( (string) $raw ) ), array( '1', 'true', 'yes', 'on' ), true );
	}

	private static function html_meta( $post_id, $key, $fallback = '' ) {
		$value = self::meta( $post_id, $key, $fallback );
		return wp_kses_post( (string) $value );
	}

	private static function gallery( $post_id ) {
		$ids = JU_Gallery_Meta::get_ids( $post_id );
		$out = array();
		foreach ( $ids as $id ) {
			$image = self::image( $id );
			if ( $image ) {
				$out[] = $image;
			}
		}
		return $out;
	}

	public static function term_list( $taxonomy ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $term ) {
			$out[] = array(
				'slug' => $term->slug,
				'name' => html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);
		return $out;
	}

	public static function post_terms( $post_id, $taxonomy ) {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $term ) {
			$out[] = array(
				'slug' => $term->slug,
				'name' => html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			);
		}
		return $out;
	}

	public static function field_image( $post_id, $key ) {
		$value = self::meta( $post_id, $key, 0 );
		if ( is_array( $value ) ) {
			if ( ! empty( $value['ID'] ) ) {
				return self::image( (int) $value['ID'] );
			}
			if ( ! empty( $value['id'] ) ) {
				return self::image( (int) $value['id'] );
			}
		}

		return self::image( (int) $value );
	}

	public static function image( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( ! $attachment_id ) {
			return null;
		}

		$url = wp_get_attachment_image_url( $attachment_id, 'large' );
		if ( ! $url ) {
			return null;
		}

		$alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

		return array(
			'id'    => $attachment_id,
			'url'   => $url,
			'alt'   => $alt ? self::public_text( $alt ) : '',
			'full'  => wp_get_attachment_image_url( $attachment_id, 'full' ),
			'thumb' => wp_get_attachment_image_url( $attachment_id, 'medium' ),
		);
	}
}
