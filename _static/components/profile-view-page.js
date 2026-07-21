import { LitElement, html } from 'https://cdn.jsdelivr.net/npm/lit@3/+esm';
import '/_static/components/navbar.js';

class ProfileViewPage extends LitElement {
    createRenderRoot() {
        return this;
    }

    static properties = {
        loading: { type: Boolean },
        error: { type: String },
        profile: { type: Object },
        viewer: { type: Object },
        loggingOut: { type: Boolean },
        liking: { type: Boolean },
        friendBusy: { type: Boolean }
    };

    constructor() {
        super();
        this.loading = true;
        this.error = '';
        this.profile = null;
        this.viewer = null;
        this.loggingOut = false;
        this.liking = false;
        this.friendBusy = false;

        this.SEX_LABELS = { male: 'Man', female: 'Woman', couple: 'Couple' };
        this.GENDERS = ['male', 'female', 'couple'];
    }

    willUpdate(_changedProperties) {
        if (!this._cleared) {
            this._cleared = true;
            this.innerHTML = '';
        }
    }

    connectedCallback() {
        super.connectedCallback();
        this.loadViewer();
        this.loadProfile();
    }

    getProfileId() {
        const m = window.location.pathname.match(/\/new-profile\/([0-9]+)/);
        return m ? parseInt(m[1], 10) : 0;
    }

    async loadViewer() {
        try {
            const resp = await fetch('/oauth2/user/profile', { credentials: 'same-origin' });
            if (resp.ok) this.viewer = await resp.json();
        } catch (_) {}
    }

    async loadProfile() {
        const id = this.getProfileId();
        if (!id) {
            this.error = 'Invalid profile URL.';
            this.loading = false;
            return;
        }

        try {
            const resp = await fetch('/oauth2/user/view/' + id, { credentials: 'same-origin' });
            if (resp.status === 401) {
                window.location.href = '/login';
                return;
            }
            const data = await resp.json();
            if (data.status !== 'success') {
                this.error = data.message || 'Profile not found.';
                this.loading = false;
                return;
            }
            this.profile = data;
            this.loading = false;
        } catch (err) {
            this.error = 'Network error. Please try again.';
            this.loading = false;
        }
    }

    browseUrl(params) {
        const p = new URLSearchParams();
        for (const [k, v] of Object.entries(params)) {
            if (v !== '' && v != null) p.set(k, v);
        }
        const str = p.toString();
        return '/browse' + (str ? '?' + str : '');
    }

    async handleLogout() {
        this.loggingOut = true;
        try {
            await fetch('/oauth2/logout', { method: 'POST', credentials: 'same-origin' });
        } catch (_) {}
        window.location.href = '/login';
    }

    async toggleFriend() {
        if (!this.profile || this.profile.is_own_profile) return;
        this.friendBusy = true;
        const act = this.profile.friend_status === 'none' ? 'add' : 'delete';
        try {
            const resp = await fetch('/oauth2/user/view/' + this.profile.profile_id + '/friend?act=' + act, {
                method: 'POST', credentials: 'same-origin'
            });
            const data = await resp.json();
            if (data.status === 'success') {
                this.profile = { ...this.profile, friend_status: data.friend_status };
            }
        } catch (_) {}
        this.friendBusy = false;
    }

    async toggleLike() {
        if (!this.profile) return;
        this.liking = true;
        try {
            const resp = await fetch('/oauth2/user/view/' + this.profile.profile_id + '/like', {
                method: 'POST', credentials: 'same-origin'
            });
            const data = await resp.json();
            if (data.status === 'success') {
                this.profile = { ...this.profile, votes: data.votes };
            }
        } catch (_) {}
        this.liking = false;
    }

    render() {
        return html`
            <app-navbar
                username=${this.viewer ? this.viewer.username : ''}
                ?loggingOut=${this.loggingOut}
                @logout=${this.handleLogout}>
            </app-navbar>

            <main class="flex-1 p-4">
                <div class="container mx-auto">
                    ${this.renderContent()}
                </div>
            </main>
        `;
    }

    renderContent() {
        if (this.loading) return this.renderSkeleton();
        if (this.error) return this.renderError();
        return this.renderProfile();
    }

