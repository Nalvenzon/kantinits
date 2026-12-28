document.addEventListener('DOMContentLoaded', () => {
    const bookingForm = document.querySelector('#booking-form-el');
    const sessionInput = document.querySelector('#session_id');
    const dateInput = bookingForm ? bookingForm.querySelector('input[name="booking_date"]') : null;
    const recapRoom = document.querySelector('#recap-room');
    const recapVisitor = document.querySelector('#recap-visitor');
    const recapSession = document.querySelector('#recap-session');
    const recapPrice = document.querySelector('#recap-price');
    const recapDate = document.querySelector('#recap-date');

    if (bookingForm && sessionInput) {
        const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
        const DRAFT_KEY = 'kantin-booking-draft';
        const SCROLL_KEY = 'kantin-booking-scroll';
        const skipFields = new Set(['csrf_token', 'booking_date', 'session_id']);
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

        // Isi #picker-block dibongkar-pasang lewat fetch, jadi elemen selalu dibaca ulang dari DOM.
        const roomInputs = () => Array.from(bookingForm.querySelectorAll('input[name="room_id"]'));
        const visitorInputs = () => Array.from(bookingForm.querySelectorAll('input[name="visitor_type"]'));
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

        const saveScroll = () => {
            try {
                sessionStorage.setItem(SCROLL_KEY, String(Math.round(window.scrollY || 0)));
            } catch (error) {
                // Abaikan, cuma dipakai untuk pemulihan posisi kalau halaman sampai reload.
            }
        };

        const restoreScroll = () => {
            let top = 0;
            try {
                top = Number(sessionStorage.getItem(SCROLL_KEY) || '0');
                sessionStorage.removeItem(SCROLL_KEY);
            } catch (error) {
                return;
            }
            if (top > 4) window.scrollTo({ top, behavior: 'auto' });
        };

        const clearDraft = () => {
            try {
                sessionStorage.removeItem(DRAFT_KEY);
                sessionStorage.removeItem(SCROLL_KEY);
            } catch (error) {
                // Abaikan.
            }
        };

        const checkedRoom = () => roomInputs().find((input) => input.checked) || null;
        const visitorType = () => (visitorInputs().some((input) => input.checked && input.value === 'external') ? 'external' : 'internal');

        let hintTimer = null;
        const hint = (text) => {
            const el = document.querySelector('#picker-hint');
            if (!el) return;
            el.textContent = text;
            window.clearTimeout(hintTimer);
            hintTimer = window.setTimeout(() => { el.textContent = ''; }, 6000);
        };

        const pulse = (el) => {
            if (!el) return;
            el.classList.remove('is-pulse');
            void el.offsetWidth;
            el.classList.add('is-pulse');
        };

        const syncRecap = () => {
            const chosen = checkedRoom();
            if (recapRoom) {
                recapRoom.textContent = chosen ? chosen.dataset.roomName : 'Belum dipilih';
                recapRoom.classList.toggle('is-set', Boolean(chosen));
            }
            if (!recapPrice) return;

            const raw = chosen ? (visitorType() === 'external' ? chosen.dataset.priceExternal : chosen.dataset.priceInternal) : '';
            const price = Number(raw);
            if (raw === '' || raw === undefined) {
                recapPrice.textContent = chosen ? 'belum diatur' : '-';
            } else {
                recapPrice.textContent = Number.isFinite(price) ? money.format(price) : 'belum diatur';
            }
        };

        const markSelectedUnit = () => {
            const chosen = checkedRoom();
            roomInputs().forEach((input) => {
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
            document.querySelectorAll('[data-header-room]').forEach((head) => {
                head.classList.toggle('is-chosen', Boolean(chosen) && head.dataset.headerRoom === chosen.value);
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

        const buildUrl = (params, withPartial) => {
            const url = new URL(window.location.href);
            Object.entries(params).forEach(([key, value]) => {
                if (value === null || value === undefined || value === '') url.searchParams.delete(key);
                else url.searchParams.set(key, String(value));
            });
            if (withPartial) url.searchParams.set('partial', 'schedule');
            else url.searchParams.delete('partial');
            return url;
        };

        const swapBlock = (selector, doc) => {
            const fresh = doc.querySelector(selector);
            const current = document.querySelector(selector);
            if (!fresh || !current) return false;
            current.replaceWith(fresh);
            return true;
        };

        const syncHidden = () => {
            const block = document.querySelector('#picker-block');
            if (!block) return;
            if (dateInput && block.dataset.date) dateInput.value = block.dataset.date;
            if (block.dataset.session) sessionInput.value = block.dataset.session;
            if (recapDate && block.dataset.dateLabel) recapDate.textContent = block.dataset.dateLabel;
            if (recapSession && block.dataset.sessionLabel) recapSession.textContent = block.dataset.sessionLabel;
        };

        let requestId = 0;
        const loadPartial = (params, after) => {
            const id = ++requestId;
            const pretty = buildUrl(params, false).toString();
            const fallback = () => {
                saveDraft();
                saveScroll();
                window.location.assign(pretty);
            };

            if (!window.fetch || typeof DOMParser === 'undefined') {
                fallback();
                return;
            }

            document.querySelector('#picker-block')?.classList.add('is-loading');
            fetch(buildUrl(params, true).toString(), { credentials: 'same-origin' })
                .then((res) => (res.ok ? res.text() : Promise.reject(new Error('HTTP ' + res.status))))
                .then((html) => {
                    if (id !== requestId) return;
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const swapped = swapBlock('#picker-block', doc);
                    swapBlock('#jadwal', doc);
                    if (!swapped) throw new Error('blok jadwal tidak ditemukan');

                    syncHidden();
                    window.history.replaceState(null, '', pretty);
                    restoreDraft();
                    applySelection();
                    if (after) after();
                })
                .catch(() => {
                    if (id === requestId) fallback();
                })
                .finally(() => {
                    if (id === requestId) document.querySelector('#picker-block')?.classList.remove('is-loading');
                });
        };

        const chooseSlot = (roomId, sessionId) => {
            const apply = () => {
                const radio = roomInputs().find((input) => input.value === String(roomId));
                if (!radio) return;
                if (radio.disabled) {
                    hint((radio.dataset.roomName || 'Unit') + ' baru saja terisi di sesi ini, silakan pilih unit lain.');
                    return;
                }
                radio.checked = true;
                applySelection();
                saveDraft();
                const row = radio.closest('.unit-row');
                pulse(row);
                row?.scrollIntoView({ behavior: motion, block: 'center' });
                pulse(document.querySelector('[data-slot-room="' + roomId + '"][data-slot-session="' + sessionId + '"]'));
            };

            if (String(sessionId) === String(sessionInput.value)) {
                apply();
                return;
            }
            loadPartial({ session_id: sessionId }, apply);
        };

        bookingForm.addEventListener('input', saveDraft);
        bookingForm.addEventListener('change', saveDraft);
        bookingForm.addEventListener('submit', clearDraft);

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) return;
            if (event.defaultPrevented || event.button !== 0) return;

            const cell = event.target.closest('[data-pick-room]');
            if (cell) {
                event.preventDefault();
                chooseSlot(cell.dataset.pickRoom, cell.dataset.pickSession);
                return;
            }

            const link = event.target.closest('#picker-block a[href]');
            if (!link) return;
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

            const params = new URL(link.href, window.location.href).searchParams;
            if (!params.get('date') && !params.get('session_id')) return;
            event.preventDefault();

            if (link.dataset.sessionPick) {
                document.querySelectorAll('[data-session-pick]').forEach((item) => {
                    const on = item === link;
                    item.classList.toggle('is-active', on);
                    item.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
            }
            loadPartial(Object.fromEntries(params));
        });

        document.addEventListener('change', (event) => {
            const el = event.target;
            if (!(el instanceof Element)) return;

            if (el.name === 'room_id') {
                applySelection();
                pulse(el.closest('.unit-row'));
                return;
            }
            if (el.name === 'visitor_type') {
                applyVisitorType();
                return;
            }
            if (el.hasAttribute('data-date-jump') && el.value) {
                loadPartial({ date: el.value, start: '' });
            }
        });

        restoreDraft();
        applyVisitorType();
        applySelection();
        restoreScroll();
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
