<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../database/config.php';

$is_edit = isset($_SESSION['edit_room_id']);
$room_data = $is_edit ? ($_SESSION['edit_room_data'] ?? []) : ($_SESSION['room_preview_data'] ?? []);

if ($is_edit) {
    unset($_SESSION['edit_room_data'], $_SESSION['edit_room_id']);
} else {
    unset($_SESSION['room_preview_data']);
}
unset($_SESSION['add_room_errors']);

$form_action = $is_edit ? "edit_room.php" : "preview_room.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'owner') {
    header("Location: owner_login.php");
    exit;
}
$errors = $_SESSION['add_room_errors'] ?? [];
unset($_SESSION['add_room_errors']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= $is_edit ? 'Edit Regular Room' : 'Add Regular Room' ?></title>
<link rel="stylesheet" href="adding.css">
<style>
#map {
    width: 100%;
    height: 350px;
    border-radius: 10px;
    border: 1px solid #ccc;
    margin-top: 8px;
}
</style>
</head>
<body>
<div class="form-container">
<h1 class="form-title"><?= $is_edit ? 'Edit Regular Room' : 'Add Regular Room' ?></h1>

<?php if (!empty($errors)): ?>
<div class="error-box">
    <ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form action="<?= $form_action ?>" method="POST" enctype="multipart/form-data" id="roomForm">
<input type="hidden" name="rental_type" value="regular">
<?php if ($is_edit): ?>
<input type="hidden" name="room_id" value="<?= htmlspecialchars($_SESSION['edit_room_id'] ?? '') ?>">
<?php endif; ?>

<div class="form-group">
<label>Title:</label>
<input type="text" name="title" value="<?= htmlspecialchars($room_data['title'] ?? '') ?>" required>
</div>

<div class="form-group">
<label>Description:</label>
<textarea name="description" required><?= htmlspecialchars($room_data['description'] ?? '') ?></textarea>
</div>

<div class="form-group">
<label>Room Type:</label>
<select name="room_type" id="room_type" required>
<option value="">Select Type</option>
<option value="single room" <?= ($room_data['room_type'] ?? '') === 'single room' ? 'selected' : '' ?>>Single Room</option>
<option value="double room" <?= ($room_data['room_type'] ?? '') === 'double room' ? 'selected' : '' ?>>Double Room</option>
<option value="1bhk" <?= ($room_data['room_type'] ?? '') === '1bhk' ? 'selected' : '' ?>>1BHK</option>
<option value="2bhk" <?= ($room_data['room_type'] ?? '') === '2bhk' ? 'selected' : '' ?>>2BHK</option>
</select>
</div>

<!-- FIXED: people_limit_group now hidden only if not single/double -->
<div class="form-group" id="people_limit_group">
<label>People Limit:</label>
<input type="number" name="people_limit" id="people_limit" min="1" step="1" value="<?= htmlspecialchars($room_data['people_limit'] ?? '') ?>">
</div>

<div class="form-group">
<label>Rent Amount (Rs):</label>
<input type="number" step="1" min="0" name="rent_amount" value="<?= htmlspecialchars($room_data['rent_amount'] ?? '') ?>" required>
</div>

<div class="form-group">
<label>Rent Type:</label>
<select name="rent_type" required>
    <option value="">-- Select Rent Type --</option>
    <option value="monthly" <?= ($room_data['rent_type'] ?? '') === 'monthly' ? 'selected' : '' ?>>Monthly</option>
    <option value="yearly" <?= ($room_data['rent_type'] ?? '') === 'yearly' ? 'selected' : '' ?>>Yearly</option>
</select>
</div>

