@extends('layouts.app')

@section('title', env('APP_NAME').": ReportsController")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/apex-charts/apex-charts.css" />
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />

@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}

@endsection

@section('content')
    <div class="content-wrapper" style="margin-top: -40px;">
        <div>
            <h4 class="fw-bold py-3 mb-2">
                <span class="text-muted fw-light"></span>
                Reports
            </h4>
            <div class="row">

                <div class="col-md-4">
                    <div class="card h-100">
                        <h5 class="card-header">Live Broadcasting Report</h5>
                        <div class="card-body">
                            <div>
                                <form id="streamsReportForm" class="row g-2" action="{{ route('generate-streams-report') }}" method="POST">
                                    @csrf
                                    <div class="col-md-6">
                                        <label class="form-label" for="fromDate">FROM:</label>
                                        <input type="date" id="streamsFromDate" class="form-control fromDate" name="fromDate" required min="2023-05-01" max="" />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="toDate">TO:</label>
                                        <input type="date" id="streamsToDate" class="form-control toDate" name="toDate" min="2023-05-01" required max="" />
                                    </div><br>
{{--                                    <label class="form-label" for="year">Type:</label>--}}
{{--                                    <select class="form-control" id="streamType" name="streamType" required>--}}
{{--                                        <option value="all">all Channels</option>--}}
{{--                                        <option value="tv">live Tv</option>--}}
{{--                                        <option value="radio">live Radio</option>--}}
{{--                                    </select>--}}
                                    <label class="form-label" for="country">Select Country:</label>
                                    <select class="form-control" id="country" name="country" required>
                                        <option value="all" selected>all countries</option>
                                        @foreach( $countries as $country)
                                            <option value="{{$country->country}}">{{$country->country}}</option>
                                        @endforeach
                                    </select>
                                    <div class="col-12 m-4">
                                        <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Generate report</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 ">
                        <h5 class="card-header">News Feed Report</h5>
                        <div class="card-body">
                            <div>
                                <form id="newsReportForm" class="row g-2" action="{{ route('generate-news-report') }}" method="POST">
                                    @csrf
                                    <div class="col-md-6">
                                        <label class="form-label" for="fromDate">FROM:</label>
                                        <input type="date" id="newsFromDate" class="form-control fromDate" name="fromDate" required min="2023-05-01" max="" />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="toDate">TO:</label>
                                        <input type="date" id="newsToDate" class="form-control toDate" name="toDate" min="2023-05-01" required max="" />
                                    </div><br>

                                    <label class="form-label" for="country">Select Country:</label>
                                    <select class="form-control" id="country" name="country" required>
                                        <option value="all" selected>all countries</option>
                                        @foreach( $countries as $country)
                                            <option value="{{$country->country}}">{{$country->country}}</option>
                                        @endforeach
                                    </select>
                                    <div class="col-12 m-4">
                                        <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Generate report</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Video on demand Report --}}
                <div class="col-md-4">
                    <div class="card h-100">
                        <h5 class="card-header">Video on demand Report</h5>
                        <div class="card-body">
                            <div>
                                <form id="vodReportForm" class="row g-2" action="{{ route('generate-vod-report') }}" method="POST">
                                    @csrf
                                    <div class="col-md-6">
                                        <label class="form-label" for="fromDate">FROM:</label>
                                        <input type="date" id="vodFromDate" class="form-control fromDate" name="fromDate" required min="2023-05-01" max="" />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="toDate">TO:</label>
                                        <input type="date" id="vodToDate" class="form-control toDate" name="toDate" min="2023-05-01" required max="" />
                                    </div>
                                    <label class="form-label" for="country">Select Country:</label>
                                    <select class="form-control" id="country" name="country" required>
                                        <option value="all" selected>all countries</option>
                                        @foreach( $countries as $country)
                                            <option value="{{$country->country}}">{{$country->country}}</option>
                                        @endforeach
                                    </select>
                                    <div class="col-12 m-4">
                                        <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Generate report</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>


                {{--                <div class="col-md-4">--}}
{{--                    <div class="card h-100">--}}
{{--                        <h5 class="card-header">Subscribers Report</h5>--}}
{{--                        <div class="card-body">--}}
{{--                            <div>--}}
{{--                                <form id="subscribersReportForm" class="row g-2" action="{{ route('generate-subscribers-report') }}" method="POST">--}}
{{--                                    @csrf--}}
{{--                                    <div class="col-md-6">--}}
{{--                                        <label class="form-label" for="fromDate">FROM:</label>--}}
{{--                                        <input type="date" id="subscribersFromDate" class="form-control fromDate" name="fromDate" required min="2023-05-01" max="" />--}}
{{--                                    </div>--}}
{{--                                    <div class="col-md-6">--}}
{{--                                        <label class="form-label" for="toDate">TO:</label>--}}
{{--                                        <input type="date" id="subscribersToDate" class="form-control toDate" name="toDate" min="2023-05-01" required max="" />--}}
{{--                                    </div>--}}
{{--                                    <label class="form-label" for="userCategory">Users Category:</label>--}}
{{--                                    <select class="form-control" id="userCategory" name="userCategory" required>--}}
{{--                                        <option value="all" selected>all users</option>--}}
{{--                                        <option value="paid">Paid users</option>--}}
{{--                                        <option value="free">Free users</option>--}}
{{--                                    </select>--}}

