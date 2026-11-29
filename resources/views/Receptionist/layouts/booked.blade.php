<!DOCTYPE html>
<html lang="en">
    <!-- Head -->
    @include('Receptionist.partials.head')
    <!-- End of Head -->
<body style="background-color: #FAF8F5;">
    <div class="container-fluid p-0" style="background-color: #FAF8F5;">
        <div class="row g-0 flex-nowrap">
            <!-- Sidebar -->
             @include('Receptionist.partials.sidebar')
            <!-- End of sidebar -->

            <!-- Main Content Area -->
            <div class="col d-flex flex-column vh-100 overflow-hidden" id="content" style="background-color: #FAF8F5;">
                <!-- Topbar -->
                @include('Receptionist.partials.topbar')
                <!-- End of Topbar -->

                <!-- Page Content -->
                <main class="p-4 flex-grow-1 overflow-auto" style="background-color: #FAF8F5;">
                    @yield('reservation-content')
                </main>
                <!-- End of Page Content -->
            </div>
            <!-- End of Main Content Area -->
        </div>
    </div>

    <!-- Scripts -->
    @include('Receptionist.partials.scripts')
    <!--End of Scripts  -->
</body>
</html>