    renderSkeleton() {
        return html`
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                <div class="lg:col-span-1">
                    <div class="card bg-base-100 shadow-xl border border-base-300">
                        <div class="card-body items-center text-center p-6 gap-3">
                            <div class="skeleton skeleton-avatar-lg"></div>
                            <div class="skeleton skeleton-text" style="width:60%"></div>
                            <div class="skeleton skeleton-text-sm" style="width:40%"></div>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-3">
                    <div class="card bg-base-100 shadow-xl border border-base-300">
                        <div class="card-body gap-3">
                            <div class="skeleton skeleton-title"></div>
                            <div class="skeleton skeleton-text"></div>
                            <div class="skeleton skeleton-text-sm" style="width:80%"></div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    renderError() {
        return html`
            <div class="text-center py-16">
                <div class="text-5xl mb-4">😕</div>
                <p class="text-base-content/60 mb-4">${this.error}</p>
                <a href="/browse" class="btn btn-primary btn-sm">Back to Browse</a>
            </div>
        `;
    }

    renderProfile() {
        const p = this.profile;
        const sexLabel = this.SEX_LABELS[p.sex] || p.sex || '';
        const fullname = [p.first_name, p.middle_name, p.last_name].filter(Boolean).join(' ');
        const displayName = fullname || p.username;

        return html`
            ${p.privacy_error ? html`
                <div class="alert alert-warning mb-4"><span>${p.privacy_error}</span></div>
            ` : ''}

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                <!-- Left column: identity + details + actions -->
                <div class="lg:col-span-1 space-y-4">
                    <div class="card bg-base-100 shadow-xl border border-base-300">
                        <div class="card-body items-center text-center p-6 gap-2">
                            <div class="avatar">
                                <div class="w-32 h-32 rounded-full ring ring-primary ring-offset-2 ring-offset-base-100">
                                    <img src="${p.avatar_url}" alt="${p.username}" @error=${(e) => e.target.src = '/_static/img/avatar-placeholder.svg'}>
                                </div>
                            </div>
                            ${p.is_online ? html`<span class="badge badge-success gap-1"><span class="w-2 h-2 rounded-full bg-success"></span> Online</span>` : ''}
                            <h2 class="text-xl font-bold">${displayName}</h2>
                            ${!fullname ? html`<span class="text-sm text-base-content/50">@${p.username}</span>` : html`<span class="text-sm text-base-content/50">@${p.username}</span>`}

                            <!-- Action buttons -->
                            ${this.renderActions()}
                        </div>
                    </div>

                    <div class="card bg-base-100 shadow-xl border border-base-300">
                        <div class="card-body p-5 text-sm space-y-2">
                            ${p.sex ? html`
                                <p><span class="font-semibold">I am a:</span>
                                    <a class="link link-primary" href="${this.browseUrl({ 'sex[]': p.sex })}">${sexLabel}</a></p>
                            ` : ''}
                            ${p.match_sex ? html`
                                <p><span class="font-semibold">Looking for:</span>
                                    <a class="link link-primary" href="${this.browseUrl({ match_sex: p.match_sex })}">${this.SEX_LABELS[p.match_sex] || p.match_sex}</a></p>
                            ` : ''}
                            ${p.age > 0 ? html`
                                <p><span class="font-semibold">Age:</span>
                                    <a class="link link-primary" href="${this.browseUrl({ min_age: p.age, max_age: p.age })}">${p.age} years</a>
                                    <span class="text-base-content/40">(${p.birth_date})</span></p>
                            ` : ''}
                            ${p.country ? html`
                                <p><span class="font-semibold">Country:</span>
                                    <a class="link link-primary" href="${this.browseUrl({ country: p.country })}">${p.country_label}</a></p>
                            ` : ''}
                            ${p.city ? html`
                                <p><span class="font-semibold">City:</span>
                                    <a class="link link-primary" href="${this.browseUrl({ country: p.country, city: p.city })}">${p.city}</a></p>
                            ` : ''}
                            ${p.state ? html`
                                <p><span class="font-semibold">State:</span>
                                    <a class="link link-primary" href="${this.browseUrl({ country: p.country, state: p.state })}">${p.state}</a></p>
                            ` : ''}
                            ${p.zip_code ? html`
                                <p><span class="font-semibold">Postal Code:</span>
                                    <a class="link link-primary" href="${this.browseUrl({ country: p.country, zip_code: p.zip_code })}">${p.zip_code}</a></p>
                            ` : ''}
                            ${p.height ? html`
                                <p><span class="font-semibold">Height:</span>
                                    <a class="link link-primary" href="${this.browseUrl({ height: p.height })}">${p.height} cm</a></p>
                            ` : ''}
                            ${p.weight ? html`
                                <p><span class="font-semibold">Weight:</span>
                                    <a class="link link-primary" href="${this.browseUrl({ weight: p.weight })}">${p.weight} kg</a></p>
                            ` : ''}
                            ${p.website ? html`
                                <p><span class="font-semibold">Site/Blog:</span>
                                    <a class="link link-primary" href="${this.escapeUrl(p.website)}" target="_blank" rel="noopener">${p.website}</a></p>
                            ` : ''}
                            ${p.social_network_site ? html`
                                <p><span class="font-semibold">Social:</span>
                                    <a class="link link-primary" href="${this.escapeUrl(p.social_network_site)}" target="_blank" rel="noopener">profile</a></p>
                            ` : ''}
                        </div>
                    </div>
                </div>

                <!-- Right column: punchline, about, meta, interested -->
                <div class="lg:col-span-3 space-y-4">
                    ${p.punchline ? html`
                        <div class="card bg-base-100 shadow-xl border border-base-300">
                            <div class="card-body">
                                <p class="text-2xl italic text-center text-primary">"${p.punchline}"</p>
                            </div>
                        </div>
                    ` : ''}

                    ${p.description ? html`
                        <div class="card bg-base-100 shadow-xl border border-base-300">
                            <div class="card-body">
                                <h3 class="font-semibold text-lg mb-1">A Little About Me</h3>
                                <p class="text-base-content/70 whitespace-pre-wrap">${p.description}</p>
                            </div>
                        </div>
                    ` : ''}

                    <!-- Interested or not (Hot or Not) -->
                    <div class="card bg-base-100 shadow-xl border border-base-300">
                        <div class="card-body items-center text-center">
                            <h3 class="font-semibold">Interested or Not?</h3>
                            <div class="flex gap-3 mt-1">
                                <a href="/hot-or-not" class="btn btn-success btn-sm gap-1"><i class="fa fa-thumbs-up"></i> Yes</a>
                                <a href="/hot-or-not" class="btn btn-error btn-sm gap-1"><i class="fa fa-thumbs-down"></i> No</a>
                            </div>
                        </div>
                    </div>

                    <!-- Meta -->
                    <div class="flex flex-wrap justify-center gap-x-4 gap-y-1 text-sm text-base-content/50">
                        ${p.join_date ? html`<span>Joined ${this.formatDate(p.join_date)}</span>` : ''}
                        ${p.last_activity ? html`<span>Last active ${this.timeAgo(p.last_activity)}</span>` : ''}
                        <span>Views: <b class="text-base-content">${p.views}</b></span>
                    </div>

                    <!-- Map -->
                    ${(p.city || p.country) ? html`
                        <div class="card bg-base-100 shadow-xl border border-base-300">
                            <div class="card-body">
                                <h3 class="font-semibold mb-2">Location</h3>
                                <a class="btn btn-outline btn-sm w-full" target="_blank" rel="noopener"
                                    href="${this.mapSearchUrl(p)}">
                                    <i class="fa fa-map-marker"></i> View ${[p.city, p.country_label].filter(Boolean).join(', ')} on map
                                </a>
                            </div>
                        </div>
                    ` : ''}
                </div>
            </div>
        `;
    }

    renderActions() {
        const p = this.profile;
        if (p.is_own_profile) {
            return html`<a href="/profile" class="btn btn-primary btn-sm w-full">Edit My Profile</a>`;
        }

        const friendBtn = (() => {
            if (!p.is_logged) return html`<a href="/login" class="btn btn-primary btn-sm w-full">Add Friend</a>`;
            if (p.friend_status === 'approved') {
                return html`<button ?disabled=${this.friendBusy} @click=${this.toggleFriend} class="btn btn-outline btn-sm w-full">Friends (Remove)</button>`;
            }
            if (p.friend_status === 'pending') {
                return html`<button ?disabled=${this.friendBusy} @click=${this.toggleFriend} class="btn btn-outline btn-sm w-full">Pending…</button>`;
            }
            return html`<button ?disabled=${this.friendBusy} @click=${this.toggleFriend} class="btn btn-primary btn-sm w-full"><i class="fa fa-user-plus"></i> Add Friend</button>`;
        })();

        return html`
            <a href="${p.mail_link}" class="btn btn-secondary btn-sm w-full"><i class="fa fa-envelope"></i> Message</a>
            ${friendBtn}
            <button ?disabled=${this.liking} @click=${this.toggleLike} class="btn btn-outline btn-sm w-full">
                <i class="fa fa-heart"></i> Like${p.votes > 0 ? ' (' + p.votes + ')' : ''}
            </button>
        `;
    }

    escapeUrl(url) {
        if (!/^https?:\/\//i.test(url)) return 'https://' + url;
        return url;
    }

    mapSearchUrl(p) {
        const q = encodeURIComponent([p.city, p.country_label].filter(Boolean).join(', '));
        return 'https://www.openstreetmap.org/search?query=' + q;
    }

    formatDate(dateStr) {
        try { return new Date(dateStr).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }); }
        catch (_) { return dateStr || ''; }
    }

    timeAgo(dateStr) {
        try {
            const now = new Date();
            const d = new Date(dateStr);
            const diff = Math.floor((now - d) / 1000);
            if (diff < 60) return 'just now';
            if (diff < 3600) return Math.floor(diff / 60) + ' min ago';
            if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
            if (diff < 2592000) return Math.floor(diff / 86400) + 'd ago';
            return this.formatDate(dateStr);
        } catch (_) { return dateStr || ''; }
    }
}

customElements.define('profile-view-page', ProfileViewPage);