{{--                                    <label class="form-label" for="country">Select Country:</label>--}}
{{--                                    <select class="form-control" id="country" name="country" required>--}}
{{--                                        <option value="all" selected>all countries</option>--}}
{{--                                        @foreach( $countries as $country)--}}
{{--                                            <option value="{{$country->country}}">{{$country->country}}</option>--}}
{{--                                        @endforeach--}}
{{--                                    </select>--}}
{{--                                    <div class="col-12 m-4">--}}
{{--                                        <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Generate report</button>--}}
{{--                                    </div>--}}
{{--                                </form>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--                <div class="col-md-4">--}}
{{--                    <div class="card h-100">--}}
{{--                    <h5 class="card-header">Payments Report</h5>--}}
{{--                    <div class="card-body">--}}
{{--                        <div>--}}
{{--                            <form id="transactionReportForm" class="row g-2" action="{{ route('generate-transactions-report') }}" method="POST">--}}
{{--                                @csrf--}}
{{--                                <div class="col-md-6">--}}
{{--                                    <label class="form-label" for="fromDate">FROM:</label>--}}
{{--                                    <input type="date" id="fromDate" class="form-control fromDate" name="fromDate" required min="2023-05-01" max="" />--}}
{{--                                </div>--}}
{{--                                <div class="col-md-6">--}}
{{--                                    <label class="form-label" for="toDate">TO:</label>--}}
{{--                                    <input type="date" id="toDate" class="form-control toDate" name="toDate" min="2023-05-01" required max="" />--}}
{{--                                </div><br>--}}
{{--                                <label class="form-label" for="year">Transaction type:</label>--}}
{{--                                <select class="form-control" id="transactionType" name="transactionType" required>--}}
{{--                                    <option value="all" selected>all transactions</option>--}}
{{--                                    <option value="success">Successful transactions</option>--}}
{{--                                    <option value="failed">Failed transactions</option>--}}
{{--                                </select>--}}
{{--                                <label class="form-label" for="country">Select Country:</label>--}}
{{--                                <select class="form-control" id="country" name="country" required>--}}
{{--                                    <option value="all" selected>all countries</option>--}}
{{--                                    @foreach( $countries as $country)--}}
{{--                                        <option value="{{$country->country}}">{{$country->country}}</option>--}}
{{--                                    @endforeach--}}
{{--                                </select>--}}
{{--                                <div class="col-12 m-4">--}}
{{--                                    <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Generate report</button>--}}
{{--                                </div>--}}
{{--                            </form>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                    </div>--}}
{{--                </div>--}}

            </div>

            <div class="row" style="margin-top: 25px;">

