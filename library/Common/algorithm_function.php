<?php
/**
 * 获取用户IP
 * @return string
 */
function tt_get_ip(){
    $ip ='';
    if (isset($GLOBALS['__onlineip']) && !empty($GLOBALS['__onlineip'])) {
        return $GLOBALS['__onlineip'];
    }elseif(isset($_SERVER['HTTP_CLIENT_IP']) && !empty($_SERVER['HTTP_CLIENT_IP'])){
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    }elseif(isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])){
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    }elseif(isset($_SERVER['REMOTE_ADDR']) &&  !empty($_SERVER['REMOTE_ADDR'])){
        $ip = $_SERVER['REMOTE_ADDR'];
    }

    $GLOBALS['__onlineip'] = $ip;

    return $ip ?: 'Unknown';
}

/**
 * debug信息
 * @param ...$args
 */
function tt_debug(...$args) {
    if(C('PUBLISH_VERSION') <= 10) {
        if(!empty(C('DEBUG_LOG'))) {
            file_put_contents(C('DEBUG_LOG'), json_encode(func_get_args(), JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND);
        } else {
            print_r(func_get_args());
        }
    }
}

/**
 * 奖励详情转换为资源添加模式
 * @param $rewards
 * @param $exchange
 * @param $multiple
 * @return array
 */
function tt_reward_to_exchange($rewards, &$exchange, $multiple = 1) {
    $rewardDetailId = 0;
    foreach($rewards as &$reward) {
        _tt_reward_to_exchange($exchange, $reward, $multiple);
        if(!empty($reward[3])) {
            $rewardDetailId = $reward[3];
            unset($reward[3]);
        }
    }
    if(!empty($rewardDetailId)) {
        if(!isset($exchange['reward_details'][$rewardDetailId])) {
            $exchange['reward_details'][$rewardDetailId] = 0;
        }
        $exchange['reward_details'][$rewardDetailId] += $multiple;
    }
    return $rewards;
}

function _tt_reward_to_exchange(&$exchange, &$reward, $multiple) {
    if (!isset($exchange['sort_rewards'])) {
        $exchange['sort_rewards'] = [];
    }

    switch ($reward[0]) {
        case Constant_Param::AWARD_TYPE_ITEM:
            if(!isset($exchange['items'][$reward[1]])) {
                $exchange['items'][$reward[1]] = 0;
            }

            $num = (int)($reward[2] * $multiple);
            $exchange['items'][$reward[1]] += $num;

            if (!empty($reward[4])) {
                $exchange['batch_items'][$reward[1]] = $reward[4];
            }
            break;
        case Constant_Param::AWARD_TYPE_CARD:
            if(!isset($exchange['cards'][$reward[1]])) {
                $exchange['cards'][$reward[1]] = 0;
            }
            $num = (int)($reward[2] * $multiple);
            $exchange['cards'][$reward[1]] += $num;
            break;
 
        case Constant_Param::AWARD_TYPE_COACH_CARD:
            if(!isset($exchange['coach_cards'][$reward[1]])) {
                $exchange['coach_cards'][$reward[1]] = 0;
            }
            $num = (int)($reward[2] * $multiple);
            $exchange['coach_cards'][$reward[1]] += $num;
            break;

        case Constant_Param::AWARD_TYPE_UNIFORM_PIECE: //NBA2.0: 球衣碎片
            if(!isset($exchange['uniform_pieces'][$reward[1]])) {
                $exchange['uniform_pieces'][$reward[1]] = 0;
            }
            $num = (int)($reward[2] * $multiple);
            $exchange['uniform_pieces'][$reward[1]] += $num;
            break;
        case Constant_Param::AWARD_TYPE_COACH_BADGE:
            if(!isset($exchange['coach_badge'][$reward[1]])) {
                $exchange['coach_badge'][$reward[1]] = 0;
            }
            $num = (int)($reward[2] * $multiple);
            $exchange['coach_badge'][$reward[1]] += $num;
            break;
        case Constant_Param::AWARD_TYPE_COACH_BADGE_PIECE:
            if(!isset($exchange['coach_badge_pieces'][$reward[1]])) {
                $exchange['coach_badge_pieces'][$reward[1]] = 0;
            }
            $num = (int)($reward[2] * $multiple);
            $exchange['coach_badge_pieces'][$reward[1]] += $num;
            break;
        default:
            $resourceType = Constant_HashMap::$resourceDes[$reward[0]];
            if(!isset($exchange['resource'][$resourceType])) {
                $exchange['resource'][$resourceType] = 0;
            }
            $num = (int)($reward[2] * $multiple);
            $exchange['resource'][$resourceType] += $num;
            break;

    }

    $reward[2] = $num;
    $exchange['sort_rewards'][] = [$reward[0], $reward[1], $reward[2]];
}

/**
 * 另一种奖励转换为资源添加模式
 * @param $rewards
 * @param $exchange
 * @param $multiple
 */
function tt_reward_to_exchange2($rewards, &$exchange, $multiple = 1) {
    foreach($rewards as $type => $sundry) {
        if (isset(Constant_HashMap::$resourceDes[$type])) {
            $reward = [$type, 0, $sundry];
            _tt_reward_to_exchange($exchange, $reward, $multiple);
        }else{
            foreach ($sundry as $itemId => $itemNum) {
                $reward = [$type, $itemId, $itemNum];
                _tt_reward_to_exchange($exchange, $reward, $multiple);
            }
        }
    }
}

/**
 * 玩家加入名次排名
 * @param $rank
 * @return string
 */
function tt_build_cp_card_rank_score($rank){
    $diff = $rank  - 8;
    $absDiff = abs($diff);
    return pow(3 , $absDiff) + $diff;
}

/**
 * 计算日期间隔天数
 * @param $date_1
 * @param $date_2
 * @param $differenceFormat
 * @return string
 */
function dateDifference($date_1 , $date_2 , $differenceFormat = '%a' )
{
    $datetime1 = date_create($date_1);
    $datetime2 = date_create($date_2);

    $interval = date_diff($datetime1, $datetime2);

    return $interval->format($differenceFormat);
}

/**
 * 随机卡牌NPC比赛的比分
 * @return array
 */
function tt_rand_cp_card_npc_scores(){
    $hostScore = mt_rand(90, 110);
    do{
        $guestScore = mt_rand(90, 110);
    } while($guestScore == $hostScore);

    return array($hostScore , $guestScore);
}

/**
 * 数组 按某个字段排序
 * @param $array_data
 * @param $field
 * @return mixed
 */
function tt_array_sort($array_data,$field,$desc){
    $sort = array(
        'direction' => $desc,
        'field' => $field,
    );
    $arrSort = array();
    foreach ($array_data AS $uniqid => $row) {
        foreach ($row AS $key => $value) {
            $arrSort[$key][$uniqid] = $value;
        }
    }
    if ($sort['direction']) {
        array_multisort($arrSort[$sort['field']], constant($sort['direction']), $array_data);
    }
    return $array_data;
}

/**
 * 根据权重的平方随机
 * @param $weights
 * @return int|string
 */
function tt_random_by_square_weight($weights) {
    $chosen = -1;
    if ($weights) {
        $max = 0;
        $tmpArr = array();
        foreach ($weights as $i => $weight) {
            if ($weight > 0) { // 权重大于才加入随机
                $w = $weight * $weight;
                $tmpArr[$i] = array($max, $max + $w);
                $max += $w;
            }
        }
        if (!empty($tmpArr)) { // 如果有随机数组才执行随机
            $hit = mt_rand(0, $max);
            foreach ($tmpArr as $i => $tmp) {
                $min = $tmp[0];
                $max = $tmp[1];
                if ($min <= $hit && $max >= $hit) {
                    $chosen = $i;
                    break;
                }
            }
        }
    }
    return $chosen;
}

/**
 * 根据权重随机
 * @param $weights
 * @param int $factor
 * @return int|string
 */
function tt_random_by_weight($weights, $factor = 10000) {
    $chosen = -1;
    if ($weights) {
        $max = 1;
        $tmpArr = array();
        foreach($weights as $i => $weight) {
            if ($weight > 0) { // 权重大于0才加入随机
                $w = $weight * $factor;
                $tmpArr[$i] = array($max, $max + $w - 1);
                $max += $w;
            }
        }
        if (!empty($tmpArr)) { // 如果有随机数组才执行随机
            $hit = mt_rand(1, --$max);
            foreach($tmpArr as $i => $tmp) {
                $min = $tmp[0];
                $max = $tmp[1];
                if($min <= $hit && $max >= $hit) {
                    $chosen = $i;
                    break;
                }
            }
        }
    }
    return $chosen;
}

/**
 * 获取道具信息给前端
 * @param $itemInfo
 * @return array
 */
function tt_get_item_info($itemInfo) {
    if(empty($itemInfo)) {
        return array();
    }
    $result = array(
        'id' => $itemInfo['id'],
        'name' => $itemInfo['name'],
        'type' => $itemInfo['type'],
        'sub_type' => $itemInfo['sub_type'],
        'icon' => $itemInfo['icon'],
        'limit_use' => $itemInfo['limit_use'],
        'back_price' => empty($itemInfo['back_price']) ? 0 : $itemInfo['back_price'],
        'intro' => $itemInfo['intro'],
        'short_intro' => $itemInfo['short_intro'],
        'sort' => $itemInfo['sort'],
        'args' => $itemInfo['args'],
        'drop_ids' => $itemInfo['drop_ids'],
        'quality' => empty($itemInfo['quality']) ? 0 : $itemInfo['quality'],
        'trade_reward' => empty($itemInfo['trade_reward']) ? array() : json_decode($itemInfo['trade_reward'], true),
        'trade_start_time' => $itemInfo['trade_start_time'] ?: 0,
    );
    return $result;
}

/**
 * 资源类型反转(资源字符串 => 资源类型)
 * @return array
 */
function tt_hash_flip_resource() {
    return array_flip(Constant_HashMap::$resourceDes);
}

function tt_get_view_reward($award, $multiple = 1) {
    switch ($award[0]) {
        case Constant_Param::AWARD_TYPE_ITEM:
            $info = tt_get_item_info(Static_Data::getItemInfo($award[1]));
            switch ($info['type']) {
                case Constant_Param::ITEM_TYPE_CARD_SHOP:
                case Constant_Param::ITEM_TYPE_COACH_CARD_SHOP:
                    $info["is_card_shop"] = 1;
                    list(, , $free, $max) = explode("|", $info["args"]);
                    $num = $award[2];
                    $freeNum = $free > 0 ? $free * $num : 0;
                    $award[2] = $freeNum ?: $num;
                    $info["free_num"] = $freeNum;
                    $info["max_num"] = $max * $num;
                    break;
                case Constant_Param::ITEM_TYPE_CARD:
                case Constant_Param::ITEM_TYPE_COACH_CARD:
                    if ($info['type'] == Constant_Param::ITEM_TYPE_CARD) {
                        $info['is_card'] = 1;
                    } else {
                        $info['is_coach_card'] = 1;
                    }
                    $info['refer_id'] = $info['args'];
                    break;
                case Constant_Param::ITEM_TYPE_STADIUM_BUFF:
                    $args = explode('|', $info['args']);
                    foreach ($args as $arg){
                        if(empty($arg)){
                            continue;
                        }
                        $info['stadium_buff'][] = Static_Data::getStadiumBuffInfo($arg);
                    }
                    break;
            }

            //道具附加属性(如:技能)
            if (isset($award[3]['extra'])) {
                $info = array_merge($info, $award[3]['extra']);
            }
            break;
        case Constant_Param::AWARD_TYPE_CARD:
            $cardRow = Static_Data::getCardInfo($award[1]);
            $info = [
                'refer_id' => $award[1],
                'name' => $cardRow['name']??'',
            ];
            break;
        case Constant_Param::AWARD_TYPE_COACH_CARD:
            $coachCardRow = Static_Data::getCoachCardInfo($award[1]);
            $info = [
                'refer_id' => $award[1],
                'name' => $coachCardRow['name']??'',
            ];
            break;
        case Constant_Param::AWARD_TYPE_UNIFORM_PIECE:
            $staticUniform = Static_Data::getUniformInfo($award[1]);
            $info = [
                'refer_id' => $staticUniform,
            ];
            break;
        case Constant_Param::AWARD_TYPE_COACH_BADGE:
            $cardRow = Static_Data::getCoachBadgeInfo($award[1]);
            $info = [
                'refer_id' => $award[1],
                'name' => $cardRow['name']??'',
            ];
            break;
        case Constant_Param::AWARD_TYPE_COACH_BADGE_PIECE:
            $cardRow = Static_Data::getCoachBadgeInfo($award[1]);
            $info = [
                'refer_id' => $award[1],
                'name' => $cardRow['name']??'',
            ];
            break;
        default:
            $info = Static_Data::getResourceDes($award[0]);
            break;
    }

    return array(
        'award_type' => $award[0],
        'award_type_id' => $award[1],
        'award_info' => $info,
        'award_num' => $award[2] * $multiple,
    );
}

/**
 * 展示奖励给前端
 * @param $awards
 * @param $multiple
 * @return array
 */
function tt_get_view_rewards($awards, $multiple = 1) {
    $result = array();
    foreach($awards as $award) {
        $result[] = tt_get_view_reward($award, $multiple);
    }
    return $result;
}

/**
 * 转换为资源消耗模式
 * @param $rewards
 * @param $exchange
 * @param $multiple
 */
function tt_cost_to_exchange($rewards, &$exchange, $multiple = 1) {
    foreach($rewards as $reward) {
        if($reward[0] == Constant_Param::AWARD_TYPE_ITEM) {
            $num = (int)($reward[2] * $multiple);
            if(!isset($exchange['cost_items'][$reward[1]])) {
                $exchange['cost_items'][$reward[1]] = 0;
            }
            $exchange['cost_items'][$reward[1]] += $num;

            if (!empty($reward[4])) {
                $exchange['batch_items'][$reward[1]] = $reward[4];
            }
        }
        else {
            $resourceType = Constant_HashMap::$resourceDes[$reward[0]];
            $num = (int)($reward[2] * $multiple);
            if(!isset($exchange['cost_resource'][$resourceType])) {
                $exchange['cost_resource'][$resourceType] = 0;
            }
            $exchange['cost_resource'][$resourceType] += $num;
        }
    }
}

/**
 * 卡牌 球队排名
 * @param $playerSeason
 * @return string
 */
function tt_build_cp_card_team_sort($playerSeason){
    $totalMatchNum = $playerSeason['win'] + $playerSeason['lose'];
    $winRate = $totalMatchNum > 0 ? intval(($playerSeason['win'] / $totalMatchNum) * 1000) : 0;
    //场均净胜分
    $diffAvg = 0;
    //避免负分
    $diffAvg += 50000;
    $sort = sprintf("%04d", $winRate) . sprintf("%02d", $playerSeason['win']) . sprintf("%05d", $diffAvg);
    return $sort;
}

/**
 * 保留键随机打乱数组顺序
 * @param array $arr
 */
function tt_retain_key_shuffle(array &$arr){
    if (!empty($arr)) {
        $key = array_keys($arr);
        shuffle($key);
        $arr2 = [];
        foreach ($key as $value) {
            $arr2[$value] = $arr[$value];
        }
        $arr = $arr2;
    }
}

/**
 * 是否命令行模式
 * @return bool
 */
function tt_is_cli() {
    return PHP_SAPI === 'cli';
}

/**
 * 设置加密验证字符串
 * @param $appId
 * @param $appKey
 * @param $time
 * @return string
 */
function tt_get_api_sign($appId, $appKey, $time) {
    return md5($time.$appId.$time.$appKey.$time);
}

/**
 * 计算卡牌战力(向下取整 by:王云飞)
 * @param $cardInfo
 * @return int
 * 战力 = (2分+3分+助攻+篮板+抢断+封盖+2分精度+3分精度+防守+传球)*系数
 */
function tt_card_ability($cardInfo, $abilityConf=[]){
    if(empty($abilityConf)){
        $abilityConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_ABILITY, true);
    }
    $allAttr = $cardInfo['two_points'] * $abilityConf['two_points'] + $cardInfo['three_points']  * $abilityConf['three_points'] + $cardInfo['assists'] * $abilityConf['assists'] + $cardInfo['rebounds'] * $abilityConf['rebounds']
        + $cardInfo['steals'] * $abilityConf['steals'] + $cardInfo['blocks'] * $abilityConf['blocks']  + $cardInfo['two_points_accuracy']  * $abilityConf['two_points_accuracy'] + $cardInfo['three_points_accuracy'] * $abilityConf['three_points_accuracy']
        + $cardInfo['cp_defense'] * $abilityConf['cp_defense'] + $cardInfo['pass'] * $abilityConf['pass'];
    $ability =  (int)($allAttr * $abilityConf['final_odds']);
    return $ability;
}


