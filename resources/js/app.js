// 1. Mobile menu toggle
const menuBtn = document.getElementById('menu-btn');
const mobileMenu = document.getElementById('mobile-menu');
if (menuBtn && mobileMenu) {
    menuBtn.addEventListener('click', () => mobileMenu.classList.toggle('hidden'));
}

// 2. Product gallery: clicking a thumbnail changes the main image
const mainImage = document.getElementById('main-image');
const thumbs = document.querySelectorAll('[data-thumb]');
thumbs.forEach((btn) => {
    btn.addEventListener('click', () => {
        mainImage.src = btn.dataset.thumb;
        thumbs.forEach((b) => {
            b.classList.remove('border-ink');
            b.classList.add('border-transparent');
        });
        btn.classList.remove('border-transparent');
        btn.classList.add('border-ink');
    });
});

// 3. Quantity +/- buttons
const qtyInput = document.getElementById('quantity');
if (qtyInput) {
    const max = parseInt(qtyInput.max, 10) || 1;
    document.getElementById('qty-minus').addEventListener('click', () => {
        qtyInput.value = Math.max(1, parseInt(qtyInput.value, 10) - 1);
    });
    document.getElementById('qty-plus').addEventListener('click', () => {
        qtyInput.value = Math.min(max, parseInt(qtyInput.value, 10) + 1);
    });
}

// 4. Description / Shipping tabs
const tabButtons = document.querySelectorAll('[data-tab-btn]');
const tabPanels = document.querySelectorAll('[data-tab-panel]');
tabButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
        tabButtons.forEach((b) => {
            b.classList.remove('border-ink', 'text-ink');
            b.classList.add('border-transparent', 'text-muted');
        });
        btn.classList.add('border-ink', 'text-ink');
        btn.classList.remove('border-transparent', 'text-muted');
        tabPanels.forEach((p) => p.classList.toggle('hidden', p.dataset.tabPanel !== btn.dataset.tabBtn));
    });
});
// 5. Mobile search toggle
const searchBtn = document.getElementById('search-btn');
const mobileSearch = document.getElementById('mobile-search');
if (searchBtn && mobileSearch) {
    searchBtn.addEventListener('click', () => {
        mobileSearch.classList.toggle('hidden');
        mobileSearch.querySelector('input')?.focus();
    });
}