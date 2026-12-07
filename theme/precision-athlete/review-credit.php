<?php
// The local WooCommerce review awards one single-use coupon for each eligible test order.
function pa_credit_demo_enabled() {
    return get_option('pa_checkout_review') && get_woocommerce_currency() === 'SGD'
        && in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost', '127.0.0.1'], true);
}

function pa_credit_eligible_order($order) {
    return $order && $order->get_currency() === 'SGD' && $order->get_payment_method() === 'cheque'
        && $order->has_status(['on-hold', 'processing', 'completed']) && !$order->get_coupon_codes()
        && $order->get_subtotal() >= 30 && $order->get_billing_email();
}

function pa_review_credit_code($order) {
    return 'pa-' . substr(hash_hmac('sha256', $order->get_order_key(), wp_salt()), 0, 16);
}

function pa_review_award_credit($order_id) {
    if (!pa_credit_demo_enabled()) { return; }
    $order = wc_get_order($order_id);
    if (!pa_credit_eligible_order($order)) { return; }
    $code = pa_review_credit_code($order);
    if (wc_get_coupon_id_by_code($code)) { return; }
    $lock = 'pa_review_issue_' . $order->get_id();
    if (!add_option($lock, 1, '', false)) { return; }
    try {
        if (wc_get_coupon_id_by_code($code)) { return; }
        $coupon = new WC_Coupon();
        $coupon->set_code($code);
        $coupon->set_description('Demo store credit from order #' . $order->get_id());
        $coupon->set_discount_type('fixed_cart');
        $coupon->set_amount(10);
        $coupon->set_minimum_amount(30);
        $coupon->set_usage_limit(1);
        $coupon->set_individual_use(true);
        $coupon->set_email_restrictions([$order->get_billing_email()]);
        $coupon->update_meta_data('_pa_credit_order', $order->get_id());
        $coupon->save();
    } finally {
        delete_option($lock);
    }
}
add_action('woocommerce_order_status_changed', 'pa_review_award_credit');

add_filter('woocommerce_coupon_is_valid', function ($valid, $coupon) {
    $source = $coupon->get_meta('_pa_credit_order');
    return $source ? $valid && pa_credit_demo_enabled() && pa_credit_eligible_order(wc_get_order($source)) : $valid;
}, 10, 2);

add_action('woocommerce_thankyou', function ($order_id) {
    if (!pa_credit_demo_enabled()) { return; }
    $order = wc_get_order($order_id);
    if (!pa_credit_eligible_order($order)) { return; }
    pa_review_award_credit($order_id);
    $code = pa_review_credit_code($order);
    if (!wc_get_coupon_id_by_code($code)) { return; }
    ?>
    <section class="credit-card"><img src="<?php echo esc_url(pa_asset('emblem.png')); ?>" alt="">
        <h2>You earned store credit</h2><strong>S$10.00</strong>
        <p>Enter <b><?php echo esc_html($code); ?></b> in the coupon field on your next test order. Use the same billing email and spend at least S$30 on products.</p>
        <a class="button" href="<?php echo esc_url(pa_shop()); ?>">Shop the range</a>
    </section>
    <?php
}, 5);

add_action('woocommerce_before_checkout_form', function () {
    if (pa_credit_demo_enabled()) {
        echo '<p class="review-note">Spend S$30 on products to earn S$10 for your next test order. Already have credit? Enter your code in the coupon field. Orders using a coupon do not earn credit.</p>';
    }
}, 5);
