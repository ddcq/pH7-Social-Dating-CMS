import { LitElement, html } from 'https://cdn.jsdelivr.net/npm/lit@3/+esm';
import '/_static/components/navbar.js';

class BrowsePage extends LitElement {
    createRenderRoot() {
        return this;
    }

    static properties = {
        loading: { type: Boolean },
        error: { type: String },
        profile: { type: Object },
        loggingOut: { type: Boolean },
        users: { type: Array },
        total: { type: Number },
        totalPages: { type: Number },
        currentPage: { type: Number },
        filters: { type: Object },
        showFilters: { type: Boolean },
        extraParams: { type: Object }
    };

    constructor() {
        super();
        this.loading = true;
        this.error = '';
        this.profile = null;
        this.loggingOut = false;
        this.users = [];
        this.total = 0;
        this.totalPages = 0;
        this.currentPage = 1;
        this.showFilters = false;
        this.extraParams = {};
        this.filters = {
            keyword: '',
            sex: [],
            min_age: '',
            max_age: '',
            country: '',
            city: '',
            online: false,
            avatar: false,
            sort: 'recent'
        };

        this.SEX_LABELS = { male: 'Man', female: 'Woman', couple: 'Couple' };
        this.GENDERS = ['male', 'female', 'couple'];
        this.SORT_LABELS = {
            recent: 'Newest',
            views: 'Most Viewed',
            rating: 'Top Rated',
            username: 'Username'
        };
    }

    willUpdate(_changedProperties) {
        if (!this._cleared) {
            this._cleared = true;
            this.innerHTML = '';
        }
    }

    connectedCallback() {
        super.connectedCallback();
        this.initFiltersFromQuery();
        this.loadProfile();
        this.loadMembers();
    }

    initFiltersFromQuery() {
        const p = new URLSearchParams(window.location.search);
        const f = { ...this.filters };
        if (p.get('keyword')) f.keyword = p.get('keyword');
        const sex = p.getAll('sex[]');
        if (sex.length) f.sex = sex;
        if (p.get('min_age')) f.min_age = p.get('min_age');
        if (p.get('max_age')) f.max_age = p.get('max_age');
        if (p.get('country')) f.country = p.get('country');
        if (p.get('city')) f.city = p.get('city');
        if (p.get('online')) f.online = true;
        if (p.get('avatar')) f.avatar = true;
        if (p.get('order')) {
            const inv = { joinDate: 'recent', views: 'views', rating: 'rating', username: 'username' };
            f.sort = inv[p.get('order')] || 'recent';
        }
        this.filters = f;

        // Extra params supported by the API but not shown in the UI (state, zip, height, weight)
        this.extraParams = {};
        ['state', 'zip_code', 'height', 'weight', 'match_sex'].forEach(k => {
            if (p.get(k)) this.extraParams[k] = p.get(k);
        });
    }

    async loadProfile() {
        try {
            const resp = await fetch('/oauth2/user/profile', { credentials: 'same-origin' });
            if (resp.status === 401) {
                window.location.href = '/login';
                return;
            }
            if (resp.ok) {
                this.profile = await resp.json();
            }
        } catch (_) {}
    }

    async loadMembers() {
        this.loading = true;
        this.error = '';

        const qs = this.buildQueryString();

        try {
            const resp = await fetch('/oauth2/browse' + qs, { credentials: 'same-origin' });

            if (resp.status === 401) {
                window.location.href = '/login';
                return;
            }

            if (!resp.ok) {
                const data = await resp.json().catch(() => ({}));
                this.error = data.message || 'Failed to load members.';
                this.loading = false;
                return;
            }

            const data = await resp.json();
            this.users = data.users || [];
            this.total = data.total || 0;
            this.totalPages = data.total_pages || 0;
            this.currentPage = data.current_page || 1;
            this.loading = false;

        } catch (err) {
            this.error = 'Network error. Please try again.';
            this.loading = false;
        }
    }