/**
 * 计算教练卡战力
 * @param $cardInfo
 * @return int
 */
function tt_coach_card_ability($cardInfo) {
    $allAttr = $cardInfo['two_points'] + $cardInfo['three_points'] + $cardInfo['assists'] + $cardInfo['rebounds']
        + $cardInfo['steals'] + $cardInfo['blocks'] + $cardInfo['two_points_accuracy'] + $cardInfo['three_points_accuracy']
        + $cardInfo['cp_defense'] + $cardInfo['pass'];
    $ability = floor(($allAttr / 10) * 5);
    return $ability;
}

/**
 * 计算阵容战力(向下取整 by:大哥&王云飞)
 * @param $cardInfo
 * @return int
 * 战力 = (2分+3分+助攻+篮板+抢断+封盖+2分精度+3分精度+防守+传球)*系数，计算结果向下取整
 */

function tt_lineup_ability($cardInfo, $abilityConf=[]){
    if(empty($abilityConf)){
        $abilityConf = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_CARD_ABILITY, true);
    }
    $allAttr = $cardInfo['two_points'] * $abilityConf['two_points'] + $cardInfo['three_points']  * $abilityConf['three_points'] + $cardInfo['assists'] * $abilityConf['assists'] + $cardInfo['rebounds'] * $abilityConf['rebounds']
        + $cardInfo['steals'] * $abilityConf['steals'] + $cardInfo['blocks'] * $abilityConf['blocks']  + $cardInfo['two_points_accuracy']  * $abilityConf['two_points_accuracy'] + $cardInfo['three_points_accuracy'] * $abilityConf['three_points_accuracy']
        + $cardInfo['cp_defense'] * $abilityConf['cp_defense'] + $cardInfo['pass'] * $abilityConf['pass'];
    $ability = (int)($allAttr * $abilityConf['final_odds']);
    return $ability;
}

