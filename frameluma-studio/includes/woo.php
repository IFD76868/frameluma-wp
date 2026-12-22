<?php
/**
 * WooCommerce: חנות בקופה, זיכוי חבילה אחרי תשלום מאומת, עמוד אישור הזמנה, הזמנות החנות.
 * חבילות מזוהות לפי מק״ט: FL-ONCE-20, FL-ONCE-50, FL-MONTH-20, FL-MONTH-50.
 * תשלום חוזר של מנוי (אם WooCommerce Subscriptions פעיל) הוא הזמנה חדשה ששולמה, ולכן מזכה מחזור חדש.
 *
 * @package frameluma-studio
 */

if ( ! function_exists( 'fls_store_orders' ) ) {
	/** @return WC_Order[] הזמנות החנות בלבד. */
	function fls_store_orders( $store_id ) {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}
		return wc_get_orders(
			array(
				'limit'      => 100,
				'type'       => 'shop_order',
				'meta_key'   => '_fls_store_id', // phpcs:ignore
				'meta_value' => (int) $store_id, // phpcs:ignore
				'orderby'    => 'date',
				'order'      => 'DESC',
			)
		);
	}
}

/** קופה רק אחרי זיהוי: אורח מופנה לכניסה (עם יצירת חשבון) וחוזר לקופה. */
add_action(
	'template_redirect',
	function () {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_user_logged_in() || is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
			return;
		}
		wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( wc_get_checkout_url() ), home_url( '/studio/login/' ) ) );
		exit;
	}
);

/** שדה ״חנות״ בקופת הבלוקים (WooCommerce 8.9+). */
add_action(
	'woocommerce_init',
	function () {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		woocommerce_register_additional_checkout_field(
			array(
				'id'       => 'frameluma/store-name',
				'label'    => 'שם החנות שלכם',
				'location' => 'order',
				'type'     => 'text',
				'required' => true,
			)
		);
	}
);

/** קופה קלאסית: אותו שדה. */
add_filter(
	'woocommerce_checkout_fields',
	function ( $fields ) {
		$fields['order']['fls_store_name'] = array(
			'label'    => 'שם החנות שלכם',
			'required' => true,
			'priority' => 1,
			'default'  => ( $s = fls_owned_store( get_current_user_id() ) ) ? $s->name : '',
		);
		return $fields;
	}
);

/** @return object|null החנות הראשונה שהמשתמש בעלים בה. */
function fls_owned_store( $user_id ) {
	if ( ! $user_id ) {
		return null;
	}
	foreach ( FL_Stores::for_user( $user_id ) as $s ) {
		if ( 'owner' === $s->member_role ) {
			$cur = (int) get_user_meta( $user_id, 'fls_store', true );
			if ( ! $cur || $cur === (int) $s->id ) {
				return $s;
			}
		}
	}
	foreach ( FL_Stores::for_user( $user_id ) as $s ) {
		if ( 'owner' === $s->member_role ) {
			return $s;
		}
	}
	return null;
}

/** בעת יצירת הזמנה: גרסת תנאים וחנות. */
add_action(
	'woocommerce_checkout_create_order',
	function ( $order ) {
		$order->update_meta_data( '_fls_terms_version', get_option( 'fls_terms_version', '0.1' ) );
		$name = sanitize_text_field( wp_unslash( $_POST['fls_store_name'] ?? '' ) );
		if ( $name ) {
			$order->update_meta_data( '_fls_store_name', $name );
		}
	}
);
add_action(
	'woocommerce_store_api_checkout_update_order_from_request',
	function ( $order ) {
		$order->update_meta_data( '_fls_terms_version', get_option( 'fls_terms_version', '0.1' ) );
	}
);

/**
 * זיכוי החבילה מהזמנה ששולמה. אידמפוטנטי לכל שורת הזמנה.
 *
 * @param int $order_id הזמנה.
 */
function fls_grant_from_order( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! $order->is_paid() ) {
		return;
	}
	$items = array();
	foreach ( $order->get_items() as $item_id => $item ) {
		$p = $item->get_product();
		if ( $p && isset( FL_Units::PLANS[ $p->get_sku() ] ) ) {
			$items[ $item_id ] = array( $item, FL_Units::PLANS[ $p->get_sku() ], $p->get_sku() );
		}
	}
	if ( ! $items ) {
		return;
	}
	$store_id = (int) $order->get_meta( '_fls_store_id' );
	if ( ! $store_id ) {
		$uid   = (int) $order->get_customer_id();
		$owned = fls_owned_store( $uid );
		if ( $owned ) {
			$store_id = (int) $owned->id;
		} else {
			$name = $order->get_meta( '_fls_store_name' );
			if ( ! $name ) {
				$name = $order->get_meta( '_wc_other/frameluma/store-name' );
			}
			if ( ! $name ) {
				$name = $order->get_billing_company() ? $order->get_billing_company() : trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
			}
			$store_id = FL_Stores::create( $name ? $name : 'חנות ' . $order_id, $uid, array( 'notify_email' => '' ) );
			if ( $uid ) {
				update_user_meta( $uid, 'fls_store', $store_id );
			}
		}
		$order->update_meta_data( '_fls_store_id', $store_id );
		$order->save();
	}
	$paid = $order->get_date_paid() ? $order->get_date_paid()->getTimestamp() : FL_Clock::now();
	foreach ( $items as $item_id => list( $item, $plan, $sku ) ) {
		$qty   = max( 1, (int) $item->get_quantity() );
		$units = $plan['units'] * $qty;
		// מחיר נטו ששולם ליחידה: אחרי הנחה, לפני מע״מ, באגורות.
		$unit_price = (int) round( ( (float) $item->get_total() * 100 ) / $units );
		FL_Units::grant(
			$store_id,
			$plan['kind'],
			$units,
			'order:' . (int) $order_id . ':item:' . (int) $item_id,
			array(
				'plan'          => $sku,
				'unit_price'    => $unit_price,
				'currency'      => $order->get_currency(),
				'order_id'      => (int) $order_id,
				'starts_at'     => $paid,
				'terms_version' => (string) $order->get_meta( '_fls_terms_version' ),
			)
		);
	}
	$order->add_order_note( 'FrameLuma: החבילה זוכתה לחנות ' . $store_id . '.' );
}
add_action( 'woocommerce_payment_complete', 'fls_grant_from_order' );
add_action( 'woocommerce_order_status_processing', 'fls_grant_from_order' );
add_action( 'woocommerce_order_status_completed', 'fls_grant_from_order' );

