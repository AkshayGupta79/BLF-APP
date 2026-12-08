/**
 * BLF Member Web Portal - Authentication & Session Management
 * Matches Flutter session handling (app_session.dart & login_controller.dart)
 */

(function (window) {
    const STORAGE_KEY_TOKEN = 'blf_token';
    const STORAGE_KEY_USER  = 'blf_user_data';
    const STORAGE_KEY_GROUP = 'blf_group_data';
    const STORAGE_KEY_EMAIL = 'blf_saved_email';

    const Auth = {
        getToken: function () {
            return localStorage.getItem(STORAGE_KEY_TOKEN);
        },

        getUser: function () {
            const raw = localStorage.getItem(STORAGE_KEY_USER);
            if (!raw) return null;
            try {
                return JSON.parse(raw);
            } catch (e) {
                return null;
            }
        },

        getGroup: function () {
            const raw = localStorage.getItem(STORAGE_KEY_GROUP);
            if (!raw) return null;
            try {
                return JSON.parse(raw);
            } catch (e) {
                return null;
            }
        },

        getUserId: function () {
            const u = this.getUser();
            return u ? (u.sno || u.id) : null;
        },

        isLoggedIn: function () {
            const u = this.getUser();
            return !!this.getToken() && !!u && !!(u.sno || u.id);
        },

        saveSession: function (token, userData, groupData) {
            localStorage.setItem(STORAGE_KEY_TOKEN, token);
            localStorage.setItem(STORAGE_KEY_USER, JSON.stringify(userData));
            if (groupData) {
                localStorage.setItem(STORAGE_KEY_GROUP, JSON.stringify(groupData));
            }
        },

        updateUser: function (partialData) {
            const current = this.getUser() || {};
            const updated = Object.assign({}, current, partialData);
            localStorage.setItem(STORAGE_KEY_USER, JSON.stringify(updated));
            return updated;
        },

        login: async function (email, password) {
            email = (email || '').trim();
            password = (password || '').trim();

            if (!email) {
                return { success: false, message: 'Please enter your email ID' };
            }
            if (!password) {
                return { success: false, message: 'Please enter your password' };
            }

            // Step 1: Call user_login
            const res = await window.ApiClient.request('user_login', {
                email: email,
                password: password
            });

            if (!res || !res.status) {
                let msg = res ? res.message : '';
                if (!msg || msg === 'Invalid Credentials' || msg.includes('Failed')) {
                    msg = 'Your email ID or password is wrong. Please check properly and login again.';
                }
                return { success: false, message: msg };
            }

            // Step 2: Extract Token
            const token = res.token || (res.data ? res.data.api_token : '');
            if (!token) {
                return { success: false, message: 'Authentication failed: Token missing from server response.' };
            }

            // Step 3: Fetch Full User Profile using api_token (exact Flutter HomeApi.fetchUser() pattern)
            let userData = null;
            try {
                const profileRes = await window.ApiClient.request('fetch', {}, {
                    table: 'user',
                    where: { api_token: token }
                });

                if (profileRes && profileRes.status && Array.isArray(profileRes.data) && profileRes.data.length > 0) {
                    userData = profileRes.data[0];
                } else {
                    // Fallback: fetch by email if api_token index hasn't flushed
                    const emailRes = await window.ApiClient.request('fetch', {}, {
                        table: 'user',
                        where: { email: email }
                    });
                    if (emailRes && emailRes.status && Array.isArray(emailRes.data) && emailRes.data.length > 0) {
                        userData = emailRes.data[0];
                    }
                }
            } catch (err) {
                console.warn('[BLF Auth] Profile fetch exception:', err);
            }

            if (!userData || !userData.sno) {
                return {
                    success: false,
                    message: 'Login succeeded, but unable to load member profile details. Please retry.'
                };
            }

            // Step 4: Check if member is blocked or expired
            if (parseInt(userData.status) === 0) {
                return {
                    success: false,
                    message: 'Your account is currently inactive or blocked. Please contact BLF administration.'
                };
            }

            // Step 5: Pre-cache chapter/group details
            let groupData = null;
            if (userData.group_id) {
                try {
                    const groupRes = await window.ApiClient.request('fetch', {}, {
                        table: 'group',
                        where: { sno: userData.group_id }
                    });
                    if (groupRes && groupRes.status && Array.isArray(groupRes.data) && groupRes.data.length > 0) {
                        groupData = groupRes.data[0];
                    }
                } catch (e) {
                    console.warn('[BLF Auth] Group fetch exception:', e);
                }
            }

            // Save Session
            this.saveSession(token, userData, groupData);

            // Remember Email
            localStorage.setItem(STORAGE_KEY_EMAIL, email);

            return { success: true, user: userData, group: groupData };
        },

        logout: function (reason) {
            localStorage.removeItem(STORAGE_KEY_TOKEN);
            localStorage.removeItem(STORAGE_KEY_USER);
            localStorage.removeItem(STORAGE_KEY_GROUP);
            if (reason) {
                sessionStorage.setItem('blf_logout_notice', reason);
            }
            window.location.href = 'login.html';
        },

        requireAuth: function () {
            if (!this.isLoggedIn()) {
                sessionStorage.setItem('blf_redirect_after_login', window.location.href);
                window.location.href = 'login.html';
                return false;
            }
            return true;
        },

        requireGuest: function () {
            if (this.isLoggedIn()) {
                window.location.href = 'index.html';
                return false;
            }
            return true;
        }
    };

    window.Auth = Auth;
})(window);
