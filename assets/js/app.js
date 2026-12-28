document.addEventListener('DOMContentLoaded', () => {
    const bookingForm = document.querySelector('#booking-form-el');
    const bookingSection = document.querySelector('#booking-form');
    const sessionInput = document.querySelector('#session_id');
    const recapRoom = document.querySelector('#recap-room');
    const recapVisitor = document.querySelector('#recap-visitor');
    const recapSession = document.querySelector('#recap-session');
    const recapPrice = document.querySelector('#recap-price');
    const sessions = window.KANTIN_SESSIONS || [];

    if (bookingForm && sessionInput) {
        const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
        const DRAFT_KEY = 'kantin-booking-draft';
        const skipFields = new Set(['csrf_token', 'booking_date', 'session_id']);
        const roomInputs = Array.from(bookingForm.querySelectorAll('input[name="room_id"]'));
        const visitorInputs = Array.from(bookingForm.querySelectorAll('input[name="visitor_type"]'));
        const nipField = bookingForm.querySelector('[data-visitor-only="internal"]');
        const nipInput = bookingForm.querySelector('#nip');
        const departmentInput = bookingForm.querySelector('#department');
        const departmentLabel = bookingForm.querySelector('[data-department-label]');

        const draftFields = () => Array.from(bookingForm.elements).filter((el) => el.name && !skipFields.has(el.name));

        const saveDraft = () => {
            const draft = {};
            draftFields().forEach((el) => {
                if (el.type === 'radio' || el.type === 'checkbox') {
                    if (el.checked) draft[el.name] = el.value;
                } else {
                    draft[el.name] = el.value;
                }
            });
            try {
                sessionStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
            } catch (error) {
                // Penyimpanan browser tidak tersedia, draft dianggap hilang.
            }
        };

        const restoreDraft = () => {
            let draft = null;
            try {
                draft = JSON.parse(sessionStorage.getItem(DRAFT_KEY) || 'null');
            } catch (error) {
                draft = null;
            }
            if (!draft || typeof draft !== 'object') return;

            draftFields().forEach((el) => {
                if (!Object.prototype.hasOwnProperty.call(draft, el.name)) return;
                if (el.type === 'radio') {
                    el.checked = !el.disabled && String(draft[el.name]) === el.value;
                } else if (el.type === 'checkbox') {
                    el.checked = Boolean(draft[el.name]);
                } else {
                    el.value = draft[el.name];
                }
            });
        };

        const clearDraft = () => {
            try {
                sessionStorage.removeItem(DRAFT_KEY);
            } catch (error) {
                // Abaikan, draft hanya bantu di browser.
            }
        };

        const checkedRoom = () => roomInputs.find((input) => input.checked) || null;
        const visitorType = () => (visitorInputs.some((input) => input.checked && input.value === 'external') ? 'external' : 'internal');
        const sessionLabel = (sessionId) => (sessions.find((item) => Number(item.id) === Number(sessionId)) || {}).label || '';

        const syncRecap = () => {
            const chosen = checkedRoom();
            if (recapRoom) recapRoom.textContent = chosen ? chosen.dataset.roomName : 'Belum dipilih';
            if (!recapPrice) return;

            const raw = chosen ? (visitorType() === 'external' ? chosen.dataset.priceExternal : chosen.dataset.priceInternal) : '';
            const price = Number(raw);
            if (raw === '' || raw === undefined) {
                recapPrice.textContent = chosen ? 'belum diatur' : '-';
            } else {
                recapPrice.textContent = Number.isFinite(price) ? currency.format(price) : 'belum diatur';
            }
        };

        const markSelectedUnit = () => {
            const chosen = checkedRoom();
            roomInputs.forEach((input) => {
                const row = input.closest('.unit-row') || input.closest('[data-room-card]');
                if (row) row.classList.toggle('is-selected', input === chosen);
            });
        };

        const markChosenSlot = () => {
            const chosen = checkedRoom();
            document.querySelectorAll('[data-slot-room]').forEach((cell) => {
                const picked = Boolean(chosen)
                    && cell.dataset.slotRoom === chosen.value
                    && cell.dataset.slotSession === sessionInput.value;

                cell.classList.toggle('is-chosen', picked);
                cell.querySelector('.slot')?.classList.toggle('chosen', picked);

                const status = cell.querySelector('.slot-status');
                if (!status) return;
                if (picked) {
                    if (!status.dataset.original) status.dataset.original = status.textContent;
                    status.textContent = 'Pilihan Anda';
                } else if (status.dataset.original) {
                    status.textContent = status.dataset.original;
                    delete status.dataset.original;
                }
            });
        };

        const applySelection = () => {
            syncRecap();
            markSelectedUnit();
            markChosenSlot();
        };

        const applyVisitorType = () => {
            const isInternal = visitorType() === 'internal';
            document.documentElement.dataset.visitor = isInternal ? 'internal' : 'external';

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

            syncRecap();
        };

        const goTo = (params) => {
            const url = new URL(window.location.href);
            Object.entries(params).forEach(([key, value]) => url.searchParams.set(key, String(value)));
            window.location.assign(url.toString());
        };

        bookingForm.addEventListener('input', saveDraft);
        bookingForm.addEventListener('change', saveDraft);
        bookingForm.addEventListener('submit', clearDraft);
        document.querySelectorAll('a.date-chip, a.date-strip-arrow').forEach((link) => {
            link.addEventListener('click', saveDraft);
        });

        roomInputs.forEach((input) => input.addEventListener('change', applySelection));
        visitorInputs.forEach((input) => input.addEventListener('change', applyVisitorType));

        document.querySelectorAll('[data-pick-room]').forEach((button) => {
            button.addEventListener('click', () => {
                const radio = roomInputs.find((input) => input.value === button.dataset.pickRoom);
                if (!radio || radio.disabled) return;

                roomInputs.forEach((input) => { input.checked = input === radio; });

                if (button.dataset.pickSession === sessionInput.value) {
                    applySelection();
                    bookingSection?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }

                sessionInput.value = button.dataset.pickSession;
                saveDraft();
                goTo({ session_id: button.dataset.pickSession });
            });
        });

        document.querySelectorAll('[data-session-pick]').forEach((button) => {
            button.addEventListener('click', () => {
                if (button.classList.contains('is-active')) return;
                saveDraft();
                goTo({ session_id: button.dataset.sessionPick });
            });
        });

        const dateJump = document.querySelector('[data-date-jump]');
        dateJump?.addEventListener('change', () => {
            if (!dateJump.value) return;
            saveDraft();
            goTo({ date: dateJump.value });
        });

        restoreDraft();
        applyVisitorType();
        applySelection();
    }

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
