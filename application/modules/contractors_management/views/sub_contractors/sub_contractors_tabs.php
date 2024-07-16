<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div id="tabs">
                    <ul class="nav nav-tabs nav-justified mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <a class="nav-link" id="subcontractor" href="<?= base_url('contractors_management/sub_contractors/add/') . (isset($id) ? $id : ''); ?>">Subcontractor Details</a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link <?= empty($id) ? 'disabled' : '' ?>" id="log" href="<?= base_url('contractors_management/subcontractor_log/index/') . (isset($id) ? $id : ''); ?>">Subcontractor Log</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        var expirationDate = new Date();
        expirationDate.setTime(expirationDate.getTime() + (1 * 60 * 60 * 1000));

        $("#tabs").tabs({
            activate: function(event, ui) {
                var tabIndex = ui.newTab.index();
                document.cookie = "selectedTabIndex=" + tabIndex + ";expires=" + expirationDate.toUTCString() + "; path=/";
            }
        });

        var selectedTabIndex = getCookie("selectedTabIndex");
        if (selectedTabIndex !== "") {
            // Activate the tab based on the stored cookie value
            $("#tabs").tabs("option", "active", parseInt(selectedTabIndex));
        }

        function getCookie(cookieName) {
            var name = cookieName + "=";
            var decodedCookie = decodeURIComponent(document.cookie);
            var cookieArray = decodedCookie.split(";");
            for (var i = 0; i < cookieArray.length; i++) {
                var cookie = cookieArray[i].trim();
                if (cookie.indexOf(name) === 0) {
                    return cookie.substring(name.length, cookie.length);
                }
            }
            return "";
        }
    });
</script>