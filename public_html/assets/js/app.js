(() => {
    const navToggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-nav]');

    if (navToggle && nav) {
        navToggle.addEventListener('click', () => {
            const isOpen = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', String(!isOpen));
            nav.classList.toggle('is-open', !isOpen);
            document.body.classList.toggle('nav-open', !isOpen);
        });

        nav.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                navToggle.setAttribute('aria-expanded', 'false');
                nav.classList.remove('is-open');
                document.body.classList.remove('nav-open');
            });
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 820) {
                navToggle.setAttribute('aria-expanded', 'false');
                nav.classList.remove('is-open');
                document.body.classList.remove('nav-open');
            }
        });
    }

    document.querySelectorAll('[data-password-match]').forEach((confirmation) => {
        const password = document.querySelector(confirmation.dataset.passwordMatch);
        if (!(password instanceof HTMLInputElement) || !(confirmation instanceof HTMLInputElement)) {
            return;
        }

        const validateMatch = () => {
            confirmation.setCustomValidity(
                confirmation.value !== '' && confirmation.value !== password.value
                    ? 'As senhas não coincidem.'
                    : ''
            );
        };

        password.addEventListener('input', validateMatch);
        confirmation.addEventListener('input', validateMatch);
    });

    document.querySelectorAll('[data-auth-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('button[type="submit"]');
            if (button instanceof HTMLButtonElement) {
                button.disabled = true;
                button.dataset.originalText = button.textContent || '';
                button.textContent = 'Aguarde...';
                button.setAttribute('aria-busy', 'true');
            }
        });
    });

    document.querySelectorAll('[data-image-preview-input]').forEach((input) => {
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const preview = document.querySelector(input.dataset.imagePreviewInput);
        if (!(preview instanceof HTMLElement)) {
            return;
        }

        let currentUrl = null;
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            if (!file) {
                return;
            }

            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                input.setCustomValidity('Selecione uma imagem JPEG, PNG ou WebP.');
                input.reportValidity();
                input.value = '';
                return;
            }

            input.setCustomValidity('');
            if (currentUrl !== null) {
                URL.revokeObjectURL(currentUrl);
            }
            currentUrl = URL.createObjectURL(file);
            preview.replaceChildren();
            const image = document.createElement('img');
            image.src = currentUrl;
            image.alt = 'Pré-visualização da nova foto de perfil';
            preview.append(image);
        });
    });
})();
