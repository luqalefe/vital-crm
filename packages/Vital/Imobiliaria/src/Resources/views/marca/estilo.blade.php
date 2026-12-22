@php($logo = core()->getConfigData('general.general.admin_logo.logo_image'))
<style data-marca>
    :root { --vital-medio: #0b3a6b; --vital-sol: #ffb347; --vital-nevoa: #edf2f7; }

    /* No escuro o azul-noite sumiria no fundo: botões mais claros e links em azul-névoa. */
    .dark { --brand-color: #2b659e; }
    .dark .text-brandColor, .dark .text-sky-600, .dark .text-blue-600 { color: #a9cbec; }

    .text-sky-600, .text-blue-600, .hover\:text-sky-600:hover { color: var(--vital-medio); }
    .bg-sky-100 { background-color: #dbe6f2; }
    .bg-sky-600, .bg-blue-600 { background-color: var(--vital-medio); }
    .border-blue-600 { border-color: var(--vital-medio); }
    .dark .bg-sky-100 { background-color: #17314d; }
    .primary-button:hover { opacity: 1; background-color: var(--vital-medio); }
    .dark .primary-button:hover { background-color: #3778b8; }

    /* Item ativo do menu e foto de perfil com o amarelo do pôr do sol. */
    a.bg-brandColor.rounded-lg, .menu-link.bg-brandColor { box-shadow: inset 4px 0 0 var(--vital-sol); }
    header .bg-pink-400 { background-color: var(--vital-sol); color: #04203f; }

    @if ($logo)
        img[src*="{{ $logo }}"] { object-fit: contain; }
        .dark img[src*="{{ $logo }}"] { filter: brightness(0) invert(1); }
        .box-shadow img[src*="{{ $logo }}"] { width: auto; }

        /* Páginas de erro usam o logo fixo do Krayin. */
        img[src*="/assets/logo-"], img[src*="/assets/dark-logo-"] { content: url("{{ Storage::url($logo) }}"); object-fit: contain; }

        /* No celular só cabe o símbolo. */
        @media (max-width: 639px) {
            header > div > a > img[src*="{{ $logo }}"] { width: 46px; max-width: none; object-fit: cover; object-position: left; }
        }
    @endif
</style>
