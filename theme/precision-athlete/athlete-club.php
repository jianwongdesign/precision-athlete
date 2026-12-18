<div class="club-page">
    <p class="eyebrow">The Precision Community</p>
    <h1>The Athlete Club<span class="orange">.</span></h1>
    <p class="club-sub">Dedication deserves rewards.</p>
    <p>Earn. Unlock. Elevate.</p>
    <div class="review-columns credit-layout">
        <section class="credit-card welcome">
            <img src="<?php echo esc_url(pa_asset('club-emblem.png')); ?>" alt="">
            <h2>Your exclusive welcome reward</h2>
            <strong>50 <span>Precision Points</span></strong>
            <b>S$5</b>
            <p>Welcome reward on your first eligible purchase.</p>
            <small>Minimum product spend of S$30 applies.</small>
        </section>
        <section class="review-panel credit-guide" id="register">
            <h2>Become an exclusive insider.</h2>
            <p>Become part of the Precision Athlete community and unlock exclusive rewards.</p>
            <form class="club-signup" method="post">
                <?php do_action('woocommerce_register_form_start'); ?>
                <label>Full name<input name="pa_full_name" autocomplete="name" required value="<?php echo esc_attr(pa_registration_name()); ?>"></label>
                <label>Email address<input type="email" name="email" autocomplete="email" required value="<?php echo esc_attr(sanitize_email(wp_unslash($_POST['email'] ?? ''))); ?>"></label>
                <?php do_action('woocommerce_register_form'); wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
                <button class="button hot" type="submit" name="register" value="Register">Become a member</button>
                <small>Complimentary membership</small>
                <?php do_action('woocommerce_register_form_end'); ?>
            </form>
            <p class="club-login">Already a member? <a href="<?php echo esc_url(add_query_arg('sign-in', '1', wc_get_page_permalink('myaccount'))); ?>">Sign in</a></p>
        </section>
    </div>
    <section class="club-perks">
        <h2>Your membership privileges.</h2>
        <div class="club-list">
            <?php foreach ([
                'coins'=>['Earn', 'Precision Points'],
                'gift'=>['Redeem', 'Exclusive Rewards'],
                'unlock'=>['Unlock', 'Early Product Access'],
                'ticket'=>['Experience', 'Member Privileges'],
            ] as $icon=>[$action, $benefit]): ?>
                <div><?php pa_icon($icon); ?><h3><?php echo esc_html($action); ?></h3><?php echo esc_html($benefit); ?></div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="club-series">
        <h2>Three products. One performance ecosystem.</h2>
        <div class="club-list">
            <?php foreach ([
                'bolt'=>['Fuel', 'PRE-XION'],
                'training'=>['Rebuild', 'ISO-FLEXION'],
                'recover'=>['Recover', 'GLY-XION'],
            ] as $icon=>[$stage, $product]): ?>
                <div><?php pa_icon($icon); ?><h3><?php echo esc_html($stage); ?></h3><?php echo esc_html($product); ?></div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
