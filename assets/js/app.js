document.addEventListener('DOMContentLoaded', () => {
    const bookingForm = document.querySelector('#booking-form');
    const roomSelect = document.querySelector('#room_id');
    const roomButtons = document.querySelectorAll('[data-room-id]');
    const recapRoom = document.querySelector('#recap-room');
    const recapVisitor = document.querySelector('#recap-visitor');
    const recapSession = document.querySelector('#recap-session');
    const recapPrice = document.querySelector('#recap-price');
    const sessionInput = document.querySelector('#session_id');
    const prices = window.KANTIN_PRICES || {};
    const sessions = window.KANTIN_SESSIONS || [];

    const sessionLabel = (sessionId) => {
        const match = sessions.find((item) => Number(item.id) === Number(sessionId));
        return match ? match.label : '';
    };

    const syncRecapPrice = () => {
        if (!recapPrice || !roomSelect || !sessionInput) return;
        const price = prices[roomSelect.value]?.[sessionInput.value];
        recapPrice.textContent = price === undefined || price === null
            ? '-'
            : new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(price);
    };

    const syncRoomRecap = () => {
        if (!recapRoom || !roomSelect) return;
        const option = roomSelect.selectedOptions[0];
        recapRoom.textContent = roomSelect.value && option ? option.textContent.trim() : 'Belum dipilih';
        syncRecapPrice();
    };

    const markSelectedCard = () => {
        roomButtons.forEach((button) => {
            const card = button.closest('.room-preview') || button.closest('.room-card');
            if (card) card.classList.toggle('is-selected', button.dataset.roomId === roomSelect?.value);
        });
    };

    const markChosenSlot = () => {
        document.querySelectorAll('[data-slot-room]').forEach((cell) => {
            const chosen = roomSelect
                && cell.dataset.slotRoom === roomSelect.value
                && cell.dataset.slotSession === sessionInput?.value;
            cell.classList.toggle('is-chosen', Boolean(chosen));
            cell.querySelector('.slot')?.classList.toggle('chosen', Boolean(chosen));
            if (chosen) {
                const status = cell.querySelector('.slot-status');
                if (status && !status.dataset.original) {
                    status.dataset.original = status.textContent;
                    status.textContent = 'Pilihan Anda';
                }
            } else {
                const status = cell.querySelector('.slot-status');
                if (status?.dataset.original) {
                    status.textContent = status.dataset.original;
                    delete status.dataset.original;
                }
            }
        });
    };

    const applySelection = () => {
        syncRoomRecap();
        markSelectedCard();
        markChosenSlot();
    };

    roomSelect?.addEventListener('change', applySelection);
    applySelection();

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

    document.querySelectorAll('[data-pick-room]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!roomSelect || !sessionInput) return;

            roomSelect.value = button.dataset.pickRoom;
            sessionInput.value = button.dataset.pickSession;
            if (recapSession) recapSession.textContent = sessionLabel(button.dataset.pickSession);
            applySelection();

            if (bookingForm) {
                bookingForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
                roomSelect.focus({ preventScroll: true });
            }
        });
    });

    document.querySelectorAll('[data-schedule-room]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.querySelector('#jadwal');
            if (!target) return;
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            target.querySelectorAll('td[data-slot-room]').forEach((cell) => {
                cell.classList.toggle('is-highlight', cell.dataset.slotRoom === button.dataset.scheduleRoom);
            });
        });
    });

    document.querySelectorAll('[data-session-pick]').forEach((input) => {
        input.addEventListener('change', () => {
            const url = new URL(window.location.href);
            url.searchParams.set('session_id', input.value);
            window.location.assign(url.toString());
        });
    });

    const visitorInputs = Array.from(document.querySelectorAll('input[name="visitor_type"]'));
    const nipField = document.querySelector('[data-visitor-only="internal"]');
    const nipInput = document.querySelector('#nip');
    const departmentInput = document.querySelector('#department');
    const departmentLabel = document.querySelector('[data-department-label]');

    const applyVisitorType = () => {
        const isInternal = !visitorInputs.some((input) => input.checked)
            || visitorInputs.find((input) => input.checked)?.value !== 'external';

        if (nipField) nipField.hidden = !isInternal;
        if (nipInput) {
            nipInput.required = isInternal;
            if (!isInternal) nipInput.value = '';
        }
        if (departmentLabel) {
            departmentLabel.textContent = isInternal ? 'Department / Unit' : 'Instansi / Perusahaan';
        }
        if (departmentInput) {
            departmentInput.placeholder = isInternal
                ? 'Contoh: Department Teknik Informasi'
                : 'Contoh: PT Sintek Energi Nusantara';
        }
        if (recapVisitor) recapVisitor.textContent = isInternal ? 'Internal ITS' : 'Eksternal';
    };

    visitorInputs.forEach((input) => input.addEventListener('change', applyVisitorType));
    applyVisitorType();

    const cartForm = document.querySelector('#order-form');
    if (!cartForm) return;

    const cart = new Map();
    const substitutions = new Map();
    const cartList = document.querySelector('#cart-list');
    const cartEmpty = document.querySelector('#cart-empty');
    const cartTotal = document.querySelector('#cart-total');
    const itemsInput = document.querySelector('#items_json');
    const substitutesInput = document.querySelector('#substitutes_json');
    const submitButton = document.querySelector('#submit-order');

    const currency = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });

    const parseRemaining = (raw) => (raw === undefined || raw === '' ? null : Number(raw));
    const fulfilledQuantity = (quantity, remaining) => (remaining === null ? quantity : Math.min(quantity, remaining));

    const menuItems = Array.from(document.querySelectorAll('[data-menu-item]')).map((button) => ({
        id: button.dataset.menuItem,
        name: button.dataset.name ?? '',
        price: Number(button.dataset.price ?? 0),
        stand: button.dataset.stand ?? '',
        remaining: parseRemaining(button.dataset.remaining),
    }));

    const menuById = new Map(menuItems.map((item) => [item.id, item]));

    const shortageOf = (item) => Math.max(0, item.quantity - fulfilledQuantity(item.quantity, item.remaining));

    const substituteOptions = (item) => {
        const sameStand = [];
        const others = [];

        menuItems.forEach((candidate) => {
            if (candidate.id === item.id) return;
            if (candidate.remaining !== null && candidate.remaining <= 0) return;

            (candidate.stand === item.stand ? sameStand : others).push(candidate);
        });

        return [...sameStand, ...others];
    };

    const renderCart = () => {
        cartList.replaceChildren();
        let total = 0;
        let itemCount = 0;

        cart.forEach((item, id) => {
            const shortfall = shortageOf(item);
            const chosen = substitutions.get(id);
            const substitute = chosen ? menuById.get(String(chosen)) : null;

            total += item.price * fulfilledQuantity(item.quantity, item.remaining);
            itemCount += item.quantity;

            if (shortfall > 0 && substitute) {
                total += substitute.price * fulfilledQuantity(shortfall, substitute.remaining);
            }

            const row = document.createElement('div');
            row.className = 'cart-item';

            const info = document.createElement('div');
            const name = document.createElement('strong');
            const price = document.createElement('small');
            name.textContent = item.name;
            price.textContent = `${currency.format(item.price)} / item`;
            info.append(name, price);

            if (shortfall > 0) {
                const shortage = document.createElement('div');
                shortage.className = 'cart-shortage';

                const hint = document.createElement('small');
                hint.textContent = item.remaining === null
                    ? ''
                    : `Sisa stok tanggal ini ${item.remaining} porsi. ${shortfall} porsi akan diganti.`;

                const select = document.createElement('select');
                select.dataset.substituteFor = id;
                select.setAttribute('aria-label', `Menu pengganti untuk ${item.name}`);

                const fallback = document.createElement('option');
                fallback.value = '';
                fallback.textContent = 'Biarkan dapur yang memilihkan';
                select.append(fallback);

                substituteOptions(item).forEach((candidate) => {
                    const option = document.createElement('option');
                    option.value = candidate.id;
                    option.textContent = candidate.remaining === null
                        ? `${candidate.name} — ${currency.format(candidate.price)}`
                        : `${candidate.name} — ${currency.format(candidate.price)} (sisa ${candidate.remaining})`;
                    select.append(option);
                });

                if (chosen) select.value = String(chosen);
                shortage.append(hint, select);
                info.append(shortage);
            }

            const controls = document.createElement('div');
            controls.className = 'cart-controls';

            const minus = document.createElement('button');
            minus.type = 'button';
            minus.textContent = '-';
            minus.setAttribute('aria-label', `Kurangi ${item.name}`);
            minus.addEventListener('click', () => {
                item.quantity -= 1;
                if (item.quantity <= 0) {
                    cart.delete(id);
                    substitutions.delete(id);
                }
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

        const payload = {};
        cart.forEach((item, id) => {
            const chosen = substitutions.get(id);
            if (shortageOf(item) > 0 && chosen) payload[id] = Number(chosen);
        });
        if (substitutesInput) substitutesInput.value = JSON.stringify(payload);

        submitButton.disabled = empty;
        submitButton.textContent = empty ? 'Pilih Menu Dulu' : `Kirim Pesanan (${itemCount})`;
    };

    cartList.addEventListener('change', (event) => {
        const select = event.target.closest('[data-substitute-for]');
        if (!select) return;

        if (select.value) {
            substitutions.set(select.dataset.substituteFor, select.value);
        } else {
            substitutions.delete(select.dataset.substituteFor);
        }

        renderCart();
    });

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
                stand: button.dataset.stand ?? '',
                remaining: parseRemaining(button.dataset.remaining),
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