{{--                <div class="col-md-4">--}}
{{--                    <div class="card h-100 ">--}}
{{--                        <h5 class="card-header">News Feed Report</h5>--}}
{{--                        <div class="card-body">--}}
{{--                            <div>--}}
{{--                                <form id="newsReportForm" class="row g-2" action="{{ route('generate-news-report') }}" method="POST">--}}
{{--                                    @csrf--}}
{{--                                    <div class="col-md-6">--}}
{{--                                        <label class="form-label" for="fromDate">FROM:</label>--}}
{{--                                        <input type="date" id="newsFromDate" class="form-control fromDate" name="fromDate" required min="2023-05-01" max="" />--}}
{{--                                    </div>--}}
{{--                                    <div class="col-md-6">--}}
{{--                                        <label class="form-label" for="toDate">TO:</label>--}}
{{--                                        <input type="date" id="newsToDate" class="form-control toDate" name="toDate" min="2023-05-01" required max="" />--}}
{{--                                    </div><br>--}}

{{--                                    <label class="form-label" for="country">Select Country:</label>--}}
{{--                                    <select class="form-control" id="country" name="country" required>--}}
{{--                                        <option value="all" selected>all countries</option>--}}
{{--                                        @foreach( $countries as $country)--}}
{{--                                            <option value="{{$country->country}}">{{$country->country}}</option>--}}
{{--                                        @endforeach--}}
{{--                                    </select>--}}
{{--                                    <div class="col-12 m-4">--}}
{{--                                        <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Generate report</button>--}}
{{--                                    </div>--}}
{{--                                </form>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}






                {{-- Views Reports --}}
                <div class="col-md-4">
                    <div class="card h-100">
                        <h5 class="card-header">Time Vs Views Report</h5>
                        <div class="card-body">
                            <div>
                                <form id="timeReportForm" class="row g-2" action="{{ route('generate-times-report') }}" method="POST">
                                    @csrf


                                    <label class="form-label" for="country">Select Country:</label>
                                    <select class="form-control" id="country" name="country" required>
                                        <option value="all" selected>all countries</option>
                                        @foreach( $countries as $country)
                                            <option value="{{$country->country}}">{{$country->country}}</option>
                                        @endforeach
                                    </select>
                                    <div class="col-12 m-4">
                                        <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Generate report</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100">
                        <h5 class="card-header">Most Streamed Programs</h5>
                        <div class="card-body">
                            <div>
                                <form id="newsReportForm" class="row g-2" action="{{ route('generate-mostViewedPrograms-report') }}" method="POST">
                                    @csrf
                                    
                                    <label class="form-label" for="entries">Show entries:</label>
                                    <select class="form-control" id="entries" name="entries" required>
                                        <option value="10" selected>top 10</option>
                                        <option value="20">top 20</option>
                                        <option value="50">top 50</option>
                                    </select>
                                    <div class="col-12 m-4">
                                        <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Generate report</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>



            </div>

            <div class="row" style="margin-top: 25px;">

{{--                <div class="col-md-4">--}}
{{--                    <div class="card h-100">--}}
{{--                        <h5 class="card-header">Most Streamed Programs</h5>--}}
{{--                        <div class="card-body">--}}
{{--                            <div>--}}
{{--                                <form id="newsReportForm" class="row g-2" action="{{ route('generate-mostViewedPrograms-report') }}" method="POST">--}}
{{--                                    @csrf--}}

{{--                                    <label class="form-label" for="channel">live channel:</label>--}}
{{--                                    <select class="form-control" id="channel" name="channel" required>--}}
{{--                                        <option value="tv" selected>live tv</option>--}}
{{--                                        <option value="radio" >live radio</option>--}}
{{--                                    </select>--}}
{{--                                    <label class="form-label" for="entries">Show entries:</label>--}}
{{--                                    <select class="form-control" id="entries" name="entries" required>--}}
{{--                                        <option value="10" selected>top 10</option>--}}
{{--                                        <option value="20">top 20</option>--}}
{{--                                        <option value="50">top 50</option>--}}
{{--                                    </select>--}}
{{--                                    <div class="col-12 m-4">--}}
{{--                                        <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Generate report</button>--}}
{{--                                    </div>--}}
{{--                                </form>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}

{{--                <div class="col-md-4">--}}
{{--                    <div class="card h-100">--}}
{{--                        <h5 class="card-header">Most Watched Vod Programs</h5>--}}
{{--                        <div class="card-body">--}}
{{--                            <div>--}}
{{--                                <form id="newsReportForm" class="row g-2" action="{{ route('generate-mostWatchedVodPrograms-report') }}" method="POST">--}}
{{--                                    @csrf--}}

{{--                                    <label class="form-label" for="category">Category:</label>--}}
{{--                                    <select class="form-control" id="category" name="category" required>--}}
{{--                                        @foreach( $categories as $category)--}}
{{--                                            <option value="{{$category->id}}">{{$category->name}}</option>--}}
{{--                                        @endforeach--}}
{{--                                    </select>--}}
{{--                                    <label class="form-label" for="entries">Show entries:</label>--}}
{{--                                    <select class="form-control" id="entries" name="entries" required>--}}
{{--                                        <option value="10" selected>top 10</option>--}}
{{--                                        <option value="20">top 20</option>--}}
{{--                                        <option value="50">top 50</option>--}}
{{--                                    </select>--}}
{{--                                    <div class="col-12 m-4">--}}
{{--                                        <button type="submit" name="submitButton" class="btn" style="background-color: #02964D; color: white;">Generate report</button>--}}
{{--                                    </div>--}}
{{--                                </form>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}
            </div>

        </div>

    </div>

@endsection


@section('vendors-js')
    {{-- add javascript resource links used in current page--}}
    <script src="{{asset('')}}cms/vendor/libs/apex-charts/apexcharts.js"></script>
    <script src="{{asset('')}}cms/vendor/libs/chartjs/chartjs.js"></script>
    <script src="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.js"></script>

@endsection

@section('page-js')
    {{-- add javascript resource links and script tag for thes current page--}}
    <script src="{{asset('')}}cms/js/dashboards-ecommerce.js"></script>
    {{--    <script src="{{asset('')}}cms/js/ui-cards-analytics.js"></script>--}}
    <script>
        // Get the current date
        var currentDate = new Date().toISOString().split('T')[0];

        // Set the max attribute of fromDate input field to the current date
        document.getElementById('fromDate').max = currentDate;

        // Set the max attribute of toDate input field to the current date
        document.getElementById('toDate').max = currentDate;

        // Set the max attribute of streamsFromDate input field to the current date
        document.getElementById('streamsFromDate').max = currentDate;

        // Set the max attribute of streamsToDate input field to the current date
        document.getElementById('streamsToDate').max = currentDate;

        // Set the max attribute of subscribersFromDate input field to the current date
        document.getElementById('subscribersFromDate').max = currentDate;

        // Set the max attribute of subscribersToDate input field to the current date
        document.getElementById('subscribersToDate').max = currentDate;

        // Set the max attribute of newsFromDate input field to the current date
        document.getElementById('newsFromDate').max = currentDate;

        // Set the max attribute of newsToDate input field to the current date
        document.getElementById('newsToDate').max = currentDate;

        // Set the max attribute of vodFromDate input field to the current date
        document.getElementById('vodFromDate').max = currentDate;

        // Set the max attribute of vodToDate input field to the current date
        document.getElementById('vodToDate').max = currentDate;

        // Set the max attribute of votingFromDate input field to the current date
        document.getElementById('votingFromDate').max = currentDate;

        // Set the max attribute of votingToDate input field to the current date
        document.getElementById('votingToDate').max = currentDate;
    </script>
@endsection