    buildQueryString() {
        const p = new URLSearchParams();
        const f = this.filters;
        if (f.keyword) p.set('keyword', f.keyword);
        f.sex.forEach(s => p.append('sex[]', s));
        if (f.min_age) p.set('min_age', f.min_age);
        if (f.max_age) p.set('max_age', f.max_age);
        if (f.country) p.set('country', f.country);
        if (f.city) p.set('city', f.city);
        if (f.online) p.set('online', '1');
        if (f.avatar) p.set('avatar', '1');
        if (f.sort && f.sort !== 'recent') p.set('order', this.mapSort(f.sort));
        for (const [k, v] of Object.entries(this.extraParams || {})) {
            if (v) p.set(k, v);
        }
        if (this.currentPage > 1) p.set('page', this.currentPage);
        const str = p.toString();
        return str ? '?' + str : '';
    }

    mapSort(sort) {
        const map = { recent: 'joinDate', views: 'views', rating: 'rating', username: 'username' };
        return map[sort] || 'joinDate';
    }

    toggleFilters() {
        this.showFilters = !this.showFilters;
    }

    handleFilterInput(e) {
        const { name, value, type, checked } = e.target;
        if (type === 'checkbox') {
            this.filters = { ...this.filters, [name]: checked };
        } else {
            this.filters = { ...this.filters, [name]: value };
        }
    }

    handleSexChange(e) {
        const { value, checked } = e.target;
        const current = [...this.filters.sex];
        if (checked) {
            if (!current.includes(value)) current.push(value);
        } else {
            const idx = current.indexOf(value);
            if (idx >= 0) current.splice(idx, 1);
        }
        this.filters = { ...this.filters, sex: current };
    }

    applyFilters(e) {
        e.preventDefault();
        this.currentPage = 1;
        this.loadMembers();
        if (window.innerWidth < 1024) this.showFilters = false;
    }

    resetFilters() {
        this.filters = {
            keyword: '',
            sex: [],
            min_age: '',
            max_age: '',
            country: '',
            city: '',
            online: false,
            avatar: false,
            sort: 'recent'
        };
        this.currentPage = 1;
        this.loadMembers();
    }

