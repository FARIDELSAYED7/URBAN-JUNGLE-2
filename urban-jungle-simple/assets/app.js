// Urban Jungle Simple - front-end cart interactions.

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');

    if (!meta) {
        return '';
    }

    return meta.getAttribute('content');
}

function formatMoney(amount) {
    const number = Number(amount);

    if (Number.isNaN(number)) {
        return '$0.00';
    }

    return '$' + number.toFixed(2);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showMessage(message, type) {
    const offcanvas = document.getElementById('cartOffcanvas');
    const isCartOpen = offcanvas && offcanvas.classList.contains('show');
    const container = isCartOpen
        ? document.getElementById('cart-inline-message')
        : document.getElementById('cart-message');

    if (!container) {
        return;
    }

    const pageMessage = document.getElementById('cart-message');
    const inlineMessage = document.getElementById('cart-inline-message');

    if (pageMessage) {
        pageMessage.innerHTML = '';
    }

    if (inlineMessage) {
        inlineMessage.innerHTML = '';
    }

    const alert = document.createElement('div');
    alert.className = 'alert alert-' + type + ' shadow-sm border-0 mb-0';
    alert.textContent = message;
    container.appendChild(alert);

    window.setTimeout(function () {
        alert.remove();
    }, 3000);
}

function buildCartItem(item) {
    let imageHtml = '';

    if (item.image_url) {
        imageHtml = '<img src="' + escapeHtml(item.image_url) + '" alt="" class="cart-thumb-image" onerror="this.remove();">';
    }

    const decreaseDisabled = item.quantity <= 1 ? ' disabled' : '';
    const increaseDisabled = item.quantity >= 10 ? ' disabled' : '';

    return '<div class="d-flex gap-3 py-3 border-bottom" data-cart-item data-product-id="' + item.id + '">' +
        '<div class="cart-thumb">' +
            '<span class="cart-thumb-fallback">🌿</span>' +
            imageHtml +
        '</div>' +
        '<div class="cart-item-body flex-grow-1">' +
            '<div class="d-flex justify-content-between align-items-start gap-2">' +
                '<p class="fw-semibold mb-0">' + escapeHtml(item.name) + '</p>' +
                '<button type="button" class="btn btn-sm btn-link text-danger p-0 cart-remove" data-product-id="' + item.id + '">Remove</button>' +
            '</div>' +
            '<p class="small text-secondary mb-2">' + formatMoney(item.price) + ' each</p>' +
            '<div class="d-flex justify-content-between align-items-center gap-2">' +
                '<div class="d-inline-flex align-items-center border rounded-pill overflow-hidden">' +
                    '<button type="button" class="btn btn-sm cart-decrease px-2" data-product-id="' + item.id + '" aria-label="Decrease quantity"' + decreaseDisabled + '>&minus;</button>' +
                    '<input type="number" class="cart-quantity form-control form-control-sm border-0 text-center" data-product-id="' + item.id + '" min="1" max="10" value="' + item.quantity + '" aria-label="Quantity">' +
                    '<button type="button" class="btn btn-sm cart-increase px-2" data-product-id="' + item.id + '" aria-label="Increase quantity"' + increaseDisabled + '>+</button>' +
                '</div>' +
                '<strong>' + formatMoney(item.line_total) + '</strong>' +
            '</div>' +
        '</div>' +
    '</div>';
}

function renderCart(summary) {
    const emptyBox = document.getElementById('cart-empty');
    const itemsBox = document.getElementById('cart-items');
    const footer = document.getElementById('cart-footer');
    const countBadge = document.getElementById('cart-count');
    const subtotal = document.getElementById('cart-subtotal');
    const checkoutLink = document.getElementById('cart-checkout-link');

    let itemsHtml = '';

    summary.items.forEach(function (item) {
        itemsHtml += buildCartItem(item);
    });

    itemsBox.innerHTML = itemsHtml;
    countBadge.textContent = summary.item_count;
    subtotal.textContent = formatMoney(summary.subtotal);

    if (summary.item_count === 0) {
        emptyBox.classList.remove('d-none');
        footer.classList.add('d-none');
        checkoutLink.classList.add('disabled');
        checkoutLink.setAttribute('aria-disabled', 'true');
    } else {
        emptyBox.classList.add('d-none');
        footer.classList.remove('d-none');
        checkoutLink.classList.remove('disabled');
        checkoutLink.removeAttribute('aria-disabled');
    }
}

async function refreshCart() {
    try {
        const response = await fetch('cart.php?action=summary', {
            headers: {
                'Accept': 'application/json'
            }
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
            showMessage(result.message || 'Could not load the cart.', 'danger');
            return;
        }

        renderCart(result.summary);
    } catch (error) {
        showMessage('Could not load the cart. Please refresh the page.', 'danger');
    }
}

async function postCart(action, data, successMessage) {
    const body = new URLSearchParams();
    body.append('csrf_token', getCsrfToken());

    Object.keys(data).forEach(function (key) {
        body.append(key, data[key]);
    });

    try {
        const response = await fetch('cart.php?action=' + action, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json'
            },
            body: body.toString()
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
            showMessage(result.message || 'Could not update the cart.', 'danger');
            await refreshCart();
            return;
        }

        renderCart(result.summary);

        if (successMessage) {
            showMessage(successMessage, 'success');
        }
    } catch (error) {
        showMessage('Could not reach the server. Please try again.', 'danger');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const addButtons = document.querySelectorAll('.add-to-cart');
    const cartItemsBox = document.getElementById('cart-items');
    const checkoutLink = document.getElementById('cart-checkout-link');

    addButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const productId = button.getAttribute('data-product-id');
            postCart('add', { product_id: productId, quantity: 1 }, 'Plant added to your cart.');
        });
    });

    cartItemsBox.addEventListener('click', function (event) {
        const removeButton = event.target.closest('.cart-remove');

        if (removeButton) {
            const productId = removeButton.getAttribute('data-product-id');
            postCart('remove', { product_id: productId }, 'Plant removed from your cart.');
            return;
        }

        const quantityButton = event.target.closest('.cart-increase, .cart-decrease');

        if (!quantityButton) {
            return;
        }

        const itemBox = quantityButton.closest('[data-cart-item]');
        const quantityInput = itemBox.querySelector('.cart-quantity');
        let quantity = parseInt(quantityInput.value, 10);

        if (quantityButton.classList.contains('cart-increase')) {
            quantity = quantity + 1;
        } else {
            quantity = quantity - 1;
        }

        if (quantity < 1 || quantity > 10) {
            return;
        }

        const productId = quantityButton.getAttribute('data-product-id');
        postCart('update', { product_id: productId, quantity: quantity }, 'Cart updated.');
    });

    cartItemsBox.addEventListener('change', function (event) {
        if (!event.target.classList.contains('cart-quantity')) {
            return;
        }

        const quantityInput = event.target;
        const quantity = parseInt(quantityInput.value, 10);

        if (Number.isNaN(quantity) || quantity < 1 || quantity > 10) {
            showMessage('Quantity must be between 1 and 10.', 'danger');
            refreshCart();
            return;
        }

        const productId = quantityInput.getAttribute('data-product-id');
        postCart('update', { product_id: productId, quantity: quantity }, 'Cart updated.');
    });

    checkoutLink.addEventListener('click', function (event) {
        if (checkoutLink.getAttribute('aria-disabled') === 'true') {
            event.preventDefault();
        }
    });

    const cartOffcanvasElement = document.getElementById('cartOffcanvas');

    if (cartOffcanvasElement) {
        cartOffcanvasElement.addEventListener('show.bs.offcanvas', function () {
            // Clear the page toast so it cannot cover the open cart.
            document.getElementById('cart-message').innerHTML = '';
        });
    }

    refreshCart();
});
