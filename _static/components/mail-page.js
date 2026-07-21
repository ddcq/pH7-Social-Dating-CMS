import { LitElement, html } from 'https://cdn.jsdelivr.net/npm/lit@3/+esm';
import '/_static/components/navbar.js';

class MailPage extends LitElement {
    createRenderRoot() {
        return this;
    }

    static properties = {
        loading: { type: Boolean },
        error: { type: String },
        conversations: { type: Array },
        selectedConversation: { type: Object },
        threadLoading: { type: Boolean },
        replyText: { type: String },
        replySending: { type: Boolean },
        unreadCount: { type: Number },
        profile: { type: Object },
        loggingOut: { type: Boolean }
    };

    constructor() {
        super();
        this.loading = true;
        this.error = '';
        this.conversations = [];
        this.selectedConversation = null;
        this.threadLoading = false;
        this.replyText = '';
        this.replySending = false;
        this.unreadCount = 0;
        this.profile = null;
        this.loggingOut = false;
    }

    connectedCallback() {
        super.connectedCallback();
        this.loadProfile();
        this.loadConversations();
        this.fetchUnreadCount();
        window.addEventListener('hashchange', () => this.onHashChange());
    }

    onHashChange() {
        const hash = (window.location.hash || '').replace('#', '');
        if (hash.startsWith('user/')) {
            const userId = parseInt(hash.replace('user/', ''), 10);
            if (userId > 0 && (!this.selectedConversation || this.selectedConversation.profile_id !== userId)) {
                this.openConversation(userId);
            }
        } else if (hash === '' || hash === 'inbox') {
            if (this.selectedConversation) {
                this.backToList();
            }
        }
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

    async loadConversations() {
        this.loading = true;
        this.error = '';

        try {
            const resp = await fetch('/oauth2/mail/conversations', { credentials: 'same-origin' });
            if (resp.status === 401) {
                window.location.href = '/login';
                return;
            }
            if (!resp.ok) {
                this.error = 'Failed to load conversations.';
                this.loading = false;
                return;
            }
            const data = await resp.json();
            this.conversations = data.data || [];
            this.loading = false;
        } catch (err) {
            this.error = 'Network error.';
            this.loading = false;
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

    async openConversation(userId) {
        this.selectedConversation = null;
        this.threadLoading = true;
        this.error = '';
        this.replyText = '';

        try {
            const resp = await fetch(`/oauth2/mail/conversation/${userId}`, { credentials: 'same-origin' });
            if (resp.status === 401) {
                window.location.href = '/login';
                return;
            }
            if (!resp.ok) {
                this.error = 'Failed to load conversation.';
                this.threadLoading = false;
                return;
            }
            const data = await resp.json();
            this.selectedConversation = data.data;
            this.threadLoading = false;
            this.fetchUnreadCount();

            requestAnimationFrame(() => {
                const el = this.querySelector('.thread-messages');
                if (el) el.scrollTop = el.scrollHeight;
            });
        } catch (err) {
            this.error = 'Network error.';
            this.threadLoading = false;
        }
    }

    onConversationClick(userId) {
        window.location.hash = `user/${userId}`;
    }

    backToList() {
        this.selectedConversation = null;
        this.error = '';
        this.replyText = '';
        window.location.hash = '';
        this.loadConversations();
    }

    onReplyInput(e) {
        this.replyText = e.target.value;
    }

    async sendReply() {
        if (!this.replyText.trim() || !this.selectedConversation) return;

        this.replySending = true;
        this.error = '';

        try {
            const resp = await fetch('/oauth2/mail/compose', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({
                    recipient: this.selectedConversation.username,
                    title: this.selectedConversation.first_name || this.selectedConversation.username,
                    message: this.replyText.trim()
                })
            });

            const data = await resp.json();

            if (!resp.ok) {
                this.error = data.message || 'Failed to send message.';
                this.replySending = false;
                return;
            }

            this.replyText = '';
            this.replySending = false;
            await this.openConversation(this.selectedConversation.profile_id);
            this.loadConversations();
        } catch (err) {
            this.error = 'Network error.';
            this.replySending = false;
        }
    }

    onReplyKeydown(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            this.sendReply();
        }
    }

    async trashConversation(userId) {
        try {
            const conv = this.conversations.find(c => c.profile_id === userId);
            if (conv && conv.last_message_id) {
                await fetch(`/oauth2/mail/${conv.last_message_id}/trash`, {
                    method: 'POST',
                    credentials: 'same-origin'
                });
            }
            if (this.selectedConversation && this.selectedConversation.profile_id === userId) {
                this.backToList();
            } else {
                this.loadConversations();
            }
            this.fetchUnreadCount();
        } catch (_) {}
    }

    formatDate(dateStr) {
        try {
            const d = new Date(dateStr);
            const now = new Date();
            const diffMs = now - d;
            const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));

            if (diffDays === 0) {
                return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            }
            if (diffDays === 1) return 'Yesterday';
            if (diffDays < 7) {
                return d.toLocaleDateString('en-US', { weekday: 'short' });
            }
            if (d.getFullYear() === now.getFullYear()) {
                return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            }
            return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
        } catch (_) {
            return dateStr || '';
        }
    }

    formatTime(dateStr) {
        try {
            return new Date(dateStr).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        } catch (_) {
            return '';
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
                <div class="w-full max-w-2xl">
                    <div class="card bg-base-100 shadow-xl border border-base-300 overflow-hidden" style="height: calc(100vh - 10rem);">
                        <div class="card-body p-0 flex flex-col">
                        ${this.selectedConversation
                            ? this.renderThread()
                            : this.renderConversationList()}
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

    renderConversationList() {
        return html`
            <div class="flex flex-col h-full">
                <div class="p-4 border-b border-base-200 flex items-center justify-between">
                    <h2 class="text-xl font-bold">Messages</h2>
                    ${this.unreadCount > 0 ? html`
                        <span class="badge badge-primary">${this.unreadCount}</span>
                    ` : ''}
                </div>

                ${this.error ? html`
                    <div class="alert alert-error m-4"><span>${this.error}</span></div>
                ` : ''}

                <div class="flex-1 overflow-y-auto">
                    ${this.loading ? this.renderSkeleton() : ''}

                    ${!this.loading && this.conversations.length === 0 ? html`
                        <div class="flex flex-col items-center justify-center h-full text-base-content/40 p-8">
                            <svg class="w-20 h-20 mb-4 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                            <p class="text-lg">No conversations yet</p>
                            <p class="text-sm mt-1">Start a conversation from a profile page</p>
                        </div>
                    ` : ''}

                    <div class="divide-y divide-base-200">
                        ${this.conversations.map(conv => html`
                            <div class="conv-row cursor-pointer transition-colors"
                                @click=${() => this.onConversationClick(conv.profile_id)}>

                                <div class="avatar shrink-0">
                                    <div class="w-12 h-12 rounded-full">
                                        <img src="${conv.avatar_url || '/_static/img/avatar-placeholder.svg'}"
                                            alt="${conv.username}"
                                            @error=${(e) => e.target.src = '/_static/img/avatar-placeholder.svg'}>
                                    </div>
                                </div>

                                <div class="conv-body">
                                    <div class="flex items-center gap-1">
                                        <span class="font-semibold truncate ${conv.is_unread || conv.needs_reply ? 'text-base-content' : 'text-base-content/70'}">
                                            ${conv.first_name || conv.username}
                                        </span>
                                        ${conv.needs_reply ? html`<div class="inline-grid align-middle *:[grid-area:1/1]">
                                            <div class="status status-error animate-ping"></div>
                                            <div class="status status-error"></div>
                                        </div>` : ''}
                                        ${conv.is_unread ? html`<span class="badge badge-primary badge-xs">New</span>` : ''}
                                    </div>
                                    <div class="text-xs uppercase font-semibold opacity-60 truncate">
                                        ${conv.last_message || 'No messages'}
                                    </div>
                                </div>

                                <div class="text-xs text-base-content/40 shrink-0">${this.formatDate(conv.last_date)}</div>

                                <button class="conv-trash btn btn-square btn-ghost btn-xs shrink-0"
                                    @click=${(e) => { e.stopPropagation(); this.trashConversation(conv.profile_id); }}
                                    title="Supprimer la conversation">
                                    <svg class="size-[1.2em]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        `)}
                    </div>

                </div>
            </div>
        `;
    }

    renderThread() {
        const c = this.selectedConversation;
        return html`
            <div class="flex flex-col h-full">
                <div class="p-4 border-b border-base-200 flex items-center gap-3">
                    <button @click=${this.backToList}
                        class="btn btn-ghost btn-sm btn-circle">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>
                    <div class="avatar">
                        <div class="w-10 h-10 rounded-full">
                            <img src="${c.avatar_url || '/_static/img/avatar-placeholder.svg'}"
                                alt="${c.username}"
                                @error=${(e) => e.target.src = '/_static/img/avatar-placeholder.svg'}>
                        </div>
                    </div>
                    <div>
                        <div class="font-semibold">${c.first_name || c.username}</div>
                    </div>
                </div>

                ${this.error ? html`
                    <div class="alert alert-error m-4"><span>${this.error}</span></div>
                ` : ''}

                <div class="thread-messages flex-1 overflow-y-auto p-4 space-y-3">
                    ${this.threadLoading ? this.renderSkeleton() : ''}

                    ${!this.threadLoading && c.messages.length === 0 ? html`
                        <div class="text-center text-base-content/40 py-8">
                            <p>No messages yet</p>
                        </div>
                    ` : ''}

                    ${c.messages.map(msg => html`
                        <div class="flex ${msg.is_mine ? 'justify-end' : 'justify-start'}">
                            <div class="chat-bubble max-w-[80%] ${msg.is_mine ? 'chat-bubble-primary' : 'bg-base-200 text-base-content'}">
                                <p class="whitespace-pre-wrap break-words">${msg.message}</p>
                                <div class="text-xs mt-1 ${msg.is_mine ? 'text-primary-content/60' : 'text-base-content/40'}">
                                    ${this.formatTime(msg.send_date)}
                                    ${msg.is_mine ? html`<span class="ml-1">${msg.is_read ? '✓✓' : '✓'}</span>` : ''}
                                </div>
                            </div>
                        </div>
                    `)}
                </div>

                <div class="p-4 border-t border-base-200">
                    <div class="flex gap-2 items-end">
                        <textarea
                            .value=${this.replyText}
                            @input=${this.onReplyInput}
                            @keydown=${this.onReplyKeydown}
                            placeholder="Type a message..."
                            rows="1"
                            class="textarea textarea-bordered flex-1 resize-none min-h-[2.5rem] max-h-32"
                            ?disabled=${this.replySending}></textarea>
                        <button @click=${this.sendReply}
                            ?disabled=${!this.replyText.trim() || this.replySending}
                            class="btn btn-primary btn-circle">
                            ${this.replySending
                                ? html`<span class="loading loading-spinner loading-sm"></span>`
                                : html`<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                </svg>`
                            }
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    renderSkeleton() {
        return html`
            <div class="space-y-4 p-4">
                ${Array.from({ length: 5 }, () => html`
                    <div class="flex items-center gap-3">
                        <div class="skeleton w-12 h-12 rounded-full shrink-0"></div>
                        <div class="flex-1 space-y-2">
                            <div class="skeleton h-4 w-1/3 rounded"></div>
                            <div class="skeleton h-3 w-2/3 rounded"></div>
                        </div>
                    </div>
                `)}
            </div>
        `;
    }
}

customElements.define('mail-page', MailPage);
