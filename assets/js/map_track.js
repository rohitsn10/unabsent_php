var map;
var markers = [];

function initMap() {
    // Map initialization with disabled interactions
    map = new google.maps.Map(document.getElementById("map"), {
        zoomControl: true,
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: true,
        scaleControl: false,
        rotateControl: false,
    });

    // Parse polygon data and convert coordinates to numbers
    polygonData = JSON.parse(tJobAddress);
    const polygonCoords = polygonData.coordinates[0].map(coord => ({
        lat: parseFloat(coord[1]),
        lng: parseFloat(coord[0]),
    }));

    const polygonOverlay = new google.maps.Polygon({
        paths: polygonCoords,
        map: map,
        strokeColor: "#007bff",
        strokeOpacity: 0.8,
        strokeWeight: 2,
        fillColor: "#007bff",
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

    // Function to check if marker is within polygon (handle potential undefined)
    function isMarkerInPolygon(marker) {
        if (typeof google.maps !== 'undefined' && google.maps.geometry) {
            return google.maps.geometry.polyContains(marker.getPosition(), polygon);
        }
        return false; // Default to not within polygon if Google Maps not ready
    }

    // Create markers for workers inside the polygon
    
    for (const worker of workers) {
        const marker = new google.maps.Marker({
            position: worker.coords,
            map: map,
            title: worker.name, // Display name in marker tooltip
        });
        markers.push(marker);

        // Create info window content with worker details
        const infoWindowContent = `<div class="info-window text-dark">
        <div class="info-window-name"><h6>${worker.name}</h6></div>
        <div class="info-window-details">${worker.details}</div>
      </div> `;
        const infoWindow = new google.maps.InfoWindow({
            content: infoWindowContent,
        });

        // Open info window when marker is clicked
        marker.addListener("click", () => {
            infoWindow.open(map, marker);
        });
        // if (google.maps.geometry.polyContains(marker.getPosition(), polygon)) {
        // }
    }
}

function getJobsiteAddressRefresh(jobsite_id,user_id) {
    $.ajax({
        url: base_url + 'tracking_management/tracking/get_jobsite_address',
        type: 'GET',
        dataType: 'json',
        data: {
            jobsite_id: jobsite_id,
            user_id:user_id
        },
        success: function (response) {
            if (response.status === 'success') {
                // tJobAddress = response.address;
                for (let i = 0; i < markers.length; i++) {
                    markers[i].setMap(null);
                }
                // const markers = [];
                for (const worker of response.user) {
                    const marker = new google.maps.Marker({
                        position: worker.coords,
                        map: map,
                        title: worker.name, // Display name in marker tooltip
                    });
                    markers.push(marker);
                    // Create info window content with worker details
                    const infoWindowContent = `<div class="info-window text-dark"> <div class="info-window-name"><h6>${worker.name}</h6></div> <div class="info-window-details">${worker.details}</div> </div> `;
                    const infoWindow = new google.maps.InfoWindow({
                        content: infoWindowContent,
                    });

                    // Open info window when marker is clicked
                    marker.addListener("click", () => {
                        infoWindow.open(map, marker);
                    });
                }

            } else {
                console.error('Failed to fetch jobsite address');
            }
        },
        error: function (xhr, status, error) {
            console.error('Error fetching jobsite address:', error);
        }
    });
}