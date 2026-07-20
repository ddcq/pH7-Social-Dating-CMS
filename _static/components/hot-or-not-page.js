import { LitElement, html, css } from 'https://cdn.jsdelivr.net/gh/lit/dist@3/core/lit-core.min.js';

class HotOrNotPage extends LitElement {
    static properties = {
        candidate: { state: true },
        loading: { state: true },
        voting: { state: true },
        empty: { state: true },
        flash: { state: true },
    };

    static styles = css`
        :host { display: block; }
    `;

    constructor() {
        super();
        this.candidate = null;
        this.loading = true;
        this.voting = false;
        this.empty = false;
        this.flash = '';
    }

    connectedCallback() {
        super.connectedCallback();
        this.loadNext();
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
        }
    }

    async vote(score) {
        if (this.voting || !this.candidate) return;

        if (!this.candidate.is_logged) {
            window.location.href = '/login';
            return;
        }

        this.voting = true;
        try {
            const res = await fetch('/oauth2/hotornot/vote', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: this.candidate.profile_id, score }),
            });
            const data = await res.json();
            if (data.status === 'success') {
                this.flash = score === 1 ? '🔥 Hot!' : '🥶 Not.';
            }
        } catch (e) {
            // ignore, move on
        } finally {
            this.voting = false;
            await this.loadNext();
        }
    }

    render() {
        if (this.loading) {
            return html`<div class="loading-pulse">Loading…</div>`;
        }

        if (this.empty || !this.candidate) {
            return html`
                <main class="flex-1 p-4 flex items-center justify-center">
                    <div class="card bg-base-100 shadow-xl border border-base-300 w-full max-w-sm">
                        <div class="card-body items-center text-center gap-3 p-6">
                            <i class="fa fa-meh-o text-5xl text-primary"></i>
                            <h2 class="text-lg font-semibold">No more profiles to rate</h2>
                            <p class="text-sm opacity-70">Come back later for more hot or not fun!</p>
                            <a href="/browse" class="btn btn-primary btn-sm mt-2">Browse People</a>
                        </div>
                    </div>
                </main>`;
        }

        const c = this.candidate;
        const sexLabel = (c.sex || '').toString().toUpperCase();

        return html`
            <main class="flex-1 p-4 flex items-center justify-center">
                <div class="card bg-base-100 shadow-xl border border-base-300 w-full max-w-sm">
                    <figure class="px-6 pt-6">
                        <img src="${c.avatar_url}" alt="${c.first_name}"
                             class="rounded-2xl w-full h-80 object-cover bg-base-300" />
                    </figure>
                    <div class="card-body items-center text-center gap-2 p-6">
                        <h2 class="card-title justify-center">
                            ${c.first_name || c.username}
                            ${c.age ? html`<span class="badge badge-ghost">${c.age}</span>` : ''}
                        </h2>
                        <div class="flex items-center gap-2 text-sm opacity-70">
                            <span class="badge badge-outline">${sexLabel}</span>
                            <span class="badge badge-outline">
                                <i class="fa fa-star text-warning mr-1"></i>${c.score.toFixed(1)} (${c.votes})
                            </span>
                        </div>

                        ${this.flash ? html`<p class="text-lg font-bold text-primary">${this.flash}</p>` : ''}

                        <div class="grid grid-cols-2 gap-3 w-full mt-2">
                            <button class="btn btn-success btn-lg" ?disabled="${this.voting}"
                                    @click="${() => this.vote(1)}">
                                <i class="fa fa-fire mr-1"></i> Hot
                            </button>
                            <button class="btn btn-error btn-lg" ?disabled="${this.voting}"
                                    @click="${() => this.vote(0)}">
                                <i class="fa fa-snowflake-o mr-1"></i> Not
                            </button>
                        </div>

                        <div class="flex gap-2 w-full mt-3">
                            <a class="btn btn-outline btn-sm flex-1" href="/new-profile/${c.profile_id}">
                                <i class="fa fa-user mr-1"></i> Profile
                            </a>
                            <a class="btn btn-outline btn-sm flex-1" href="/mail#compose?to=${c.username}">
                                <i class="fa fa-envelope mr-1"></i> Message
                            </a>
                        </div>

                        ${c.is_logged ? '' : html`
                            <p class="text-xs opacity-60 mt-2">
                                <a href="/login" class="link">Log in</a> to record your votes.
                            </p>`}
                    </div>
                </div>
            </main>`;
    }
}

customElements.define('hot-or-not-page', HotOrNotPage);
