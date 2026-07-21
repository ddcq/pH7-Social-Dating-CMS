import { LitElement, html } from 'https://cdn.jsdelivr.net/npm/lit@3/+esm';
import '/_static/components/navbar.js';

class ProfilePage extends LitElement {
    createRenderRoot() {
        return this;
    }

    static properties = {
        loading: { type: Boolean },
        error: { type: String },
        profile: { type: Object },
        loggingOut: { type: Boolean },
        editing: { type: Boolean },
        saving: { type: Boolean },
        form: { type: Object },
        avatarFile: { type: Object },
        avatarPreview: { type: String }
    };

    constructor() {
        super();
        this.loading = true;
        this.error = '';
        this.profile = null;
        this.loggingOut = false;
        this.editing = false;
        this.saving = false;
        this.form = {};
        this.avatarFile = null;
        this.avatarPreview = '';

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
        this.loadProfile();
    }

    async loadProfile() {
        try {
            const resp = await fetch('/oauth2/user/profile', {
                credentials: 'same-origin'
            });

            if (resp.status === 401) {
                window.location.href = '/login';
                return;
            }

            if (!resp.ok) {
                const data = await resp.json().catch(() => ({}));
                this.error = data.message || 'Failed to load profile.';
                this.loading = false;
                return;
            }

            this.profile = await resp.json();
            this.loading = false;

        } catch (err) {
            this.error = 'Network error. Please try again.';
            this.loading = false;
        }
    }

    async handleLogout() {
        this.loggingOut = true;
        try {
            await fetch('/oauth2/logout', { method: 'POST', credentials: 'same-origin' });
        } catch (_) {}
        window.location.href = '/login';
    }

    startEditing() {
        this.form = {
            firstName: this.profile.first_name || '',
            lastName: this.profile.last_name || '',
            description: this.profile.description || '',
            sex: this.profile.sex || '',
            matchSex: (this.profile.match_sex || '').split(',').filter(Boolean)
        };
        this.avatarFile = null;
        this.avatarPreview = '';
        this.error = '';
        this.editing = true;
    }

    cancelEditing() {
        this.editing = false;
        this.error = '';
        this.avatarFile = null;
        this.avatarPreview = '';
    }

    handleAvatarChange(e) {
        const file = e.target.files[0];
        if (!file) {
            this.avatarFile = null;
            this.avatarPreview = '';
            return;
        }
        this.avatarFile = file;
        const reader = new FileReader();
        reader.onload = (ev) => { this.avatarPreview = ev.target.result; };
        reader.readAsDataURL(file);
    }

    handleInput(e) {
        const { name, value } = e.target;
        this.form = { ...this.form, [name]: value };
    }

    handleSexChange(e) {
        this.form = { ...this.form, sex: e.target.value };
    }

    handleMatchSexChange(e) {
        const { value, checked } = e.target;
        const current = [...this.form.matchSex];
        if (checked) {
            if (!current.includes(value)) current.push(value);
        } else {
            const idx = current.indexOf(value);
            if (idx >= 0) current.splice(idx, 1);
        }
        this.form = { ...this.form, matchSex: current };
    }

