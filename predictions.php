<?php
require_once '../config/database.php';
require_once 'prediction_engine.php';

// Check auth
if (!isset($_SESSION['user_id'])) {
    jsonResponse(['error' => 'Unauthorized'], 401);
}

$action = $_GET['action'] ?? '';
$location = $_GET['location'] ?? null;
$mode = $_GET['mode'] ?? 'realtime'; // 'realtime' (default) or 'historical'

if ($action === 'solar') {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }

    if ($mode === 'historical') {
        // Serve static DB data
        $db = getDB();
        try {
            $sql = "SELECT * FROM solar_predictions";
            $params = [];
            if (!empty($location)) {
                $sql .= " WHERE location = ?";
                $params[] = $location;
            }
            $sql .= " ORDER BY prediction_date DESC LIMIT 30";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            jsonResponse($stmt->fetchAll());
        } catch (PDOException $e) {
            jsonResponse(['error' => 'Database error'], 500);
        }
    } else {
        // Real-time prediction engine
        $data = getAllSolarPredictions($location ?: null);
        // Sort by date ASC for charting
        usort($data, function($a, $b) {
            $cmp = strcmp($a['prediction_date'], $b['prediction_date']);
            return $cmp === 0 ? strcmp($a['location'], $b['location']) : $cmp;
        });
        jsonResponse($data);
    }

} elseif ($action === 'wind') {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }

    if ($mode === 'historical') {
        $db = getDB();
        try {
            $sql = "SELECT * FROM wind_predictions";
            $params = [];
            if (!empty($location)) {
                $sql .= " WHERE location = ?";
                $params[] = $location;
            }
            $sql .= " ORDER BY prediction_date DESC LIMIT 30";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            jsonResponse($stmt->fetchAll());
        } catch (PDOException $e) {
            jsonResponse(['error' => 'Database error'], 500);
        }
    } else {
        $data = getAllWindPredictions($location ?: null);
        usort($data, function($a, $b) {
            $cmp = strcmp($a['prediction_date'], $b['prediction_date']);
            return $cmp === 0 ? strcmp($a['location'], $b['location']) : $cmp;
        });
        jsonResponse($data);
    }

} else {
    jsonResponse(['error' => 'Invalid action'], 400);
}
