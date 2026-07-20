import { LitElement, html } from 'https://cdn.jsdelivr.net/npm/lit@3/+esm';
import '/_static/components/navbar.js';

const TAB_INBOX = 'inbox';
const TAB_OUTBOX = 'outbox';
const TAB_TRASH = 'trash';
const TAB_COMPOSE = 'compose';

class MailPage extends LitElement {
    createRenderRoot() {
        return this;
    }

    static properties = {
        loading: { type: Boolean },
        error: { type: String },
        tab: { type: String },
        messages: { type: Array },
        pagination: { type: Object },
        selectedMsg: { type: Object },
        selectedMsgLoading: { type: Boolean },
        composeForm: { type: Object },
        sending: { type: Boolean },
        sendSuccess: { type: String },
        page: { type: Number },
        actionMsg: { type: String },
        unreadCount: { type: Number },
        profile: { type: Object }
    };

    constructor() {
        super();
        this.loading = true;
        this.error = '';
        this.tab = TAB_INBOX;
        this.messages = [];
        this.pagination = { page: 1, per_page: 10, total: 0, pages: 1 };
        this.selectedMsg = null;
        this.selectedMsgLoading = false;
        this.composeForm = { recipient: '', title: '', message: '' };
        this.sending = false;
        this.sendSuccess = '';
        this.page = 1;
        this.actionMsg = '';
        this.unreadCount = 0;
        this.profile = null;
        this.loggingOut = false;
    }

    willUpdate(_changedProperties) {
        if (!this._cleared) {
            this._cleared = true;
            this.innerHTML = '';
        }
    }

    connectedCallback() {
        super.connectedCallback();
        const hash = (window.location.hash || '').replace('#', '');
        const validTabs = [TAB_INBOX, TAB_OUTBOX, TAB_TRASH, TAB_COMPOSE];
        if (validTabs.includes(hash)) {
            this.tab = hash;
            this.page = 1;
        }
        this.loadProfile();
        this.loadMessages();
        this.fetchUnreadCount();
        window.addEventListener('hashchange', () => this.onHashChange());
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

    onHashChange() {
        const hash = (window.location.hash || '').replace('#', '');
        const validTabs = [TAB_INBOX, TAB_OUTBOX, TAB_TRASH, TAB_COMPOSE];
        const newTab = validTabs.includes(hash) ? hash : TAB_INBOX;
        if (newTab !== this.tab) {
            this.tab = newTab;
            this.page = 1;
            this.selectedMsg = null;
            this.loadMessages();
        }
    }

    async fetchUnreadCount() {
        try {
            const resp = await fetch('/oauth2/mail/unread-count', { credentials: 'same-origin' });
            if (resp.ok) {
                const data = await resp.json();
                this.unreadCount = data.count || 0;
            }
        } catch (_) {}
    }

    async loadMessages() {
        this.loading = true;
        this.error = '';
        this.selectedMsg = null;
        this.actionMsg = '';

        try {
            const resp = await fetch(`/oauth2/mail/${this.tab}?page=${this.page}`, {
                credentials: 'same-origin'
            });

            if (resp.status === 401) {
                window.location.href = '/login';
                return;
            }

            if (!resp.ok) {
                const data = await resp.json().catch(() => ({}));
                this.error = data.message || 'Failed to load messages.';
                this.loading = false;
                return;
            }

            const data = await resp.json();
            this.messages = data.data || [];
            this.pagination = data.pagination || { page: 1, per_page: 10, total: 0, pages: 1 };
            this.loading = false;

        } catch (err) {
            this.error = 'Network error. Please try again.';
            this.loading = false;
        }
    }

    switchTab(tab) {
        if (this.tab === tab && this.tab !== TAB_COMPOSE) return;
        this.tab = tab;
        this.page = 1;
        this.selectedMsg = null;
        this.actionMsg = '';
        if (window.location.hash !== '#' + tab) {
            window.location.hash = tab;
        }
        if (tab === TAB_COMPOSE) {
            this.composeForm = { recipient: '', title: '', message: '' };
            this.sendSuccess = '';
            this.error = '';
        } else {
            this.loadMessages();
        }
    }

    goToPage(p) {
        this.page = p;
        this.loadMessages();
    }

    async openMessage(msgId) {
        this.selectedMsgLoading = true;
        this.selectedMsg = null;

        try {
            const resp = await fetch(`/oauth2/mail/read/${msgId}`, {
                credentials: 'same-origin'
            });

            if (!resp.ok) {
                const data = await resp.json().catch(() => ({}));
                this.error = data.message || 'Failed to load message.';
                this.selectedMsgLoading = false;
                return;
            }

            const data = await resp.json();
            this.selectedMsg = data.data;
            this.selectedMsgLoading = false;

            // Refresh list to update unread status
            this.loadMessages();
            this.fetchUnreadCount();

        } catch (err) {
            this.error = 'Network error.';
            this.selectedMsgLoading = false;
        }
    }

    backToList() {
        this.selectedMsg = null;
        this.error = '';
    }

    async performAction(action) {
        if (!this.selectedMsg) return;
        this.actionMsg = '';

        try {
            const resp = await fetch(`/oauth2/mail/${this.selectedMsg.message_id}/${action}`, {
                method: 'POST',
                credentials: 'same-origin'
            });

            const data = await resp.json();

            if (!resp.ok) {
                this.actionMsg = data.message || `Failed to ${action} message.`;
                return;
            }

            this.actionMsg = data.message || `Message ${action}ed.`;
            this.selectedMsg = null;
            this.loadMessages();
            this.fetchUnreadCount();

        } catch (err) {
            this.actionMsg = 'Network error.';
        }
    }

    handleComposeInput(e) {
        const { name, value } = e.target;
        this.composeForm = { ...this.composeForm, [name]: value };
    }

    async sendMessage() {
        this.sending = true;
        this.error = '';
        this.sendSuccess = '';

        try {
            const resp = await fetch('/oauth2/mail/compose', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(this.composeForm)
            });

            const data = await resp.json();

            if (!resp.ok) {
                this.error = data.message || 'Failed to send message.';
                this.sending = false;
                return;
            }

            this.sendSuccess = 'Message sent successfully!';
            this.composeForm = { recipient: '', title: '', message: '' };
            this.sending = false;

        } catch (err) {
            this.error = 'Network error. Please try again.';
            this.sending = false;
        }
    }

