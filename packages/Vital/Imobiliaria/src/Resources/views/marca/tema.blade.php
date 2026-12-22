{{-- O botão de modo escuro do Krayin troca o src deste id; sem ele, dá erro no console. --}}
@if (core()->getConfigData('general.general.admin_logo.logo_image'))
    <span id="logo-image" hidden></span>
@endif
