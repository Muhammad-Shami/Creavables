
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

        function updateProducts() {
            const term = (search?.value || '').toLowerCase().trim();
            const selectedCategory = category?.value || '';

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

                card.classList.toggle(
                    'd-none',
                    !(matchesSearch && matchesCategory)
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
