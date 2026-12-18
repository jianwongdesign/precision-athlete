(() => {
  const root = new URL('../', document.currentScript.src);
  const { products, currency, delivery } = window.precisionReview;
  const cartURL = new URL('cart/', root);
  const format = new Intl.NumberFormat('en-SG', {style: 'currency', currency, currencyDisplay: 'code'});
  const money = cents => format.format(cents / 100);
  const key = 'precision-athlete.review.cart.v1';
  const receiptKey = 'precision-athlete.review.receipt.v1';
  const walletKey = 'precision-athlete.review.credit.v1';
  const reward = 1000;
  const minimum = 3000;
  const welcomePoints = 50;
  const welcomeValue = 500;
  let selectedReward = '';
  const screen = document.querySelector('[data-review-screen]');
  const item = document.querySelector('[data-product]');
  const load = name => {
    try { return JSON.parse(sessionStorage.getItem(name) || '{}') || {}; }
    catch { return {}; }
  };
  const cart = {};
  const saved = load(key);
  for (const [slug, p] of Object.entries(products)) {
    const qty = Math.min(Number(saved[slug]), p.max);
    if (p.available && Number.isInteger(qty) && qty > 0) cart[slug] = qty;
  }
  const elem = (tag, text = '', cls = '') => {
    const el = document.createElement(tag);
    el.textContent = text;
    if (cls) el.className = cls;
    return el;
  };
  const button = (text, action, cls = 'review-button') => {
    const b = elem('button', text, cls);
    b.type = 'button';
    b.addEventListener('click', action);
    return b;
  };
  const link = (text, path) => {
    const a = elem('a', text, 'button dark');
    a.href = new URL(path, root);
    return a;
  };
  const entries = () => Object.entries(cart);
  function count() {
    document.querySelectorAll('[data-cart-count]').forEach(el => { el.textContent = Object.values(cart).reduce((a,b) => a + b, 0); });
  }
  function save() {
    sessionStorage.setItem(key, JSON.stringify(cart));
    count();
  }
  // Balance and latest receipt are saved together so refreshing cannot repeat an award.
  function wallet() {
    const state = load(walletKey);
    return Number.isSafeInteger(state.balance) && state.balance >= 0 ? state : {balance: 0};
  }
  function totals(lines, choice = '') {
    const subtotal = lines.reduce((amount, row) => amount + row.total, 0);
    const {balance, points} = wallet();
    const eligible = subtotal >= minimum;
    const credit = eligible && choice === 'credit' && balance >= reward ? reward : 0;
    const pointsValue = eligible && choice === 'points' && points >= welcomePoints ? welcomeValue : 0;
    return {subtotal, delivery, credit, pointsValue, total: subtotal + delivery - credit - pointsValue};
  }
  function summary(lines, amounts) {
    const panel = elem('section', '', 'review-panel totals');
    panel.append(elem('h2', 'Order summary'));
    const rows = lines.map(row => [row.name + ' × ' + row.qty, row.total]);
    rows.push(['Subtotal', amounts.subtotal], ['Sample delivery', amounts.delivery]);
    if (amounts.credit) rows.push(['Store credit', -amounts.credit]);
    if (amounts.pointsValue) rows.push(['50 welcome points', -amounts.pointsValue]);
    rows.push(['Total', amounts.total]);
    for (const [name, value] of rows) {
      const row = elem('div', '', 'money-row');
      row.append(elem('span', name), elem('strong', money(value)));
      panel.append(row);
    }
    return panel;
  }
  function sampleCheckout(label) {
    if (entries().length) return link('Continue to checkout', 'checkout/');
    const slug = ['iso-flexion', ...Object.keys(products)].find(s => products[s]?.available && products[s].max >= 1);
    if (!slug) return link('Browse the range', 'shop/');
    return button(label, () => {
      cart[slug] = 1;
      save();
      location.href = new URL('checkout/', root);
    }, 'button hot');
  }
  function creditCard(value, label) {
    const card = elem('section', '', 'credit-card');
    const mark = elem('img');
    mark.src = new URL('assets/club-emblem.png', root);
    mark.alt = '';
    card.append(mark, elem('h2', label), elem('strong', value));
    return card;
  }
  function signupForm() {
    const form = elem('form', '', 'club-signup');
    const field = (caption, type, value) => {
      const label = elem('label', caption);
      const input = elem('input');
      input.type = type;
      input.value = value;
      input.required = true;
      label.append(input);
      form.append(label);
      return input;
    };
    field('Full name', 'text', 'Demo Shopper');
    const email = field('Email address', 'email', 'shopper@example.invalid');
    const submit = elem('button', 'Become a member', 'button hot');
    submit.type = 'submit';
    form.append(elem('p', 'Use the sample name and email. This demo stays in this tab.'), submit,
      elem('small', 'Complimentary membership'));
    form.addEventListener('submit', event => {
      event.preventDefault();
      const current = wallet();
      if (!current.member) sessionStorage.setItem(walletKey, JSON.stringify({...current, member: true, points: welcomePoints, email: email.value.trim(), orders: []}));
      location.href = new URL('my-account/', root);
    });
    return form;
  }
  function renderWallet() {
    const {member, points = 0, balance} = wallet();
    const layout = elem('div', '', 'review-columns credit-layout');
    const card = creditCard(member ? points + ' pts' : '50 pts', member ? 'Your Athlete Club points' : 'Athlete Club welcome bonus');
    card.id = 'athlete-club';
    card.append(elem('p', member ? 'Store credit balance: ' + money(balance) : 'Join once to collect your welcome points.'));
    const guide = elem('section', '', 'review-panel credit-guide');
    if (member) {
      guide.append(elem('h2', points ? 'Your S$5 reward is ready' : 'Welcome points redeemed'),
        elem('p', points ? 'Choose “Use 50 points for S$5 off” at checkout on an order of S$30 or more in products.' : 'You can still earn S$10 store credit on a qualifying order.'),
        sampleCheckout('Start a sample order'), link('Open member portal', 'my-account/'));
    } else {
      guide.append(elem('h2', 'Become an exclusive insider.'), elem('p', 'Get 50 points worth S$5 on a basket of S$30 or more in products.'));
      guide.append(signupForm());
    }
    layout.append(card, guide);
    screen.append(layout);

    const orderGuide = elem('section', '', 'review-panel credit-guide order-credit');
    orderGuide.append(elem('h2', 'Earn S$10 for your next order'),
      elem('p', 'Spend S$30 or more on products without redeeming a reward. Apply your S$10 store credit on a later qualifying order. Use one reward per checkout.'),
      elem('p', 'Available store credit: ' + money(balance)),
      sampleCheckout(balance ? 'Try a redemption order' : 'Try the store credit demo'));
    screen.append(orderGuide);
  }
  function memberOrders(state) {
    if (Array.isArray(state.orders)) return state.orders;
    // Earlier versions saved only the most recent demo receipt.
    return state.member && Array.isArray(state.receipt?.lines) && state.receipt.amounts ? [state.receipt] : [];
  }
  function renderAccount() {
    const state = wallet();
    if (!state.member) {
      const club = document.querySelector('#club-preview').content.cloneNode(true);
      screen.parentElement.querySelector('h1').remove();
      club.querySelector('#register').append(signupForm());
      screen.append(club);
      return;
    }

    const overview = elem('div', '', 'portal-overview');
    const balances = creditCard((state.points || 0) + ' pts', 'Athlete Club points');
    balances.append(elem('p', state.points ? 'Redeem 50 points for S$5 on an order of S$30 or more in products.' : 'Your welcome points have been redeemed.'));
    const credit = elem('section', '', 'review-panel portal-credit');
    credit.append(elem('h2', 'Store credit'), elem('strong', money(state.balance)),
      link('View reward details', 'store-credit/'));
    overview.append(balances, credit);

    const account = elem('section', '', 'review-panel portal-profile');
    account.append(elem('h2', 'Member profile'), elem('p', state.email || 'shopper@example.invalid'),
      sampleCheckout('Start a sample order'));

    const history = elem('section', '', 'review-panel portal-history');
    history.append(elem('h2', 'Order history'));
    const orders = memberOrders(state);
    if (!orders.length) history.append(elem('p', 'Your first test order will appear here after checkout.'));
    orders.slice().reverse().forEach((order, index) => {
      const entry = elem('details', '', 'portal-order');
      const header = elem('summary');
      const number = orders.length - index;
      const title = elem('span', 'Order ' + String(number).padStart(3, '0'));
      if (order.placed) title.append(elem('small', new Intl.DateTimeFormat('en-SG', {dateStyle:'medium'}).format(new Date(order.placed))));
      header.append(title, elem('strong', money(order.amounts.total)));
      entry.append(header, summary(order.lines, order.amounts));
      if (order.earned) entry.append(elem('p', money(order.earned) + ' store credit earned.'));
      history.append(entry);
    });
    const lower = elem('div', '', 'portal-lower');
    lower.append(history, account);
    screen.append(overview, lower);
  }
  function render() {
    if (!screen) return;
    screen.replaceChildren();
    const view = screen.dataset.reviewScreen;
    if (view === 'account') { renderAccount(); return; }
    if (view === 'credit') { renderWallet(); return; }
    const lines = entries().map(([slug, qty]) => ({slug, qty, name:products[slug].name, total:products[slug].price * qty}));
    if (view === 'confirmation') {
      const receipt = wallet().receipt || load(receiptKey);
      if (Array.isArray(receipt.lines) && receipt.amounts) {
        screen.append(elem('p', 'Test order received. No payment was collected.', 'review-note'));
        if (receipt.earned || receipt.amounts.credit) {
          const card = creditCard(money(receipt.earned || receipt.amounts.credit), receipt.earned ? 'You earned store credit' : 'Store credit redeemed');
          card.append(elem('p', 'Available balance: ' + money(wallet().balance)));
          card.append(receipt.earned ? sampleCheckout('Try a redemption order') : link('View store credit', 'store-credit/'));
          screen.append(card);
        }
        if (receipt.amounts.pointsValue) {
          const card = creditCard('50 pts', 'Welcome points redeemed');
          card.append(elem('p', 'You saved S$5 on this order. Your points balance is ' + wallet().points + '.'),
            link('View Athlete Club', 'store-credit/'));
          screen.append(card);
        }
        if (wallet().member) screen.append(link('Open member portal', 'my-account/'));
        screen.append(summary(receipt.lines, receipt.amounts), link('Continue shopping', 'shop/'));
      } else {
        screen.append(elem('p', 'Place a test order to see your confirmation.'), link('Explore store credit', 'store-credit/'));
      }
      return;
    }
    if (!lines.length) {
      const panel = elem('div', '', 'review-panel');
      panel.append(elem('h2','Your cart is empty'), elem('p','Choose a product to try the checkout.'),link('Shop nutrition','shop/'));
      const sample = Object.keys(products).find(slug => slug === 'iso-flexion' && products[slug].available) || Object.keys(products).find(slug => products[slug].available);
      if (sample) panel.append(button('Try with ' + products[sample].name, () => {
        cart[sample] = 1; save(); location.href = new URL(view === 'checkout' ? 'checkout/' : 'cart/', root);
      }, 'sample-button'));
      screen.append(panel);
      return;
    }
    const amounts = totals(lines, view === 'checkout' ? selectedReward : '');
    const columns = elem('div', '', 'review-columns');
    const panel = elem('section', '', 'review-panel');
    const sum = summary(lines, amounts);
    if (view === 'cart') {
      panel.append(elem('h2','Your products'));
      for (const line of lines) {
        const p = products[line.slug];
        const row = elem('div', '', 'cart-row');
        const picture = elem('img');
        picture.src = new URL(p.image,root);
        picture.alt = '';
        const details = elem('div');
        const name = elem('a',p.name);
        name.href = new URL(p.url,root);
        details.append(name, elem('p',money(p.price) + ' each'));
        const controls = elem('div','','quantity-controls');
        const adjust = (label, change) => {
          const b = button(label, () => {cart[line.slug] += change; save(); render(); screen.querySelector('[data-quantity-for="'+line.slug+'"]')?.focus();},'quantity-button');
          b.setAttribute('aria-label',(change > 0 ? 'Increase ' : 'Decrease ') + p.name + ' quantity');
          b.disabled = change > 0 ? line.qty >= p.max : line.qty <= 1;
          return b;
        };
        controls.dataset.quantityFor = line.slug; controls.tabIndex = -1;
        const remove = button('Remove', () => {delete cart[line.slug]; save(); render();},'remove-button');
        remove.setAttribute('aria-label','Remove '+p.name);
        controls.append(adjust('−',-1),elem('span',String(line.qty)),adjust('+',1),remove);
        details.append(controls);row.append(picture,details);panel.append(row);
      }
      sum.append(link('Continue to checkout','checkout/'));
    } else {
      panel.append(elem('h2','Delivery details'),elem('p','Demo Shopper'),elem('p','12 Example Road, Singapore 018956'),elem('p',wallet().email || 'shopper@example.invalid'),elem('hr'),elem('h2','Payment'),elem('strong','Test payment'),elem('p','Use the sample details above to place a test order. No card is required.'));
      panel.append(elem('hr'), elem('h2', 'Rewards'));
      const state = wallet();
      const choices = [];
      if (state.points >= welcomePoints) choices.push(['points', 'Use 50 points for S$5 off']);
      if (state.balance >= reward) choices.push(['credit', 'Apply S$10 store credit']);
      if (amounts.subtotal >= minimum && choices.length) {
        panel.append(elem('p', 'Choose one reward, or save it for later.'));
        choices.push(['', 'Save my rewards']);
        for (const [value, text] of choices) {
          const label = elem('label', '', 'credit-choice');
          const input = elem('input');
          input.type = 'radio'; input.name = 'reward'; input.value = value; input.checked = selectedReward === value;
          input.addEventListener('change', () => {
            selectedReward = value;
            render();
            screen.querySelector('input[name="reward"][value="' + value + '"]').focus();
          });
          label.append(input, elem('span', text));
          panel.append(label);
        }
      } else {
        panel.append(elem('p', amounts.subtotal >= minimum ? 'Place this test order to earn S$10 toward your next order.' : 'Rewards apply to orders of S$30 or more in products.'));
      }
      if (!state.member) panel.append(link('Become an exclusive insider for 50 points', 'store-credit/'));
      sum.setAttribute('aria-live', 'polite');
      sum.append(button('Place test order', () => {
        if (!sessionStorage.getItem(key)) return;
        const earned = !amounts.credit && !amounts.pointsValue && amounts.subtotal >= minimum ? reward : 0;
        const receipt = {lines, amounts, earned, placed: new Date().toISOString()};
        const orders = state.member ? [...memberOrders(state), receipt] : [];
        sessionStorage.setItem(walletKey, JSON.stringify({...state, balance: state.balance - amounts.credit + earned,
          points: (state.points || 0) - (amounts.pointsValue ? welcomePoints : 0), orders, receipt}));
        sessionStorage.removeItem(key);
        location.href = new URL('order-confirmation/',root);
      }));
      sum.append(link('Edit cart','cart/'));
    }
    columns.append(panel,sum);screen.append(columns);
  }
  if (item && products[item.dataset.product]?.available) {
    const p = products[item.dataset.product];
    const form = item.querySelector('form');
    if (form) form.querySelector('button').disabled = false;
    form?.addEventListener('submit', event => {
      event.preventDefault();
      const qty = Number(form.elements.quantity?.value || 1);
      const already = cart[item.dataset.product] || 0;
      if (!Number.isInteger(qty) || qty < 1 || qty + already > p.max) {
        item.querySelector('[role=status]').textContent = 'Available to add: ' + Math.max(0,p.max-already) + '.';
        return;
      }
      cart[item.dataset.product] = already + qty;
      save();
      location.href = cartURL;
    });
  }
  count(); render();
  window.addEventListener('pageshow', e => {if (e.persisted) location.reload();});
})();
