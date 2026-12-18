/**
 * BLF Member Web Portal - Unified API Client
 * Wraps all requests to api/index.php with token authorization,
 * error handling, and session validation.
 */

(function (window) {
    const ApiClient = {
        /**
         * Generic API Caller
         * @param {string} action - The backend action name (e.g. 'user_login', 'insert_referral', etc.)
         * @param {object} payload - Action data payload
         * @param {object} extra - Extra options (table, where, file uploads, etc.)
         */
        request: async function (action, payload = {}, extra = {}) {
            const token = window.Auth ? window.Auth.getToken() : localStorage.getItem('blf_token');

            // Build payload
            const requestBody = {
                action: action,
                token: token || '',
                ...extra
            };

            // If action is specific like user_login, merge payload at top level or in data
            if (['user_login', 'forgot_password', 'reset_password', 'subscription_history', 'user_dashboard', 'user_dashboard_monthly', 'search_dynamic', 'fetchWithFilters'].includes(action)) {
                Object.assign(requestBody, payload);
            } else {
                requestBody.data = payload;
            }

            const headers = {
                'Content-Type': 'application/json'
            };
            if (token) {
                headers['Authorization'] = token;
            }

            try {
                const response = await fetch(window.AppConfig.API_URL, {
                    method: 'POST',
                    headers: headers,
                    body: JSON.stringify(requestBody)
                });

                if (!response.ok && response.status !== 401 && response.status !== 400) {
                    throw new Error(`Server returned HTTP ${response.status}`);
                }

                const result = await response.json();

                // Check for expired / invalid token
                if (result && result.status === false) {
                    if (result.message === 'Token Expired' || result.message === 'Invalid Token' || result.message === 'Token Missing') {
                        if (window.Auth && window.Auth.isLoggedIn()) {
                            window.Auth.logout('Your session has expired. Please login again.');
                        }
                    }
                }

                return result;
            } catch (error) {
                console.error(`[BLF API Error] Action: ${action}`, error);
                return {
                    status: false,
                    message: error.message || 'Network connection error. Please check your internet connection.'
                };
            }
        },

        /**
         * Form-Data API Caller (for file uploads such as Profile Image)
         */
        requestMultipart: async function (action, formData, extra = {}) {
            const token = window.Auth ? window.Auth.getToken() : localStorage.getItem('blf_token');
            formData.append('action', action);
            if (token) {
                formData.append('token', token);
            }
            const appendFormField = (fieldKey, fieldVal) => {
                if (fieldVal !== null && typeof fieldVal === 'object') {
                    if (Array.isArray(fieldVal)) {
                        fieldVal.forEach((item, idx) => appendFormField(`${fieldKey}[${idx}]`, item));
                    } else {
                        for (const [subKey, subVal] of Object.entries(fieldVal)) {
                            appendFormField(`${fieldKey}[${subKey}]`, subVal);
                        }
                    }
                } else if (fieldVal !== undefined) {
                    formData.append(fieldKey, fieldVal);
                }
            };

            for (const [key, val] of Object.entries(extra)) {
                appendFormField(key, val);
            }

            const headers = {};
            if (token) {
                headers['Authorization'] = token;
            }

            try {
                const response = await fetch(window.AppConfig.API_URL, {
                    method: 'POST',
                    headers: headers,
                    body: formData
                });
                return await response.json();
            } catch (error) {
                console.error(`[BLF API Multipart Error] Action: ${action}`, error);
                return {
                    status: false,
                    message: error.message || 'File upload failed. Please try again.'
                };
            }
        }
    };

    window.ApiClient = ApiClient;
})(window);
