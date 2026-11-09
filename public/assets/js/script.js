// Shared starter interactions. Feature-specific logic belongs in separate files.
document.addEventListener('DOMContentLoaded', () => {
    // Shop search, category filter and price sorting (UI-level only).
    const grid = document.getElementById('productGrid');
    if (grid) {
        const cards = Array.from(grid.children);
        const search = document.getElementById('productSearch');
        const category = document.getElementById('categoryFilter');
        const sort = document.getElementById('sortProducts');

        function updateProducts() {
            const term = (search?.value || '').toLowerCase().trim();
            const selectedCategory = category?.value || '';
            cards.forEach(card => {
                const text = card.innerText.toLowerCase();
                const categoryText = card.querySelector('.product-tag')?.innerText || '';
                card.classList.toggle('d-none', !text.includes(term) || (selectedCategory && categoryText !== selectedCategory));
            });
            const visible = cards.filter(card => !card.classList.contains('d-none'));
            if (sort?.value === 'low' || sort?.value === 'high') {
                visible.sort((a,b) => {
                    const pa = Number((a.querySelector('.product-price')?.innerText || '').replace(/[^\d.]/g,''));
                    const pb = Number((b.querySelector('.product-price')?.innerText || '').replace(/[^\d.]/g,''));
                    return sort.value === 'low' ? pa-pb : pb-pa;
                }).forEach(card => grid.appendChild(card));
            }
            document.getElementById('noProducts')?.classList.toggle('d-none', visible.length !== 0);
        }
        [search, category, sort].forEach(control => control?.addEventListener('input', updateProducts));
        category?.addEventListener('change', updateProducts);
        updateProducts();
    }

    // Quantity control for the product details placeholder.
    document.querySelectorAll('[data-qty]').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById('quantity');
            if (!input) return;
            input.value = Math.max(1, Number(input.value || 1) + Number(button.dataset.qty));
        });
    });

    // Clearly label placeholder actions instead of pretending data has been saved.
    document.querySelectorAll('[data-demo]').forEach(button => {
        button.addEventListener('click', () => alert(button.dataset.demo));
    });

    const adminToggle = document.getElementById('adminMenuToggle');
    adminToggle?.addEventListener('click', () => document.querySelector('.admin-sidebar')?.classList.toggle('show'));
});