    formatDate(dateStr) {
        try {
            const d = new Date(dateStr);
            const now = new Date();
            const isToday = d.toDateString() === now.toDateString();
            if (isToday) {
                return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            }
            const isThisYear = d.getFullYear() === now.getFullYear();
            if (isThisYear) {
                return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            }
            return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
        } catch (_) {
            return dateStr || '';
        }
    }

    render() {
        return html`
            <app-navbar
                username=${this._getUsername()}
                ?loggingOut=${this.loggingOut}
                unreadMessages=${this.unreadCount}
                @logout=${this.handleLogout}>
            </app-navbar>

            <main class="flex-1 flex justify-center p-4">
                <div class="w-full max-w-4xl">
                    <div class="card bg-base-100 shadow-xl border border-base-300">
                        <div class="card-body p-0">
                            ${this.renderContent()}
                        </div>
                    </div>
                </div>
            </main>
        `;
    }

    handleLogout() {
        this.loggingOut = true;
        fetch('/oauth2/logout', { method: 'POST', credentials: 'same-origin' })
            .catch(() => {})
            .finally(() => { window.location.href = '/login'; });
    }

    _getUsername() {
        return this.profile ? (this.profile.username || '') : '';
    }

    renderContent() {
        if (this.loading && !this.messages.length) return this.renderSkeleton();
        if (this.selectedMsg) return this.renderMessageDetail();
        if (this.tab === TAB_COMPOSE) return this.renderCompose();
        return html`
            ${this.renderTabs()}
            ${this.renderMessageList()}
        `;
    }

