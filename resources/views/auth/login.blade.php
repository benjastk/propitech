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
                                        <img src="images/login-navidad.svg" alt="Casa nevada con árbol de navidad" class="img-fluid">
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

