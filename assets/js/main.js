const themeToggle = document.getElementById('themeToggle');

function getSavedTheme() {
    return localStorage.getItem('theme') || 'light';
}

function applyTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);

    if (!themeToggle) {
        return;
    }

    if (theme === 'dark') {
        themeToggle.innerHTML = '<i class="bi bi-sun"></i> Light';
        themeToggle.setAttribute('aria-label', 'Switch to light mode');
    } else {
        themeToggle.innerHTML = '<i class="bi bi-moon-stars"></i> Dark';
        themeToggle.setAttribute('aria-label', 'Switch to dark mode');
    }
}

if (themeToggle) {
    themeToggle.addEventListener('click', function () {
        const currentTheme = document.documentElement.getAttribute('data-bs-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

        localStorage.setItem('theme', newTheme);
        applyTheme(newTheme);
    });
}

applyTheme(getSavedTheme());

function showButtonLoading(button) {
    const hasText = button.textContent.trim() !== '';

    button.dataset.originalHtml = button.innerHTML;
    button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>' + (hasText ? ' Please wait...' : '');
    button.disabled = true;
}

function resetButton(button) {
    if (button.dataset.originalHtml) {
        button.innerHTML = button.dataset.originalHtml;
        delete button.dataset.originalHtml;
    }

    button.disabled = false;
}

document.querySelectorAll('form').forEach(function (form) {
    const isPostForm = form.getAttribute('method') && form.getAttribute('method').toLowerCase() === 'post';

    if (!form.classList.contains('needs-loading') && !isPostForm) {
        return;
    }

    form.addEventListener('submit', function (event) {
        if (event.defaultPrevented) {
            return;
        }

        const buttons = form.querySelectorAll('button[type="submit"], button:not([type])');

        setTimeout(function () {
            buttons.forEach(showButtonLoading);
        }, 0);

        setTimeout(function () {
            buttons.forEach(resetButton);
        }, 8000);
    });
});

window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
        document.querySelectorAll('button[data-original-html]').forEach(resetButton);
    }
});

function submitOwnerForm(field) {
    const form = field.form;

    if (!form) {
        return;
    }

    if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
    } else {
        form.submit();
    }
}

document.querySelectorAll('[data-auto-submit]').forEach(function (field) {
    field.addEventListener('change', function () {
        submitOwnerForm(field);
    });
});

document.querySelectorAll('form[data-clean-query]').forEach(function (form) {
    form.addEventListener('submit', function () {
        Array.from(form.elements).forEach(function (field) {
            const isToggle = field.type === 'radio' || field.type === 'checkbox';

            if (!field.name || field.disabled || (isToggle && !field.checked)) {
                return;
            }

            if (field.value.trim() === '') {
                field.disabled = true;
                field.dataset.cleanDisabled = 'true';
            }
        });
    });
});

window.addEventListener('pageshow', function () {
    document.querySelectorAll('[data-clean-disabled]').forEach(function (field) {
        field.disabled = false;
        delete field.dataset.cleanDisabled;
    });
});

document.querySelectorAll('[data-qty-stepper]').forEach(function (stepper) {
    const input = stepper.querySelector('input[type="number"]');
    const stepButtons = stepper.querySelectorAll('[data-qty-step]');

    if (!input) {
        return;
    }

    const minimum = input.min !== '' ? Number(input.min) : 1;
    const maximum = input.max !== '' ? Number(input.max) : Infinity;

    function clampQuantity(value) {
        const quantity = Math.round(Number(value));

        if (!Number.isFinite(quantity)) {
            return minimum;
        }

        return Math.min(maximum, Math.max(minimum, quantity));
    }

    function refreshButtons() {
        const quantity = Number(input.value);

        stepButtons.forEach(function (button) {
            const goesDown = Number(button.dataset.qtyStep) < 0;
            button.disabled = input.disabled || (goesDown ? quantity <= minimum : quantity >= maximum);
        });
    }

    stepButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            input.value = clampQuantity(Number(input.value) + Number(button.dataset.qtyStep));
            refreshButtons();
        });
    });

    input.addEventListener('input', refreshButtons);
    input.addEventListener('change', function () {
        input.value = clampQuantity(input.value);
        refreshButtons();
    });

    refreshButtons();
});

function getStockTone(stockLabel) {
    if (stockLabel === 'Out of stock') {
        return 'is-out';
    }

    return stockLabel.indexOf('Only') === 0 ? 'is-low' : 'is-in';
}

