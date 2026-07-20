import { LitElement, html } from 'https://cdn.jsdelivr.net/npm/lit@3/+esm';

class AppNavbar extends LitElement {
    createRenderRoot() {
        return this;
    }

    static properties = {
        username: { type: String },
        profileId: { type: Number },
        loggingOut: { type: Boolean },
        unreadMessages: { type: Number }
    };

    constructor() {
        super();
        this.username = '';
        this.profileId = 0;
        this.loggingOut = false;
        this.unreadMessages = 0;
    }

    connectedCallback() {
        super.connectedCallback();
        if (this.username) {
            fetch('/oauth2/user/profile', { credentials: 'same-origin' })
                .then(r => r.ok ? r.json() : null)
                .then(d => { if (d && d.profile_id) this.profileId = d.profile_id; })
                .catch(() => {});
        }
    }

    handleLogout() {
        this.loggingOut = true;
        this.dispatchEvent(new CustomEvent('logout', { bubbles: true, composed: true }));
    }

    myProfileHref() {
        return this.profileId ? '/new-profile/' + this.profileId : '/browse';
    }

    render() {
        return html`
            <header class="bg-base-100 shadow-sm border-b border-base-300">
                <div class="navbar container mx-auto px-4 min-h-0">
                    <div class="navbar-start">
                        <a href="/" class="flex items-center gap-2 text-primary font-bold text-xl py-2">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                            </svg>
                            ddSeekYou
                        </a>
                    </div>

                    ${this.username ? html`
                        <div class="navbar-end">
                            <!-- Mobile hamburger -->
                            <div class="dropdown dropdown-end lg:hidden">
                                <div tabindex="0" role="button" class="btn btn-ghost btn-sm" aria-label="Menu">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                                    </svg>
                                </div>
                                <ul tabindex="0"
                                    class="dropdown-content menu bg-base-100 rounded-box z-[1] w-72 p-2 shadow-lg mt-2 -right-2 max-h-[80vh] overflow-y-auto">
                                    <li class="menu-title"><span>@${this.username}</span></li>

                                    <!-- People -->
                                    <li class="menu-title mt-1"><span>People</span></li>
                                        <li><a href="/browse">Browse</a></li>
                                    <li><a href="/search-people">Search</a></li>
                                    <li><a href="/quick-search-people">Quick Search</a></li>
                                    <li><a href="/advanced-search-people">Advanced Search</a></li>
                                    <li><a href="/dating/">People Nearby</a></li>
                                    <li><a href="/user/birthday-people">Birthdays</a></li>
                                    <li><a href="/user/birthday-people/all">All Birthdays</a></li>
                                    <li><a href="/user/birthday-people/male">Men Birthdays</a></li>
                                    <li><a href="/user/birthday-people/female">Women Birthdays</a></li>
                                    <li><a href="/user/birthday-people/couple">Couple Birthdays</a></li>

                                    <!-- Chat -->
                                    <li class="menu-title mt-1"><span>Chat</span></li>
                                    <li><a href="/free-chat-room">Chat Rooms</a></li>

                                    <!-- Photo -->
                                    <li class="menu-title mt-1"><span>Photo</span></li>
                                    <li><a href="/photo-gallery">Photos</a></li>
                                    <li><a href="/hot-or-not">Hot Or Not</a></li>
                                    <li><a href="/picture/main/search">Search Photos</a></li>

                                    <!-- Video -->
                                    <li class="menu-title mt-1"><span>Video</span></li>
                                    <li><a href="/video">Videos</a></li>
                                    <li><a href="/video/main/search">Search Videos</a></li>

                                    <!-- Discussions -->
                                    <li class="menu-title mt-1"><span>Discussions</span></li>
                                    <li><a href="/forum">Discussions</a></li>
                                    <li><a href="/forum/forum/search">Search Topics</a></li>

                                    <!-- Note -->
                                    <li class="menu-title mt-1"><span>Note</span></li>
                                    <li><a href="/note">Notes</a></li>
                                    <li><a href="/note/main/search">Search Notes</a></li>

                                    <!-- Messages -->
                                    <li class="menu-title mt-1"><span>Messages</span></li>
                                    <li><a href="/mail#compose">Compose</a></li>
                                    <li><a href="/mail">Inbox${this.unreadMessages > 0 ? ` (${this.unreadMessages})` : ''}</a></li>
                                    <li><a href="/mail#outbox">Sent</a></li>
                                    <li><a href="/mail#trash">Trash</a></li>

                                    <!-- Account -->
                                    <li class="menu-title mt-1"><span>Account</span></li>
                                    <li><a href="/user/setting/index">Edit Profile</a></li>
                                    <li><a href="${this.myProfileHref()}">See My Profile</a></li>
                                    <li><a href="/user/avatar">Profile Photo</a></li>
                                    <li><a href="/user/add-album">Add Photos</a></li>
                                    <li><a href="/user/albums/${this.username}">My Photos</a></li>
                                    <li><a href="/video/add-album">Add Video Album</a></li>
                                    <li><a href="/video/albums/${this.username}">My Video Albums</a></li>
                                    <li><a href="/note/main/add">Add a Note</a></li>
                                    <li><a href="/note/author/${this.username}">My Notes</a></li>
                                    <li><a href="/friends">Friends List</a></li>
                                    <li><a href="/friends/search/${this.username}">Find a Friend</a></li>
                                    <li><a href="/user/visitors">Who See Me</a></li>
                                    <li><a href="/user/visitors/search/${this.username}">Find Visitor(s)</a></li>

                                    <li class="mt-2 border-t border-base-300 pt-2">
                                        <a @click=${this.handleLogout} class="text-error">
                                            ${this.loggingOut ? 'Logging out...' : 'Logout'}
                                        </a>
                                    </li>
                                </ul>
                            </div>

                            <!-- Desktop menu -->
                            <div class="hidden lg:flex items-center gap-1">
                                <!-- People -->
                                <div class="dropdown dropdown-hover">
                                    <div tabindex="0" role="button" class="btn btn-ghost btn-sm gap-1">
                                        <i class="fa fa-users"></i> People
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                    <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-[1] w-52 p-2 shadow-lg mt-1">
                                    <li><a href="/browse">Browse</a></li>
                                        <li class="menu-title"><span>Search</span></li>
                                        <li><a href="/quick-search-people">Quick Search</a></li>
                                        <li><a href="/advanced-search-people">Advanced Search</a></li>
                                        <li><a href="/dating/">People Nearby</a></li>
                                        <li class="menu-title"><span>Birthdays</span></li>
                                        <li><a href="/user/birthday-people/all">All</a></li>
                                        <li><a href="/user/birthday-people/male">Men</a></li>
                                        <li><a href="/user/birthday-people/female">Women</a></li>
                                        <li><a href="/user/birthday-people/couple">Couple</a></li>
                                    </ul>
                                </div>

                                <!-- Chat -->
                                <a href="/free-chat-room" class="btn btn-ghost btn-sm gap-1">
                                    <i class="fa fa-weixin"></i> Chat
                                </a>

                                <!-- Photo -->
                                <div class="dropdown dropdown-hover">
                                    <div tabindex="0" role="button" class="btn btn-ghost btn-sm gap-1">
                                        <i class="fa fa-picture-o"></i> Photo
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                    <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-[1] w-48 p-2 shadow-lg mt-1">
                                        <li><a href="/photo-gallery">Photos</a></li>
                                        <li><a href="/hot-or-not">Hot Or Not</a></li>
                                        <li><a href="/picture/main/search">Search</a></li>
                                    </ul>
                                </div>

                                <!-- Video -->
                                <div class="dropdown dropdown-hover">
                                    <div tabindex="0" role="button" class="btn btn-ghost btn-sm gap-1">
                                        <i class="fa fa-youtube-play"></i> Video
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                    <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-[1] w-48 p-2 shadow-lg mt-1">
                                        <li><a href="/video">Videos</a></li>
                                        <li><a href="/video/main/search">Search</a></li>
                                    </ul>
                                </div>

                                <!-- Discussions -->
                                <div class="dropdown dropdown-hover">
                                    <div tabindex="0" role="button" class="btn btn-ghost btn-sm gap-1">
                                        <i class="fa fa-comments-o"></i> Discussions
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                    <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-[1] w-48 p-2 shadow-lg mt-1">
                                        <li><a href="/forum">Discussions</a></li>
                                        <li><a href="/forum/forum/search">Search</a></li>
                                    </ul>
                                </div>

                                <!-- Note -->
                                <div class="dropdown dropdown-hover">
                                    <div tabindex="0" role="button" class="btn btn-ghost btn-sm gap-1">
                                        <i class="fa fa-newspaper-o"></i> Note
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                    <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-[1] w-48 p-2 shadow-lg mt-1">
                                        <li><a href="/note">Notes</a></li>
                                        <li><a href="/note/main/search">Search</a></li>
                                    </ul>
                                </div>

                                <!-- Messages -->
                                <div class="dropdown dropdown-hover">
                                    <div tabindex="0" role="button" class="btn btn-ghost btn-sm gap-1">
                                        <i class="fa fa-envelope-o"></i> Messages
                                        ${this.unreadMessages > 0 ? html`
                                            <span class="badge badge-primary badge-sm">${this.unreadMessages}</span>
                                        ` : ''}
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                    <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-[1] w-48 p-2 shadow-lg mt-1">
                                        <li><a href="/mail#compose">Compose</a></li>
                                        <li><a href="/mail">Inbox</a></li>
                                        <li><a href="/mail#outbox">Sent</a></li>
                                        <li><a href="/mail#trash">Trash</a></li>
                                    </ul>
                                </div>

                                <!-- Account -->
                                <div class="dropdown dropdown-hover dropdown-end">
                                    <div tabindex="0" role="button" class="btn btn-ghost btn-sm gap-1">
                                        <i class="fa fa-cog"></i> Account
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                    <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-[1] w-56 p-2 shadow-lg mt-1 -right-2 max-h-[70vh] overflow-y-auto">
                                        <li><a href="/user/setting/index">Edit Profile</a></li>
                                        <li><a href="${this.myProfileHref()}">See My Profile</a></li>
                                        <li><a href="/user/avatar">Profile Photo</a></li>

                                        <li class="menu-title"><span>Photos</span></li>
                                        <li><a href="/user/add-album">Add Photos</a></li>
                                        <li><a href="/user/albums/${this.username}/">My Photos</a></li>

                                        <li class="menu-title"><span>Videos</span></li>
                                        <li><a href="/video/add-album">Add an Album</a></li>
                                        <li><a href="/video/albums/${this.username}/">My Albums</a></li>

                                        <li class="menu-title"><span>Notes</span></li>
                                        <li><a href="/note/main/add">Add a Note</a></li>
                                        <li><a href="/note/author/${this.username}/">My Notes</a></li>

                                        <li class="menu-title"><span>Friends</span></li>
                                        <li><a href="/friends">Friends List</a></li>
                                        <li><a href="/friends/search/${this.username}">Find a Friend</a></li>

                                        <li class="menu-title"><span>Who See Me</span></li>
                                        <li><a href="/user/visitors">Who See Me</a></li>
                                        <li><a href="/user/visitors/search/${this.username}">Find Visitor(s)</a></li>

                                        <li class="mt-2 border-t border-base-300 pt-2">
                                            <a @click=${this.handleLogout} class="text-error">
                                                ${this.loggingOut ? 'Logging out...' : 'Logout'}
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    ` : ''}
                </div>
            </header>
        `;
    }
}

customElements.define('app-navbar', AppNavbar);
