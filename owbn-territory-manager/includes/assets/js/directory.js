/**
 * OWBN territory directory: fills each .owbn-tm-directory from the owbn-tm/v1/directory route and runs its
 * search, filters, sorting, paging and detail dialog.
 */
(function () {
    'use strict';

    var TERRITORY_HASH = /^#territory-(\d+)$/;
    var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    function make(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    }

    function normalise(text) {
        return String(text || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    }

    function fill(template, values) {
        return template.replace(/%(\d)\$s/g, function (match, index) {
            return values[Number(index) - 1];
        });
    }

    function compare(a, b) {
        return a < b ? -1 : a > b ? 1 : 0;
    }

    function formatDate(iso) {
        var parts = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
        if (!parts) {
            return '';
        }
        var date = new Date(Number(parts[1]), Number(parts[2]) - 1, Number(parts[3]));
        try {
            return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(date);
        } catch (error) {
            return iso;
        }
    }

    function Directory(root) {
        this.root = root;
        this.endpoint = root.getAttribute('data-endpoint');
        this.perPage = parseInt(root.getAttribute('data-per-page'), 10) || 25;
        this.t = JSON.parse(root.getAttribute('data-strings') || '{}');
        this.numbers = new Intl.NumberFormat();

        this.search = root.querySelector('.owbn-tm-search');
        this.countrySelect = root.querySelector('.owbn-tm-country');
        this.regionSelect = root.querySelector('.owbn-tm-region');
        this.claimantSelect = root.querySelector('.owbn-tm-claimant');
        this.sortSelect = root.querySelector('.owbn-tm-sort-select');
        this.clearButton = root.querySelector('.owbn-tm-clear');
        this.status = root.querySelector('.owbn-tm-status');
        this.list = root.querySelector('.owbn-tm-list');
        this.tbody = root.querySelector('tbody');
        this.pageLabel = root.querySelector('.owbn-tm-page');
        this.prevButton = root.querySelector('.owbn-tm-prev');
        this.nextButton = root.querySelector('.owbn-tm-next');
        this.sortButtons = root.querySelectorAll('.owbn-tm-sort');

        this.modal = root.querySelector('.owbn-tm-modal');
        this.modalPanel = this.modal.querySelector('.owbn-tm-modal__panel');
        this.modalTitle = this.modal.querySelector('.owbn-tm-modal__title');
        this.modalBody = this.modal.querySelector('.owbn-tm-modal__body');
        document.body.appendChild(this.modal);

        this.state = { search: '', country: '', region: '', claimant: '', sortKey: 'title', sortDir: 1, page: 1 };
        this.rows = [];
        this.claimants = {};
        this.countries = {};
        this.details = {};
        this.openId = 0;
        this.trigger = null;

        this.bind();
        this.load();
    }

    Directory.prototype.load = function () {
        var self = this;
        fetch(this.endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error(String(response.status));
                }
                return response.json();
            })
            .then(function (data) {
                self.ingest(data);
                self.buildFilters();
                self.render();
                self.openFromHash();
            })
            .catch(function () {
                self.status.textContent = self.t.loadFailed;
            });
    };

    Directory.prototype.ingest = function (data) {
        this.claimants = data.claimants || {};
        this.countries = data.countries || {};

        var claimants = this.claimants;
        this.rows = (data.territories || []).map(function (row) {
            var names = row.claimants.map(function (key) {
                return claimants[key].name;
            });
            row.claimantNames = names;
            row.ownerText = names.length ? '' : row.owner;
            row.sortTitle = normalise(row.title);
            row.sortClaimant = normalise(names[0] || row.owner);
            row.haystack = normalise([row.title, row.region, row.owner].concat(names).join(' '));
            return row;
        });
        this.byId = {};
        for (var i = 0; i < this.rows.length; i++) {
            this.byId[this.rows[i].id] = this.rows[i];
        }
    };

    Directory.prototype.option = function (value, label) {
        var option = make('option', '', label);
        option.value = value;
        return option;
    };

    Directory.prototype.buildFilters = function () {
        var t = this.t;
        var codes = Object.keys(this.countries).sort(function (a, b) {
            return compare(normalise(this.countries[a]), normalise(this.countries[b]));
        }.bind(this));

        this.countrySelect.appendChild(this.option('', t.allCountries));
        codes.forEach(function (code) {
            this.countrySelect.appendChild(this.option(code, this.countries[code]));
        }, this);

        this.claimantSelect.appendChild(this.option('', t.allClaimants));
        [['chronicle', t.chronicles], ['coordinator', t.coordinators]].forEach(function (group) {
            var keys = Object.keys(this.claimants).filter(function (key) {
                return this.claimants[key].type === group[0];
            }, this).sort(function (a, b) {
                return compare(normalise(this.claimants[a].name), normalise(this.claimants[b].name));
            }.bind(this));
            if (!keys.length) {
                return;
            }
            var optgroup = make('optgroup');
            optgroup.label = group[1];
            keys.forEach(function (key) {
                optgroup.appendChild(this.option(key, this.claimants[key].name));
            }, this);
            this.claimantSelect.appendChild(optgroup);
        }, this);

        [['title:1', t.titleAsc], ['title:-1', t.titleDesc], ['claimant:1', t.claimantAsc], ['claimant:-1', t.claimantDesc]].forEach(function (pair) {
            this.sortSelect.appendChild(this.option(pair[0], pair[1]));
        }, this);

        this.buildRegions();
    };

    Directory.prototype.buildRegions = function () {
        var country = this.state.country;
        var seen = {};
        this.rows.forEach(function (row) {
            if (row.region && (!country || row.countries.indexOf(country) !== -1)) {
                seen[row.region] = true;
            }
        });
        var regions = Object.keys(seen).sort(function (a, b) {
            return compare(normalise(a), normalise(b));
        });

        this.regionSelect.textContent = '';
        this.regionSelect.appendChild(this.option('', this.t.allRegions));
        regions.forEach(function (region) {
            this.regionSelect.appendChild(this.option(region, region));
        }, this);

        if (!seen[this.state.region]) {
            this.state.region = '';
        }
        this.regionSelect.value = this.state.region;
    };

    Directory.prototype.bind = function () {
        var self = this;
        var timer = 0;

        this.search.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                self.state.search = normalise(self.search.value).trim();
                self.state.page = 1;
                self.render();
            }, 120);
        });

        this.countrySelect.addEventListener('change', function () {
            self.state.country = self.countrySelect.value;
            self.state.page = 1;
            self.buildRegions();
            self.render();
        });
        this.regionSelect.addEventListener('change', function () {
            self.state.region = self.regionSelect.value;
            self.state.page = 1;
            self.render();
        });
        this.claimantSelect.addEventListener('change', function () {
            self.state.claimant = self.claimantSelect.value;
            self.state.page = 1;
            self.render();
        });
        this.sortSelect.addEventListener('change', function () {
            var parts = self.sortSelect.value.split(':');
            self.state.sortKey = parts[0];
            self.state.sortDir = Number(parts[1]);
            self.state.page = 1;
            self.render();
        });

        this.clearButton.addEventListener('click', function () {
            self.state.search = '';
            self.state.country = '';
            self.state.region = '';
            self.state.claimant = '';
            self.state.page = 1;
            self.search.value = '';
            self.countrySelect.value = '';
            self.claimantSelect.value = '';
            self.buildRegions();
            self.render();
        });

        Array.prototype.forEach.call(this.sortButtons, function (button) {
            button.addEventListener('click', function () {
                var key = button.getAttribute('data-sort');
                self.state.sortDir = self.state.sortKey === key ? -self.state.sortDir : 1;
                self.state.sortKey = key;
                self.state.page = 1;
                self.render();
            });
        });

        this.prevButton.addEventListener('click', function () {
            self.goTo(self.state.page - 1);
        });
        this.nextButton.addEventListener('click', function () {
            self.goTo(self.state.page + 1);
        });

        this.tbody.addEventListener('click', function (event) {
            var link = event.target.closest('.owbn-tm-open');
            if (link) {
                self.trigger = link;
            }
        });

        this.modal.querySelector('.owbn-tm-modal__backdrop').addEventListener('click', function () {
            self.closeModal();
        });
        this.modal.querySelector('.owbn-tm-modal__close').addEventListener('click', function () {
            self.closeModal();
        });
        this.modal.addEventListener('keydown', function (event) {
            self.keepFocusInside(event);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !self.modal.hidden) {
                self.closeModal();
            }
        });
        window.addEventListener('hashchange', function () {
            self.openFromHash();
        });
    };

    Directory.prototype.matches = function () {
        var state = this.state;
        var rows = this.rows.filter(function (row) {
            return (!state.country || row.countries.indexOf(state.country) !== -1)
                && (!state.region || row.region === state.region)
                && (!state.claimant || row.claimants.indexOf(state.claimant) !== -1)
                && (!state.search || row.haystack.indexOf(state.search) !== -1);
        });

        var dir = state.sortDir;
        var byClaimant = state.sortKey === 'claimant';
        rows.sort(function (a, b) {
            if (byClaimant) {
                if (!a.sortClaimant !== !b.sortClaimant) {
                    return a.sortClaimant ? -1 : 1;
                }
                var order = compare(a.sortClaimant, b.sortClaimant) * dir;
                return order || compare(a.sortTitle, b.sortTitle);
            }
            return compare(a.sortTitle, b.sortTitle) * dir;
        });
        return rows;
    };

    Directory.prototype.goTo = function (page) {
        this.state.page = page;
        this.render();
        var top = this.root.getBoundingClientRect().top;
        if (top < 0) {
            this.root.scrollIntoView({ block: 'start' });
        }
    };

    Directory.prototype.claimantLinks = function (row) {
        var cell = document.createDocumentFragment();
        var self = this;

        if (!row.claimants.length) {
            cell.appendChild(make('span', 'owbn-tm-muted', row.ownerText || this.t.unclaimed));
            return cell;
        }
        row.claimants.forEach(function (key, index) {
            if (index) {
                cell.appendChild(document.createTextNode(', '));
            }
            var claimant = self.claimants[key];
            var link = make('a', 'owbn-tm-claimant-link', claimant.name);
            link.href = claimant.url;
            cell.appendChild(link);
        });
        return cell;
    };

    Directory.prototype.render = function () {
        var state = this.state;
        var matches = this.matches();
        var pages = Math.max(1, Math.ceil(matches.length / this.perPage));
        state.page = Math.min(Math.max(1, state.page), pages);
        var start = (state.page - 1) * this.perPage;
        var shown = matches.slice(start, start + this.perPage);

        this.tbody.textContent = '';
        shown.forEach(function (row) {
            var tr = make('tr');
            var titleCell = make('td', 'owbn-tm-cell owbn-tm-cell--title');
            var open = make('a', 'owbn-tm-open', row.title);
            open.href = '#territory-' + row.id;
            titleCell.appendChild(open);

            var claimedCell = make('td', 'owbn-tm-cell owbn-tm-cell--claimed');
            claimedCell.setAttribute('data-label', this.t.claimedBy);
            claimedCell.appendChild(this.claimantLinks(row));

            tr.appendChild(titleCell);
            tr.appendChild(claimedCell);
            this.tbody.appendChild(tr);
        }, this);

        var empty = matches.length === 0;
        this.list.hidden = empty;
        this.status.textContent = empty
            ? this.t.none
            : fill(this.t.showing, [this.numbers.format(start + 1), this.numbers.format(start + shown.length), this.numbers.format(matches.length)]);
        this.pageLabel.textContent = fill(this.t.pageOf, [this.numbers.format(state.page), this.numbers.format(pages)]);
        this.prevButton.disabled = state.page <= 1;
        this.nextButton.disabled = state.page >= pages;
        this.list.querySelector('.owbn-tm-pager').hidden = pages <= 1;

        Array.prototype.forEach.call(this.sortButtons, function (button) {
            var active = button.getAttribute('data-sort') === state.sortKey;
            button.parentNode.setAttribute('aria-sort', active ? (state.sortDir === 1 ? 'ascending' : 'descending') : 'none');
        });
        this.sortSelect.value = state.sortKey + ':' + state.sortDir;
        this.clearButton.hidden = !(state.search || state.country || state.region || state.claimant);
    };

    Directory.prototype.openFromHash = function () {
        var match = TERRITORY_HASH.exec(window.location.hash);
        if (!match) {
            if (!this.modal.hidden) {
                this.hideModal();
            }
            return;
        }
        var id = Number(match[1]);
        if (id !== this.openId || this.modal.hidden) {
            this.openModal(id);
        }
    };

    Directory.prototype.openModal = function (id) {
        var self = this;
        var row = this.byId[id];
        if (!row) {
            return;
        }

        this.openId = id;
        this.modalTitle.textContent = row.title;
        this.modalBody.textContent = '';
        this.modalBody.appendChild(make('p', 'owbn-tm-muted', this.t.loading));
        this.modal.hidden = false;
        document.documentElement.classList.add('owbn-tm-modal-open');
        this.modalPanel.scrollTop = 0;
        this.modal.querySelector('.owbn-tm-modal__close').focus();

        var request = this.details[id]
            ? Promise.resolve(this.details[id])
            : fetch(this.endpoint + '/' + id, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error(String(response.status));
                    }
                    return response.json();
                })
                .then(function (detail) {
                    self.details[id] = detail;
                    return detail;
                });

        request.then(function (detail) {
            if (self.openId === id && !self.modal.hidden) {
                self.renderDetail(detail);
            }
        }).catch(function () {
            if (self.openId === id && !self.modal.hidden) {
                self.modalBody.textContent = '';
                self.modalBody.appendChild(make('p', 'owbn-tm-error', self.t.detailFailed));
            }
        });
    };

    Directory.prototype.fact = function (list, label, value) {
        if (!value || (value.nodeType === undefined && !String(value).trim())) {
            return;
        }
        list.appendChild(make('dt', '', label));
        var dd = make('dd');
        if (value.nodeType) {
            dd.appendChild(value);
        } else {
            dd.textContent = value;
        }
        list.appendChild(dd);
    };

    Directory.prototype.renderDetail = function (detail) {
        var self = this;
        var body = this.modalBody;
        body.textContent = '';

        var facts = make('dl', 'owbn-tm-facts');
        this.fact(facts, this.t.country, detail.countries.join(', '));
        this.fact(facts, this.t.region, detail.region);
        this.fact(facts, this.t.location, detail.location);
        this.fact(facts, this.t.detail, detail.detail);

        var claimed = document.createDocumentFragment();
        if (detail.claimants.length) {
            detail.claimants.forEach(function (claimant, index) {
                if (index) {
                    claimed.appendChild(document.createTextNode(', '));
                }
                var link = make('a', 'owbn-tm-claimant-link', claimant.name);
                link.href = claimant.url;
                claimed.appendChild(link);
            });
        } else {
            claimed.appendChild(document.createTextNode(detail.owner || this.t.unclaimed));
        }
        this.fact(facts, this.t.claimedBy, claimed);
        this.fact(facts, this.t.updated, formatDate(detail.updated));
        body.appendChild(facts);

        body.appendChild(make('h4', 'owbn-tm-modal__subtitle', this.t.approvalDetail));
        var prose = make('div', 'owbn-tm-prose');
        if (detail.content && detail.content.trim()) {
            prose.innerHTML = detail.content;
        } else {
            prose.appendChild(make('p', 'owbn-tm-muted', this.t.noDetails));
        }
        body.appendChild(prose);

        var actions = make('div', 'owbn-tm-modal__actions');
        var copy = make('button', 'owbn-tm-copy owbn-tm-button', this.t.copyLink);
        copy.type = 'button';
        var notice = make('span', 'owbn-tm-copied');
        notice.setAttribute('role', 'status');
        copy.addEventListener('click', function () {
            self.copyLink(detail.id).then(function () {
                notice.textContent = self.t.copied;
                window.setTimeout(function () {
                    notice.textContent = '';
                }, 2500);
            });
        });
        actions.appendChild(copy);
        actions.appendChild(notice);
        body.appendChild(actions);
    };

    Directory.prototype.copyLink = function (id) {
        var url = window.location.origin + window.location.pathname + window.location.search + '#territory-' + id;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(url).catch(function () {
                return Promise.resolve();
            });
        }
        var field = make('textarea');
        field.value = url;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        try {
            document.execCommand('copy');
        } catch (error) {
            /* The link is in the address bar; nothing more to do. */
        }
        document.body.removeChild(field);
        return Promise.resolve();
    };

    Directory.prototype.hideModal = function () {
        this.modal.hidden = true;
        this.openId = 0;
        document.documentElement.classList.remove('owbn-tm-modal-open');
        var trigger = this.trigger;
        this.trigger = null;
        if (trigger && document.body.contains(trigger)) {
            trigger.focus();
        }
    };

    Directory.prototype.closeModal = function () {
        if (TERRITORY_HASH.test(window.location.hash)) {
            window.history.replaceState(null, '', window.location.pathname + window.location.search);
        }
        this.hideModal();
    };

    Directory.prototype.keepFocusInside = function (event) {
        if (event.key !== 'Tab') {
            return;
        }
        var items = Array.prototype.filter.call(this.modalPanel.querySelectorAll(FOCUSABLE), function (node) {
            return node.offsetParent !== null;
        });
        if (!items.length) {
            event.preventDefault();
            return;
        }
        var first = items[0];
        var last = items[items.length - 1];
        if (event.shiftKey && (document.activeElement === first || document.activeElement === this.modalPanel)) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    };

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('.owbn-tm-directory'), function (root) {
            new Directory(root);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