/**
 * 资源折扣
 * @param $rewards
 * @param $exchange
 * @param int $multiple
 */
function tt_get_rate_reward($rewards, &$exchange, $multiple = 1) {
    foreach($rewards as $reward) {
        if($reward[0] == Constant_Param::AWARD_TYPE_ITEM) {
            $num = (int)($reward[2]);
            if(!isset($exchange['items'][$reward[1]])) {
                $exchange['items'][$reward[1]] = 0;
            }
            $exchange['items'][$reward[1]] += $num;
        }
        else {
            $resourceType = Constant_HashMap::$resourceDes[$reward[0]];
            $num = (int)($reward[2]);
            if(!isset($exchange['resource'][$resourceType])) {
                $exchange['resource'][$resourceType] = 0;
            }
            $exchange['resource'][$resourceType] += $num;
        }
    }

    //统计总消耗，再*折扣
    foreach (['resource', 'items'] as $type) {
        if(!empty($exchange[$type])) {
            foreach ($exchange[$type] as &$num) {
                //向下取整
                $num = floor($num * $multiple);
            }
        }
    }
}

/**
 * 随机字符串生成
 * @param int $len 生成的字符串长度
 * @param array $chars 用于构建字符串的字符数组
 * @return string
 */
function tt_random_string($len = 6, $chars = array(
    "A", "B", "C", "D", "E", "F", "G",
    "H", "J", "K", "L", "M", "N", "P", "Q", "R",
    "S", "T", "U", "V", "W", "X", "Y", "Z", "2",
    "3", "4", "5", "6", "7", "8", "9"
)) {
    $result = "";
    $charsLen = count($chars) - 1;
    shuffle($chars);    // 将数组打乱
    $start = 0;
    $filter = require("number_char_filter_word.php");
    while ($start < $len) {
        for ($i = $start; $i < $len; ++$i) {
            $result .= $chars[mt_rand(0, $charsLen)];
        }
        foreach ($filter as $v) {
            $result = str_replace($v, "", $result);
        }
        $start = strlen($result);
    }

    return $result;
}