function buildSuggestionItem(result, optionId) {
    const link = document.createElement('a');
    link.className = 'search-suggest-item';
    link.href = result.url;
    link.id = optionId;
    link.setAttribute('role', 'option');
    link.setAttribute('aria-selected', 'false');

    if (result.image) {
        const image = document.createElement('img');
        image.className = 'search-suggest-thumb';
        image.src = result.image;
        image.alt = '';
        image.loading = 'lazy';
        link.appendChild(image);
    } else {
        const placeholder = document.createElement('span');
        placeholder.className = 'search-suggest-thumb';
        placeholder.setAttribute('aria-hidden', 'true');
        const icon = document.createElement('i');
        icon.className = 'bi bi-image';
        placeholder.appendChild(icon);
        link.appendChild(placeholder);
    }

    const body = document.createElement('span');
    body.className = 'search-suggest-body';

    const name = document.createElement('span');
    name.className = 'search-suggest-name';
    name.textContent = result.name;

    const meta = document.createElement('span');
    meta.className = 'search-suggest-meta';
    meta.textContent = result.category + (result.serial ? ' · ' + result.serial : '');

    body.appendChild(name);
    body.appendChild(meta);
    link.appendChild(body);

    const side = document.createElement('span');
    side.className = 'search-suggest-side';

    const price = document.createElement('span');
    price.className = 'search-suggest-price';
    price.textContent = result.price;

    const stock = document.createElement('span');
    stock.className = 'search-suggest-stock ' + getStockTone(result.stock);
    stock.textContent = result.stock;

    side.appendChild(price);
    side.appendChild(stock);
    link.appendChild(side);

    return link;
}

document.querySelectorAll('form[data-live-search]').forEach(function (form, formIndex) {
    const input = form.querySelector('input[name="q"]');

    if (!input) {
        return;
    }

    const panel = document.createElement('div');
    panel.className = 'search-suggest';
    panel.id = 'searchSuggest' + formIndex;
    panel.setAttribute('role', 'listbox');
    panel.setAttribute('aria-label', 'Product suggestions');
    panel.hidden = true;
    form.classList.add('has-suggest');
    form.appendChild(panel);

    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-controls', panel.id);

    let typingTimer = null;
    let pendingRequest = null;
    let activeIndex = -1;
    let shownTerm = '';

    function getOptions() {
        return Array.from(panel.querySelectorAll('[role="option"]'));
    }

    function closePanel() {
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        activeIndex = -1;
    }

    function openPanel() {
        panel.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    function highlightOption(index) {
        const options = getOptions();

        options.forEach(function (option, optionIndex) {
            const isActive = optionIndex === index;
            option.classList.toggle('is-active', isActive);
            option.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        activeIndex = index;

        if (options[index]) {
            input.setAttribute('aria-activedescendant', options[index].id);
            options[index].scrollIntoView({ block: 'nearest' });
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    }

    function renderSuggestions(data, term) {
        panel.textContent = '';
        activeIndex = -1;

        if (!data.results.length) {
            const empty = document.createElement('div');
            empty.className = 'search-suggest-empty';
            empty.textContent = 'No products match "' + term + '".';
            panel.appendChild(empty);
        }

        data.results.forEach(function (result, resultIndex) {
            panel.appendChild(buildSuggestionItem(result, panel.id + 'Option' + resultIndex));
        });

        const viewAll = document.createElement('a');
        viewAll.className = 'search-suggest-all';
        viewAll.href = data.search_url;
        viewAll.id = panel.id + 'ViewAll';
        viewAll.setAttribute('role', 'option');
        viewAll.setAttribute('aria-selected', 'false');
        viewAll.textContent = 'View all results for "' + term + '"';
        panel.appendChild(viewAll);

        shownTerm = term;
        openPanel();
    }

    function loadSuggestions() {
        const term = input.value.trim();

        if (term.length < 2) {
            shownTerm = '';
            panel.textContent = '';
            closePanel();
            return;
        }

        if (term === shownTerm) {
            openPanel();
            return;
        }

        if (pendingRequest) {
            pendingRequest.abort();
        }

        pendingRequest = new AbortController();

        fetch('search_suggest.php?q=' + encodeURIComponent(term), {
            signal: pendingRequest.signal,
            headers: { Accept: 'application/json' }
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Suggestions are unavailable right now.');
                }

                return response.json();
            })
            .then(function (data) {
                if (input.value.trim() === term) {
                    renderSuggestions(data, term);
                }
            })
            .catch(function (error) {
                if (error.name !== 'AbortError') {
                    closePanel();
                }
            });
    }

    input.addEventListener('input', function () {
        clearTimeout(typingTimer);
        typingTimer = setTimeout(loadSuggestions, 220);
    });

    input.addEventListener('focus', function () {
        if (shownTerm !== '' && input.value.trim() === shownTerm) {
            openPanel();
        }
    });

    input.addEventListener('keydown', function (event) {
        if (panel.hidden) {
            if (event.key === 'ArrowDown' && input.value.trim().length >= 2) {
                event.preventDefault();
                loadSuggestions();
            }

            return;
        }

        const options = getOptions();

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            highlightOption(activeIndex + 1 >= options.length ? 0 : activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            highlightOption(activeIndex <= 0 ? options.length - 1 : activeIndex - 1);
        } else if (event.key === 'Enter' && options[activeIndex]) {
            event.preventDefault();
            window.location.href = options[activeIndex].href;
        } else if (event.key === 'Escape') {
            event.preventDefault();
            closePanel();
        }
    });

    document.addEventListener('click', function (event) {
        if (!form.contains(event.target)) {
            closePanel();
        }
    });

    form.addEventListener('focusout', function (event) {
        if (event.relatedTarget && !form.contains(event.relatedTarget)) {
            closePanel();
        }
    });
});
