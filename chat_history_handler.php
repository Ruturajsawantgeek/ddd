
<?php
header('Content-Type: application/json');

$HISTORY_FILE = "chat_history.json";
$MAX_MESSAGES = 1000; // Maximum messages to keep in history

// Initialize file if it doesn't exist
if (!file_exists($HISTORY_FILE)) {
    $initialData = [
        "messages" => [],
        "metadata" => [
            "created" => date('Y-m-d H:i:s'),
            "last_updated" => date('Y-m-d H:i:s'),
            "total_messages" => 0
        ]
    ];
    file_put_contents($HISTORY_FILE, json_encode($initialData, JSON_PRETTY_PRINT));
}

function loadHistory($file) {
    return json_decode(file_get_contents($file), true);
}

function saveHistory($data, $file) {
    $data['metadata']['last_updated'] = date('Y-m-d H:i:s');
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

$action = $_GET['action'] ?? '';

// Store a new message
if ($action === 'store') {
    $text = $_POST['text'] ?? '';
    $username = $_POST['username'] ?? '名無しさん';
    $userId = $_POST['user_id'] ?? '';
    $timestamp = $_POST['timestamp'] ?? time();
    $encrypted = $_POST['encrypted'] ?? 'false';
    $pfp = $_POST['pfp'] ?? '';
    $messageIcon = $_POST['message_icon'] ?? '🗨';
    $nameTheme = $_POST['name_theme'] ?? 'default';
    
    if ($text) {
        $history = loadHistory($HISTORY_FILE);
        
        $newMessage = [
            'id' => uniqid('msg_'),
            'text' => $text,
            'user' => [
                'id' => $userId,
                'name' => $username,
                'pfp' => $pfp,
                'messageIcon' => $messageIcon,
                'nameTheme' => $nameTheme
            ],
            'timestamp' => $timestamp,
            'encrypted' => $encrypted === 'true',
            'date' => date('Y-m-d H:i:s', $timestamp / 1000)
        ];
        
        $history['messages'][] = $newMessage;
        $history['metadata']['total_messages'] = count($history['messages']);
        
        // Keep only the last MAX_MESSAGES
        if (count($history['messages']) > $MAX_MESSAGES) {
            $history['messages'] = array_slice($history['messages'], -$MAX_MESSAGES);
        }
        
        saveHistory($history, $HISTORY_FILE);
        
        echo json_encode(['success' => true, 'message_id' => $newMessage['id']]);
    } else {
        echo json_encode(['success' => false, 'error' => 'No text provided']);
    }
}

// Retrieve all messages or filtered messages
elseif ($action === 'retrieve') {
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : null;
    $since = isset($_GET['since']) ? intval($_GET['since']) : null;
    $username = $_GET['username'] ?? null;
    
    $history = loadHistory($HISTORY_FILE);
    $messages = $history['messages'];
    
    // Filter by timestamp
    if ($since) {
        $messages = array_filter($messages, function($msg) use ($since) {
            return $msg['timestamp'] >= $since;
        });
    }
    
    // Filter by username
    if ($username) {
        $messages = array_filter($messages, function($msg) use ($username) {
            return $msg['user']['name'] === $username;
        });
    }
    
    // Limit results
    if ($limit) {
        $messages = array_slice($messages, -$limit);
    }
    
    echo json_encode([
        'success' => true,
        'messages' => array_values($messages),
        'metadata' => $history['metadata']
    ]);
}

// Clear all messages
elseif ($action === 'clear') {
    $history = loadHistory($HISTORY_FILE);
    $history['messages'] = [];
    $history['metadata']['total_messages'] = 0;
    saveHistory($history, $HISTORY_FILE);
    
    echo json_encode(['success' => true, 'message' => 'History cleared']);
}

// Export messages as JSON
elseif ($action === 'export') {
    $history = loadHistory($HISTORY_FILE);
    
    header('Content-Disposition: attachment; filename="chat_history_' . date('Y-m-d_H-i-s') . '.json"');
    echo json_encode($history, JSON_PRETTY_PRINT);
}

// Get statistics
elseif ($action === 'stats') {
    $history = loadHistory($HISTORY_FILE);
    
    $stats = [
        'total_messages' => count($history['messages']),
        'users' => [],
        'created' => $history['metadata']['created'],
        'last_updated' => $history['metadata']['last_updated']
    ];
    
    // Count messages per user
    foreach ($history['messages'] as $msg) {
        $username = $msg['user']['name'];
        if (!isset($stats['users'][$username])) {
            $stats['users'][$username] = 0;
        }
        $stats['users'][$username]++;
    }
    
    echo json_encode(['success' => true, 'stats' => $stats]);
}

else {
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
}
?>
