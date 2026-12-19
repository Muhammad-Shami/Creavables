
document.addEventListener('DOMContentLoaded', () => {

    // =====================================
    // SHOP: SEARCH, CATEGORY FILTER & SORT
    // =====================================

    const grid = document.getElementById('productGrid');

    if (grid) {
        const cards = Array.from(grid.children);
        const search = document.getElementById('productSearch');
        const category = document.getElementById('categoryFilter');
        const sort = document.getElementById('sortProducts');
        const noProducts = document.getElementById('noProducts');

        const dietaryBoxes = Array.from(document.querySelectorAll('#dietaryFilter input[type="checkbox"]'));

        function updateProducts() {
            const term = (search?.value || '').toLowerCase().trim();
            const selectedCategory = category?.value || '';
            const selectedDiets = dietaryBoxes.filter(box => box.checked).map(box => box.value);

            const sortedCards = [...cards];

            sortedCards.sort((a, b) => {
                const priceA = Number(
                    a.querySelector('.product-price')?.dataset.price || 0
                );

                const priceB = Number(
                    b.querySelector('.product-price')?.dataset.price || 0
                );

                if (sort?.value === 'low') {
                    return priceA - priceB;
                }

                if (sort?.value === 'high') {
                    return priceB - priceA;
                }

                return 0;
            });

            sortedCards.forEach(card => {
                const text = card.innerText.toLowerCase();

                const categoryText =
                    card.querySelector('.product-tag')?.innerText.trim() || '';

                const matchesSearch = text.includes(term);

                const matchesCategory =
                    !selectedCategory || categoryText === selectedCategory;

                // A product must have every selected dietary tag.
                const productDiets = (card.dataset.dietary || '').split(' ');
                const matchesDiet = selectedDiets.every(diet => productDiets.includes(diet));

                card.classList.toggle(
                    'd-none',
                    !(matchesSearch && matchesCategory && matchesDiet)
                );

                grid.appendChild(card);
            });

            const visible = cards.filter(
                card => !card.classList.contains('d-none')
            );

            if (noProducts) {
                noProducts.classList.toggle('d-none', visible.length > 0);
            }
        }

        search?.addEventListener('input', updateProducts);
        category?.addEventListener('change', updateProducts);
        sort?.addEventListener('change', updateProducts);
        dietaryBoxes.forEach(box => box.addEventListener('change', updateProducts));

        updateProducts();
    }


    // =====================================
    // PRODUCT DETAILS: CAKE SIZE & PRICE
    // =====================================

    const cakeSize = document.getElementById('cakeSize');
    const productPrice = document.getElementById('productPrice');

    cakeSize?.addEventListener('change', () => {
        const selectedOption = cakeSize.selectedOptions[0];
        const price = Number(selectedOption?.dataset.price);

        if (productPrice && Number.isFinite(price)) {
            productPrice.textContent =
                'Rs. ' + price.toLocaleString('en-PK', {
                    maximumFractionDigits: 2
                });
        }
    });


    // =====================================
    // PRODUCT DETAILS: QUANTITY CONTROL
    // =====================================

    const quantityInput = document.getElementById('quantity');

    function enforceMinimumQuantity() {
        if (!quantityInput) return;

        const minimum = Number(quantityInput.min) || 1;
        const current = Number(quantityInput.value);

        quantityInput.value = Number.isFinite(current)
            ? Math.max(minimum, Math.floor(current))
            : minimum;
    }

    document.querySelectorAll('[data-qty]').forEach(button => {
        button.addEventListener('click', () => {
            if (!quantityInput) return;

            const minimum = Number(quantityInput.min) || 1;
            const current = Number(quantityInput.value) || minimum;
            const change = Number(button.dataset.qty);

            quantityInput.value = Math.max(
                minimum,
                current + change
            );
        });
    });

    quantityInput?.addEventListener('change', enforceMinimumQuantity);
    quantityInput?.addEventListener('blur', enforceMinimumQuantity);


    // =====================================
    // CART: AUTO-SAVE QUANTITY AND TOTALS
    // =====================================

    const cartForms = Array.from(
        document.querySelectorAll('[data-cart-quantity-form]')
    );
    const formatRupees = value => 'Rs. ' + Number(value).toLocaleString('en-PK', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    function refreshCartTotals() {
        let total = 0;
        let count = 0;

        document.querySelectorAll('[data-cart-row]').forEach(row => {
            const input = row.querySelector('[name="quantity"]');
            const quantity = Number(input?.value);
            const price = Number(row.dataset.unitPrice);

            if (!Number.isInteger(quantity) || quantity < 1 || !Number.isFinite(price)) {
                return;
            }

            const subtotal = quantity * price;
            total += subtotal;
            count += quantity;

            const subtotalElement = row.querySelector('[data-line-subtotal]');
            if (subtotalElement) subtotalElement.textContent = formatRupees(subtotal);
        });

        document.querySelectorAll('[data-cart-total]').forEach(element => {
            element.textContent = formatRupees(total);
        });
        document.querySelectorAll('[data-cart-count]').forEach(element => {
            element.textContent = count;
        });
    }

    const cartStates = new Map();

    async function saveCartQuantity(form) {
        const state = cartStates.get(form);
        const input = form.querySelector('[name="quantity"]');
        const quantity = Number(input?.value);
        const savedQuantity = Number(input?.dataset.savedQuantity);

        clearTimeout(state.timer);

        if (!Number.isInteger(quantity) || quantity < 1 || quantity > 99) {
            state.status.textContent = 'Choose a quantity from 1 to 99.';
            return false;
        }

        if (quantity === savedQuantity) return true;
        if (state.saving) {
            state.queued = true;
            return state.promise;
        }

        state.saving = true;
        state.queued = false;
        state.status.textContent = 'Saving…';
        form.setAttribute('aria-busy', 'true');

        state.promise = (async () => {
            let succeeded = false;

            try {
                const response = await fetch(form.action, {
                    method: 'PUT',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
                    },
                    body: JSON.stringify({ quantity })
                });
                const result = await response.json();

                if (!response.ok) {
                    throw new Error(result.message || 'Quantity could not be saved.');
                }

                input.dataset.savedQuantity = result.quantity;
                state.status.textContent = 'Saved';
                succeeded = true;
                refreshCartTotals();
            } catch (error) {
                state.status.textContent = error.message || 'Could not save quantity. Try again.';
            } finally {
                state.saving = false;
                form.removeAttribute('aria-busy');
            }

            if (succeeded && (state.queued || Number(input.value) !== Number(input.dataset.savedQuantity))) {
                state.queued = false;
                return saveCartQuantity(form);
            }

            return succeeded;
        })();

        return state.promise;
    }

    cartForms.forEach(form => {
        const input = form.querySelector('[name="quantity"]');
        const status = form.parentElement.querySelector('[data-cart-row-status]');
        const state = { timer: null, saving: false, queued: false, promise: null, status };
        cartStates.set(form, state);

        form.querySelector('.cart-update-button')?.classList.add('d-none');
        input?.addEventListener('input', () => {
            refreshCartTotals();
            state.status.textContent = 'Changes not saved yet';
            clearTimeout(state.timer);
            state.timer = setTimeout(() => saveCartQuantity(form), 450);
        });
        input?.addEventListener('change', () => saveCartQuantity(form));
        form.addEventListener('submit', event => {
            event.preventDefault();
            saveCartQuantity(form);
        });
    });

    function refreshCheckoutTotals() {
        let total = 0;
        let cakeTotal = 0;

        document.querySelectorAll('[data-checkout-row]').forEach(row => {
            const quantity = Number(row.querySelector('[data-checkout-quantity]')?.value);
            const unitPrice = Number(row.dataset.unitPrice);

            if (!Number.isInteger(quantity) || quantity < 1 || !Number.isFinite(unitPrice)) {
                return;
            }

            const subtotal = quantity * unitPrice;
            total += subtotal;
            if (row.hasAttribute('data-custom-cake')) cakeTotal += subtotal;
            const subtotalElement = row.querySelector('[data-checkout-subtotal]');
            if (subtotalElement) subtotalElement.textContent = formatRupees(subtotal);
        });

        const totalElement = document.querySelector('[data-checkout-total]');
        if (totalElement) totalElement.textContent = formatRupees(total);

        // Custom cake advance (the server recalculates it when the order is placed).
        const advanceBox = document.querySelector('[data-advance-percent]');
        if (advanceBox) {
            const advance = Math.round(cakeTotal * Number(advanceBox.dataset.advancePercent)) / 100;
            const set = (selector, value) => {
                const element = advanceBox.querySelector(selector);
                if (element) element.textContent = formatRupees(value);
            };
            set('[data-cake-total]', cakeTotal);
            set('[data-cake-advance]', advance);
            set('[data-cake-remaining]', cakeTotal - advance);
            set('[data-other-total]', total - cakeTotal);
            set('[data-pay-now]', advance);
            set('[data-pay-later]', total - advance);
        }
    }

    document.querySelectorAll('[data-checkout-quantity]').forEach(input => {
        input.addEventListener('input', refreshCheckoutTotals);
        input.addEventListener('change', refreshCheckoutTotals);
    });

    document.querySelector('.cart-checkout-link')?.addEventListener('click', async event => {
        const checkoutUrl = event.currentTarget.href;
        const changedForms = cartForms.filter(form => {
            const input = form.querySelector('[name="quantity"]');
            return Number(input.value) !== Number(input.dataset.savedQuantity);
        });

        if (!changedForms.length) return;

        event.preventDefault();
        const saved = await Promise.all(changedForms.map(saveCartQuantity));
        if (saved.every(Boolean)) window.location.assign(checkoutUrl);
    });

    // =====================================
    // PLACEHOLDER BUTTON ACTIONS
    // =====================================

    document.querySelectorAll('[data-demo]').forEach(button => {
        button.addEventListener('click', () => {
            alert(button.dataset.demo);
        });
    });


    // =====================================
    // ADMIN: SIDEBAR TOGGLE
    // =====================================

    const adminToggle = document.getElementById('adminMenuToggle');

    adminToggle?.addEventListener('click', () => {
        document.querySelector('.admin-sidebar')?.classList.toggle('show');
    });

});
