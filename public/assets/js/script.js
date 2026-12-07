
(function () {
    'use strict';

    var initializedForms = new WeakSet();

    function initCaptcha(element) {

        if (element.getAttribute('data-apc-initialized') === 'true') {
            return;
        }

        element.setAttribute('data-apc-initialized', 'true');

        var createUrl = element.getAttribute('data-create-url');
        var verifyUrl = element.getAttribute('data-verify-url');

        var board = element.querySelector('.apc-board');
        var status = element.querySelector('.apc-status');
        var refresh = element.querySelector('.apc-refresh');
        var slider = element.querySelector('.apc-slider');
        var sliderTrack = element.querySelector('.apc-slider-track');
        var arrow = element.querySelector('.apc-slider-arrow');

        var field = element.closest('.apc-field');
        var modal = element.closest('.apc-modal');
        var form = element.closest('form');

        if (!field || !modal || !form) {
            console.error('CAPTCHA: Required HTML elements were not found.');
            return;
        }

        var tokenInput = field.querySelector('.apc-token');
        var openButton = field.querySelector('.apc-open');
        var verifiedLabel = field.querySelector('.apc-verified');
        var closeButton = modal.querySelector('.apc-close');
        var backdrop = modal.querySelector('.apc-backdrop');

        if (
            !board ||
            !status ||
            !refresh ||
            !slider ||
            !sliderTrack ||
            !arrow ||
            !tokenInput ||
            !openButton ||
            !verifiedLabel ||
            !closeButton ||
            !backdrop
        ) {
            console.error('CAPTCHA: Some required elements are missing.');
            return;
        }

        var background = document.createElement('img');
        var piece = document.createElement('img');

        background.className = 'apc-background';
        piece.className = 'apc-piece';

        background.alt = '';
        piece.alt = '';

        board.appendChild(background);
        board.appendChild(piece);

        var challengeId = null;
        var currentLeft = 0;
        var maxLeft = 0;
        var scale = 1;

        var isVerifying = false;
        var isLoading = false;
        var hasLoaded = false;

        function setStatus(message, type) {
            status.textContent = message;
            status.className = 'apc-status ' + (type || '');
        }

        function updateSliderArrow() {

            var maxValue = Number(slider.max) || 1000;
            var value = Number(slider.value) || 0;

            var maxArrowLeft = Math.max(
                0,
                sliderTrack.clientWidth - arrow.offsetWidth
            );

            var left = (value / maxValue) * maxArrowLeft;

            arrow.style.left = left + 'px';

            if (value > 0) {
                arrow.classList.add('is-moving');
            } else {
                arrow.classList.remove('is-moving');
            }
        }

        function updatePiecePosition() {

            var maxValue = Number(slider.max) || 1000;
            var sliderValue = Number(slider.value) || 0;

            currentLeft = (sliderValue / maxValue) * maxLeft;

            piece.style.left = currentLeft + 'px';
        }

        function setSliderError(hasError) {

            if (hasError) {
                sliderTrack.classList.add('is-error');
            } else {
                sliderTrack.classList.remove('is-error');
            }
        }

        function openModal() {

            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');

            document.body.classList.add('apc-modal-open');

            if (!challengeId && !tokenInput.value && !isLoading) {
                loadChallenge();
            }
        }

        function closeModal() {

            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');

            document.body.classList.remove('apc-modal-open');
        }

        function loadChallenge() {

            if (isLoading || tokenInput.value) {
                return;
            }

            isLoading = true;
            hasLoaded = false;

            challengeId = null;

            slider.disabled = true;
            refresh.disabled = true;

            currentLeft = 0;
            maxLeft = 0;

            slider.value = 0;

            piece.style.display = 'none';

            arrow.style.left = '0px';
            arrow.classList.remove('is-moving');

            setSliderError(false);

            setStatus('در حال بارگذاری کپچا...');

            fetch(createUrl, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store'
            })
            .then(function (response) {

                return response.json().then(function (result) {

                    if (!response.ok || !result.success) {
                        throw new Error(
                            result.message || 'ساخت کپچا ناموفق بود.'
                        );
                    }

                    return result;
                });
            })
            .then(function (result) {

                var data = result.data;

                challengeId = data.challenge_id;

                background.onload = function () {

                    if (!background.naturalWidth) {
                        challengeId = null;
                        isLoading = false;
                        refresh.disabled = false;

                        setStatus('تصویر کپچا معتبر نیست.', 'apc-error');
                        return;
                    }

                    scale = board.clientWidth / background.naturalWidth;

                    maxLeft = Math.max(
                        0,
                        board.clientWidth - (data.piece_width * scale)
                    );

                    piece.style.width = (data.piece_width * scale) + 'px';
                    piece.style.height = (data.piece_height * scale) + 'px';
                    piece.style.top = (data.piece_top * scale) + 'px';
                    piece.style.left = '0px';

                    piece.style.display = 'block';

                    slider.value = 0;
                    slider.disabled = false;

                    refresh.disabled = false;

                    updateSliderArrow();

                    hasLoaded = true;
                    isLoading = false;

                    setStatus('قطعه را به محل مناسب منتقل کنید.');
                };

                background.onerror = function () {

                    challengeId = null;
                    hasLoaded = false;
                    isLoading = false;

                    slider.disabled = true;
                    refresh.disabled = false;

                    setStatus('بارگذاری تصویر ناموفق بود.', 'apc-error');
                };

                piece.onerror = function () {

                    challengeId = null;
                    hasLoaded = false;
                    isLoading = false;

                    slider.disabled = true;
                    refresh.disabled = false;

                    setStatus('بارگذاری قطعه کپچا ناموفق بود.', 'apc-error');
                };

                background.src = data.background;
                piece.src = data.piece;
            })
            .catch(function (error) {

                challengeId = null;
                hasLoaded = false;
                isLoading = false;

                slider.disabled = true;
                refresh.disabled = false;

                setStatus(
                    error.message || 'بارگذاری کپچا ناموفق بود. دوباره تلاش کنید.',
                    'apc-error'
                );
            });
        }

        function verifyPosition() {

            if (
                !challengeId ||
                isVerifying ||
                tokenInput.value ||
                !hasLoaded
            ) {
                return;
            }

            isVerifying = true;

            slider.disabled = true;
            refresh.disabled = true;

            var userX = currentLeft / scale;

            setStatus('در حال بررسی پاسخ...');

            fetch(verifyUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    challenge_id: challengeId,
                    x: userX
                })
            })
            .then(function (response) {

                return response.json().then(function (result) {

                    return {
                        status: response.status,
                        result: result
                    };
                });
            })
            .then(function (response) {

                var result = response.result;

                if (response.status === 429) {

                    slider.disabled = false;
                    refresh.disabled = false;

                    setStatus(
                        result.message || 'تعداد درخواست‌ها بیش از حد مجاز است.',
                        'apc-error'
                    );

                    return;
                }

                if (response.status >= 500) {
                    throw new Error('خطای سرور در بررسی کپچا.');
                }

                if (result.success && result.token) {

                    tokenInput.value = result.token;

                    challengeId = null;
                    hasLoaded = false;

                    slider.disabled = true;

                    openButton.hidden = true;
                    verifiedLabel.hidden = false;

                    closeModal();

                    return;
                }

                if (typeof result.remaining_attempts === 'number') {

                    setSliderError(true);

                    if (result.remaining_attempts > 0) {

                        slider.disabled = false;
                        refresh.disabled = false;

                        setStatus(
                            'محل قطعه اشتباه است. دوباره تلاش کنید. تعداد تلاش باقی‌مانده: ' +
                            result.remaining_attempts,
                            'apc-error'
                        );

                    } else {

                        challengeId = null;
                        hasLoaded = false;

                        slider.disabled = true;
                        refresh.disabled = false;

                        setStatus(
                            'تلاش‌های شما تمام شد. برای دریافت تصویر جدید، آیکون تازه‌سازی را بزنید.',
                            'apc-error'
                        );
                    }

                    return;
                }

                challengeId = null;
                hasLoaded = false;

                slider.disabled = true;
                refresh.disabled = false;

                setSliderError(true);

                setStatus(
                    result.message || 'چالش معتبر نیست. تصویر جدید دریافت کنید.',
                    'apc-error'
                );
            })
            .catch(function () {

                slider.disabled = false;
                refresh.disabled = false;

                setStatus(
                    'ارتباط با سرور برقرار نشد. دوباره تلاش کنید.',
                    'apc-error'
                );
            })
            .finally(function () {
                isVerifying = false;
            });
        }

        slider.addEventListener('input', function () {

            if (!slider.disabled && challengeId) {

                setSliderError(false);

                updateSliderArrow();
                updatePiecePosition();
            }
        });

        slider.addEventListener('change', function () {

            if (!slider.disabled && challengeId) {
                updatePiecePosition();
                verifyPosition();
            }
        });

        refresh.addEventListener('click', function () {
            loadChallenge();
        });

        openButton.addEventListener('click', openModal);

        closeButton.addEventListener('click', closeModal);

        backdrop.addEventListener('click', closeModal);

        // Bind only once per form.
        if (!initializedForms.has(form)) {

            initializedForms.add(form);

            form.addEventListener('submit', function (event) {

                var fields = form.querySelectorAll('.apc-field');

                for (var i = 0; i < fields.length; i++) {

                    var token = fields[i].querySelector('.apc-token');
                    var button = fields[i].querySelector('.apc-open');
                    var fieldModal = fields[i].querySelector('.apc-modal');

                    if (!token || !token.value) {

                        event.preventDefault();

                        if (button) {
                            button.click();
                        }

                        return;
                    }
                }
            });
        }

        document.addEventListener('keydown', function (event) {

            if (
                event.key === 'Escape' &&
                modal.classList.contains('is-open')
            ) {
                closeModal();
            }
        });
    }

    document.querySelectorAll('.puzzle-captcha').forEach(function (element) {
        initCaptcha(element);
    });

})();
