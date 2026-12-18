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
    <section class="credit-card"><img src="<?php echo esc_url(pa_asset('club-emblem.png')); ?>" alt="">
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

add_action('woocommerce_created_customer', function ($customer_id) {
    if (pa_credit_demo_enabled()) {
        add_user_meta($customer_id, '_pa_club_welcome', 1, true);
    }
});

function pa_welcome_coupon($customer_id) {
    if (!$customer_id || !get_user_meta($customer_id, '_pa_club_welcome', true)) { return null; }
    $id = get_user_meta($customer_id, '_pa_welcome_coupon', true);
    if ($id) { return get_post_status($id) === 'publish' ? new WC_Coupon($id) : null; }
    $code = 'club-' . substr(hash_hmac('sha256', (string) $customer_id, wp_salt()), 0, 16);
    $lock = 'pa_welcome_issue_' . $customer_id;
    if (!add_option($lock, 1, '', false)) { return null; }
    try {
        $coupon = new WC_Coupon($code);
        if (!$coupon->get_id()) {
            $coupon->set_code($code);
            $coupon->set_discount_type('fixed_cart');
            $coupon->set_amount(5);
            $coupon->set_minimum_amount(30);
            $coupon->set_usage_limit(1);
            $coupon->set_individual_use(true);
            $coupon->update_meta_data('_pa_club_member', $customer_id);
            $coupon->save();
        }
        update_user_meta($customer_id, '_pa_welcome_coupon', $coupon->get_id());
        return $coupon;
    } finally {
        delete_option($lock);
    }
}

add_filter('woocommerce_coupon_is_valid', function ($valid, $coupon) {
    $member = (int) $coupon->get_meta('_pa_club_member');
    return $member ? $valid && pa_credit_demo_enabled() && $member === get_current_user_id() : $valid;
}, 10, 2);

function pa_club_panel() {
    if (!function_exists('WC') || !pa_credit_demo_enabled()) { return; }
    $customer_id = get_current_user_id();
    $coupon = pa_welcome_coupon($customer_id);
    $points = $coupon && !$coupon->get_usage_count() ? 50 : 0;
    ?>
    <section class="credit-card"><img src="<?php echo esc_url(pa_asset('club-emblem.png')); ?>" alt="">
        <h2><?php echo $customer_id ? 'Your Athlete Club points' : 'Athlete Club welcome bonus'; ?></h2>
        <strong><?php echo $customer_id ? esc_html($points) : '50'; ?> pts</strong>
        <?php if (!$customer_id): ?>
            <p>Become an exclusive insider for 50 points worth S$5 on a test order of S$30 or more in products.</p>
            <a class="button" href="<?php echo esc_url(wc_get_page_permalink('myaccount') . '#register'); ?>">Become an exclusive insider</a>
        <?php elseif ($points): ?>
            <p>Enter <b><?php echo esc_html($coupon->get_code()); ?></b> in the checkout coupon field to use your 50 points for S$5 off. Spend at least S$30 in products and use one reward per order.</p>
            <a class="button" href="<?php echo esc_url(pa_shop()); ?>">Shop the range</a>
        <?php else: ?>
            <p>You can earn S$10 store credit on a qualifying test order.</p>
        <?php endif; ?>
    </section>
    <?php
}
add_action('woocommerce_account_dashboard', 'pa_club_panel');

// Let WooCommerce generate credentials for the two-field club form only.
if (isset($_POST['register'], $_POST['pa_full_name'], $_POST['woocommerce-register-nonce'])) {
    add_filter('pre_option_woocommerce_registration_generate_password', static fn() => 'yes');
    add_filter('woocommerce_registration_errors', function ($errors) {
        if (!pa_registration_name()) { $errors->add('name', 'Please enter your full name.'); }
        return $errors;
    });
    add_filter('woocommerce_new_customer_data', function ($data) {
        $name = pa_registration_name();
        [$first, $last] = array_pad(preg_split('/\s+/', $name, 2), 2, '');
        return array_merge($data, ['first_name'=>$first, 'last_name'=>$last, 'display_name'=>$name]);
    });
}
function pa_registration_name() {
    return sanitize_text_field(wp_unslash($_POST['pa_full_name'] ?? ''));
}
