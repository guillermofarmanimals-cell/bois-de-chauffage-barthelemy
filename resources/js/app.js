document.addEventListener('click', (event) => {
    if (event.target.closest('[data-burger]')) {
        document.querySelector('.nav')?.classList.toggle('open');
    }
    if (event.target.closest('[data-search-toggle]')) {
        document.querySelector('.search-panel')?.classList.toggle('open');
    }
    if (event.target.closest('[data-cookie-accept]')) {
        localStorage.setItem('tb-cookies', '1');
        document.querySelector('[data-cookie]')?.setAttribute('hidden', '');
    }
    const thumb = event.target.closest('[data-thumb]');
    if (thumb) {
        const gallery = thumb.closest('[data-gallery]');
        const main = gallery?.querySelector('[data-main]');
        if (main) {
            main.src = thumb.dataset.src;
        }
    }
});

document.addEventListener('change', (event) => {
    const select = event.target.closest('[data-variant-select]');
    if (select) {
        const option = select.selectedOptions[0];
        const images = JSON.parse(option.dataset.images || '[]');
        const gallery = document.querySelector('[data-gallery]');
        if (gallery && images.length) {
            const main = gallery.querySelector('[data-main]');
            if (main) main.src = images[0];
            const thumbs = gallery.querySelector('[data-thumbs]');
            if (thumbs) {
                thumbs.innerHTML = images.map((src, index) =>
                    `<button type="button" data-thumb data-src="${src}" aria-label="Photo ${index + 1}"><img src="${src}" alt=""></button>`
                ).join('');
            }
        }
        const price = document.querySelector('[data-unit-price]');
        if (price && option.dataset.price) price.textContent = option.dataset.price;
        const sku = document.querySelector('[data-sku]');
        if (sku && option.dataset.sku) sku.textContent = `CODE-BARRES : ${option.dataset.sku}`;
    }

    const qty = event.target.closest('[data-qty]');
    if (qty && !qty.closest('form')?.querySelector('[data-variant-select]')) {
        const tiers = JSON.parse(qty.dataset.tiers || '[]').sort((a, b) => a.qty - b.qty);
        let price = Number(qty.dataset.base);
        tiers.forEach((tier) => {
            if (Number(qty.value) >= tier.qty) price = tier.unitPrice;
        });
        const label = document.querySelector('[data-unit-price]');
        if (label) {
            label.textContent = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(price);
        }
    }

    if (event.target.matches('[data-province]')) {
        const form = event.target.form;
        if (form?.intent) {
            form.intent.value = 'quote';
            form.noValidate = true;
            form.submit();
        }
    }
});

const cookie = document.querySelector('[data-cookie]');
if (cookie && localStorage.getItem('tb-cookies') !== '1') {
    cookie.hidden = false;
}
