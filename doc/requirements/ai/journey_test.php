<?php
/**
 * 新版征程 Journey - API 接口测试脚本
 * 用法: php journey_test.php {action} [params]
 *
 * 示例:
 *   php journey_test.php getJourneyList
 *   php journey_test.php getLevelInfo level_id=1
 *   php journey_test.php levelFight level_id=1
 *
 * 需要先配置 TEST_PLAYER_TOKEN 和 SERVER_URL
 */

// ========== 配置 ==========
define('SERVER_URL', 'http://YOUR_SERVER/web/index.php?');
define('TEST_PLAYER_TOKEN', 'YOUR_TEST_PLAYER_TOKEN');

// ========== 测试入口 ==========
$action = $argv[1] ?? 'getJourneyList';
$params = [];
for ($i = 2; $i < count($argv); $i++) {
    if (strpos($argv[$i], '=') !== false) {
        list($key, $value) = explode('=', $argv[$i], 2);
        $params[$key] = $value;
    }
}

// 构建请求参数
$requestData = array_merge($params, [
    Model_User_Player::TEAM_USER_TOKEN => TEST_PLAYER_TOKEN,
]);

// 映射 action → Controller/Action
$actionMap = [
    'getJourneyList' => ['c' => 'Journey', 'a' => 'getJourneyList'],
    'getLevelInfo'   => ['c' => 'Journey', 'a' => 'getLevelInfo'],
    'levelFight'     => ['c' => 'Journey', 'a' => 'levelFight'],
];

if (!isset($actionMap[$action])) {
    die("未知操作: $action\n可用: " . implode(', ', array_keys($actionMap)) . "\n");
}

$route = $actionMap[$action];
$requestData['c'] = $route['c'];
$requestData['a'] = $route['a'];

// 发送请求（GET）
$url = SERVER_URL . http_build_query($requestData);
echo "请求URL: $url\n\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// 输出结果
echo "HTTP状态码: $httpCode\n";
echo "响应结果:\n";
$decoded = json_decode($response, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
} else {
    echo $response . "\n";
}
