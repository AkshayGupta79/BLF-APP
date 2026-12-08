if (document.querySelectorAll("[toast-list]").length || document.querySelectorAll("[data-choices]").length || document.querySelectorAll("[data-provider]").length) {
    if (typeof Toastify === 'undefined') {
        var s1 = document.createElement('script');
        s1.src = 'https://cdn.jsdelivr.net/npm/toastify-js';
        document.head.appendChild(s1);
    }
    if (typeof Choices === 'undefined') {
        var s2 = document.createElement('script');
        s2.src = 'https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js';
        document.head.appendChild(s2);
    }
    if (typeof flatpickr === 'undefined') {
        var s3 = document.createElement('script');
        s3.src = 'https://cdn.jsdelivr.net/npm/flatpickr';
        document.head.appendChild(s3);
    }
}