<div class="form-group">
<label>Available For:</label>
<select name="available_for" required>
<option value="">-- Select --</option>
<option value="male only" <?= ($room_data['available_for'] ?? '') === 'male only' ? 'selected' : '' ?>>Male Only</option>
<option value="female only" <?= ($room_data['available_for'] ?? '') === 'female only' ? 'selected' : '' ?>>Female Only</option>
<option value="both" <?= ($room_data['available_for'] ?? '') === 'both' ? 'selected' : '' ?>>Both</option>
<option value="family" <?= ($room_data['available_for'] ?? '') === 'family' ? 'selected' : '' ?>>Family</option>
</select>
</div>

<div class="form-group">
<label>Facilities:</label>
<label><input type="checkbox" name="facilities[]" value="WiFi" <?= in_array('WiFi', $room_data['facilities'] ?? []) ? 'checked' : '' ?>> WiFi</label>
<label><input type="checkbox" name="facilities[]" value="Parking" <?= in_array('Parking', $room_data['facilities'] ?? []) ? 'checked' : '' ?>> Parking</label>
</div>

<div class="form-group"><label><input type="checkbox" name="water_included" value="1" <?= !empty($room_data['water_included']) ? 'checked' : '' ?>> Water Included</label></div>
<div class="form-group"><label><input type="checkbox" name="electricity_included" value="1" <?= !empty($room_data['electricity_included']) ? 'checked' : '' ?>> Electricity Included</label></div>

<h2 class="section-title">Location Details</h2>

<div class="form-group"><label>State:</label>
<select id="state" name="state" required>
<option value="">Select State</option>
<option value="Province 1">Province 1</option>
<option value="Province 2">Province 2</option>
<option value="Bagmati Province">Bagmati Province</option>
<option value="Gandaki Province">Gandaki Province</option>
<option value="Lumbini Province">Lumbini Province</option>
<option value="Karnali Province">Karnali Province</option>
<option value="Sudurpashchim Province">Sudurpashchim Province</option>
</select></div>

<div class="form-group"><label>District:</label>
<select id="district" name="district" required><option value="">Select District</option></select></div>

<div class="form-group"><label>Municipality:</label>
<select id="municipality" name="municipality" required><option value="">Select Municipality</option></select></div>

<div class="form-group"><label>City:</label>
<input type="text" id="city" name="city" required></div>

<div class="form-group"><label>Street:</label>
<input type="text" id="street" name="street" required></div>

<div class="form-group"><label>Full Address:</label>
<input type="text" id="full_address" name="full_address" required></div>

<div class="form-group"><label>Location Map:</label><div id="map"></div></div>

<input type="hidden" id="latitude" name="latitude">
<input type="hidden" id="longitude" name="longitude">

<div class="form-group">
<label>Room Images (Min 2, Max 5):</label>
<?php for ($i=0;$i<5;$i++): ?>
<input type="file" name="room_images[]" accept="image/*" <?= (!$is_edit && $i<2)?'required':'' ?> >
<?php endfor; ?>
<?php if ($is_edit): ?><p><small>Leave empty to keep existing images.</small></p><?php endif; ?>
</div>

<div class="form-actions">
<a href="room_owner.php" class="back-btn">Go Back</a>
<button type="submit" class="submit-btn"><?= $is_edit?'Update Room':'Preview Room' ?></button>
</div>
</form>
</div>

<script>
// ---------- SHOW/HIDE PEOPLE LIMIT BASED ON ROOM TYPE ----------
const roomTypeSelect = document.getElementById('room_type');
const peopleLimitGroup = document.getElementById('people_limit_group');
const peopleLimitInput = document.getElementById('people_limit');

function togglePeopleLimit() {
    const value = roomTypeSelect.value;
    if (value === 'single room' || value === 'double room') {
        peopleLimitGroup.style.display = 'block';
        peopleLimitInput.required = true;
    } else {
        peopleLimitGroup.style.display = 'none';
        peopleLimitInput.required = false;
        peopleLimitInput.value = '';
    }
}

// Ensure it runs after page load
window.addEventListener('DOMContentLoaded', togglePeopleLimit);
roomTypeSelect.addEventListener('change', togglePeopleLimit);