    renderSkeleton() {
        return html`
            <div class="p-6 space-y-4">
                <div class="flex gap-2">
                    <div class="skeleton skeleton-line" style="width:6rem"></div>
                    <div class="skeleton skeleton-line" style="width:5rem"></div>
                    <div class="skeleton skeleton-line" style="width:5rem"></div>
                    <div class="skeleton skeleton-line" style="width:6rem"></div>
                </div>
                <div class="skeleton skeleton-line-lg"></div>
                <div class="skeleton skeleton-line"></div>
                <div class="skeleton skeleton-line"></div>
                <div class="skeleton skeleton-line"></div>
                <div class="skeleton skeleton-line"></div>
            </div>
        `;
    }

    renderTabs() {
        const tabs = [
            { id: TAB_INBOX, label: 'Inbox', badge: this.unreadCount },
            { id: TAB_OUTBOX, label: 'Sent' },
            { id: TAB_TRASH, label: 'Trash' },
            { id: TAB_COMPOSE, label: 'Compose' }
        ];

        return html`
            <div class="flex border-b border-base-300 overflow-x-auto" role="tablist">
                ${tabs.map(t => html`
                    <button @click=${() => this.switchTab(t.id)}
                        class="px-5 py-3 text-sm font-medium whitespace-nowrap border-b-2 transition-colors
                            ${this.tab === t.id
                                ? 'border-primary text-primary'
                                : 'border-transparent text-base-content/60 hover:text-base-content hover:border-base-300'}">
                        ${t.label}
                        ${t.badge > 0 ? html`<span class="badge badge-primary badge-sm ml-1.5">${t.badge}</span>` : ''}
                    </button>
                `)}
            </div>
        `;
    }

    renderMessageList() {
        return html`
            ${this.error ? html`
                <div class="alert alert-error m-4">
                    <span>${this.error}</span>
                </div>
            ` : ''}

            ${this.actionMsg ? html`
                <div class="alert alert-success m-4">
                    <span>${this.actionMsg}</span>
                </div>
            ` : ''}

            ${this.messages.length === 0 && !this.loading ? html`
                <div class="text-center py-16 text-base-content/50">
                    <svg class="w-16 h-16 mx-auto mb-4 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    <p class="text-lg">No messages here.</p>
                </div>
            ` : ''}

            <div class="divide-y divide-base-200">
                ${this.messages.map(msg => html`
                    <div @click=${() => this.openMessage(msg.message_id)}
                        class="mail-row ${msg.is_unread ? 'unread' : ''} px-4 py-3 cursor-pointer flex items-center gap-3">

                        <div class="avatar shrink-0">
                            <div class="w-10 h-10 rounded-full">
                                <img src="${msg.avatar_url || '/_static/img/avatar-placeholder.svg'}"
                                    alt="${msg.username}"
                                    @error=${(e) => e.target.src = '/_static/img/avatar-placeholder.svg'}>
                            </div>
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="flex items-baseline gap-2">
                                <span class="font-semibold text-sm truncate ${msg.is_unread ? 'text-base-content' : 'text-base-content/70'}">
                                    ${msg.first_name || msg.username}
                                </span>
                                ${msg.is_unread ? html`<span class="badge badge-primary badge-xs">New</span>` : ''}
                                <span class="ml-auto text-xs text-base-content/40 shrink-0">${this.formatDate(msg.send_date)}</span>
                            </div>
                            <div class="text-sm font-medium truncate mt-0.5 ${msg.is_unread ? 'text-base-content' : 'text-base-content/70'}">
                                ${msg.title}
                            </div>
                            <div class="text-xs text-base-content/50 truncate">${msg.preview}</div>
                        </div>
                    </div>
                `)}
            </div>

            ${this.renderPagination()}
        `;
    }

    renderPagination() {
        const p = this.pagination;
        if (p.pages <= 1) return '';

        return html`
            <div class="flex items-center justify-center gap-1 p-4 border-t border-base-200">
                <button @click=${() => this.goToPage(p.page - 1)} ?disabled=${p.page <= 1}
                    class="btn btn-ghost btn-xs">Prev</button>

                ${Array.from({ length: p.pages }, (_, i) => i + 1).map(pg => html`
                    <button @click=${() => this.goToPage(pg)}
                        class="btn btn-xs ${pg === p.page ? 'btn-primary' : 'btn-ghost'}">
                        ${pg}
                    </button>
                `)}

                <button @click=${() => this.goToPage(p.page + 1)} ?disabled=${p.page >= p.pages}
                    class="btn btn-ghost btn-xs">Next</button>
            </div>
        `;
    }