/**
 * 获取球员范特西积分
 * 得分x1+篮板x1.2+助攻x1.5+抢断x2+封盖x2+3分命中x0.5
 * @param $data
 * @return float
 */
function tt_get_member_fantasy_score($data) {
    $result = $data['score'] + $data['rebounds'] * 1.2 + $data['assists'] * 1.5 + $data['steals'] * 2 +$data['blocks'] * 2 + $data['three_hit_times'] * 0.5;
    return round($result , 1);
}

/**
 * 获取球员积分
 * 得分x1+前板x1+后板x0.7+助攻x1.5+抢断x2+封盖x2-失误x1+3分命中x0.5+投中x0.4-投丢x1+罚中x0.2-罚丢x0.5
 * @param $data
 */
function tt_get_member_score_nba($data) {
    $result = $data['points'] + $data['assists'] * 1.5 + $data['steals'] * 2 + $data['blocks'] * 1.8 + $data['threepoints'] * 0.5 - $data['tournovers'] + $data['oreb'] + $data['dreb']*0.7 + $data['fgm'] * 0.4 - ($data['fga']-$data['fgm']) + $data['ftm']*0.2 - ($data['fta']-$data['ftm'])*0.5;
    return $result;
}

/**
 * 防守范特西分
 * 防守篮板x2+抢断x5+封盖x4
 * @param $data
 * @return float
 */
function tt_get_member_def_fantasy_score($data) {
    $result = $data['def_rebounds'] * 2 + $data['steals'] * 5 + $data['blocks'] * 4;
    return round($result , 1);
}