// ---------- STATE → DISTRICT MAPPING ----------
const districtsByState = {
    "Province 1": ["Bhojpur","Dhankuta","Ilam","Jhapa","Khotang","Morang","Okhaldhunga","Panchthar","Sankhuwasabha","Solukhumbu","Sunsari","Taplejung","Terhathum","Udayapur"],
    "Province 2": ["Saptari","Siraha","Dhanusha","Mahottari","Sarlahi","Bara","Parsa","Rautahat"],
    "Bagmati Province": ["Sindhuli","Ramechhap","Dolakha","Bhaktapur","Dhading","Kathmandu","Kavrepalanchok","Lalitpur","Nuwakot","Rasuwa","Sindhupalchok","Chitwan","Makwanpur"],
    "Gandaki Province": ["Baglung","Gorkha","Kaski","Lamjung","Manang","Mustang","Myagdi","Nawalpur","Parbat","Syangja","Tanahun"],
    "Lumbini Province": ["Arghakhanchi","Banke","Bardiya","Dang","Eastern Rukum","Gulmi","Kapilvastu","NawalParasi","Palpa","Pyuthan","Rolpa","Rupandehi"],
    "Karnali Province": ["Dailekh","Dolpa","Humla","Jajarkot","Jumla","Kalikot","Mugu","Salyan","Surkhet","Western Rukum"],
    "Sudurpashchim Province": ["Achham","Baitadi","Bajhang","Bajura","Dadeldhura","Darchula","Doti","Kanchanpur","Kailali"]
};

const municipalitiesByDistrict = {
    "Kathmandu": ["Kathmandu Metropolitan City","Kirtipur Municipality","Tokha Municipality","Budhanilkantha Municipality"],
    "Lalitpur": ["Lalitpur Metropolitan City","Godawari Municipality","Mahalaxmi Municipality"],
    "Bhaktapur": ["Bhaktapur Municipality","Madhyapur Thimi Municipality","Changunarayan Municipality"],
    "Chitwan": ["Bharatpur Metropolitan","Ratnanagar Municipality","Kalika Municipality","Khairahani Municipality"],
    "Jhapa": ["Birtamod Municipality","Mechinagar Municipality","Damak Municipality"],
    "Morang": ["Biratnagar Metropolitan City","Urlabari Municipality","Belbari Municipality","Sundar Haraicha Municipality","Ratuwamai Municipality","Rangeli Municipality","Letang Municipality","Pathari Shanishchare Municipality","Kanepokhari Rural Municipality","Gramthan Rural Municipality","Budhiganga Rural Municipality"],
    "Kaski": ["Pokhara Metropolitan City","Lekhnath Municipality"],
    "Rupandehi": ["Butwal Sub-Metropolitan City","Siddharthanagar Municipality","Tilottama Municipality","Lumbini Sanskritik Municipality","Devdaha Municipality","Sainamaina Municipality","Gaidahawa Rural Municipality","Kanchan Rural Municipality","Kotahimai Rural Municipality","Marchawari Rural Municipality","Mayadevi Rural Municipality","Om Satiya Rural Municipality","Rohini Rural Municipality","Sammarimai Rural Municipality","Siyari Rural Municipality"],
    "Syangja": ["Putalibazar Municipality","Waling Municipality","Galyang Municipality","Chapakot Municipality","Bhirkot Municipality","Aandhikhola Rural Municipality","Arjunchaupari Rural Municipality","Biruwa Rural Municipality","Harinas Rural Municipality","Kaligandaki Rural Municipality","Phedikhola Rural Municipality"],
    "Palpa": ["Tansen Municipality","Rampur Municipality","Bagnaskali Rural Municipality","Mathagadhi Rural Municipality","Nisdi Rural Municipality","Purbakhola Rural Municipality","Rainadevi Chhahara Rural Municipality","Rambha Rural Municipality","Ribdikot Rural Municipality","Tinau Rural Municipality"],
    "Biratnagar": ["Biratnagar Metropolitan City","Belbari Municipality","Sundar Haraicha Municipality","Urlabari Municipality","Rangeli Municipality","Ratuwamai Municipality","Kanepokhari Rural Municipality","Gramthan Rural Municipality","Budhiganga Rural Municipality"]
};

