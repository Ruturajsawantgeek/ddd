
<?php
header('Content-Type: application/json');

$DATA_FILE = "offline_messages.json";

// Initialize file if it doesn't exist
if (!file_exists($DATA_FILE)) {
    file_put_contents($DATA_FILE, json_encode([
        "offline_messages" => [],
        "away_messages" => []
    ], JSON_PRETTY_PRINT));
}

$data = json_decode(file_get_contents($DATA_FILE), true);

function saveData($data, $file) {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

$action = $_GET['action'] ?? '';

// Store offline message
if ($action === 'store') {
    $to = $_POST['to'] ?? '';
    $from = $_POST['from'] ?? '';
    $message = $_POST['message'] ?? '';
    $timestamp = $_POST['timestamp'] ?? time();
    
    if ($to && $from && $message) {
        if (!isset($data['offline_messages'][$to])) {
            $data['offline_messages'][$to] = [];
        }
        
        $data['offline_messages'][$to][] = [
            'from' => $from,
            'message' => $message,
            'timestamp' => $timestamp,
            'id' => uniqid('msg_')
        ];
        
        saveData($data, $DATA_FILE);
        echo json_encode(['success' => true, 'message' => 'Message stored']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    }
}

// Retrieve offline messages for a user
elseif ($action === 'retrieve') {
    $username = $_GET['username'] ?? '';
    
    if ($username && isset($data['offline_messages'][$username])) {
        $messages = $data['offline_messages'][$username];
        
        // Clear messages after retrieval
        unset($data['offline_messages'][$username]);
        saveData($data, $DATA_FILE);
        
        echo json_encode(['success' => true, 'messages' => $messages]);
    } else {
        echo json_encode(['success' => true, 'messages' => []]);
    }
}

// Set away message
elseif ($action === 'set_away') {
    $username = $_POST['username'] ?? '';
    $awayMessage = $_POST['away_message'] ?? '';
    $enabled = $_POST['enabled'] ?? 'false';
    
    if ($username) {
        if ($enabled === 'true' && $awayMessage) {
            $data['away_messages'][$username] = [
                'message' => $awayMessage,
                'enabled' => true,
                'timestamp' => time()
            ];
        } else {
            unset($data['away_messages'][$username]);
        }
        
        saveData($data, $DATA_FILE);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Missing username']);
    }
}

// Get away message for a user
elseif ($action === 'get_away') {
    $username = $_GET['username'] ?? '';
    
    if ($username && isset($data['away_messages'][$username]) && $data['away_messages'][$username]['enabled']) {
        echo json_encode([
            'success' => true,
            'away' => true,
            'message' => $data['away_messages'][$username]['message']
        ]);
    } else {
        echo json_encode(['success' => true, 'away' => false]);
    }
}

// Check if user has offline messages waiting
elseif ($action === 'check') {
    $username = $_GET['username'] ?? '';
    
    if ($username && isset($data['offline_messages'][$username])) {
        echo json_encode([
            'success' => true,
            'has_messages' => true,
            'count' => count($data['offline_messages'][$username])
        ]);
    } else {
        echo json_encode(['success' => true, 'has_messages' => false, 'count' => 0]);
    }
}

else {
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
}
?>