/** חבילה דיגיטלית: הזמנה ששולמה עוברת ישר להושלמה. */
add_filter(
	'woocommerce_payment_complete_order_status',
	function ( $status, $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return $status;
		}
		foreach ( $order->get_items() as $item ) {
			$p = $item->get_product();
			if ( ! $p || ! isset( FL_Units::PLANS[ $p->get_sku() ] ) ) {
				return $status;
			}
		}
		return 'completed';
	},
	10,
	2
);

/**
 * RECEIPT: מצב לפי ההזמנה בלבד (חזרה מהסליקה אינה אסמכתת תשלום).
 * ממתין · נכשל (תשלום חוזר) · שולם ומעדכן · פעיל. אירוע רכישה פעם אחת להזמנה מאומתת.
 */
add_action(
	'woocommerce_thankyou',
	function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		global $wpdb;
		$granted = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . FL_DB::t( 'grants' ) . ' WHERE order_id=%d', $order_id ) );
		echo '<section class="fls-receipt" aria-live="polite">';
		if ( $order->has_status( 'failed' ) ) {
			echo '<h2>התשלום לא עבר</h2><p>לא חויבתם. אפשר לנסות שוב.</p><p><a class="button" href="' . esc_url( $order->get_checkout_payment_url() ) . '">תשלום חוזר</a></p>';
		} elseif ( ! $order->is_paid() ) {
			echo '<h2>ממתינים לאישור התשלום</h2><p>נעדכן במייל כשהתשלום יאושר. אין צורך לשלם שוב.</p><p><a href="' . esc_url( add_query_arg( array() ) ) . '">רענון</a></p>';
		} elseif ( ! $granted ) {
			echo '<h2>התשלום אושר</h2><p>מעדכנים את החבילה בסטודיו. זה לוקח רגע.</p><p><a href="' . esc_url( add_query_arg( array() ) ) . '">רענון</a></p>';
		} else {
			echo '<h2>החבילה פעילה</h2><p>היחידות זמינות בסטודיו.</p><p><a class="button" href="' . esc_url( home_url( '/studio/package/' ) ) . '">לחבילה שלי</a></p>';
		}
		echo '</section>';
		if ( $order->is_paid() && ! $order->get_meta( '_fls_purchase_tracked' ) ) {
			$items = array();
			foreach ( $order->get_items() as $item ) {
				$p       = $item->get_product();
				$items[] = array( 'item_id' => $p ? $p->get_sku() : '', 'item_name' => $item->get_name(), 'price' => (float) $item->get_total(), 'quantity' => (int) $item->get_quantity() );
			}
			$payload = array(
				'event'     => 'purchase',
				'ecommerce' => array( 'transaction_id' => (string) $order->get_order_number(), 'value' => (float) $order->get_total() - (float) $order->get_total_tax(), 'tax' => (float) $order->get_total_tax(), 'currency' => $order->get_currency(), 'items' => $items ),
			);
			echo '<script>window.dataLayer=window.dataLayer||[];window.dataLayer.push(' . wp_json_encode( $payload ) . ');</script>';
			$order->update_meta_data( '_fls_purchase_tracked', 1 );
			$order->save();
		}
	},
	5
);

/** החזר שאושר: הערה בהזמנה. ההחזר הכספי עצמו מתבצע ידנית אצל הסולק / ב-WooCommerce. */
add_action(
	'fls_refund_approved',
	function ( $request, $amount ) {
		global $wpdb;
		$g = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'grants' ) . ' WHERE id=%d', $request->grant_id ) );
		if ( $g && $g->order_id && function_exists( 'wc_get_order' ) ) {
			$o = wc_get_order( $g->order_id );
			if ( $o ) {
				$o->add_order_note( 'FrameLuma: אושרה בקשת החזר על ' . (int) $request->qty . ' יחידות, ' . fls_money( (int) $amount ) . ' לפני מע״מ. לבצע את ההחזר הכספי בסולק או בכפתור ההחזר של WooCommerce.' );
			}
		}
	},
	10,
	2
);

/** ביטול חידוש: אם יש WooCommerce Subscriptions, המנוי עובר לביטול בסוף התקופה. */
add_action(
	'fls_renewal_cancelled',
	function ( $store, $sub ) {
		if ( ! function_exists( 'wcs_get_subscriptions_for_order' ) || ! $sub->order_id ) {
			return;
		}
		foreach ( wcs_get_subscriptions_for_order( $sub->order_id, array( 'order_type' => 'any' ) ) as $s ) {
			if ( $s->can_be_updated_to( 'pending-cancel' ) ) {
				$s->update_status( 'pending-cancel', 'בוטל מהסטודיו של FrameLuma.' );
			}
		}
	},
	10,
	2
);
