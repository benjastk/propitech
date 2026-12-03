<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <title>Login | Propitech</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta content="Premium Multipurpose Admin & Dashboard Template" name="description" />
        <meta content="Themesbrand" name="author" />
        <!-- App favicon -->
        <link rel="shortcut icon" href="images/favicon.ico">

        <!-- Bootstrap Css -->
        <link href="css/bootstrap.min.css" id="bootstrap-style" rel="stylesheet" type="text/css" />
        <!-- Icons Css -->
        <link href="css/icons.min.css" rel="stylesheet" type="text/css" />
        <!-- App Css-->
        <link href="css/app.min.css" id="app-style" rel="stylesheet" type="text/css" />

        {{-- 🎄 Tema navideño (temporal). Para volver al original: copiar login-original.blade.php sobre este archivo. --}}
        <style>
            body { background: linear-gradient(180deg, #eaf2fb 0%, #f7f9fc 100%); min-height: 100vh; }
            .xmas-header { background: linear-gradient(135deg, #16304d 0%, #1d4268 55%, #2a5f8f 100%); }
            .xmas-header h5, .xmas-header p { color: #ffffff !important; }
            .xmas-header p { opacity: .85; }
            .xmas-header .xmas-lights { display: flex; gap: 9px; margin-top: 10px; }
            .xmas-header .xmas-lights i { display: inline-block; width: 7px; height: 10px; border-radius: 50%; animation: xmas-blink 1.6s ease-in-out infinite; }
            .xmas-header .xmas-lights i:nth-child(4n+1) { background: #e74c3c; box-shadow: 0 0 6px #e74c3c; }
            .xmas-header .xmas-lights i:nth-child(4n+2) { background: #f1c40f; box-shadow: 0 0 6px #f1c40f; animation-delay: .4s; }
            .xmas-header .xmas-lights i:nth-child(4n+3) { background: #2ecc71; box-shadow: 0 0 6px #2ecc71; animation-delay: .8s; }
            .xmas-header .xmas-lights i:nth-child(4n)   { background: #ffffff; box-shadow: 0 0 6px #ffffff; animation-delay: 1.2s; }
            @keyframes xmas-blink { 0%,100% { opacity: 1; } 50% { opacity: .35; box-shadow: none; } }
            .btn-xmas { background: #c0392b; border-color: #c0392b; color: #fff; }
            .btn-xmas:hover, .btn-xmas:focus { background: #a93226; border-color: #a93226; color: #fff; }
            .form-control:focus { border-color: #2a5f8f; box-shadow: 0 0 0 .15rem rgba(42,95,143,.2); }
            .custom-control-input:checked ~ .custom-control-label::before { background-color: #2e8b57; border-color: #2e8b57; }
            .xmas-snow { position: fixed; inset: 0; pointer-events: none; z-index: 0; overflow: hidden; }
            .xmas-snow span { position: absolute; top: -14px; color: #9fbbdc; opacity: .7; animation: xmas-fall linear infinite; user-select: none; }
            @keyframes xmas-fall {
                0% { transform: translate(0, -10px) rotate(0deg); }
                50% { transform: translate(15px, 50vh) rotate(180deg); }
                100% { transform: translate(-8px, 105vh) rotate(360deg); opacity: .2; }
            }
            .account-pages { position: relative; z-index: 1; }
            @media (prefers-reduced-motion: reduce) { .xmas-snow { display: none; } .xmas-header .xmas-lights i { animation: none; } }
        </style>

    </head>

    <body>
        <div class="xmas-snow" aria-hidden="true">
            @for ($i = 0; $i < 30; $i++)
                <span style="left: {{ rand(0, 100) }}%; font-size: {{ rand(10, 20) }}px; animation-duration: {{ rand(10, 22) }}s; animation-delay: -{{ rand(0, 22) }}s;">❄</span>
            @endfor
        </div>
        <div class="home-btn d-none d-sm-block">
            <!--<a href="index.html" class="text-dark"><i class="fas fa-home h2"></i></a>-->
        </div>
        <div class="account-pages my-5 pt-sm-5">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-6 col-xl-5">
                        <div class="card overflow-hidden">
                            <div class="xmas-header">
                                <div class="row">
                                    <div class="col-7">
                                        <div class="text-primary p-4">
                                            <h5 class="text-primary">Bienvenido a Propitech !</h5>
                                            <p class="mb-0">Inicia sesion en portal</p>
                                            <div class="xmas-lights" aria-hidden="true">@for ($i = 0; $i < 8; $i++)<i></i>@endfor</div>
                                        </div>
                                    </div>
                                    <div class="col-5 align-self-end">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 220 140" class="img-fluid d-block" style="width:100%;height:auto" role="img" aria-label="Casa nevada con árbol de navidad">
                                          <!-- luna y estrellas -->
                                          <circle cx="190" cy="22" r="10" fill="#f6f1d3" opacity=".9"/>
                                          <g fill="#ffffff">
                                            <circle cx="30" cy="18" r="1.2"/><circle cx="70" cy="10" r="1"/><circle cx="120" cy="16" r="1.3"/>
                                            <circle cx="160" cy="8" r="1"/><circle cx="12" cy="45" r="1"/><circle cx="208" cy="50" r="1.1"/>
                                          </g>
                                        
                                          <!-- suelo nevado -->
                                          <path d="M0 118 Q40 108 85 116 T170 112 T220 116 V140 H0 Z" fill="#ffffff"/>
                                          <path d="M0 124 Q55 116 110 124 T220 122 V140 H0 Z" fill="#e3eef9"/>
                                        
                                          <!-- casa -->
                                          <rect x="98" y="72" width="70" height="46" fill="#c94a3d"/>
                                          <rect x="98" y="72" width="70" height="46" fill="url(#ladrillo)" opacity=".18"/>
                                          <!-- chimenea + humo -->
                                          <rect x="148" y="44" width="10" height="20" fill="#8e3329"/>
                                          <rect x="146" y="41" width="14" height="5" rx="2" fill="#ffffff"/>
                                          <path d="M153 38 q-6 -6 0 -11 q6 -5 0 -11" stroke="#ffffff" stroke-width="2.5" fill="none" opacity=".6" stroke-linecap="round"/>
                                          <!-- techo -->
                                          <polygon points="90,74 133,42 176,74" fill="#2c3e50"/>
                                          <path d="M88 75 L133 40 L178 75 Q172 80 166 76 Q160 81 154 76 Q147 81 140 76 Q133 81 126 76 Q119 81 112 76 Q105 81 99 76 Q93 80 88 75 Z" fill="#ffffff"/>
                                          <!-- luces en el alero -->
                                          <g>
                                            <circle cx="100" cy="80" r="2" fill="#f1c40f"/><circle cx="110" cy="81" r="2" fill="#2ecc71"/>
                                            <circle cx="120" cy="81" r="2" fill="#e74c3c"/><circle cx="130" cy="81" r="2" fill="#f1c40f"/>
                                            <circle cx="140" cy="81" r="2" fill="#2ecc71"/><circle cx="150" cy="81" r="2" fill="#e74c3c"/>
                                            <circle cx="160" cy="81" r="2" fill="#f1c40f"/>
                                          </g>
                                          <!-- ventanas iluminadas -->
                                          <rect x="106" y="88" width="16" height="14" rx="1.5" fill="#ffd86b"/>
                                          <path d="M114 88 V102 M106 95 H122" stroke="#c94a3d" stroke-width="1.5"/>
                                          <rect x="104" y="101" width="20" height="3" rx="1.5" fill="#ffffff"/>
                                          <!-- puerta con corona -->
                                          <rect x="138" y="90" width="18" height="28" rx="2" fill="#5b3a29"/>
                                          <circle cx="152" cy="105" r="1.3" fill="#f1c40f"/>
                                          <circle cx="147" cy="97" r="5" fill="none" stroke="#2e8b57" stroke-width="3"/>
                                          <circle cx="145" cy="94" r="1" fill="#e74c3c"/><circle cx="150" cy="96" r="1" fill="#e74c3c"/>
                                          <path d="M145 101 l2 -2 l2 2" stroke="#e74c3c" stroke-width="1.5" fill="none"/>
                                        
                                          <!-- árbol -->
                                          <rect x="55" y="106" width="8" height="12" fill="#6d4c33"/>
                                          <polygon points="59,38 38,72 80,72" fill="#2e8b57"/>
                                          <polygon points="59,54 32,92 86,92" fill="#27794b"/>
                                          <polygon points="59,72 26,110 92,110" fill="#2e8b57"/>
                                          <!-- nieve en ramas -->
                                          <path d="M38 72 Q48 68 59 72 Q70 68 80 72" stroke="#ffffff" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                                          <path d="M32 92 Q45 87 59 92 Q73 87 86 92" stroke="#ffffff" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                                          <path d="M26 110 Q42 105 59 110 Q76 105 92 110" stroke="#ffffff" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                                          <!-- adornos -->
                                          <circle cx="52" cy="64" r="2.6" fill="#e74c3c"/><circle cx="66" cy="60" r="2.3" fill="#f1c40f"/>
                                          <circle cx="45" cy="84" r="2.6" fill="#f1c40f"/><circle cx="62" cy="80" r="2.6" fill="#e74c3c"/>
                                          <circle cx="74" cy="86" r="2.3" fill="#5dade2"/><circle cx="40" cy="102" r="2.6" fill="#5dade2"/>
                                          <circle cx="56" cy="98" r="2.6" fill="#f1c40f"/><circle cx="76" cy="102" r="2.6" fill="#e74c3c"/>
                                          <!-- estrella -->
                                          <polygon points="59,28 61.8,34.6 69,35 63.4,39.6 65.3,46.5 59,42.6 52.7,46.5 54.6,39.6 49,35 56.2,34.6" fill="#f1c40f"/>
                                        
                                          <!-- regalos -->
                                          <rect x="70" y="108" width="14" height="11" fill="#e74c3c"/>
                                          <rect x="75.5" y="108" width="3" height="11" fill="#f1c40f"/>
                                          <rect x="70" y="111" width="14" height="2.5" fill="#f1c40f"/>
                                          <rect x="30" y="110" width="12" height="9" fill="#5dade2"/>
                                          <rect x="34.5" y="110" width="3" height="9" fill="#ffffff"/>
                                          <rect x="30" y="113" width="12" height="2.5" fill="#ffffff"/>
                                        
                                          <!-- copos -->
                                          <g fill="#ffffff" opacity=".85">
                                            <circle cx="20" cy="70" r="1.6"/><circle cx="88" cy="30" r="1.4"/><circle cx="180" cy="60" r="1.8"/>
                                            <circle cx="200" cy="90" r="1.4"/><circle cx="12" cy="98" r="1.5"/><circle cx="110" cy="58" r="1.2"/>
                                          </g>
                                        
                                          <defs>
                                            <pattern id="ladrillo" width="10" height="6" patternUnits="userSpaceOnUse">
                                              <path d="M0 6 H10 M5 0 V3 M0 3 H10 M10 3 V6 M0 3 V6" stroke="#000" stroke-width=".6" fill="none"/>
                                            </pattern>
                                          </defs>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body pt-0"> 
                                <!--<div>
                                    <a href="index.html">
                                        <div class="avatar-md profile-user-wid mb-4">
                                            <span class="avatar-title rounded-circle bg-light">
                                                <img src="images/logo.svg" alt="" class="rounded-circle" height="34">
                                            </span>
                                        </div>
                                    </a>
                                </div>-->
                                <div class="p-2">
                                    <form class="form-horizontal" method="POST" action="{{ route('login') }}">
                                    @csrf
                                        <div class="form-group">
                                            <label for="username">Correo Electronico</label>
                                            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>

                                            @error('email')
                                                <span class="invalid-feedback" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                            @enderror
                                        </div>
                
                                        <div class="form-group">
                                            <label for="userpassword">Contraseña</label>
                                            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="current-password">
                                            @error('password')
                                                <span class="invalid-feedback" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                            @enderror
                                        </div>
                
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="customControlInline">
                                            <label class="custom-control-label" for="customControlInline">Recordarme</label>
                                        </div>
                                        
                                        <div class="mt-3">
                                            <button class="btn btn-xmas btn-block waves-effect waves-light" type="submit">Iniciar Sesion</button>
                                        </div>
            
                                        <div class="mt-4 text-center">
                                            <a href="#" class="text-muted"><i class="mdi mdi-lock mr-1"></i> Olvidaste tu contraseña? Comunicate con admin</a>
                                        </div>
                                    </form>
                                </div>
            
                            </div>
                        </div>
                        <div class="mt-5 text-center">
                            <!--<p>Don't have an account ? <a href="auth-register.html" class="font-weight-medium text-primary"> Signup now </a> </p>-->
                            <p>🎄 ¡Felices Fiestas! 🎄</p>
                            <p>© 2023 Propitech. Creado y Modificado <!-- <i class="mdi mdi-heart text-danger"></i>--> by Benjamin</p>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <!-- JAVASCRIPT -->
        <script src="libs/jquery/jquery.min.js"></script>
        <script src="libs/bootstrap/js/bootstrap.bundle.min.js"></script>
        <script src="libs/metismenu/metisMenu.min.js"></script>
        <script src="libs/simplebar/simplebar.min.js"></script>
        <script src="libs/node-waves/waves.min.js"></script>
        
        <!-- App js -->
        <script src="js/app.js"></script>
    </body>
</html>

