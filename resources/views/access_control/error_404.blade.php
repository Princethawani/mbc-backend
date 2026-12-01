@extends('layouts.base')

@section('title', config('app.name') . ": System Roles List")
@section('content')
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
        <div class="layout-container">

            <!-- Navbar -->

            <!-- Layout container -->
            <div class="layout-page">

                <!-- Content wrapper -->
                <div class="content-wrapper">

                    <!-- Content -->
                    <div class="container-xxl flex-grow-1 container-p-y">
                        <p class="alert-danger">{{$error}}</p>
                    </div>
                    <!--/ Content -->
@endsection

