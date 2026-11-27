@extends('layouts.app')

@section('title', env('APP_NAME').": Dashboard")

@section('vendor-css')
    {{-- add css links used in current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/libs/apex-charts/apex-charts.css" />
@endsection

@section('page-css')
    {{-- add css links and style tag for current page--}}
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
    <style>
        .small-box {
            width: 100%;
            padding: 3px;
        }
    </style>
@endsection

@section('head-js')
    {{-- add js script to be included in head section--}}
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

@endsection

@section('content')
    <div class="content-wrapper" style="margin-top: -30px; margin-bottom: 10px;">
        <div class="row g-4 mb-4">
            <!-- Users Card -->
            <div class="col-sm-6 col-xl-3">
                <div class="card card-hover border-0 shadow-sm" style="border-radius: 15px; overflow: hidden;">
                    <div class="card-body p-4">
                        <!-- Icon Container (Top) -->
                        <div class="bg-opacity-10 p-3 rounded mb-3" style="background-color: #941e25; width: 48px; height: 48px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="bx bx-user fs-4 text-white"></i>
                        </div>
                        
                        <!-- Content (Below Icon) -->
                        <div>
                            <h6 class="text-uppercase text-secondary mb-2" >Total Users</h6>
                            <div class="d-flex align-items-center">
                                <h2 class="mb-0 me-2 fw-bold">{{$totalUsers}}</h2>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Footer -->
                    <div class="card-footer bg-transparent border-0 py-2" style="background-color: rgba(2, 150, 77, 0.05);">
                        <hr class="my-1">
                        <a href="/mbc/user/index" class="text-decoration-none">
                            <small class="text-muted">
                                View Users List<i class="bx bx-right-arrow-alt me-1"></i>
                            </small>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Total Revenue Card -->
            <div class="col-sm-6 col-xl-3">
                <div class="card card-hover border-0 shadow-sm" style="border-radius: 15px; overflow: hidden;">
                    <div class="card-body p-4">
                        <!-- Icon Container (Top) -->
                        <div class="bg-opacity-10 p-3 rounded mb-3" style="background-color: #941e25; width: 48px; height: 48px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="bx bx-money fs-4 text-white"></i>
                        </div>
                        
                        <!-- Content (Below Icon) -->
                        <div>
                            <h6 class="text-uppercase text-secondary mb-2">Total Revenue (MWK)</h6>
                            <div class="d-flex align-items-center">
                                <h2 class="mb-0 me-2 fw-bold">{{$totalCurrentMonthAmount}}</h2>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Footer -->
                    <div class="card-footer bg-transparent border-0 py-2" style="background-color: rgba(2, 150, 77, 0.05);">
                        <hr class="my-1">
                        <a href="/mbc/sales" class="text-decoration-none">
                            <small class="text-muted">
                                View Sales<i class="bx bx-right-arrow-alt me-1"></i>
                            </small>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Streams Card -->
            <div class="col-sm-6 col-xl-3">
                <div class="card card-hover border-0 shadow-sm" style="border-radius: 15px; overflow: hidden;">
                    <div class="card-body p-4">
                        <!-- Icon Container (Top) -->
                        <div class="bg-opacity-10 p-3 rounded mb-3" style="background-color: #941e25; width: 48px; height: 48px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="bx bx-tv fs-4 text-white"></i>
                        </div>
                        
                        <!-- Content (Below Icon) -->
                        <div>
                            <h6 class="text-uppercase text-secondary mb-2">Streams</h6>
                            <div class="d-flex align-items-center">
                                <h2 class="mb-0 me-2 fw-bold">{{$liveTvStreamsCount}}</h2>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Footer -->
                    <div class="card-footer bg-transparent border-0 py-2" style="background-color: rgba(2, 150, 77, 0.05);">
                        <hr class="my-1">
                        <a href="/mbc/dashboard/live/feed/monitoring" class="text-decoration-none">
                            <small class="text-muted">
                                View Streams List<i class="bx bx-right-arrow-alt me-1"></i>
                            </small>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Programs Card -->
            <div class="col-sm-6 col-xl-3">
                <div class="card card-hover border-0 shadow-sm" style="border-radius: 15px; overflow: hidden;">
                    <div class="card-body p-4">
                        <!-- Icon Container (Top) -->
                        <div class="bg-opacity-10 p-3 rounded mb-3" style="background-color: #941e25; width: 48px; height: 48px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="bx bx-slideshow fs-4 text-white"></i>
                        </div>
                        
                        <!-- Content (Below Icon) -->
                        <div>
                            <h6 class="text-uppercase text-secondary mb-2">Programs</h6>
                            <div class="d-flex align-items-center">
                                <h2 class="mb-0 me-2 fw-bold">{{$totalPrograms}}</h2>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Footer -->
                    <div class="card-footer bg-transparent border-0 py-2" style="background-color: rgba(2, 150, 77, 0.05);">
                        <hr class="my-1">
                        <a href="/mbc/programs" class="text-decoration-none">
                            <small class="text-muted">
                                View Programs List<i class="bx bx-right-arrow-alt me-1"></i>
                            </small>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper" style="margin-bottom: 15px;">
        <div>
            <div class="row g-3">
                <div class="col-sm-12 col-xl-4">
                    <div class="card h-100">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            Payment Transactions
                        </div>
                        <div class="card-body">
                            <div id="failedTransactionsPieChart" style="height: 100%;"></div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-12 col-xl-8">
                    <div class="card h-100">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            Daily Revenue for <span id="current-month"></span>
                        </div>
                        
                        <script>
                            // Get current month name
                            const monthNames = ["January", "February", "March", "April", "May", "June",
                                                "July", "August", "September", "October", "November", "December"];
                            const currentDate = new Date();
                            const currentMonth = monthNames[currentDate.getMonth()];
                            
                            // Insert month into the element
                            document.getElementById('current-month').textContent = currentMonth;
                        </script>
                        <div class="card-body">
                            <div id="paymentMethodsChart" style="height: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper" style="margin-bottom: 15px;">
        <div>
            <div class="row g-3" style="display: flex;">
                {{-- CURRENT LIVE STREAM PROGRAM --}}
                <div class="col-sm-12 col-xl-4" style="display: flex;">
                    <div class="card h-100" style="flex: 1;">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                           Current Live Stream Analytics
                        </div>
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="content-left">
                                    <div id="viewsCommentsReactionsOnLiveRadio" style="height: 100%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
    
                {{-- UNPAID PAID USERS --}}
                <div class="col-sm-6 col-xl-4" style="display: flex;">
                    <div class="card h-100" style="flex: 1;">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            User Subscription Status
                        </div>
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="content-left">
                                    <div id="unpaidPaidUsersChart" style="height: 100%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
    
                {{-- ACTIVE USERS --}}
                <div class="col-sm-12 col-xl-4 pb-0 mb-0" style="display: flex;">
                    <div class="card h-100" style="flex: 1;">
                        <div class="card-title" style="margin-bottom: -10px; background-color: #d9534f; color: white; padding: 8px 15px; border-radius: 5px 5px 0 0;">
                            Active Users
                        </div>
                        <div class="card-body">
                            <div class="d-flex align-items-end justify-content-between">
                                <div class="content-left">
                                    <div id="activeUsersRadialChart" style="height: 100%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="content-wrapper" style="margin-bottom: -20px;">
        <div>
{{--            <div class="row g-3 " style="display: flex;">--}}
{{--                <div class="col-sm-12 col-xl-4" style="display: flex;">--}}
{{--                    <div class="card" style="flex: 1;">--}}
{{--                        <div class="card-body">--}}
{{--                            <div class="d-flex align-items-start justify-content-between">--}}
{{--                                <div class="content-left">--}}
{{--                                    <div id="dowloadPieChart"></div>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--                <div class="col-sm-6 col-xl-4" style="display: flex;">--}}
{{--                    <div class="card" style="flex: 1;">--}}
{{--                        <div class="card-body">--}}
{{--                            <div class="d-flex align-items-center justify-content-between">--}}
{{--                                <div class="content-left">--}}
{{--                                    <div id="unpaidPaidUsersChart"></div>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--                <div class="col-sm-12 col-xl-4 pb-0 mb-0" style="display: flex;">--}}
{{--                    <div class="card" style="flex: 1;">--}}
{{--                        <div class="card-body">--}}
{{--                            <div class="d-flex align-items-end justify-content-between">--}}
{{--                                <div class="content-left" >--}}
{{--                                    <div id="storageUsedPieChart"></div>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--            </div>--}}
        </div>
    </div>

@endsection


@section('vendors-js')
    {{-- add javascript resource links used in current page--}}

@endsection

@section('page-js')
    {{-- add javascript resource links and script tag for thes current page--}}
    <script src="{{asset('')}}cms/js/dashboards-ecommerce.js"></script>
{{--    <script src="{{asset('')}}cms/js/ui-cards-analytics.js"></script>--}}
    <script>
        window.onload = function () {

            var options1 = {
                series: [{

                    name: "revenue generate(K)",
                    data: [100, 410, 350, 510, 490, 620, 690, 910, 148,100, 414, 3505, 5101, 4903, 620, 690, 910, 148100, 410, 350, 510, 490, 620, 690, 910, 148,399,566,122,677]
                }],
                chart: {
                    height: 300,
                    type: 'line',
                    zoom: {
                        enabled: false
                    }
                },
                dataLabels: {
                    enabled: false,
                },
                title: {
                    text: 'Revenue generated by Day',
                    align: 'left'
                },
                grid: {
                    row: {
                        colors: ['#f3f3f3', 'transparent'],
                        opacity: 0.5
                    },
                },
                yaxis: {
                    title: {
                        text: "revenue generated (K)"
                    }
                },
                xaxis: {
                    title: {
                        text: "Days",
                    },
                    categories: ["1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11", "12", "13", "14", "15", "16", "17", "18", "19", "20", "21", "22", "23", "24", "25", "26", "27", "28", "29", "30"],
                }
            };

            var chart1 = new ApexCharts(document.querySelector("#paymentsLineChart"), options1);
            chart1.render();

            var options2 = {
                series: [{{$usersEndingThisWeek}},{{$usersEndingNextWeek}}],
                chart: {
                    type: 'donut',
                    height: 200
                },
                title: {
                   text: "Subscription expiry dates"
                },
                labels: ["this week", "next week"],
            };

            var chart2 = new ApexCharts(document.querySelector("#dowloadPieChart"), options2);
            chart2.render();

            var options3 = {
                series: [3400, 5500 ],
                chart: {
                    type: 'pie',
                    width: 300
                },
                title: {
                    text: "Bandwidth usage"
                },
                labels: ["Tv stream", "Radio stream"],
            };

            var chart3 = new ApexCharts(document.querySelector("#uploadPieChart"), options3);
            chart3.render();

            var options4 = {
                series: [{
                    data: [{{$tvCommentCount}},{{$tvReactionCount}}, {{$tvViewsCount}}]
                }],
                chart: {
                    type: 'bar',
                    height: 150
                },
                plotOptions: {
                    bar: {
                        horizontal: false,
                        columnWidth: '50%',
                        endingShape: 'rounded'
                    },
                },
                dataLabels: {
                    enabled: false
                },
                stroke: {
                    show: true,
                    width: 2,
                    colors: ['transparent']
                },
                xaxis: {
                    categories: ["Comments", "Reactions", "Views"],

                },
                yaxis: {
                    title: {
                        text: 'Total'
                    }
                },
                title: {
                    text: "Current live TV program"
                },
                fill: {
                    opacity: 1
                },
                tooltip: {
                    y: {
                        formatter: function (val) {
                            return  val
                        }
                    }
                }
            };

            var chart4 = new ApexCharts(document.querySelector("#viewsCommentsReactionsOnLiveTV"), options4);
            chart4.render();

                        var options5 = {
                series: [{
                    name: 'Engagement Metrics',
                    data: [{{$radioCommentCount}}, {{$radioReactionCount}}, {{$liveTvStreamsCount}}]
                }],
                chart: {
                    type: 'line',
                    height: 350,
                    zoom: {
                        enabled: false
                    },
                    foreColor: '#6c757d',
                    fontFamily: 'Poppins, sans-serif',
                    toolbar: {
                        show: false
                    },
                    dropShadow: {
                        enabled: true,
                        color: '#000',
                        top: 18,
                        left: 7,
                        blur: 10,
                        opacity: 0.2
                    },
                    sparkline: {
                        enabled: false
                    }
                },
                colors: ['#d9534f'],
                dataLabels: {
                    enabled: true,
                    style: {
                        fontSize: '12px',
                        fontWeight: 'bold'
                    },
                    background: {
                        enabled: true,
                        foreColor: '#fff',
                        padding: 4,
                        borderRadius: 2,
                        borderWidth: 1,
                        borderColor: '#d9534f',
                        opacity: 0.9,
                    },
                    dropShadow: {
                        enabled: false
                    }
                },
                stroke: {
                    curve: 'smooth',
                    width: 4,
                    colors: ['#6a11cb']
                },
                markers: {
                    size: 6,
                    colors: ['#6a11cb'],
                    strokeColors: '#fff',
                    strokeWidth: 2,
                    hover: {
                        size: 8
                    }
                },
                grid: {
                    borderColor: 'rgba(0, 0, 0, 0.1)',
                    padding: {
                        top: 0,
                        right: 20,
                        bottom: 0,
                        left: 20
                    }
                },
                xaxis: {
                    categories: ["Comments", "Reactions", "Views"],
                    axisBorder: {
                        show: true,
                        color: 'rgba(0, 0, 0, 0.1)'
                    },
                    axisTicks: {
                        show: true,
                        color: 'rgba(0, 0, 0, 0.1)'
                    },
                    labels: {
                        style: {
                            fontSize: '14px',
                            fontWeight: 600
                        }
                    }
                },
                yaxis: {
                    title: {
                        text: 'Total Engagement',
                        style: {
                            fontSize: '14px',
                            fontWeight: 600,
                            color: '#6c757d'
                        }
                    },
                    min: 0,
                    labels: {
                        style: {
                            fontSize: '12px'
                        }
                    }
                },
                tooltip: {
                    theme: 'light',
                    y: {
                        formatter: function(val) {
                            return val.toLocaleString() + " interactions";
                        }
                    },
                    style: {
                        fontSize: '14px'
                    }
                },
                fill: {
                    type: 'gradient',
                    gradient: {
                        shade: 'dark',
                        gradientToColors: ['#d9534f'],
                        shadeIntensity: 1,
                        type: 'vertical',
                        opacityFrom: 0.7,
                        opacityTo: 0.2,
                        stops: [0, 100]
                    }
                },
                responsive: [{
                    breakpoint: 768,
                    options: {
                        chart: {
                            height: 300
                        },
                        title: {
                            style: {
                                fontSize: '18px'
                            }
                        }
                    }
                }]
            };

            var chart5 = new ApexCharts(document.querySelector("#viewsCommentsReactionsOnLiveRadio"), options5);
            chart5.render();

            var optionsActiveUsers = {
                series: [{{$totalUsersOnline}}, {{$totalUsers - $totalUsersOnline}}],
                chart: {
                    type: 'donut',
                    width: 300,
                },
                title: {
                    text: ""
                },
                labels: ['Online users', 'Offline users'],
                colors: ['#42d63b', '#d9534f'], // Online: Green, Offline: Blue
                dataLabels: {
                    enabled: false
                },
                legend: {
                    position: 'bottom',
                    horizontalAlign: 'center'
                },
                plotOptions: {
                    pie: {
                        donut: {
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    color: '#42d63b',
                                    label: 'Online Users',
                                    formatter: function (w) {
                                        return w.globals.series[0] // Only show online users count
                                    }
                                },
                                value: {
                                    show: true,
                                    color: '#42d63b',
                                    formatter: function(val) {
                                        return val
                                    }
                                }
                            }
                        }
                    }
                },
                responsive: [{
                    breakpoint: 480,
                    options: {
                        chart: {
                            width: 200
                        },
                        legend: {
                            position: 'bottom'
                        }
                    }
                }]
            };
            var chartActiveUsers = new ApexCharts(document.querySelector("#activeUsersRadialChart"), optionsActiveUsers);
            chartActiveUsers.render();

            var options10 = {
                series: [ {{$successCount}}, {{$failedCount}}],
                chart: {
                    type: 'donut',
                    width: 300,
                },
                title: {
                    text: ""
                },
                labels: ['Successful', 'Failed'],
                colors: ['#42d63b', '#d9534f'], // Online: Green, Offline: Blue
                dataLabels: {
                    enabled: false
                },
                legend: {
                    position: 'bottom',
                    horizontalAlign: 'center'
                },
                plotOptions: {
                    pie: {
                        donut: {
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    color: '#42d63b',
                                    label: 'Successful',
                                    formatter: function (w) {
                                        return w.globals.series[0] // Only show online users count
                                    }
                                },
                                value: {
                                    show: true,
                                    color: '#42d63b',
                                    formatter: function(val) {
                                        return val
                                    }
                                }
                            }
                        }
                    }
                },
                responsive: [{
                    breakpoint: 480,
                    options: {
                        chart: {
                            width: 200
                        },
                        legend: {
                            position: 'bottom'
                        }
                    }
                }]
            };

            var chart10 = new ApexCharts(document.querySelector("#failedTransactionsPieChart"), options10);
            chart10.render();
            
            var options8 = {
                series: [],
                chart: {
                    height: 300,
                    type: 'line',
                    zoom: {
                        enabled: false
                    },
                },
                dataLabels: {
                    enabled: false
                },
                stroke: {
                    width: [4, 4, 4],
                    curve: 'straight',
                    dashArray: [0, 0, 0]
                },
                title: {
                    text: '',
                    align: 'left'
                },
                legend: {
                    tooltipHoverFormatter: function(val) {
                        return val
                    }
                },
                markers: {
                    size: 0,
                    hover: {
                        sizeOffset: 6
                    }
                },
                xaxis: {
                    categories: [],
                },
                yaxis: {
                    title: {
                        text: 'Total day revenue(Kwacha)'
                    }
                },
                tooltip: {
                    y: []
                },
                grid: {
                    borderColor: '#f1f1f1',
                }
            };

          // Populate the payment methods
            var paymentMethods = ['airtel money', 'tnm mpamba', 'mukuru'];

           // Populate the x-axis categories with the days of the month
            var currentDate = new Date();
            var daysInMonth = new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 0).getDate();
            var xAxisCategories = [];
            for (var i = 1; i <= daysInMonth; i++) {
                xAxisCategories.push(i + ' ' + currentDate.toLocaleString('default', { month: 'short' }));
            }

            options8.xaxis.categories = xAxisCategories;

           // Retrieve the payment data
            var paymentData = JSON.parse('{!! $paymentData !!}');

            console.log(paymentData);

           // Populate the series data and tooltip values
            for (var i = 0; i < paymentMethods.length; i++) {
                var method = paymentMethods[i];
                var seriesData = [];
                var tooltipValue = {
                    title: {
                        formatter: function(val) {
                            return val;
                        }
                    }
                };

                for (var j = 0; j < daysInMonth; j++) {
                    var day = j + 1;
                    var paymentAmount = 0;

                    // Find the payment amount for the specific payment method and day
                    for (var k = 0; k < paymentData.length; k++) {
                        var payment = paymentData[k];
                        var paymentDate = new Date(payment.payment_date);

                        if (
                            payment.paymentMethod === method &&
                            paymentDate.getDate() === day &&
                            paymentDate.getMonth() === currentDate.getMonth()
                        ) {
                            paymentAmount = parseFloat(payment.total_amount);
                            break;
                        }
                    }

                    seriesData.push(paymentAmount);
                }

                options8.series.push({
                    name: method,
                    data: seriesData
                });

                options8.tooltip.y.push(tooltipValue);

            }

           // Calculate the total day revenue and set it as the y-axis values
            var yaxisValues = [];
            for (var j = 0; j < daysInMonth; j++) {
                var dayTotal = 0;
                for (var i = 0; i < options8.series.length; i++) {
                    var data = options8.series[i].data[j];
                    dayTotal += data;
                }
                yaxisValues.push(dayTotal);
            }
            options8.yaxis.categories = yaxisValues;

            var chart8 = new ApexCharts(document.querySelector("#paymentMethodsChart"), options8);
            chart8.render();


            var options9 = {
            series: [{{$paidUsersCount}}, {{$unPaidUsersCount}}],
            chart: {
                type: 'donut',
                width: 300,
            },
            title: {
                text: ""
            },
            labels: ['Paid users', 'Free users'],
            colors: ['#42d63b', '#d9534f'],
            dataLabels: {
                enabled: false // This disables the percentage labels on the slices
            },
            legend: {
                position: 'bottom',
                horizontalAlign: 'center'
            },
            plotOptions: {
                pie: {
                    donut: {
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total Users',
                                color: '#373d3f',
                                formatter: function (w) {
                                    return w.globals.seriesTotals.reduce((a, b) => {
                                        return a + b
                                    }, 0)
                                }
                            }
                        }
                    }
                }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: {
                        width: 200
                    },
                    legend: {
                        position: 'bottom'
                    }
                }
            }]
        };

        var chart9 = new ApexCharts(document.querySelector("#unpaidPaidUsersChart"), options9);
        chart9.render();


        }
        $(document).ready(function () {
            var isProcessing = false; // Flag to track processing state

            function updateLiveTVStreaming() {
                if (isProcessing) {
                    // If the previous request is still being processed, return without making a new request
                    return;
                }

                isProcessing = true; // Set the flag to indicate processing started

                // Perform the AJAX request
                $.ajax({
                    url: 'https://dev.imosys.mw/mibawa/dashboard/live-tv-radio-streams',
                    type: 'GET',
                    dataType: 'json',
                    success: function (response) {
                        // Update the dashboard with the count
                        $('#liveTvStreamsCount').text(response.liveTvStreamsCount);
                        $('#liveRadioStreamsCount').text(response.liveRadioStreamsCount);

                        isProcessing = false; // Reset the processing flag once the request is completed
                    },
                    error: function (xhr, status, error) {
                        console.error(error);

                        isProcessing = false; // Reset the processing flag in case of an error
                    }
                });
            }

            // Call the function immediately
            updateLiveTVStreaming();

            // Call the function every second (1000 milliseconds)
            setInterval(updateLiveTVStreaming, 1000);
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <script>

    </script>
@endsection