    renderMessageDetail() {
        if (this.selectedMsgLoading) {
            return html`<div class="p-6 space-y-4"><div class="skeleton skeleton-line"></div><div class="skeleton skeleton-line"></div><div class="skeleton skeleton-line-lg"></div></div>`;
        }

        const m = this.selectedMsg;
        const isTrash = this.tab === TAB_TRASH;

        return html`
            <div class="p-6">
                <button @click=${this.backToList}
                    class="btn btn-ghost btn-sm gap-1 mb-4">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Back
                </button>

                ${this.actionMsg ? html`
                    <div class="alert alert-success mb-4">
                        <span>${this.actionMsg}</span>
                    </div>
                ` : ''}

                <div class="flex items-center gap-3 mb-6">
                    <div class="avatar">
                        <div class="w-12 h-12 rounded-full">
                            <img src="${m.avatar_url || '/_static/img/avatar-placeholder.svg'}" alt="${m.username}"
                                @error=${(e) => e.target.src = '/_static/img/avatar-placeholder.svg'}>
                        </div>
                    </div>
                    <div>
                        <div class="font-semibold">${m.first_name || m.username}</div>
                        <div class="text-sm text-base-content/50">
                            ${m.is_unread ? html`<span class="badge badge-primary badge-xs mr-2">New</span>` : ''}
                            ${this.formatDate(m.send_date)}
                        </div>
                    </div>
                </div>

                <h2 class="text-xl font-bold mb-4">${m.title}</h2>

                <div class="mail-message-body text-base-content/80 mb-6">${m.message}</div>

                <div class="flex gap-2 border-t border-base-200 pt-4">
                    <a href="/mail/compose?to=${m.username}&subject=RE: ${encodeURIComponent(m.title)}"
                        class="btn btn-primary btn-sm">Reply</a>

                    ${isTrash ? html`
                        <button @click=${() => this.performAction('restore')}
                            class="btn btn-ghost btn-sm">Restore</button>
                        <button @click=${() => this.performAction('delete')}
                            class="btn btn-ghost btn-sm text-error">Delete Permanently</button>
                    ` : html`
                        <button @click=${() => this.performAction('trash')}
                            class="btn btn-ghost btn-sm text-error">Move to Trash</button>
                    `}
                </div>
            </div>
        `;
    }

    renderCompose() {
        return html`
            <div class="p-6">
                <h2 class="text-xl font-bold mb-6">Compose Message</h2>

                ${this.error ? html`
                    <div class="alert alert-error mb-4"><span>${this.error}</span></div>
                ` : ''}

                ${this.sendSuccess ? html`
                    <div class="alert alert-success mb-4"><span>${this.sendSuccess}</span></div>
                ` : ''}

                <div class="space-y-4">
                    <label class="form-control w-full">
                        <span class="label-text mb-1 font-medium">Recipient</span>
                        <input name="recipient" .value=${this.composeForm.recipient}
                            @input=${this.handleComposeInput}
                            placeholder="Enter username"
                            class="input input-bordered w-full" required>
                    </label>

                    <label class="form-control w-full">
                        <span class="label-text mb-1 font-medium">Subject</span>
                        <input name="title" .value=${this.composeForm.title}
                            @input=${this.handleComposeInput}
                            placeholder="Message subject"
                            maxlength="30"
                            class="input input-bordered w-full" required>
                    </label>

                    <label class="form-control w-full">
                        <span class="label-text mb-1 font-medium">Message</span>
                        <textarea name="message" .value=${this.composeForm.message}
                            @input=${this.handleComposeInput}
                            placeholder="Write your message..."
                            class="textarea textarea-bordered w-full h-40" required></textarea>
                    </label>

                    <div class="flex justify-end">
                        <button @click=${this.sendMessage} ?disabled=${this.sending}
                            class="btn btn-primary">
                            ${this.sending ? html`<span class="loading loading-spinner loading-sm"></span> Sending...` : 'Send Message'}
                        </button>
                    </div>
                </div>
            </div>
        `;
    }
}

customElements.define('mail-page', MailPage);