/**
 * @desc 组装所有奖励展示(多个reward_detail_id)
 * @param $awardLists
 * @return array
 * @throws Exception
 */
function tt_view_total_rewards($awardLists) {
    $viewRewards = [];
    $staticItems = [];
    foreach ($awardLists as $awardList) {
        foreach ($awardList as $awards) {
            switch ($awards[0]) {
                case Constant_Param::AWARD_TYPE_ITEM:
                    if(!isset($viewRewards[$awards[0]][$awards[1]])) {
                        $staticItems[$awards[1]] = $itemInfo = tt_get_item_info(Static_Data::getItemInfo($awards[1]));
                        $viewRewards[$awards[0]][$awards[1]] = array(
                            'award_type' => $awards[0],
                            'award_info' => $itemInfo,
                            'award_num' => 0,
                        );
                    } else {
                        $itemInfo = $staticItems[$awards[1]];
                    }

                    switch ($itemInfo['type']) {
                        case Constant_Param::ITEM_TYPE_CARD_SHOP:
                        case Constant_Param::ITEM_TYPE_COACH_CARD_SHOP:
                            list(,, $free, $max) = explode("|", $itemInfo["args"]);
                            if(!isset($viewRewards[$awards[0]][$awards[1]]["free_num"])) {
                                if ($itemInfo['type'] == Constant_Param::ITEM_TYPE_CARD_SHOP) {
                                    $viewRewards[$awards[0]][$awards[1]]["is_card_shop"] = 1;
                                } else {
                                    $viewRewards[$awards[0]][$awards[1]]["is_coach_card_shop"] = 1;
                                }
                                $viewRewards[$awards[0]][$awards[1]]["free_num"] = 0;
                                $viewRewards[$awards[0]][$awards[1]]["max_num"] = 0;
                            }
                            $freeNum = $free > 0 ? $free * $awards[2] : 0;
                            $viewRewards[$awards[0]][$awards[1]]["free_num"] += $freeNum;
                            $viewRewards[$awards[0]][$awards[1]]["max_num"] += $max * $awards[2];
                            break;
                        case Constant_Param::ITEM_TYPE_CARD:
                            $viewRewards[$awards[0]][$awards[1]]['is_card'] = 1;
                            $viewRewards[$awards[0]][$awards[1]]['refer_id'] = $awards[1];
                            break;
                        case Constant_Param::ITEM_TYPE_COACH_CARD:
                            $viewRewards[$awards[0]][$awards[1]]['is_coach_card'] = 1;
                            $viewRewards[$awards[0]][$awards[1]]['refer_id'] = $awards[1];
                            break;
                    }
                    $viewRewards[$awards[0]][$awards[1]]['award_num'] += (int)$awards[2];
                    break;
                case Constant_Param::AWARD_TYPE_CARD:
                case Constant_Param::AWARD_TYPE_COACH_CARD:
                    if(!isset($viewRewards[$awards[0]][$awards[1]])) {
                        $viewRewards[$awards[0]][$awards[1]] = array(
                            'award_type' => $awards[0],
                            'award_info' => [
                                'refer_id' => $awards[1],
                            ],
                            'award_num' => 0,
                        );
                    }
                    $viewRewards[$awards[0]][$awards[1]]['award_num'] += (int)$awards[2];
                    break;
                case Constant_Param::AWARD_TYPE_COACH_BADGE:
                case Constant_Param::AWARD_TYPE_COACH_BADGE_PIECE:
                    if(!isset($viewRewards[$awards[0]][$awards[1]])) {
                        $viewRewards[$awards[0]][$awards[1]] = array(
                            'award_type' => $awards[0],
                            'award_info' => [
                                'refer_id' => $awards[1],
                            ],
                            'award_num' => 0,
                        );
                    }
                    $viewRewards[$awards[0]][$awards[1]]['award_num'] += (int)$awards[2];
                    break;
                default:
                    if(!isset($viewRewards[$awards[0]])) {
                        $viewRewards[$awards[0]]['award_info'] = Static_Data::getResourceDes($awards[0]);
                        $viewRewards[$awards[0]]['award_num'] = 0;
                        $viewRewards[$awards[0]]['award_type'] = $awards[0];
                    }
                    $viewRewards[$awards[0]]['award_num'] += (int)$awards[2];
                    break;
            }
        }

    }

    $items = array();
    if(!empty($viewRewards[Constant_Param::AWARD_TYPE_ITEM])) {
        $items = $viewRewards[Constant_Param::AWARD_TYPE_ITEM];
        unset($viewRewards[Constant_Param::AWARD_TYPE_ITEM]);
    }

    return array_merge(array_values($viewRewards), $items);
}

/**
 * 最后一位数字 向下取整
 * @param $ability
 * @return mixed
 */
function tt_round_ability($ability){
    $num1 = str_split($ability);
    $lastNumber = $num1[count($num1) - 1];
    $ability = $ability - $lastNumber;
    return $ability;
}

/**
 * 过滤表情符号
 * @param $str
 * @return mixed
 */
function filter_emoji($str) {
    $regex = '/(\\\u[ed][0-9a-f]{3})/i';
    $str = json_encode($str);
    $str = preg_replace($regex, '', $str);
    return json_decode($str);
}


/**
 * 转换成https
 * @param $url
 */
function tt_to_https(&$url) {
    if($url) {
        $url = preg_replace('/^http:/i', 'https:', $url, 1);
    }
}

/**
 * 判断当前房间是否是滚盘房
 * @param $roomType
 * @return bool
 */
function tt_is_rolling_room($roomType){
    $result = false;
    if($roomType == 13){
        $result = true;
    }
    return $result;
}

