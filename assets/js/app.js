document.addEventListener('DOMContentLoaded', () => {
    const bookingForm = document.querySelector('#booking-form');
    const roomSelect = document.querySelector('#room_id');
    const roomButtons = document.querySelectorAll('[data-room-id]');

    roomButtons.forEach((button) => {
        button.addEventListener('click', () => {
            if (!roomSelect) return;

            roomSelect.value = button.dataset.roomId;
            roomSelect.dispatchEvent(new Event('change'));

            if (bookingForm) {
                bookingForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
                roomSelect.focus({ preventScroll: true });
            }
        });
    });

    const cartForm = document.querySelector('#order-form');
    if (!cartForm) return;

    const cart = new Map();
    const cartList = document.querySelector('#cart-list');
    const cartEmpty = document.querySelector('#cart-empty');
    const cartTotal = document.querySelector('#cart-total');
    const itemsInput = document.querySelector('#items_json');
    const submitButton = document.querySelector('#submit-order');

    const currency = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });

    const renderCart = () => {
        cartList.replaceChildren();
        let total = 0;
        let itemCount = 0;

        cart.forEach((item, id) => {
            total += item.price * item.quantity;
            itemCount += item.quantity;

            const row = document.createElement('div');
            row.className = 'cart-item';

            const info = document.createElement('div');
            const name = document.createElement('strong');
            const price = document.createElement('small');
            name.textContent = item.name;
            price.textContent = `${currency.format(item.price)} / item`;
            info.append(name, price);

            const controls = document.createElement('div');
            controls.className = 'cart-controls';

            const minus = document.createElement('button');
            minus.type = 'button';
            minus.textContent = '-';
            minus.setAttribute('aria-label', `Kurangi ${item.name}`);
            minus.addEventListener('click', () => {
                item.quantity -= 1;
                if (item.quantity <= 0) cart.delete(id);
                renderCart();
            });

            const quantity = document.createElement('span');
            quantity.textContent = String(item.quantity);

            const plus = document.createElement('button');
            plus.type = 'button';
            plus.textContent = '+';
            plus.setAttribute('aria-label', `Tambah ${item.name}`);
            plus.addEventListener('click', () => {
                item.quantity += 1;
                renderCart();
            });

            controls.append(minus, quantity, plus);
            row.append(info, controls);
            cartList.append(row);
        });

        const empty = cart.size === 0;
        cartEmpty.hidden = !empty;
        cartTotal.textContent = currency.format(total);
        itemsInput.value = JSON.stringify(
            Array.from(cart.entries()).map(([id, item]) => ({ id: Number(id), quantity: item.quantity }))
        );
        submitButton.disabled = empty;
        submitButton.textContent = empty ? 'Pilih Menu Dulu' : `Kirim Pesanan (${itemCount})`;
    };

    document.querySelectorAll('[data-menu-item]').forEach((button) => {
        button.addEventListener('click', () => {
            const id = button.dataset.menuItem;
            const name = button.dataset.name;
            const price = Number(button.dataset.price);

            if (!id || !name || !Number.isFinite(price)) return;

            const current = cart.get(id);
            cart.set(id, {
                name,
                price,
                quantity: current ? current.quantity + 1 : 1,
            });
            renderCart();
        });
    });

    const standSelect = document.querySelector('#stand-filter');
    const standSummary = document.querySelector('#stand-summary');
    const menuCards = Array.from(document.querySelectorAll('[data-item-stand]'));

    const applyStandFilter = () => {
        const standId = standSelect ? standSelect.value : 'all';
        let visible = 0;
        let standName = '';

        menuCards.forEach((card) => {
            const match = standId === 'all' || card.dataset.itemStand === standId;
            card.hidden = !match;
            if (match) {
                visible += 1;
                if (!standName) standName = card.querySelector('small')?.textContent.trim() ?? '';
            }
        });

        if (standSummary) {
            standSummary.textContent = standId === 'all'
                ? `Menampilkan semua menu dari ${new Set(menuCards.map((card) => card.dataset.itemStand)).size} stand.`
                : `${standName} — ${visible} menu.`;
        }
    };

    standSelect?.addEventListener('change', applyStandFilter);
    applyStandFilter();

    cartForm.addEventListener('submit', (event) => {
        if (cart.size === 0) {
            event.preventDefault();
            cartEmpty.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    renderCart();
});

document.addEventListener('DOMContentLoaded', () => {
    const adminAccountForm = document.querySelector('[data-admin-create-form]');
    if (!adminAccountForm) return;

    adminAccountForm.addEventListener('submit', (event) => {
        const password = adminAccountForm.querySelector('#new_password');
        const confirm = adminAccountForm.querySelector('#new_password_confirm');

        if (password && confirm && password.value !== confirm.value) {
            event.preventDefault();
            confirm.setCustomValidity('Password tidak sama.');
            confirm.reportValidity();
        }
    });
});