    goToPage(page) {
        if (page < 1 || page > this.totalPages || page === this.currentPage) return;
        this.currentPage = page;
        this.loadMembers();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async handleLogout() {
        this.loggingOut = true;
        try {
            await fetch('/oauth2/logout', { method: 'POST', credentials: 'same-origin' });
        } catch (_) {}
        window.location.href = '/login';
    }

    sexAgeLabel(u) {
        const sex = this.SEX_LABELS[u.sex] || u.sex || '';
        const parts = [];
        if (sex) parts.push(sex);
        if (u.age > 0) parts.push(u.age + ' yrs');
        return parts.join(', ');
    }

    locationLabel(u) {
        return [u.city, u.country].filter(Boolean).join(', ');
    }

    render() {
        return html`
            <app-navbar
                username=${this.profile ? this.profile.username : ''}
                ?loggingOut=${this.loggingOut}
                @logout=${this.handleLogout}>
            </app-navbar>

            <main class="flex-1 p-4">
                <div class="container mx-auto">
                    <div class="flex flex-col lg:flex-row gap-6">
                        ${this.renderFiltersColumn()}
                        <div class="flex-1 min-w-0">
                            ${this.renderResultsHeader()}
                            ${this.renderGrid()}
                            ${this.renderPagination()}
                        </div>
                    </div>
                </div>
            </main>
        `;
    }

    renderFiltersColumn() {
        const panel = html`
            <aside class="lg:w-72 shrink-0">
                <div class="card bg-base-100 shadow-xl border border-base-300 sticky top-4">
                    <div class="card-body p-5 gap-3">
                        <h2 class="font-semibold text-lg flex items-center gap-2">
                            <i class="fa fa-filter text-primary"></i> Filters
                        </h2>

                        <label class="form-control w-full">
                            <span class="label-text mb-1">Keyword</span>
                            <input name="keyword" .value=${this.filters.keyword}
                                @input=${this.handleFilterInput}
                                class="input input-bordered input-sm w-full"
                                placeholder="Name, city...">
                        </label>

                        <div>
                            <span class="label-text mb-1 block">I'm looking for</span>
                            <div class="flex flex-col gap-1">
                                ${this.GENDERS.map(g => html`
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" value=${g}
                                            .checked=${this.filters.sex.includes(g)}
                                            @change=${this.handleSexChange}
                                            class="checkbox checkbox-primary checkbox-sm">
                                        <span class="text-sm">${this.SEX_LABELS[g]}</span>
                                    </label>
                                `)}
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <label class="form-control w-full">
                                <span class="label-text mb-1">Min age</span>
                                <input type="number" name="min_age" min="18" max="99"
                                    .value=${this.filters.min_age} @input=${this.handleFilterInput}
                                    class="input input-bordered input-sm w-full">
                            </label>
                            <label class="form-control w-full">
                                <span class="label-text mb-1">Max age</span>
                                <input type="number" name="max_age" min="18" max="99"
                                    .value=${this.filters.max_age} @input=${this.handleFilterInput}
                                    class="input input-bordered input-sm w-full">
                            </label>
                        </div>

                        <label class="form-control w-full">
                            <span class="label-text mb-1">Country (code)</span>
                            <input name="country" maxlength="2" .value=${this.filters.country}
                                @input=${this.handleFilterInput}
                                class="input input-bordered input-sm w-full uppercase"
                                placeholder="e.g. US, FR">
                        </label>

                        <label class="form-control w-full">
                            <span class="label-text mb-1">City</span>
                            <input name="city" .value=${this.filters.city}
                                @input=${this.handleFilterInput}
                                class="input input-bordered input-sm w-full">
                        </label>

                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="online" .checked=${this.filters.online}
                                @change=${this.handleFilterInput}
                                class="checkbox checkbox-primary checkbox-sm">
                            <span class="text-sm">Online now</span>
                        </label>

                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="avatar" .checked=${this.filters.avatar}
                                @change=${this.handleFilterInput}
                                class="checkbox checkbox-primary checkbox-sm">
                            <span class="text-sm">Has photo</span>
                        </label>

                        <label class="form-control w-full">
                            <span class="label-text mb-1">Sort by</span>
                            <select name="sort" .value=${this.filters.sort}
                                @change=${this.handleFilterInput}
                                class="select select-bordered select-sm w-full">
                                ${Object.entries(this.SORT_LABELS).map(([k, v]) => html`
                                    <option value=${k} ?selected=${this.filters.sort === k}>${v}</option>
                                `)}
                            </select>
                        </label>

                        <div class="flex gap-2 mt-1">
                            <button @click=${this.applyFilters} class="btn btn-primary btn-sm flex-1">
                                Apply
                            </button>
                            <button @click=${this.resetFilters} class="btn btn-ghost btn-sm">
                                Reset
                            </button>
                        </div>
                    </div>
                </div>
            </aside>
        `;

        if (this.showFilters) {
            return html`
                <div class="lg:hidden fixed inset-0 z-40 bg-black/50" @click=${() => this.showFilters = false}></div>
                <div class="lg:hidden fixed inset-y-0 left-0 z-50 w-80 max-w-[85%] overflow-auto bg-base-200 p-3">
                    ${panel}
                </div>
                <div class="hidden lg:block">${panel}</div>
            `;
        }

        return html`<div class="hidden lg:block">${panel}</div>`;
    }

    renderResultsHeader() {
        return html`
            <div class="flex items-center justify-between mb-4 gap-3 flex-wrap">
                <div class="text-sm text-base-content/60">
                    ${this.loading ? 'Searching...' : html`<b class="text-base-content">${this.total}</b> member${this.total === 1 ? '' : 's'} found`}
                </div>
                <button class="btn btn-outline btn-sm lg:hidden" @click=${this.toggleFilters}>
                    <i class="fa fa-filter"></i> Filters
                </button>
            </div>
        `;
    }

    renderGrid() {
        if (this.loading) return this.renderSkeletonGrid();
        if (this.error) return this.renderError();
        if (this.users.length === 0) return this.renderEmpty();

        return html`
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                ${this.users.map(u => this.renderCard(u))}
            </div>
        `;
    }

    renderCard(u) {
        const fullname = [u.first_name, u.last_name].filter(Boolean).join(' ') || u.username;
        const loc = this.locationLabel(u);
        const sexAge = this.sexAgeLabel(u);
        return html`
            <a href="/@${u.username}" class="card bg-base-100 shadow-xl border border-base-300 hover:border-primary transition-colors group">
                <figure class="relative px-6 pt-6">
                    <div class="avatar">
                        <div class="w-24 h-24 rounded-full ring ring-base-300 group-hover:ring-primary transition-all">
                            <img src="${u.avatar_url}" alt="${u.username}" loading="lazy"
                                @error=${(e) => e.target.src = ''}>
                        </div>
                    </div>
                    ${u.is_online ? html`
                        <span class="absolute top-5 right-5 w-3 h-3 bg-success rounded-full ring-2 ring-base-100" title="Online"></span>
                    ` : ''}
                </figure>
                <div class="card-body items-center text-center p-4 gap-1">
                    <h3 class="font-semibold text-sm truncate w-full" title="${fullname}">${fullname}</h3>
                    <p class="text-xs text-base-content/60 truncate w-full">@${u.username}</p>
                    <p class="text-xs text-primary">${sexAge}</p>
                    ${loc ? html`<p class="text-xs text-base-content/50 truncate w-full">📍 ${loc}</p>` : ''}
                </div>
            </a>
        `;
    }

    renderSkeletonGrid() {
        const cards = new Array(10).fill(0);
        return html`
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                ${cards.map(() => html`
                    <div class="card bg-base-100 shadow-xl border border-base-300">
                        <div class="card-body items-center text-center p-4 gap-2">
                            <div class="skeleton skeleton-avatar-lg"></div>
                            <div class="skeleton skeleton-text-sm" style="width:70%"></div>
                            <div class="skeleton skeleton-text-sm" style="width:50%"></div>
                        </div>
                    </div>
                `)}
            </div>
        `;
    }

    renderError() {
        return html`
            <div class="text-center py-16">
                <div class="text-5xl mb-4">⚠️</div>
                <p class="text-base-content/60 mb-4">${this.error}</p>
                <button @click=${() => this.loadMembers()} class="btn btn-primary btn-sm">Retry</button>
            </div>
        `;
    }

    renderEmpty() {
        return html`
            <div class="text-center py-16">
                <div class="text-5xl mb-4">🔍</div>
                <p class="text-base-content/60 mb-2">No members match your filters.</p>
                <p class="text-sm text-base-content/40 mb-4">Try widening your search criteria.</p>
                <button @click=${this.resetFilters} class="btn btn-primary btn-sm">Reset Filters</button>
            </div>
        `;
    }

    renderPagination() {
        if (this.loading || this.totalPages <= 1) return '';

        const pages = this.visiblePages();
        return html`
            <div class="flex justify-center mt-8">
                <div class="join">
                    <button class="join-item btn btn-sm" ?disabled=${this.currentPage === 1}
                        @click=${() => this.goToPage(this.currentPage - 1)}>
                        «
                    </button>
                    ${pages.map(p => p === '...' ? html`
                        <button class="join-item btn btn-sm btn-disabled">…</button>
                    ` : html`
                        <button class="join-item btn btn-sm ${p === this.currentPage ? 'btn-primary' : ''}"
                            @click=${() => this.goToPage(p)}>${p}</button>
                    `)}
                    <button class="join-item btn btn-sm" ?disabled=${this.currentPage === this.totalPages}
                        @click=${() => this.goToPage(this.currentPage + 1)}>
                        »
                    </button>
                </div>
            </div>
        `;
    }

    visiblePages() {
        const total = this.totalPages;
        const cur = this.currentPage;
        const out = [];
        if (total <= 7) {
            for (let i = 1; i <= total; i++) out.push(i);
            return out;
        }
        out.push(1);
        if (cur > 3) out.push('...');
        const start = Math.max(2, cur - 1);
        const end = Math.min(total - 1, cur + 1);
        for (let i = start; i <= end; i++) out.push(i);
        if (cur < total - 2) out.push('...');
        out.push(total);
        return out;
    }
}

customElements.define('browse-page', BrowsePage);
