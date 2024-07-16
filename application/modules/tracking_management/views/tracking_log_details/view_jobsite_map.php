<style>
    #trackingTab .nav-link {
        font-size: 14px !important;
    }
</style>

<div id="map" style="height: 670px"></div>

<script src="<?= base_url('assets/js/map_track.js') ?>" type="text/javascript"></script>

<script>
    window.onload = function() {
        initMap();
    };

    var tJobAddress = <?= json_encode($address['tJobAddress']) ?>;
    var workers = [{
        'name' : '',
        'coords': {
            'lat': parseFloat(<?= json_encode($popupData['vInLatitude']) ?>),
            'lng': parseFloat(<?= json_encode($popupData['vInLongitude']) ?>)
        },
        'details': "In Location",
    }, {
        'name' : '',
        'coords': {
            'lat': parseFloat(<?= json_encode($popupData['vOutLatitude']) ?>),
            'lng': parseFloat(<?= json_encode($popupData['vOutLongitude']) ?>)
        },
        'details': "Out Location",
    }];

</script>