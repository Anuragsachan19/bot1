<?php
// === BOT CONFIGURATION ===
define('BOT_TOKEN', 'Place_Your_Token_Here');
define('API_URL', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');
define('USERS_FILE', __DIR__ . '/users.json');
define('ERROR_LOG', __DIR__ . '/error.log');

// === ERROR LOGGING ===
function logError($message) {
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents(ERROR_LOG, "[$timestamp] $message\n", FILE_APPEND);
}

// === USER DATA MANAGEMENT ===
function loadUsers() {
    if (!file_exists(USERS_FILE)) {
        file_put_contents(USERS_FILE, json_encode([]));
    }
    $data = json_decode(file_get_contents(USERS_FILE), true);
    return is_array($data) ? $data : [];
}

function saveUsers($users) {
    file_put_contents(USERS_FILE, json_encode($users, JSON_PRETTY_PRINT));
}

// === TELEGRAM API HELPER ===
function sendMessage($chat_id, $text, $keyboard = null) {
    $params = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'HTML'
    ];
    if ($keyboard) {
        $params['reply_markup'] = json_encode(['inline_keyboard' => $keyboard]);
    }
    file_get_contents(API_URL . "sendMessage?" . http_build_query($params));
}

// === INLINE KEYBOARD ===
function getMainKeyboard() {
    return [
        [['text' => '💰 Earn', 'callback_data' => 'earn'], ['text' => '💳 Balance', 'callback_data' => 'balance']],
        [['text' => '🏆 Leaderboard', 'callback_data' => 'leaderboard'], ['text' => '👥 Referrals', 'callback_data' => 'referrals']],
        [['text' => '🏧 Withdraw', 'callback_data' => 'withdraw'], ['text' => '❓ Help', 'callback_data' => 'help']]
    ];
}

// === HANDLE INCOMING WEBHOOK UPDATE ===
$update = json_decode(file_get_contents('php://input'), true);
if (!$update) {
    http_response_code(200);
    echo "OK";
    exit;
}

$users = loadUsers();

if (isset($update['message'])) {
    $chat_id = $update['message']['chat']['id'];
    $text = trim($update['message']['text'] ?? '');

    // Create user entry if not exists
    if (!isset($users[$chat_id])) {
        $users[$chat_id] = [
            'balance' => 0,
            'last_earn' => 0,
            'referrals' => 0,
            'ref_code' => substr(md5($chat_id . time()), 0, 8),
            'referred_by' => null
        ];
    }

    // Handle /start and referral
    if (strpos($text, '/start') === 0) {
        $ref = explode(' ', $text)[1] ?? null;
        if ($ref && !$users[$chat_id]['referred_by']) {
            foreach ($users as $id => &$user) {
                if ($user['ref_code'] === $ref && $id != $chat_id) {
                    $users[$chat_id]['referred_by'] = $id;
                    $users[$id]['referrals']++;
                    $users[$id]['balance'] += 50;
                    sendMessage($id, "🎉 New referral! +50 points bonus!");
                    break;
                }
            }
        }

        $msg = "👋 Welcome to Earning Bot!\nEarn points, invite friends, and withdraw!\nYour referral code: <b>{$users[$chat_id]['ref_code']}</b>";
        sendMessage($chat_id, $msg, getMainKeyboard());
    }
} elseif (isset($update['callback_query'])) {
    $chat_id = $update['callback_query']['message']['chat']['id'];
    $data = $update['callback_query']['data'];

    if (!isset($users[$chat_id])) {
        $users[$chat_id] = [
            'balance' => 0,
            'last_earn' => 0,
            'referrals' => 0,
            'ref_code' => substr(md5($chat_id . time()), 0, 8),
            'referred_by' => null
        ];
    }

    $msg = '';
    switch ($data) {
        case 'earn':
            $time_diff = time() - $users[$chat_id]['last_earn'];
            if ($time_diff < 60) {
                $msg = "⏳ Wait " . (60 - $time_diff) . " seconds before earning again!";
            } else {
                $users[$chat_id]['balance'] += 10;
                $users[$chat_id]['last_earn'] = time();
                $msg = "✅ You earned 10 points!\nBalance: {$users[$chat_id]['balance']}";
            }
            break;
        case 'balance':
            $msg = "💳 Balance: {$users[$chat_id]['balance']}\n👥 Referrals: {$users[$chat_id]['referrals']}";
            break;
        case 'leaderboard':
            $scores = array_column($users, 'balance');
            arsort($scores);
            $top = array_slice($scores, 0, 5, true);
            $msg = "🏆 Leaderboard:\n";
            $i = 1;
            foreach ($top as $id => $bal) {
                $msg .= "$i. User $id — $bal points\n";
                $i++;
            }
            break;
        case 'referrals':
            $msg = "👥 Referral System\nCode: <b>{$users[$chat_id]['ref_code']}</b>\nLink: t.me/YourBotUsername?start={$users[$chat_id]['ref_code']}";
            break;
        case 'withdraw':
            $min = 100;
            if ($users[$chat_id]['balance'] < $min) {
                $msg = "🏧 Withdraw\nNeed " . ($min - $users[$chat_id]['balance']) . " more points!";
            } else {
                $amount = $users[$chat_id]['balance'];
                $users[$chat_id]['balance'] = 0;
                $msg = "🏧 Withdraw request of $amount points submitted!";
            }
            break;
        case 'help':
            $msg = "❓ Help:\n💰 Earn 10 pts/min\n👥 50 pts per referral\n🏧 Withdraw after 100 pts.";
            break;
    }

    sendMessage($chat_id, $msg, getMainKeyboard());
}

saveUsers($users);
http_response_code(200);
echo "OK";