/**
 * @desc 范特西房间是否进入直播时间
 * @param $room
 * @param $time
 * @return bool
 * @throws Exception
 */
function tt_is_room_live_time($room , $time){
    $isLiveTime = $time >= $room['stake_end_time'];
    //滚盘房
    if(!$isLiveTime && tt_is_rolling_room($room['type'])){
        if(!isset($room['match_ids'])){
            $room = Static_CrossData::getFantasyRoomInfo($room['id']);
        }

        $currMatchId = min($room['match_ids']);
        $match = Static_CrossData::getFantasyMatchInfo($currMatchId);
        if($match['period'] > $room['period']){
            $isLiveTime = true;
        }else if($match['period'] == $room['period']){
            if($match['remain_minute'] <= $room['remain_minute']){
                $isLiveTime = true;
            }
        }
    }
    return $isLiveTime;
}

/**
 * 获取比赛列表房间积分
 * ID↑ > 时间↑ > type(新手→活动→五人→八人→名人→卡战）↑ > 门票数量↓ > 房间最大可下注数量↓
 * @param int $time 下注截止时间
 * @param int $sort 排序
 * @param int $roomType 房间类型
 * @param int $ticketNum 门票数量
 * @param int $maxStakeNum 最大下注数量
 * @param bool $isFinish 是否结束
 * @param bool $isFull 是否满房
 * @return string
 */
function tt_room_add_score($time, $sort, $roomType, $ticketNum, $maxStakeNum, $isFinish = false, $isFull = false) {
    $maxStakes = array(
        50 => 1,
        100 => 3,
        250 => 6,
        500 => 11,
        1000 => 23,
        2000 => 25,
        5000 => 31,
    );

    $tickets = array(
        10 => 12,
        50 => 14,
        100 => 20,
        500 => 25,
        1000 => 30,
        2000 => 35,
        3000 => 40,
        4000 => 45,
        5000 => 50,
        6000 => 55,
        7000 => 60,
        8000 => 65,
        9000 => 70,
        10000 => 75,
    );

    $roomTypes = array(
        1 => 5,
        9 => 10,
        6 => 15,
        2 => 20,
        10 => 25,
    );

    if(isset($roomTypes[$roomType])) {
        $roomTypeSort = $roomTypes[$roomType];
    }
    else {
        $roomTypeSort = 99;
    }

    $beginTime = 1703692800;
    if($isFinish) {
        $int = (int)(($time - $beginTime) / 60) .''. (999-$sort);
    }
    else {
        if($isFull) {
            $sort = 899;
        }
        $int = (100+$sort).''.sprintf("%06d", (int)(($time - $beginTime) / 60));
    }

    $stake = isset($maxStakes[$maxStakeNum]) ? $maxStakes[$maxStakeNum] : 0;
    $ticket = isset($tickets[$ticketNum]) ? $tickets[$ticketNum] : 0;

    return $int.'.'.sprintf("%02d", $roomTypeSort).(999 - sprintf("%03d", $ticket)).(999 - sprintf("%03d", $stake));
}

/**
 * 判断当前房间是否是机器人房间
 * @param $roomType
 * @return bool
 */
function tt_is_robot_room($roomType){
    $result = false;
    if($roomType == 11){
        $result = true;
    }
    return $result;
}

/**
 * @desc 房间比赛开始时间
 * @param $matchIds
 * @return mixed
 * @throws Exception
 */
function tt_room_match_start_time($matchIds){
    $minMatchId = min($matchIds);
    $match = Static_CrossData::getFantasyMatchInfo($minMatchId);
    return $match['start_time'];
}

/**
 * 生成信息数据中与原数组值不一样的元素
 * 用于更新需要更新的数据
 * @param $newAry
 * @param $oldAry
 * @return array array("old"=>array(), "new"=>array());
 */
function buildDiffArray($newAry, $oldAry) {
    $result = array("old"=>array(), "new"=>array());
    foreach($newAry as $k => $v) {
        // 字段映射处理
        if (!isset($oldAry[$k])) {
            $result["new"][$k] = $v;
        }
        else if ($oldAry[$k] != $v) {
            $result["new"][$k] = $v;
            $result["old"][$k] = $oldAry[$k];
        }
    }
    return $result;
}

/**
 * 计算nba球员salary
 * 上赛季不为空
 *            本赛季不为空  本赛季出场次数小于等于20 (本赛季*60 + 上赛季*40) / 100 * 1.1
 *            本赛季不为空  本赛季出场次数大于20 (近5场*60 + 本*30 + 上*10) / 100 * 1.1
 *            本赛季为空    上 * 1.1
 * 上赛季为空
 *            本赛季不为空  (近5场*70 + 本*30) / 100 * 1.1
 * 增加限制，每日工资幅度不超过10元；
 * 算上偏移值等各种因素，工资也不能超出10~60元的范围；
 * 注意，对于正常球员有今天比赛记录的球员才计算工资
 * @param int $lastScore 上赛季积分
 * @param int $score 本赛季积分
 * @param int $recentScore 最近十场积分
 * @param int $offset 偏移值
 * @param int $lastSalary 上次工资 (工资 + 偏移)
 * @param bool $inCount 是上场足够20次0否1是
 * @param float $rate 比率
 * @param int $min 保底值
 * @param int $max 封顶值
 * @return int
 */
