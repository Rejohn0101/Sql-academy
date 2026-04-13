<?php
require_once '../config/database.php';

echo "Connecting to template database...\n";
$template_conn = new mysqli($host, $user, $pass, 'practice_template', 3306);
if ($template_conn->connect_error) {
    die("Template connection failed: " . $template_conn->connect_error . "\n");
}
echo "Connected.\n";

$result = $conn->query("SELECT challenge_id, expected_query FROM challenges WHERE expected_query IS NOT NULL");
if (!$result) {
    die("Error fetching challenges: " . $conn->error . "\n");
}

while ($row = $result->fetch_assoc()) {
    $challenge_id = $row['challenge_id'];
    $expected_query = $row['expected_query'];
    echo "Processing challenge $challenge_id: $expected_query\n";

    $res = $template_conn->query($expected_query);
    if (!$res) {
        echo "  Error: " . $template_conn->error . "\n";
        continue;
    }

    $data = [];
    while ($row_data = $res->fetch_assoc()) {
        $data[] = $row_data;
    }
    $res->free();

    // Sort rows
    if (!empty($data)) {
        usort($data, function($a, $b) {
            foreach ($a as $key => $valA) {
                $valB = $b[$key];
                if ($valA == $valB) continue;
                return ($valA < $valB) ? -1 : 1;
            }
            return 0;
        });
    }

    $hash_input = '';
    foreach ($data as $row_data) {
        $hash_input .= implode('|', array_map(function($v) { return $v ?? 'NULL'; }, $row_data)) . "\n";
    }
    $hash = hash('sha256', $hash_input);
    echo "  Hash: $hash\n";

    $stmt = $conn->prepare("UPDATE challenges SET expected_result_hash = ? WHERE challenge_id = ?");
    $stmt->bind_param("si", $hash, $challenge_id);
    if ($stmt->execute()) {
        echo "  Updated.\n";
    } else {
        echo "  Update failed: " . $stmt->error . "\n";
    }
    $stmt->close();
}

$conn->close();
$template_conn->close();