import { LitElement, html, css } from 'https://cdn.jsdelivr.net/gh/lit/dist@3/core/lit-core.min.js';
import '/_static/components/navbar.js';

class HotOrNotPage extends LitElement {
    static properties = {
        candidate: { state: true },
        viewer: { state: true },
        loading: { state: true },
        voting: { state: true },
        fading: { state: true },
        empty: { state: true },
        flash: { state: true },
    };

    static styles = css`
        :host { display: block; }
        .candidate {
            transition: transform .22s ease, opacity .22s ease;
        }
        .candidate.leave {
            opacity: 0;
            transform: translateX(-36px) rotate(-2deg);
        }
        .candidate.enter {
            animation: cardIn .3s ease;
        }
        @keyframes cardIn {
            from { opacity: 0; transform: translateX(36px) rotate(2deg); }
            to   { opacity: 1; transform: translateX(0) rotate(0); }
        }
    `;

    constructor() {
        super();
        this.candidate = null;
        this.viewer = null;
        this.loading = true;
        this.voting = false;
        this.fading = false;
        this.empty = false;
        this.flash = '';
    }

    connectedCallback() {
        super.connectedCallback();
        this.loadViewer();
        this.loadNext();
    }

    async loadViewer() {
        try {
            const res = await fetch('/oauth2/user/profile', { credentials: 'include' });
            if (res.ok) {
                this.viewer = await res.json();
            }
        } catch (_) {
            this.viewer = null;
        }
    }

    async loadNext() {
        this.loading = true;
        this.flash = '';
        try {
            const res = await fetch('/oauth2/hotornot', { credentials: 'include' });
            const data = await res.json();
            if (data.status === 'empty') {
                this.empty = true;
                this.candidate = null;
            } else {
                this.empty = false;
                this.candidate = data;
            }
        } catch (e) {
            this.empty = true;
            this.candidate = null;
        } finally {
            this.loading = false;
            // trigger enter animation after render
            requestAnimationFrame(() => { this.fading = false; });
        }
    }

    async vote(score) {
        if (this.voting || !this.candidate) return;

        if (!this.candidate.is_logged) {
            window.location.href = '/login';
            return;
        }

        this.voting = true;
        this.flash = score === 1 ? '🔥 Hot!' : '🥶 Not.';

        try {
            await fetch('/oauth2/hotornot/vote', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: this.candidate.profile_id, score }),
            });
        } catch (e) {
            // ignore, move on
        } finally {
            // animate the card out, then load the next candidate
            this.fading = true;
            setTimeout(async () => {
                await this.loadNext();
                this.voting = false;
            }, 230);
        }
    }

    render() {
        return html`
            <app-navbar
                username=${this.viewer ? this.viewer.username : ''}>
            </app-navbar>

            <main class="flex-1 p-4">
                <div class="container mx-auto max-w-2xl">
                    <div class="text-center mb-6">
                        <h1 class="text-3xl font-bold flex items-center justify-center gap-2">
                            <i class="fa fa-fire text-error"></i> Hot or Not
                        </h1>
                        <p class="opacity-60 text-sm mt-1">Vote on members and discover who's hottest. Your vote is anonymous.</p>
                    </div>

                    ${this.renderBody()}
                </div>
            </main>
        `;
    }

    renderBody() {
        if (this.loading) return this.renderSkeleton();
        if (this.empty || !this.candidate) return this.renderEmpty();

        const c = this.candidate;
        const sexLabel = (c.sex || '').toString().toUpperCase();
        const hotPct = Math.max(0, Math.min(100, Math.round((c.score || 0) * 100)));
        const cardClass = 'candidate card bg-base-100 shadow-xl border border-base-300 overflow-hidden ' +
            (this.fading ? 'leave' : 'enter');

        return html`
            <div class="${cardClass}">
                <figure class="relative">
                    <img src="${c.avatar_url}" alt="${c.first_name}"
                         class="w-full h-96 object-cover bg-base-300" />
                    <div class="absolute top-3 right-3">
                        ${c.is_online ? html`<span class="badge badge-success gap-1"><span class="w-2 h-2 rounded-full bg-success"></span> Online</span>` : ''}
                    </div>
                </figure>

                <div class="card-body items-center text-center gap-3 p-6">
                    <h2 class="card-title justify-center text-2xl">
                        ${c.first_name || c.username}
                        ${c.age ? html`<span class="badge badge-ghost">${c.age}</span>` : ''}
                    </h2>

                    <div class="flex items-center gap-2">
                        <span class="badge badge-outline">${sexLabel}</span>
                    </div>

                    <!-- Hotness meter -->
                    <div class="w-full">
                        <div class="flex justify-between text-xs opacity-60 mb-1">
                            <span><i class="fa fa-fire text-error"></i> Hotness</span>
                            <span>${hotPct}% · ${c.votes} vote${c.votes === 1 ? '' : 's'}</span>
                        </div>
                        <progress class="progress progress-error w-full" value="${hotPct}" max="100"></progress>
                    </div>

                    ${this.flash ? html`<p class="text-lg font-bold text-primary">${this.flash}</p>` : ''}

                    <div class="grid grid-cols-2 gap-3 w-full mt-1">
                        <button class="btn btn-success btn-lg" ?disabled="${this.voting}" @click="${() => this.vote(1)}">
                            <i class="fa fa-fire mr-1"></i> Hot
                        </button>
                        <button class="btn btn-error btn-lg" ?disabled="${this.voting}" @click="${() => this.vote(0)}">
                            <i class="fa fa-snowflake-o mr-1"></i> Not
                        </button>
                    </div>

                    <div class="flex gap-2 w-full mt-2">
                        <a class="btn btn-outline btn-sm flex-1" href="/new-profile/${c.profile_id}">
                            <i class="fa fa-user mr-1"></i> Profile
                        </a>
                        <a class="btn btn-outline btn-sm flex-1" href="/mail#compose?to=${c.username}">
                            <i class="fa fa-envelope mr-1"></i> Message
                        </a>
                    </div>

                    ${c.is_logged ? '' : html`
                        <p class="text-xs opacity-60 mt-1">
                            <a href="/login" class="link">Log in</a> to record your votes.
                        </p>`}
                </div>
            </div>
        `;
    }

    renderSkeleton() {
        return html`
            <div class="card bg-base-100 shadow-xl border border-base-300 overflow-hidden">
                <div class="skeleton w-full h-96 rounded-none"></div>
                <div class="card-body items-center text-center gap-3 p-6">
                    <div class="skeleton skeleton-text" style="width:50%"></div>
                    <div class="skeleton skeleton-text-sm" style="width:30%"></div>
                    <div class="skeleton w-full h-3 rounded"></div>
                    <div class="grid grid-cols-2 gap-3 w-full mt-2">
                        <div class="skeleton btn btn-lg flex-1"></div>
                        <div class="skeleton btn btn-lg flex-1"></div>
                    </div>
                </div>
            </div>
        `;
    }

    renderEmpty() {
        return html`
            <div class="card bg-base-100 shadow-xl border border-base-300">
                <div class="card-body items-center text-center gap-3 p-8">
                    <i class="fa fa-meh-o text-6xl text-primary"></i>
                    <h2 class="text-xl font-semibold">No more profiles to rate</h2>
                    <p class="text-sm opacity-70 text-center">Come back later for more hot or not fun!</p>
                    <a href="/browse" class="btn btn-primary btn-sm mt-2">Browse People</a>
                </div>
            </div>
        `;
    }
}

customElements.define('hot-or-not-page', HotOrNotPage);