// ---------- DROPDOWN BEHAVIOUR ----------
document.getElementById("state").addEventListener("change",function(){
  const s=this.value, dSel=document.getElementById("district");
  dSel.innerHTML="<option value=''>Select District</option>";
  if(districtsByState[s]) districtsByState[s].forEach(d=>{const o=document.createElement("option");o.value=d;o.textContent=d;dSel.appendChild(o);});
  updateMapByAddress();
});
document.getElementById("district").addEventListener("change",function(){
  const d=this.value,mSel=document.getElementById("municipality");
  mSel.innerHTML="<option value=''>Select Municipality</option>";
  if(municipalitiesByDistrict[d]) municipalitiesByDistrict[d].forEach(m=>{const o=document.createElement("option");o.value=m;o.textContent=m;mSel.appendChild(o);});
  updateMapByAddress();
});
["municipality","city","street"].forEach(id=>document.getElementById(id).addEventListener("input",updateMapByAddress));

// ---------- MAP + GEOCODER ----------
let map,geocoder,marker;
function initMap(){
  const defaultLoc={lat:27.7172,lng:85.3240};
  map=new google.maps.Map(document.getElementById("map"),{center:defaultLoc,zoom:8});
  geocoder=new google.maps.Geocoder();
  marker=new google.maps.Marker({position:defaultLoc,map:map,draggable:true});
  marker.addListener("dragend",()=>reverseGeocode(marker.getPosition()));
  map.addListener("click",e=>{ marker.setPosition(e.latLng); reverseGeocode(e.latLng); });
}

function updateMapByAddress(){
  const st=document.getElementById("state").value;
  const dis=document.getElementById("district").value;
  const muni=document.getElementById("municipality").value;
  const city=document.getElementById("city").value;
  const street=document.getElementById("street").value;
  const address=`${street}, ${city}, ${muni}, ${dis}, ${st}, Nepal`;
  if(address.trim().length<5) return;
  geocoder.geocode({address:address},(results,status)=>{
    if(status==="OK"&&results[0]){
      const loc=results[0].geometry.location;
      map.setCenter(loc); map.setZoom(14); marker.setPosition(loc);
      document.getElementById("latitude").value=loc.lat();
      document.getElementById("longitude").value=loc.lng();
      document.getElementById("full_address").value=results[0].formatted_address;
    }
  });
}

function reverseGeocode(latlng){
  geocoder.geocode({location:latlng},(results,status)=>{
    if(status==="OK"&&results[0]){
      document.getElementById("latitude").value=latlng.lat();
      document.getElementById("longitude").value=latlng.lng();
      document.getElementById("full_address").value=results[0].formatted_address;
      let comp=results[0].address_components;
      let city="",district="",state="",street="";
      comp.forEach(c=>{
        if(c.types.includes("administrative_area_level_1")) state=c.long_name;
        if(c.types.includes("administrative_area_level_2")) district=c.long_name;
        if(c.types.includes("locality")) city=c.long_name;
        if(c.types.includes("route")) street=c.long_name;
      });
      if(state) document.getElementById("state").value=state;
      if(district){ const dSel=document.getElementById("district");
        if(![...dSel.options].some(o=>o.value===district)){const o=document.createElement("option");o.value=district;o.textContent=district;dSel.appendChild(o);}
        dSel.value=district;
      }
      if(city) document.getElementById("city").value=city;
      if(street) document.getElementById("street").value=street;
    }
  });
}
</script>

<script async
src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDlIhoFiKIFvQxd8MCWoPS9OfPZzakEdKg&callback=initMap&libraries=places">
</script>
</body>
</html>
