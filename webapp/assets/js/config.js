/**
 * BLF Member Web Portal - Centralized Configuration
 * Matches Flutter ApiConfig (blf-app/lib/utils/api_config.dart)
 */

(function (window) {
    const hostname = window.location.hostname;
    const isLocal = hostname === 'localhost' ||
                    hostname === '127.0.0.1' ||
                    hostname.startsWith('192.168.') ||
                    hostname.startsWith('10.');

    // Exact same API URLs used by Flutter Mobile App (blf-app/lib/utils/api_config.dart)
    const LIVE_BASE_URL = 'https://blf.co.in/app-admin-2026-oct/';
    const LIVE_API_URL  = LIVE_BASE_URL + 'api/index.php';
    const LIVE_IMG_URL  = LIVE_BASE_URL + 'img/';

    // When on live server (blf.co.in), connects directly to the exact mobile app API link!
    // When on local machine (localhost), routes via webapp/api.php bridge inside webapp/
    let apiUrl = LIVE_API_URL;
    if (isLocal) {
        let pathname = window.location.pathname;
        let webappIndex = pathname.indexOf('/webapp');
        let basePath = webappIndex !== -1 ? pathname.substring(0, webappIndex + 7) : '';
        if (!basePath) {
            basePath = '/blf-admin-7-oct/webapp';
        }
        apiUrl = window.location.origin + basePath + '/api.php';
    }

    window.AppConfig = {
        isLocal: isLocal,
        LIVE_BASE_URL: LIVE_BASE_URL,
        API_URL: apiUrl,
        IMG_URL: LIVE_IMG_URL,

        /**
         * Cleans up relative prefixes (e.g. '../img/', 'img/', '../')
         * and returns absolute, accessible image URL.
         */
        getFullImageUrl: function (path, defaultImg) {
            defaultImg = defaultImg || 'assets/img/default-avatar.svg';
            if (!path || typeof path !== 'string' || path.trim() === '') {
                return defaultImg;
            }
            path = path.trim();
            if (path.startsWith('http://') || path.startsWith('https://')) {
                return path;
            }
            const cleaned = path.replace(/^(\.\.\/)+/, '').replace(/^img\//, '');
            return window.AppConfig.IMG_URL + cleaned;
        },

        formatDate: function (dateStr) {
            if (!dateStr || dateStr === '0000-00-00') return 'N/A';
            try {
                const d = new Date(dateStr);
                if (isNaN(d.getTime())) return dateStr;
                return d.toLocaleDateString('en-IN', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });
            } catch (e) {
                return dateStr;
            }
        },

        formatCurrency: function (num) {
            const val = parseFloat(num) || 0;
            return '₹ ' + val.toLocaleString('en-IN');
        }
    };
})(window);
