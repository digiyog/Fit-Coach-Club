<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- / CSRF Token -->

    <meta http-equiv="cache-control" content="max-age=0"/>
    <meta http-equiv="cache-control" content="no-cache"/>
    <meta http-equiv="expires" content="0"/>
    <meta http-equiv="pragma" content="no-cache"/>

    @php
    $company        = get_company_profile();
    @endphp
    <!-- Favicon -->
    <link rel="icon" href="{{ asset('admin-assets/images/favicon.ico') }}" type="image/x-icon">
    <title>@yield('page-title')</title>

    <!-- Styles -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet" />
    <link href="{{ asset('admin-assets/css/bootstrap.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/plugins.css') }}?v={{ file_exists(public_path('admin-assets/css/plugins.css')) ? filemtime(public_path('admin-assets/css/plugins.css')) : time() }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/plugins/loaders/custom-loader.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/plugins/bootstrap-select/bootstrap-select.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/custom.css') }}?v={{ file_exists(public_path('admin-assets/css/custom.css')) ? filemtime(public_path('admin-assets/css/custom.css')) : time() }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/nutrition-modern-inner.css') }}?v={{ file_exists(public_path('admin-assets/css/nutrition-modern-inner.css')) ? filemtime(public_path('admin-assets/css/nutrition-modern-inner.css')) : time() }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/fcc-responsive-theme.css') }}?v={{ file_exists(public_path('admin-assets/css/fcc-responsive-theme.css')) ? filemtime(public_path('admin-assets/css/fcc-responsive-theme.css')) : time() }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/elements/alert.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/elements/tooltip.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/font-awesome.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/basscss.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/iziToast.min.css') }}" rel="stylesheet">
    <link href="{{ asset('admin-assets/css/forms/theme-checkbox-radio.css') }}" rel="stylesheet">
    @stack('styles')
    <!-- / Styles -->
    @php
        $user = auth()->user();
    @endphp
</head>

<body class="">

    <!-- BEGIN LOADER -->
    <div id="load_screen"> <div class="loader"> <div class="loader-content">
        <div class="spinner-grow align-self-center"></div>
    </div></div></div>
    <!--  END LOADER -->

    <!-- Include header -->
    @include('admin-panel.layouts.main-header')
    <!--/ Include header -->

    <!-- Include breadcrumb -->
    {{--@include('admin-panel.layouts.main-breadcrumb')--}}
    <!--/ Include breadcrumb -->


    <div class="main-container" id="container">

        <div class="overlay"></div>
        <div class="search-overlay"></div>

        <!-- Include sidebar  -->
        @include('admin-panel.layouts.main-sidebar')
        <!--/ Include sidebar  -->

        <!-- Include Content  -->
        <div id="content" class="main-content">
            @if(isset($breadcrumb) && !request()->routeIs('adminPanel.dashboard*') && !request()->is('admin-panel/dashboard*'))
                <!-- Include breadcrumb -->
                @include('admin-panel.layouts.main-breadcrumb')
                <!--/ Include breadcrumb -->
            @endif
            
            @yield('content')

            <!-- Include footer  -->
            @include('admin-panel.layouts.main-footer')
            <!--/ Include footer  -->
        </div>
        <!-- Include Content  -->

        <!-- Modal -->
        <div class="modal fade" id="pageModal" tabindex="-1" role="dialog" aria-labelledby="pageModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-loading"> Loading.... </div>
                </div>
            </div>
        </div>
        <!-- / Modal -->


        <!-- Medium Modal -->
        <div class="modal fade" id="pageModalMedium" tabindex="-1" role="dialog" aria-labelledby="pageModalMediumLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-loading"> Loading.... </div>
                </div>
            </div>
        </div>
        <!-- / Medium Modal -->

    </div>

    <!-- Scripts -->
    <script src="{{ asset('admin-assets/js/libs/jquery-3.1.1.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/bootstrap/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/bootstrap/js/bootstrap-compat.js') }}?v={{ file_exists(public_path('admin-assets/js/bootstrap/js/bootstrap-compat.js')) ? filemtime(public_path('admin-assets/js/bootstrap/js/bootstrap-compat.js')) : time() }}"></script>
    <script src="{{ asset('admin-assets/js/jquery.validate.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/additional-methods.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/jquery.validate.file.js') }}"></script>
    <script src="{{ asset('admin-assets/js/plugins/perfect-scrollbar/perfect-scrollbar.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/plugins/bootstrap-select/bootstrap-select.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/admin.js') }}"></script>
    <script src="{{ asset('admin-assets/js/custom.js') }}"></script>
    <script src="{{ asset('admin-assets/js/feather-icons/feather.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/iziToast.min.js') }}"></script>
    <script src="{{ asset('admin-assets/js/app.js') }}"></script>
    <script src="{{ asset('admin-assets/js/fcc-responsive.js') }}?v={{ file_exists(public_path('admin-assets/js/fcc-responsive.js')) ? filemtime(public_path('admin-assets/js/fcc-responsive.js')) : time() }}"></script>

    <script>
        window.addEventListener("load", function(){
            var load_screen = document.getElementById("load_screen");
            document.body.removeChild(load_screen);
        });
        $(document).ready(function() {
            Admin.init();
            feather.replace();
        });
    </script>

    <script>
        @if (Session::has('notification'))
            var notification = @json(Session::get('notification'));

            // Show notification
            $(document).ready(function () {
                App.showNotification(notification);
            });
            //------------------
        @endif
    </script>

    <script>
        var SUPER_ADMIN = "{{ $user->hasRole('Super Admin') }}";
    </script>
    <script src="{{ asset('admin-assets/js/auth/snow-effect.js') }}?v={{ file_exists(public_path('admin-assets/js/auth/snow-effect.js')) ? filemtime(public_path('admin-assets/js/auth/snow-effect.js')) : time() }}"></script>
    @stack('scripts')
    <!-- / Scripts -->

</body>
</html>
