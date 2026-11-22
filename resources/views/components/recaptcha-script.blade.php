@if(\App\Services\RecaptchaService::isEnabled())
    <script src="https://www.google.com/recaptcha/api.js?render={{ \App\Services\RecaptchaService::getSiteKey() }}"></script>
    <script>
        window.__RECAPTCHA_SITE_KEY__ = "{{ \App\Services\RecaptchaService::getSiteKey() }}";
        window.getRecaptchaToken = function(action = 'submit') {
            return new Promise(function(resolve) {
                if (!window.grecaptcha || !window.__RECAPTCHA_SITE_KEY__) {
                    resolve('');
                    return;
                }
                try {
                    grecaptcha.ready(function() {
                        grecaptcha.execute(window.__RECAPTCHA_SITE_KEY__, { action: action })
                            .then(function(token) {
                                resolve(token || '');
                            })
                            .catch(function(err) {
                                console.warn('reCAPTCHA execution failed:', err);
                                resolve('');
                            });
                    });
                } catch(e) {
                    console.warn('reCAPTCHA error:', e);
                    resolve('');
                }
            });
        };
    </script>
@else
    <script>
        window.__RECAPTCHA_SITE_KEY__ = null;
        window.getRecaptchaToken = function(action = 'submit') {
            return Promise.resolve('');
        };
    </script>
@endif
