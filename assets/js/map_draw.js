var currentLat = currentLong = '';
var creator;
var mapCenter;
var myOptions;
var map;
var showMap;
var currentFeature_or_Features = null;
var infowindow = new google.maps.InfoWindow();

initGeolocation();

function initGeolocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(success, fail);
    } else {
        alert("Sorry, your browser does not support geolocation services.");
    }
}

function success(position = null) {
    currentLong = position.coords.longitude;
    currentLat = position.coords.latitude;

    if (currentLat != '') {
        mapCenter = new google.maps.LatLng(currentLat, currentLong);
        myOptions = {
            zoom: 10,
            center: mapCenter,
            mapTypeId: google.maps.MapTypeId.ROADMAP,
            mapTypeControl: false,
            streetViewControl: false,
        }
        if (document.getElementById('main-map') != null) {
            map = new google.maps.Map(document.getElementById('main-map'), myOptions);
            creator = new PolygonCreator(map);
        }
        if (tJobAddress != '') {
            showFeature(JSON.parse(tJobAddress));
        }
    }
}

function fail() {
    alert("Please grant location permission to add jobsite location");
}

$('#save_map').click(function () {
    $(".loader-wrapper").show();
    if (null == creator.showData()) {
        alert('Please first create a polygon');
    } else {
        save_json_cord(creator.showData());
        $('#jobsiteaddress').modal('hide');
        $(".loader-wrapper").hide();
    }
});

$('#reset_map').click(function () {
    creator.destroy();
    creator = null;
    creator = new PolygonCreator(map);
});

function save_json_cord(inputCoordinates) {
    const cleanedInput = inputCoordinates.replace(/\s/g, '');

    // Extract coordinates from the cleaned input string
    const regex = /\(([^)]+)\)/g;
    let match;
    const extractedCoordinates = [];

    while ((match = regex.exec(cleanedInput)) !== null) {
        const [lat, lon] = match[1].split(',').map(Number);
        extractedCoordinates.push([lon, lat]); // Swap latitude and longitude
    }

    // Convert extracted coordinates to GeoJSON Polygon format
    const geojson_Polygon = {
        "type": "Polygon",
        "coordinates": [extractedCoordinates]
    };

    const cleanedJSON = JSON.stringify(geojson_Polygon, null, 2).replace(/\s/g, '');
    $("#tJobAddress").val(cleanedJSON);
    if (cleanedJSON != '') {
        showFeature(JSON.parse(cleanedJSON));
    }
}

function clearMap() {
    if (!currentFeature_or_Features)
        return;
    if (currentFeature_or_Features.length) {
        for (var i = 0; i < currentFeature_or_Features.length; i++) {
            if (currentFeature_or_Features[i].length) {
                for (var j = 0; j < currentFeature_or_Features[i].length; j++) {
                    currentFeature_or_Features[i][j].setMap(null);
                }
            }
            else {
                currentFeature_or_Features[i].setMap(null);
            }
        }
    } else {
        currentFeature_or_Features.setMap(null);
    }
    if (infowindow.getMap()) {
        infowindow.close();
    }
}

function showFeature(geojson, style) {
    $("#map").show();
    map = new google.maps.Map(document.getElementById("map"), {
        zoomControl: true,
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: true,
        scaleControl: false,
        rotateControl: false,
    });

    const polygonCoords = geojson.coordinates[0].map(coord => ({
        lat: parseFloat(coord[1]),
        lng: parseFloat(coord[0]),
    }));

    const polygonOverlay = new google.maps.Polygon({
        paths: polygonCoords,
        map: map,
        strokeColor: "#4c7cf3",
        strokeOpacity: 0.8,
        strokeWeight: 2,
        fillColor: "#4c7cf3",
        fillOpacity: 0.35,
        clickable: true, // Enable click events on the polygon
        zIndex: 2, // Set a higher z-index to display above the base layer
    });

    // Fit the map bounds to the polygon
    const bounds = new google.maps.LatLngBounds();
    for (const coord of polygonCoords) {
        bounds.extend(coord);
    }
    map.fitBounds(bounds);
}

function setInfoWindow(feature) {
    google.maps.event.addListener(feature, "click", function (event) {
        var content = "<div id='infoBox'><strong>GeoJSON Feature Properties</strong><br />";
        for (var j in this.geojsonProperties) {
            content += j + ": " + this.geojsonProperties[j] + "<br />";
        }
        content += "</div>";
        infowindow.setContent(content);
        infowindow.setPosition(event.latLng);
        infowindow.open(map);
    });
}