function tt_count_salary($lastScore, $score, $recentScore, $offset, $lastSalary, $inCount,
                         $rate = 1.2, $min = 10, $max = 60, $ignore = false) {
    $lr = 0; // 上赛季
    $rr = 0; // 最近10场比率
    $sr = 0; // 本赛季
    if ($lastScore > 0) {
        if ($score > 0) {
            if (!$inCount) { // 上赛季不为空 本赛季出场次数小于等于20
                $sr = 60;
                $lr = 40;
            }
            else { // 上赛季不为空 本赛季出场次数大于20
                $lr = 10;
                $rr = 60;
                $sr = 30;
            }
        }
        else { // 上赛季不为空 本赛季为空
            $lr = 100;
        }
    }
    else if ($score > 0) { // 上赛季为空 本赛季不为空
        $rr = 70;
        $sr = 30;
    }

    $salary = (int) (($lastScore * $lr + $score * $sr + $recentScore * $rr) * $rate * 0.01); // +偏移
    $result = $salary + $offset;
    // 涨幅上下限
    if(!$ignore){
        $limit = $result - $lastSalary;
        if ($limit > 10) {
            $limit = 10;
        }
        elseif ($limit < -10) {
            $limit = -10;
        }
        $result = $lastSalary + $limit; // 总价格
    }

    // 工资区间
    if ($result < $min) {
        $result = $min - $offset;
    }
    else if ($result > $max) {
        $result = $max - $offset;
    }
    else {
        $result = $result - $offset;
    }
    return $result;
}

/**
 * 格式化数字
 * 保留小数点后几位数字
 * @param $num
 * @param int $count_after_dot
 * @return string
 */
function tt_format_number($num, $count_after_dot = 2) {
    $count_after_dot = (int)$count_after_dot;
    $pow = pow(10, $count_after_dot);
    $tmp = $num * $pow;
    $tmp = floor($tmp)/$pow;
    $format = sprintf('%%.%df', (int)$count_after_dot);
    $result = sprintf($format,  (float)$tmp);
    return $result;
}

/**
 * 获取比赛积分
 * @param $score
 * @return float
 */
function tt_get_match_score($score , $floatVal = false) {
    if(empty($score)) {
        $score = 0;
    }
    $score = number_format($score, 1, '.', '');
    if($floatVal){
        $score = floatval($score);
    }
    return $score;
}

/**
 * 获取NBA比赛剩余时间
 * @param $period
 * @param $remain_minute
 * @param $remain_second
 * @return int
 */
function tt_get_nba_left_seconds($period, $remain_minute, $remain_second) {
    //秒数
    $leftSeconds = $remain_minute * 60 + $remain_second;
    if($period > 0 && $period <= 4) {
        $leftSeconds += ((4 - $period) * 12 * 60);
    }
    return $leftSeconds;
}

/**
 * 判断该名次是否进入奖区
 * @param $roomType
 * @param $currRank
 * @param $doorRank
 * @return bool
 */
function tt_in_reward_zone($roomType ,$currRank ,$doorRank){
    $inReward = false;
    /*if(tt_is_famous_room($roomType)){
        if($currRank && $currRank < $doorRank){
            $inReward = true;
        }
    }else{
        if($currRank && $currRank <= $doorRank){
            $inReward = true;
        }
    }*/

    if($currRank && $currRank <= $doorRank){
        $inReward = true;
    }
    return $inReward;
}

/**
 * 展示全部奖励
 * @param $viewTotalRewards
 * @param $rewardInfo
 * @param int $multiple
 */
function tt_view_total_reward(&$viewTotalRewards, $rewardInfo, $multiple = 1) {
    $rewardInfo = $rewardInfo ? json_decode($rewardInfo, true) : array();
    if($rewardInfo) {
        $rewards = $rewardInfo['total'];
        foreach($rewards as $type => $sundry) {
            if (isset(Constant_HashMap::$resourceDes[$type])) {
                $key = $type.'|0';
                if (isset($viewTotalRewards[$key])) {
                    $viewTotalRewards[$key]['award_num'] += $sundry * $multiple;
                } else {
                    $viewTotalRewards[$key] = tt_get_view_reward([$type, 0, $sundry], $multiple);
                }
            } else {
                foreach ($sundry as $itemId => $itemNum) {
                    $key = $type.'|'.$itemId;
                    if (isset($viewTotalRewards[$key])) {
                        $viewTotalRewards[$key]['award_num'] += $itemNum * $multiple;
                    } else {
                        $viewTotalRewards[$key] = tt_get_view_reward([$type, $itemId, $itemNum], $multiple);
                    }
                }
            }
        }
    }
}


/**
 * 展示第一个奖励
 * @param $viewReward
 * @param $rewardInfo
 * @param int $multiple
 */
function tt_view_first_reward(&$viewReward, $rewardInfo, $multiple = 1) {
    $rewardInfo = $rewardInfo ? json_decode($rewardInfo, true) : array();
    if($rewardInfo) {
        $reward = $rewardInfo['first'];
        if (empty($viewReward)) {
            $viewReward = [tt_get_view_reward($reward, $multiple)];
        } else {
            foreach ($viewReward as &$value) {
                if ($value['award_type'] == $reward[0] && $value['award_type_id'] == $reward[1]) {
                    $value['award_num'] += $reward[2] * $multiple;
                }
            }
        }
    }
}

/**
 * @desc 指定区服房间
 * @param $serverId
 * @param $forceSource
 * @return int
 * @throws Exception
 */
function tt_is_force_source_room($serverId, $forceSource){
    $forceSourceShowRoom = 0;

    if (empty($forceSource)){
        return $forceSourceShowRoom;
    }

    $groupIds = explode(',', $forceSource);
    foreach ($groupIds as $groupId){
        $staticServerGroupInfo = Static_Data::getServerGroupInfo($groupId);
        if (!empty($staticServerGroupInfo['server_ids'])){
            $serverIdArr = json_decode($staticServerGroupInfo['server_ids'], true);
            if(in_array($serverId, $serverIdArr)) {
                $forceSourceShowRoom = 1;
                break;
            }
        }
    }

    return $forceSourceShowRoom;
}

