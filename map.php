<?php
session_start();
require_once('db_connect.php');

// ログイン確認
if (!isset($_SESSION['user_id'])) {
  header('Location: login.html');
  exit();
}

$tour_id = $_GET['id'] ?? '';
if (!$tour_id) exit('ルートIDが指定されていません');

// DBからroutesテーブルの緯度経度データ取得
$sql = 'SELECT * FROM routes WHERE tour_id = :tour_id ORDER BY waypoint_order ASC';
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':tour_id', $tour_id, PDO::PARAM_INT);
$stmt->execute();
$routes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>Google Mapsルート表示</title>
  <style>
    #map {
      height: 80vh;
      width: 100%;
    }
    body {
      font-family: sans-serif;
      margin: 0;
      padding: 0;
    }
  </style>
</head>
<body>
  <div id="map"></div>

  <script>
    function initMap() {
      const waypoints = <?= json_encode($routes) ?>;

      if (waypoints.length < 2) {
        alert('出発地と目的地が必要です');
        return;
      }

      const origin = { lat: parseFloat(waypoints[0].latitude), lng: parseFloat(waypoints[0].longitude) };
      const destination = { lat: parseFloat(waypoints[waypoints.length - 1].latitude), lng: parseFloat(waypoints[waypoints.length - 1].longitude) };
      const waypointList = waypoints.slice(1, -1).map(w => ({
        location: { lat: parseFloat(w.latitude), lng: parseFloat(w.longitude) },
        stopover: true
      }));

      const map = new google.maps.Map(document.getElementById('map'), {
        zoom: 7,
        center: origin,
      });

      const directionsService = new google.maps.DirectionsService();
      const directionsRenderer = new google.maps.DirectionsRenderer();
      directionsRenderer.setMap(map);

      directionsService.route({
        origin: origin,
        destination: destination,
        waypoints: waypointList,
        travelMode: google.maps.TravelMode.DRIVING,
      }, (response, status) => {
        if (status === 'OK') {
          directionsRenderer.setDirections(response);
        } else {
          alert('ルート取得に失敗しました: ' + status);
        }
      });
    }
  </script>

  <script async
    src="https://maps.googleapis.com/maps/api/js?key=【ここにAPIキー】&callback=initMap">
  </script>
</body>
</html>
