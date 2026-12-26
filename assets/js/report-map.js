const latInput = document.getElementById('lat');
const lngInput = document.getElementById('lng');
const locInput = document.getElementById('loc');

const map = L.map('map').setView([36.8065, 10.1815], 11);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
let marker = null;

function placeMarker(lat, lng) {
    if (marker) {
        marker.remove();
    }
    marker = L.marker([lat, lng]).addTo(map);
    latInput.value = lat.toFixed(6);
    lngInput.value = lng.toFixed(6);
}

async function fillAddress(lat, lng) {
    if (locInput.value !== '') {
        return;
    }
    const url = 'https://nominatim.openstreetmap.org/reverse?format=json&lat=' + lat + '&lon=' + lng;
    try {
        const response = await fetch(url);
        const data = await response.json();
        locInput.value = data.display_name.split(',').slice(0, 3).join(',');
    } catch (error) {
        console.log('Adresse introuvable');
    }
}

if (latInput.value !== '') {
    placeMarker(Number(latInput.value), Number(lngInput.value));
    map.setView([latInput.value, lngInput.value], 16);
}

map.on('click', function (event) {
    placeMarker(event.latlng.lat, event.latlng.lng);
    fillAddress(event.latlng.lat, event.latlng.lng);
});

document.getElementById('locate').addEventListener('click', function () {
    navigator.geolocation.getCurrentPosition(function (position) {
        const lat = position.coords.latitude;
        const lng = position.coords.longitude;
        map.setView([lat, lng], 17);
        placeMarker(lat, lng);
        fillAddress(lat, lng);
    });
});