    async saveProfile() {
        this.saving = true;
        this.error = '';

        try {
            if (this.avatarFile) {
                const fd = new FormData();
                fd.append('avatar', this.avatarFile);

                const avatarResp = await fetch('/oauth2/user/update-avatar', {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: fd
                });

                const avatarData = await avatarResp.json();

                if (!avatarResp.ok) {
                    this.error = avatarData.message || 'Failed to upload avatar.';
                    this.saving = false;
                    return;
                }

                this.profile = {
                    ...this.profile,
                    avatar_url: avatarData.avatar_url
                };
                this.avatarFile = null;
                this.avatarPreview = '';
            }

            const body = { ...this.form };
            const resp = await fetch('/oauth2/user/update-profile', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(body)
            });

            const data = await resp.json();

            if (!resp.ok) {
                this.error = data.message || 'Failed to update profile.';
                this.saving = false;
                return;
            }

            this.profile = {
                ...this.profile,
                first_name: data.first_name,
                last_name: data.last_name,
                sex: data.sex,
                match_sex: data.match_sex,
                description: data.description
            };
            this.editing = false;
            this.saving = false;

        } catch (err) {
            this.error = 'Network error. Please try again.';
            this.saving = false;
        }
    }

    formatDate(dateStr) {
        try {
            const d = new Date(dateStr);
            return d.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
        } catch (_) {
            return dateStr || '';
        }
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
        } catch (_) {
            return dateStr || '';
        }
    }

    render() {
        return html`
            <app-navbar
                username=${this.profile ? this.profile.username : ''}
                ?loggingOut=${this.loggingOut}
                @logout=${this.handleLogout}>
            </app-navbar>

            <main class="flex-1 flex justify-center p-4">
                <div class="w-full max-w-3xl">
                    <div class="card bg-base-100 shadow-xl border border-base-300">
                        <div class="card-body p-8">
                            ${this.renderContent()}
                        </div>
                    </div>
                </div>
            </main>
        `;
    }

    renderContent() {
        if (this.loading) return this.renderSkeleton();
        if (this.error && !this.editing) return this.renderError();
        if (this.editing) return this.renderProfileEdit();
        return this.renderProfileView();
    }

    renderSkeleton() {
        return html`
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6">
                <div class="skeleton skeleton-avatar shrink-0"></div>
                <div class="flex-1 w-full">
                    <div class="skeleton skeleton-title"></div>
                    <div class="skeleton skeleton-text"></div>
                    <div class="skeleton skeleton-text-sm"></div>
                    <div class="skeleton skeleton-text-sm"></div>
                </div>
            </div>
            <div class="divider"></div>
            <div class="space-y-2">
                <div class="skeleton skeleton-title" style="width:30%"></div>
                <div class="skeleton skeleton-text"></div>
                <div class="skeleton skeleton-text"></div>
                <div class="skeleton skeleton-text-sm" style="width:50%"></div>
            </div>
            <div class="divider"></div>
            <div class="flex gap-4">
                <div class="skeleton skeleton-text-sm" style="width:25%"></div>
                <div class="skeleton skeleton-text-sm" style="width:30%"></div>
            </div>
        `;
    }

    renderError() {
        return html`
            <div class="text-center py-8">
                <div class="text-5xl mb-4">😕</div>
                <p class="text-base-content/60 mb-4">${this.error}</p>
                <a href="/login" class="btn btn-primary">Go to Login</a>
            </div>
        `;
    }

    renderProfileView() {
        const p = this.profile;
        const sexLabel = this.SEX_LABELS[p.sex] || p.sex || '';
        const sexAgeParts = [];
        if (sexLabel) sexAgeParts.push(sexLabel);
        if (p.age > 0) sexAgeParts.push(p.age + ' yrs');
        const fullname = [p.first_name, p.last_name].filter(Boolean).join(' ') || p.username;
        const loc = [p.city, p.country].filter(Boolean).join(', ');

        return html`
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6">
                <div class="avatar shrink-0">
                    <div class="w-36 h-36 rounded-full ring ring-primary ring-offset-2 ring-offset-base-100">
                        <img src="${p.avatar_url}" alt="${p.username}'s avatar" @error=${(e) => e.target.src = '/_static/img/avatar-placeholder.svg'}>
                    </div>
                </div>
                <div class="flex-1 text-center sm:text-left">
                    <h1 class="text-2xl font-bold">@${p.username}</h1>
                    <p class="text-lg text-base-content/70 mt-1">${fullname}</p>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 mt-2 text-base-content/60 text-sm">
                        <span>${sexAgeParts.join(', ')}</span>
                        ${loc ? html`<span>📍 ${loc}</span>` : ''}
                    </div>
                </div>
            </div>

            <div class="divider"></div>

            <div>
                <h2 class="text-lg font-semibold mb-2">About Me</h2>
                <p class="text-base-content/70 whitespace-pre-wrap">${p.description || 'No description yet.'}</p>
            </div>

            <div class="divider"></div>

            <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-base-content/50">
                <span>📅 Member since ${this.formatDate(p.join_date)}</span>
                <span>⏱ Last active ${this.timeAgo(p.last_activity)}</span>
            </div>

            <div class="divider"></div>

            <div class="flex justify-end gap-3">
                <button @click=${this.startEditing} class="btn btn-primary btn-sm">Edit Profile</button>
            </div>
        `;
    }

    renderProfileEdit() {
        const f = this.form;
        const avatarSrc = this.avatarPreview || this.profile.avatar_url;
        return html`
            ${this.error ? html`
                <div class="alert alert-error mb-6">
                    <span>${this.error}</span>
                </div>
            ` : ''}

            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6 mb-6">
                <div class="avatar shrink-0 relative">
                    <div class="w-36 h-36 rounded-full ring ring-primary ring-offset-2 ring-offset-base-100 overflow-hidden">
                        <img src="${avatarSrc}" alt="avatar" class="object-cover w-full h-full" @error=${(e) => e.target.src = '/_static/img/avatar-placeholder.svg'}>
                    </div>
                    <label class="absolute bottom-0 right-0 btn btn-primary btn-xs btn-circle shadow-lg cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <input type="file" accept="image/*" @change=${this.handleAvatarChange}
                            class="hidden">
                    </label>
                </div>
                <div class="flex-1 w-full">
                    <h1 class="text-2xl font-bold text-center sm:text-left">@${this.profile.username}</h1>
                    <p class="text-sm text-base-content/50 mt-1">Click the camera icon to change your profile photo</p>
                </div>
            </div>

            <div class="divider"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="form-control w-full">
                    <span class="label-text mb-1">First Name</span>
                    <input name="firstName" .value=${f.firstName} @input=${this.handleInput}
                        class="input input-bordered w-full">
                </label>
                <label class="form-control w-full">
                    <span class="label-text mb-1">Last Name</span>
                    <input name="lastName" .value=${f.lastName} @input=${this.handleInput}
                        class="input input-bordered w-full">
                </label>
            </div>

            <div class="divider"></div>

            <div class="mb-4">
                <span class="label-text mb-2 block">Sex</span>
                <div class="flex gap-4">
                    ${this.GENDERS.map(g => html`
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="sex" value=${g} .checked=${f.sex === g}
                                @change=${this.handleSexChange} class="radio radio-primary radio-sm">
                            <span class="text-sm">${this.SEX_LABELS[g]}</span>
                        </label>
                    `)}
                </div>
            </div>

            <div class="mb-4">
                <span class="label-text mb-2 block">Interested In</span>
                <div class="flex gap-4">
                    ${this.GENDERS.map(g => html`
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" value=${g}
                                .checked=${f.matchSex.includes(g)}
                                @change=${this.handleMatchSexChange}
                                class="checkbox checkbox-primary checkbox-sm">
                            <span class="text-sm">${this.SEX_LABELS[g]}</span>
                        </label>
                    `)}
                </div>
            </div>

            <div class="divider"></div>

            <label class="form-control w-full mb-2">
                <span class="label-text mb-1">About Me</span>
                <textarea name="description" .value=${f.description} @input=${this.handleInput}
                    class="textarea textarea-bordered w-full h-32"
                    placeholder="Tell us about yourself..."></textarea>
            </label>

            <div class="divider"></div>

            <div class="flex justify-end gap-3">
                <button @click=${this.cancelEditing} ?disabled=${this.saving}
                    class="btn btn-ghost btn-sm">Cancel</button>
                <button @click=${this.saveProfile} ?disabled=${this.saving}
                    class="btn btn-primary btn-sm">
                    ${this.saving ? 'Saving...' : 'Save'}
                </button>
            </div>
        `;
    }
}

customElements.define('profile-page', ProfilePage);
