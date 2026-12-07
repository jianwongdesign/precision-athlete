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
  let applyCredit = false;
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
  function totals(lines, useCredit = false) {
    const subtotal = lines.reduce((amount, row) => amount + row.total, 0);
    const credit = useCredit && subtotal >= minimum ? Math.min(wallet().balance, reward) : 0;
    return {subtotal, delivery, credit, total: subtotal + delivery - credit};
  }
  function summary(lines, amounts) {
    const panel = elem('section', '', 'review-panel totals');
    panel.append(elem('h2', 'Order summary'));
    const rows = lines.map(row => [row.name + ' × ' + row.qty, row.total]);
    rows.push(['Subtotal', amounts.subtotal], ['Sample delivery', amounts.delivery]);
    if (amounts.credit) rows.push(['Store credit', -amounts.credit]);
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
  function creditCard(amount, label) {
    const card = elem('section', '', 'credit-card');
    const mark = elem('img');
    mark.src = new URL('assets/emblem.png', root);
    mark.alt = '';
    card.append(mark, elem('h2', label), elem('strong', money(amount)));
    return card;
  }
  function renderWallet() {
    const {balance} = wallet();
    const layout = elem('div', '', 'review-columns credit-layout');
    const card = creditCard(balance, 'Available store credit');
    const guide = elem('section', '', 'review-panel credit-guide');
    guide.append(elem('h2', 'Earn S$10 for your next order'),
      elem('p', 'Spend S$30 or more on products in a test order. Your confirmation shows the S$10 you earned.'),
      elem('p', 'At your next checkout with S$30 or more in products, apply S$10 before placing the order. Orders using credit do not earn more credit.'),
      sampleCheckout(balance ? 'Try a redemption order' : 'Start a sample order'));
    card.append(elem('p', 'Demo balance for this browser tab.'));
    layout.append(card, guide);
    screen.append(layout);
  }
  function render() {
    if (!screen) return;
    screen.replaceChildren();
    const view = screen.dataset.reviewScreen;
    if (view === 'credit') { renderWallet(); return; }
    const lines = entries().map(([slug, qty]) => ({slug, qty, name:products[slug].name, total:products[slug].price * qty}));
    if (view === 'confirmation') {
      const receipt = wallet().receipt || load(receiptKey);
      if (Array.isArray(receipt.lines) && receipt.amounts) {
        screen.append(elem('p', 'Test order received. No payment was collected.', 'review-note'));
        if (receipt.earned || receipt.amounts.credit) {
          const card = creditCard(receipt.earned || receipt.amounts.credit, receipt.earned ? 'You earned store credit' : 'Store credit redeemed');
          card.append(elem('p', 'Available balance: ' + money(wallet().balance)));
          card.append(receipt.earned ? sampleCheckout('Try a redemption order') : link('View store credit', 'store-credit/'));
          screen.append(card);
        }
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
    const amounts = totals(lines, view === 'checkout' && applyCredit);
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
      panel.append(elem('h2','Delivery details'),elem('p','Demo Shopper'),elem('p','12 Example Road, Singapore 018956'),elem('p','shopper@example.invalid'),elem('hr'),elem('h2','Payment'),elem('strong','Test payment'),elem('p','Use the sample details above to place a test order. No card is required.'));
      panel.append(elem('hr'), elem('h2', 'Store credit'));
      const {balance} = wallet();
      if (balance >= reward && amounts.subtotal >= minimum) {
        const label = elem('label', '', 'credit-choice');
        const box = elem('input');
        box.type = 'checkbox';
        box.checked = applyCredit;
        box.addEventListener('change', () => {
          applyCredit = box.checked;
          render();
          screen.querySelector('.credit-choice input').focus();
        });
        label.append(box, elem('span', 'Apply S$10 store credit'));
        panel.append(label, elem('p', money(balance) + ' available. Redeem one S$10 reward per order.'));
      } else {
        panel.append(elem('p', amounts.subtotal >= minimum ? 'Place this test order to earn S$10 toward your next order.' : 'Spend S$30 on products to earn or redeem S$10.'));
      }
      sum.setAttribute('aria-live', 'polite');
      sum.append(button('Place test order', () => {
        if (!sessionStorage.getItem(key)) return;
        const earned = !amounts.credit && amounts.subtotal >= minimum ? reward : 0;
        const receipt = {lines, amounts, earned};
        sessionStorage.setItem(walletKey, JSON.stringify({balance: balance - amounts.credit + earned, receipt}));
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
