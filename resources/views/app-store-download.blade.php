<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $appName }}</title>
    <link rel="icon" href="https://cdn.appsflyer.com/af-statics/images/favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="https://cdn.appsflyer.com/af-statics/images/favicon.png" type="image/png">
    <link rel="icon" href="https://cdn.appsflyer.com/af-statics/images/favicon.png" type="image/png">
    <script>
        var mac_redirect = "null";

        function is_mac() {
            return (navigator.platform === 'MacIntel' && !(navigator.maxTouchPoints > 1));
        }

        if (is_mac() && (mac_redirect !== "null")) {
            window.location.href = mac_redirect;
        }
    </script>
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:600" rel="stylesheet">
    <style>
        html,
        body {
            height: 100%;
            width: 100%;
        }

        body {
            background: #F5F6F8;
            font-size: 16px;
            font-family: 'Open Sans', sans-serif;
            color: #2C3E51;
        }

        .main {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }

        .main > div > div,
        .main > div > span {
            text-align: center;
        }

        .main span {
            display: block;
            padding: 80px 0 170px;
            font-size: 3rem;
        }

        .main .app img {
            width: 400px;
        }
    </style>
</head>

<body onload="redirect()">
<div class="main">
    <div class="workarea">
        <div id="logo" class="logo">
        </div>
        <span id="app_name"></span>
        <div class="app">
            <img src="https://cdn.appsflyer.com/af-statics/images/rta/app_store_badge.png"
                 onclick="redirect_to_web_store()">
        </div>
    </div>
    <script type="text/javascript">
        var store_link = {!! json_encode($storeLink) !!};
        var web_store_link = {!! json_encode($webStoreLink) !!};
        var appIcon = "https://cdnimg.tinhtrongthienha.vn/files/2026/09/6a9e719c5c1b84.27762294.png";
        var app_name = {!! json_encode($appName) !!};

        function is_custom_redirection() {
            return (store_link.startsWith("http") && !store_link.startsWith("https://apps.apple.com"));
        }

        function show_updating() {
            var span = document.getElementById('app_name');
            if (span) {
                span.innerHTML = (app_name ? app_name + '<br>' : '') + 'Đang cập nhật, vui lòng quay lại sau.';
            }
        }

        function redirect_to_web_store() {
            if (web_store_link) {
                window.location.href = web_store_link;
            } else {
                show_updating();
            }
        }

        function redirect_to_store() {
            if (!document.hidden) {
                if (is_custom_redirection()) {
                    window.location.replace(store_link);
                } else {
                    redirect_to_web_store();
                }
            }
        }

        document.addEventListener('visibilitychange', function () {
            if (window.history.length > 1) {
                window.history.go(-1); // go back to previous page
            } else {
                window.close();
            }
        });

        if (appIcon !== "null") {
            var logoElement = document.getElementById("logo");
            var imgElement = document.createElement("IMG");
            imgElement.setAttribute("src", appIcon);
            imgElement.setAttribute("style", "width:200px;height:200px;border-radius:20px;");
            imgElement.setAttribute("onclick", "redirect_to_web_store");
            logoElement.appendChild(imgElement);
        }

        if (app_name) {
            var appNameElement = document.getElementById('app_name');
            appNameElement.innerHTML = app_name;
        }

        function redirect() {
            if (!store_link && !web_store_link) {
                show_updating();
                return;
            }
            if (!store_link) {
                redirect_to_web_store();
                return;
            }
            if (is_custom_redirection()) {
                redirect_to_store();
            } else {
                redirect_to_web_store();
            }
        }
    </script>
</div>
</body>
</html>
