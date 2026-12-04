<div class="vertical-menu xmas-sidebar">
    {{-- 🎄 Decoración navideña (temporal). Para volver al original: copiar menu-original.blade.php sobre este archivo. --}}
    <style>
        .xmas-sidebar #sidebar-menu { position: relative; z-index: 2; }
        .xmas-snow { position: absolute; inset: 0; pointer-events: none; z-index: 1; overflow: hidden; }
        .xmas-snow span {
            position: absolute; top: -12px; color: rgba(255,255,255,.75);
            animation: xmas-fall linear infinite; user-select: none;
        }
        @keyframes xmas-fall {
            0%   { transform: translate(0, -10px) rotate(0deg); }
            50%  { transform: translate(12px, 50vh) rotate(180deg); }
            100% { transform: translate(-6px, 105vh) rotate(360deg); opacity: .2; }
        }
        /* Fondo azul invernal (sidebar + caja del logo) */
        .vertical-menu.xmas-sidebar {
            background: linear-gradient(180deg, #16304d 0%, #1d4268 55%, #2a5f8f 100%) !important;
        }
        .navbar-brand-box { background: #16304d !important; }
        /* Montículo de nieve al fondo */
        .xmas-sidebar::after {
            content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 38px; z-index: 1; pointer-events: none;
            background:
                radial-gradient(ellipse 60px 22px at 15% 100%, rgba(255,255,255,.85) 98%, transparent 100%),
                radial-gradient(ellipse 80px 28px at 55% 100%, rgba(255,255,255,.9) 98%, transparent 100%),
                radial-gradient(ellipse 70px 24px at 95% 100%, rgba(255,255,255,.85) 98%, transparent 100%);
        }
        .xmas-sidebar #sidebar-menu a, .xmas-sidebar #sidebar-menu .menu-title { color: #c3d4ea; }
        .xmas-sidebar #sidebar-menu a i { color: #9fbbdc; }
        .xmas-sidebar #sidebar-menu a:hover, .xmas-sidebar #sidebar-menu a:hover i,
        .xmas-sidebar #sidebar-menu .mm-active > a, .xmas-sidebar #sidebar-menu .mm-active > a i { color: #ffffff; }
        /* Guirnalda de luces */
        #sidebar-menu ul li.xmas-lights { display: flex; justify-content: space-between; padding: 0 22px; margin: 0 0 12px; }
        #sidebar-menu ul li.xmas-lights i { display: inline-block; width: 8px; height: 12px; border-radius: 50%;
            position: relative; animation: xmas-blink 1.6s ease-in-out infinite; }
        #sidebar-menu ul li.xmas-lights i::before { content: ""; position: absolute; top: -3px; left: 2px; width: 4px; height: 4px;
            background: #8fa7c4; border-radius: 1px; }
        #sidebar-menu ul li.xmas-lights i:nth-child(odd) { top: 3px; }
        #sidebar-menu ul li.xmas-lights i:nth-child(4n+1) { background: #e74c3c; box-shadow: 0 0 7px #e74c3c; }
        #sidebar-menu ul li.xmas-lights i:nth-child(4n+2) { background: #f1c40f; box-shadow: 0 0 7px #f1c40f; animation-delay: .4s; }
        #sidebar-menu ul li.xmas-lights i:nth-child(4n+3) { background: #2ecc71; box-shadow: 0 0 7px #2ecc71; animation-delay: .8s; }
        #sidebar-menu ul li.xmas-lights i:nth-child(4n)   { background: #ffffff; box-shadow: 0 0 7px #ffffff; animation-delay: 1.2s; }
        @keyframes xmas-blink { 0%,100% { opacity: 1; } 50% { opacity: .35; box-shadow: none; } }
        .xmas-sidebar #side-menu > li > a:hover i { animation: xmas-swing .5s ease-in-out; }
        @keyframes xmas-swing { 0%,100% { transform: rotate(0); } 25% { transform: rotate(-12deg); } 75% { transform: rotate(12deg); } }
        .xmas-footer { text-align: center; color: #dbe7f5; font-size: 13px; padding: 22px 10px 50px; }
        .xmas-footer .xmas-tree { font-size: 26px; display: block; margin-bottom: 4px; }
        body.vertical-collpsed #sidebar-menu ul li.xmas-lights, body.vertical-collpsed .xmas-footer { display: none; }
        @media (prefers-reduced-motion: reduce) {
            .xmas-snow { display: none; }
            #sidebar-menu ul li.xmas-lights i, .xmas-sidebar #side-menu > li > a:hover i { animation: none; }
        }
    </style>
    <div class="xmas-snow" aria-hidden="true">
        @for ($i = 0; $i < 22; $i++)
            <span style="left: {{ rand(0, 100) }}%; font-size: {{ rand(8, 15) }}px; animation-duration: {{ rand(9, 20) }}s; animation-delay: -{{ rand(0, 20) }}s;">❄</span>
        @endfor
    </div>
    <div data-simplebar class="h-100">
        <!--- Sidemenu -->
        <div id="sidebar-menu">     
            <!-- Left Menu Start -->
            <ul class="metismenu list-unstyled" id="side-menu">
                <li class="menu-title">Menu 🎄</li>
                <li class="xmas-lights" aria-hidden="true">@for ($i = 0; $i < 12; $i++)<i></i>@endfor</li>
                <li>
                    <a href="/home" class="waves-effect">
                        <i class="bx bx-home-circle"></i><!--<span class="badge badge-pill badge-info float-right">03</span>-->
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="/users" class="waves-effect">
                        <i class="bx bx-user"></i>
                        <span>Usuarios</span>
                    </a>
                </li>
                <li>
                    <a href="/properties" class="waves-effect">
                        <i class="bx bxs-home"></i>
                        <span>Propiedades</span>
                    </a>
                </li>
                <li>
                    <a href="/mantenciones" class="waves-effect">
                        <i class="bx bx-wrench"></i>
                        <span>Mantención propiedades</span>
                    </a>
                </li>
                <li>
                    <a href="/proyectos" class="waves-effect">
                        <i class="bx bxs-building"></i>
                        <span>Proyectos</span>
                    </a>
                </li>
                <li>
                    <a href="/reservas" class="waves-effect">
                        <i class="bx bx-food-menu"></i>
                        <span>Reservas de Propiedades</span>
                    </a>
                </li>
                <li>
                    <a href="/contratos" class="waves-effect">
                        <i class="bx bxs-file"></i>
                        <span>Contratos de arriendo</span>
                    </a>
                </li>
                <li>
                    <a href="/estados-pagos/detalles" class="waves-effect">
                        <i class="bx bxs-credit-card"></i>
                        <span>Estados de pago</span>
                    </a>
                </li>
                <li>
                    <a href="/mandatos" class="waves-effect">
                        <i class="bx bxs-home-circle"></i>
                        <span>Mandatos Propiedades</span>
                    </a>
                </li>
                @if(config('dte.facturacion_habilitada'))
                <li>
                    <a href="/facturacion" class="waves-effect">
                        <i class="bx bx-receipt"></i>
                        <span>Facturación</span>
                    </a>
                </li>
                @endif
                <li>
                    <a href="/noticias" class="waves-effect">
                        <i class="bx bxs-news"></i>
                        <span>Publicaciones</span>
                    </a>
                </li>
                <li>
                    <a href="/planes" class="waves-effect">
                        <i class="bx bxs-dollar-circle"></i>
                        <span>Planes de administración</span>
                    </a>
                </li>
                @if($user->id)
                <li>
                    <a href="/parametros" class="waves-effect">
                        <i class="bx bxs-cog"></i>
                        <span>Parametros Generales</span>
                    </a>
                </li>
                @endif
                <li>
                    <a href="/leads" class="waves-effect">
                        <i class="bx bx-voicemail"></i>
                        <span>Interacciones Web</span>
                    </a>
                </li>
            </ul>
            <div class="xmas-footer"><span class="xmas-tree">🎄</span>¡Felices Fiestas!</div>
        </div>
        <!-- Sidebar -->
    </div>
</div>