/**
 * @desc 通过服务器组获取大区id
 * @param $serverGroups
 * @return array
 * @throws Exception
 */
function tt_get_server_pid_by_group($serverGroups){
    $serverParentIdArr = array();
    if (empty($serverGroups)){
        return $serverParentIdArr;
    }

    $groupIds = explode(',', $serverGroups);
    foreach ($groupIds as $groupId){
        $staticServerGroupInfo = Static_Data::getServerGroupInfo($groupId);
        if (!empty($staticServerGroupInfo['server_ids'])){
            $serverIdArr = json_decode($staticServerGroupInfo['server_ids'], true);
            foreach ($serverIdArr as $serverId){
                $staticServerInfo = Static_Data::getServerInfo($serverId);
                if (!empty($staticServerInfo['pid'])){
                    $serverParentIdArr[$staticServerInfo['pid']] = $staticServerInfo['pid'];
                }
            }
        }
    }

    if (!empty($serverParentIdArr)){
        $serverParentIdArr = array_keys($serverParentIdArr);
    }

    return $serverParentIdArr;
}

function tt_server_player($serverId, $playerId){
    return $serverId.':'.$playerId;
}

/**
 * 获取赛事分享码
 * @param $matchId
 * @param $playerId
 * @return int
 */
function  tt_get_share_unique_code($matchId, $playerId){
    $key = '9n6wy4ect32u7kvr8s1zfqmagbxp5dhj';//abcdefghjkmnpqrstuvwxyz123456789
    // 多少进制
    $num = strlen( $key);
    $shareId = intval(sprintf("%010d", $matchId) . sprintf("%08d", $playerId));
    $code = ''; // 邀请码
    while ($shareId > 0) { // 转进制
        $mod = $shareId % $num; // 求模
        $shareId = ($shareId - $mod) / $num;
        $code = $key[$mod] . $code;
    }
    $code = str_pad($code, 4, '0', STR_PAD_LEFT); // 不足用0补充
    return $code;
}

// 邀请码获取分享比赛id用户id
function tt_get_shareid_by_code($code){
    $key = '9n6wy4ect32u7kvr8s1zfqmagbxp5dhj';
    // 多少进制
    $num = strlen( $key);
    if (strrpos($code, '0') !== false)
        $code = substr($code, strrpos($code, '0') + 1);
    $len = strlen($code);
    $code = strrev($code);
    $shareId = 0;
    for ($i = 0; $i < $len; $i++){
        $shareId += strpos($key, $code[$i]) * pow($num, $i);
    }
    $matchId = substr($shareId, 0, strlen($shareId) - 8);
    //后八位是玩家id
    $playerId = substr($shareId, -8);
    return array(intval($matchId), intval($playerId));
}

/**
 * 获取奖励数量
 * @param $num
 * @return float|int
 */
function tt_get_reward_num($num) {
    if($num) {
        if($num < 1) {
            $num = 1;
        }
        $num = (int)$num;
    }
    return $num;
}


/**
 * @desc 奖励汇总([[100,4003,1,212],[100,102,10,212]]))合并 参考getRewardDetailInfo中的awards
 * @param $rewards
 * @param $rewardList
 * @param $multiple
 */
function tt_reward_to_gather($rewards, &$rewardList, $multiple = 1) {
    if (!empty($rewards)){
        foreach ($rewards as $rewardRow){
            $rewardRow[2] *= $multiple;
            $rewardList[] = $rewardRow;
        }
    }
}

/**
 * [tt_reward_to_count_gather 多数据合并，同类型数量累计]
 * @param $rewards
 * @param $rewardList
 * @Time: 2026/5/21   20:24
 */
function tt_reward_to_count_gather($rewards, &$rewardList, $multiple = 1) {
    if (!empty($rewards)){
        foreach ($rewards as $reward){
            list($itemType, $itemId, $num) = $reward;
            $found = false;
            foreach ($rewardList as &$existing) {
                if ($existing[0] == $itemType && $existing[1] == $itemId) {
                    $existing[2] += $num;
                    $existing[2] *= $multiple;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $rewardList[] = $reward;
            }
        }
    }
}


/**
 * 字符串转二维数组
 * @param $str
 * @param $delimiter
 * @param $subDelimiter
 * @return array
 */
function tt_explode_to_array2($str, $delimiter, $subDelimiter) {
    $result = array();
    $array = explode($delimiter, $str);
    foreach($array as $key => $value) {
        $result[$key] = explode($subDelimiter, $value);
    }
    return $result;
}

//奖励合并
function tt_reward_to_gather_merge($rewards, &$rewardList, $multiple = 1) {
    if (!empty($rewards)){
        foreach ($rewards as $rewardRow){
            $str = tt_create_rkey(array($rewardRow[0] , $rewardRow[1]));
            $rewardRow[2] *= $multiple;
            if(!isset($rewardList[$str])){
                $rewardList[$str] = $rewardRow;
            }else{
                $rewardList[$str][2] += $rewardRow[2];
            }
        }
    }
}

/**
 * 蛇形分组
 * @param $groupNum
 * @return array
 */
function tt_build_snake_group_list($groupNum){
    $groupList = array();
    $molNum = $groupNum *2;
    for ($i=0 ; $i< $molNum ; $i++){
        $pos = $i % $molNum;
        if($pos == 0 || $pos == 1){
            $pos = 1;
        }else if ($pos > $groupNum){
            $pos = $molNum +1 - $pos;
        }
        $groupList[$i] = $pos;
    }
    return $groupList;
}
