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
})();
