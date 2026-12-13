// browser-only stuff is saved in localStorage:
// theme, last search, saved filters, starred records, last tracking code
// (no passwords or login info here, login is checked with php session)

var userId = document.body.dataset.user || 'guest';
var isTurkish = document.documentElement.lang === 'tr';

// texts that are written by javascript
var text = isTurkish
    ? { dark: 'Koyu tema', light: 'Açık tema', lastSearch: '↺ Son aramaya dön', filter: 'Filtre ', star: '☆ Yıldızla', starred: '★ Yıldızlı' }
    : { dark: 'Dark mode', light: 'Light mode', lastSearch: '↺ Go back to last search', filter: 'Filter ', star: '☆ Star', starred: '★ Starred' };

function getItem(key, defaultValue) {
    try {
        var value = localStorage.getItem('ts_' + userId + '_' + key);
        return value === null ? defaultValue : JSON.parse(value);
    } catch (e) {
        return defaultValue;
    }
}

function setItem(key, value) {
    try {
        localStorage.setItem('ts_' + userId + '_' + key, JSON.stringify(value));
    } catch (e) {}
}


// ----- theme (dark / light) -----
// the saved theme is applied in header.php when the page opens
var themeBtn = document.getElementById('themeBtn');

function updateThemeButton() {
    if (themeBtn) {
        themeBtn.textContent = document.body.classList.contains('dark') ? text.light : text.dark;
    }
}

if (themeBtn) {
    themeBtn.addEventListener('click', function () {
        document.body.classList.toggle('dark');
        try {
            localStorage.setItem('ts_theme', document.body.classList.contains('dark') ? 'dark' : 'light');
        } catch (e) {}
        updateThemeButton();
    });
    updateThemeButton();
}


// ----- filters on the list page -----
var filterForm = document.getElementById('filterForm');

if (filterForm) {
    var query = location.search.substring(1);

    // remember last search
    if (query) {
        setItem('last_search', query);
    } else {
        var last = getItem('last_search', '');
        if (last) {
            var link = document.createElement('a');
            link.href = '?' + last;
            link.className = 'chip';
            link.textContent = text.lastSearch;
            document.getElementById('lastSearch').appendChild(link);
        }
    }

    showSavedFilters();

    var saveBtn = document.getElementById('saveFilterBtn');
    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            var nameInput = document.getElementById('filterName');
            var list = getItem('saved_filters', []);
            var name = nameInput.value.trim() || text.filter + (list.length + 1);

            // don't save the same filter twice
            list = list.filter(function (f) { return f.query !== query; });
            list.push({ name: name, query: query });
            setItem('saved_filters', list.slice(-10));

            nameInput.value = '';
            showSavedFilters();
        });
    }
}

function showSavedFilters() {
    var box = document.getElementById('savedFilters');
    box.innerHTML = '';

    getItem('saved_filters', []).forEach(function (f, i) {
        var chip = document.createElement('span');
        chip.className = 'chip' + (f.query === query ? ' selected' : '');

        var a = document.createElement('a');
        a.href = '?' + f.query;
        a.textContent = '★ ' + f.name;

        var del = document.createElement('button');
        del.type = 'button';
        del.className = 'chip-x';
        del.textContent = '×';
        del.onclick = function () {
            var list = getItem('saved_filters', []);
            list.splice(i, 1);
            setItem('saved_filters', list);
            showSavedFilters();
        };

        chip.appendChild(a);
        chip.appendChild(del);
        box.appendChild(chip);
    });
}


// ----- sort preference -----
// saved when it is changed, and used again next time the list is opened
var sortSelect = document.getElementById('sortSelect');

if (sortSelect) {
    var params = new URLSearchParams(location.search);
    var savedSort = getItem('sort', 'newest');

    if (!params.has('sort') && savedSort !== 'newest' && sortSelect.querySelector('option[value="' + savedSort + '"]')) {
        params.set('sort', savedSort);
        location.replace('?' + params.toString());
    }

    sortSelect.addEventListener('change', function () {
        setItem('sort', sortSelect.value);
        filterForm.submit();
    });
}


// ----- starred records -----
function updateStars() {
    var starred = getItem('starred', []);
    document.querySelectorAll('.star').forEach(function (btn) {
        var on = starred.indexOf(btn.dataset.id) !== -1;
        btn.classList.toggle('on', on);
        if (btn.classList.contains('star-big')) {
            btn.textContent = on ? text.starred : text.star;
        } else {
            btn.textContent = on ? '★' : '☆';
        }
    });
}

document.querySelectorAll('.star').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var starred = getItem('starred', []);
        var pos = starred.indexOf(btn.dataset.id);
        if (pos === -1) {
            starred.push(btn.dataset.id);
        } else {
            starred.splice(pos, 1);
        }
        setItem('starred', starred);
        updateStars();
        filterStarred();
    });
});

var onlyStarred = document.getElementById('onlyStarred');

function filterStarred() {
    if (!onlyStarred) return;
    setItem('only_starred', onlyStarred.checked);

    var starred = getItem('starred', []);
    var visible = 0;
    var rows = document.querySelectorAll('#recordTable tbody tr[data-id]');
    rows.forEach(function (row) {
        var hide = onlyStarred.checked && starred.indexOf(row.dataset.id) === -1;
        row.style.display = hide ? 'none' : '';
        if (!hide) visible++;
    });

    var msg = document.getElementById('noStarred');
    if (msg) msg.classList.toggle('hidden', !(rows.length && visible === 0));
}

if (onlyStarred) {
    onlyStarred.checked = getItem('only_starred', false);
    onlyStarred.addEventListener('change', filterStarred);
}

updateStars();
filterStarred();


// ----- "other part" inputs on service page -----
var partSelect = document.getElementById('partSelect');

if (partSelect) {
    partSelect.addEventListener('change', function () {
        var isOther = partSelect.value === 'other';
        ['otherName', 'otherPrice'].forEach(function (id) {
            var input = document.getElementById(id);
            input.classList.toggle('hidden', !isOther);
            input.required = isOther;
        });
    });
}


// ----- tracking page -----
var trackForm = document.getElementById('trackForm');

if (trackForm) {
    var codeInput = document.getElementById('trackCode');
    if (!codeInput.value) {
        codeInput.value = getItem('last_code', '');
    }
    codeInput.addEventListener('input', function () {
        codeInput.value = codeInput.value.toUpperCase();
    });
    trackForm.addEventListener('submit', function () {
        setItem('last_code', codeInput.value.trim());
    });
}
