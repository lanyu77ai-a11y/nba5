<?php
/**
 * NBA2改版 达人冲刺活动
 * 达人冲刺活动核心逻辑
 * 新版数据结构：单一消耗类型（sub_type决定），进度节点来自 activity_achievement_progress 表
 */
class Model_User_ActivitySprint extends Model_User_Activity {

  
    public function __construct(){
        parent::__construct();
    }


    
    /**
     * 获取达人冲刺活动首页
     * @param int $activityId 活动ID
     * @return array 活动首页数据
     */
    public function getActivitySprintIndex($activityId){
        // 取活动
        $type = Constant_Param::ACTIVITY_TYPE_SPRINT;
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, $type);
        $args = json_decode($activityInfo['arg'] ?? '', true);
        $rankActivityId = !empty($args['rank_activity_id']) ? (int)$args['rank_activity_id'] : 0;


        //取进度
        $activityIds = Static_Data::getActivityDetailList($rankActivityId);
        if(empty($activityIds)){
            E(Constant_Status::PARAM_ERROR);
        }
        $activityDetailRow = current($activityIds);
        $activityDetailId = $activityDetailRow['id'];
        $activityDetailRow = Static_Data::getActivityDetailInfo($activityDetailId);
        $playerActivity = Redis('ActivityResourceScore')->getPlayerActivityResScore($this->uid, $activityDetailRow['activity_id'], $activityDetailRow['batch_no'], array('amount_list', 'score', 'achievement_reward'));

        $playerNum = (int)($playerActivity['amount_list'][$activityDetailId] ?? 0);


        $detailMap = Static_Data::activityAchievementProgressList($activityId);
        //ksort($detailMap);
        
        $progressList = array();
        $hasRed = 0;
        $unFinishProgress = 0;
        $totalRound = count($detailMap);
        
        // 读取玩家已领取记录
        $progressRewards = array();
        if (!empty($playerActivity['achievement_reward'])) {
            $raw = $playerActivity['achievement_reward'];
            if (is_string($raw)) {
                // 优先 JSON 解码，失败则尝试 PHP unserialize
                $decoded = json_decode($raw, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $raw = $decoded;
                } else {
                    $unserialized = @unserialize($raw);
                    if (is_array($unserialized)) {
                        $raw = $unserialized;
                    }
                }
            }
            if (is_array($raw)) {
                $progressRewards = $raw;
            }
        }
        foreach ($detailMap as $progress => $ids) {
            // 按 sort 升序排列当轮节点
            $roundItems = array();
            foreach ($ids as $id) {
                $detailInfo = (array)Static_Data::activityAchievementProgressById($id);
                if (empty($detailInfo['state'])) {
                    continue;
                }
                
                $detailTitle = !empty($detailInfo['title']) ? $detailInfo['title'] : '进度奖励';
                $currentNum = $playerNum; // 使用主进度
                
                $roundItems[(int)$detailInfo['sort']] = array(
                    'id' => (int)$id,
                    'activity_id' => (int)$activityId,
                    'progress' => (int)$progress,
                    'need_num' => (int)($detailInfo['need_num'] ?? $detailInfo['cond_num'] ?? 0),
                    'current_num' => $currentNum,
                    'title' => $detailTitle,
                    'sort' => !empty($detailInfo['sort']) ? (int)$detailInfo['sort'] : 0,
                    '_detail' => $detailInfo,
                );
            }
            ksort($roundItems);
            
            $roundNodes = array();
            $roundAllReceived = true;
            foreach ($roundItems as $sort => $item) {
                if ((int)($item['_detail']['reward_detail_id'] ?? 0) == 0) {
                    continue;
                }
                $detailInfo = $item['_detail'];
                $rewardTime = !empty($progressRewards[$item['id']]) ? (int)$progressRewards[$item['id']] : 0;
                $rewardDetail = Static_Data::getRewardDetailInfo($detailInfo['reward_detail_id']);
                $rewardList = !empty($rewardDetail['awards']) ? tt_get_view_rewards($rewardDetail['awards']) : array();
                
                $canReceive = 0;
                if ($item['current_num'] >= $item['need_num']) {
                    $canReceive = $rewardTime ? 2 : 1;
                }
                if ($canReceive == 1) {
                    $hasRed = 1;
                }
                
                if (!$rewardTime) {
                    $roundAllReceived = false;
                }
                $rewardState = $canReceive ? $canReceive : 0; // 0未达成/不可领，1可领，2已领
                $roundNodes[] = array(
                    'id' => $item['id'],
                    'activity_id' => $item['activity_id'],
                    'need_num' => $item['need_num'],
                    'target_num' => $item['need_num'],
                    'current_num' => $item['current_num'],
                    'title' => $item['title'],
                    'reward_list' => $rewardList,
                    'reward_time' => $rewardTime,
                    'can_receive' => $canReceive,
                    'score' => !empty($detailInfo['score']) ? (int)$detailInfo['score'] : 0,
                    'link_url' => $detailInfo['link_url'] ?? '',
                    'player_info' => array(
                        'state' => $item['current_num'] >= $item['need_num'] ? 1 : 0,
                        'reward_state' => $rewardState,
                        'reward_time' => $rewardTime,
                        'reward_times' => $rewardTime ? 1 : 0,
                        'max_reward_times' => 0,
                        'types' => array(array(
                            'type' => (int)($detailInfo['cond_type'] ?? 0),
                            'min' => $item['need_num'],
                            'value' => $item['current_num'],
                            'loop' => 0,
                        )),
                    ),
                );
            }
            
            if (!empty($roundNodes) && !$roundAllReceived && !$unFinishProgress) {
                $unFinishProgress = $progress;
            }
            $progressList[$progress] = array_values($roundNodes);
        }
        
        ksort($progressList);
        
        // 当前轮次
        $currentRound = !empty($unFinishProgress) ? $unFinishProgress : $totalRound;
        $playerProgress = !empty($unFinishProgress) ? $unFinishProgress - 1 : $totalRound - 1;

        // player_num: 当前的完成数量（已完成的任务进度数量）
        $completedCount = 0;
        foreach ($progressList as $floorData) {
            foreach ($floorData as $progressItem) {
                if(!empty($progressItem['reward_time'])) {
                    $completedCount++;
                }
            }
        }
        
        // 与 chequerIndex 对齐：detail_flag=activity_detail 任务可领，progress_flag=achievement_progress 档位可领；has_red 同 progress_flag 兼容旧版
        $activityGroup = 0;
        $detailFlag = $this->getActivityFlag($activityId, $activityGroup, 0);

        $result = array(
            'activity' => $activityInfo,
            'rank_activity_id' => $activityInfo['id'],
            'has_red' => $hasRed,
            'detail_flag' => $detailFlag,
            'progress_flag' => $hasRed,
            'list' => array_values($progressList),
            'player_num' => $playerNum, // 当前的完成数量
            'player_progress' => $playerProgress,
            'current_round' => $currentRound,
            'total_round' => $totalRound,
        );
        
        // 添加礼包信息
        M('User_Activity')->getGiftTimeLimitArg($activityInfo, $result);
        
        return $result;
    }

    /**
     * 领取冲刺进度奖励
     * @param int $activityId 活动ID
     * @param int $progressId 进度节点ID (activity_achievement_progress.id)
     * @return array
     * @throws Exception
     */
    public function receiveSprintProgressReward($activityId, $progressId) {
        // 1. 验证活动
        $type = Constant_Param::ACTIVITY_TYPE_SPRINT;
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, $type);
        $args = json_decode($activityInfo['arg'] ?? '', true);
        // 2. 获取 rank_activity_id（用于进度节点校验）
        $rankActivityId = !empty($args['rank_activity_id']) ? (int)$args['rank_activity_id'] : 0;
        
        // 3. 获取进度节点配置
        $progressInfo = Static_Data::activityAchievementProgressById($progressId);
        if (empty($progressInfo['state']) || ((int)$progressInfo['activity_id'] != $activityId && (int)$progressInfo['activity_id'] != $rankActivityId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        
        // 4. 与 getActivitySprintIndex 保持一致：从 rankActivityId 取 detail 读玩家积分进度
        $activityIds = Static_Data::getActivityDetailList($rankActivityId);
        if (empty($activityIds)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $activityDetailRow = current($activityIds);
        $activityDetailRow = Static_Data::getActivityDetailInfo($activityDetailRow['id']);
        
        $playerActivity = Redis('ActivityResourceScore')->getPlayerActivityResScore(
            $this->uid,
            $activityDetailRow['activity_id'],
            $activityDetailRow['batch_no'],
            array('amount_list', 'score', 'achievement_reward')
        );
        $playerNum = (int)($playerActivity['amount_list'][$activityDetailRow['id']] ?? 0);

        // achievement_reward 已由 getPlayerActivityResScore 自动 json_decode
        $progressRewards = !empty($playerActivity['achievement_reward']) && is_array($playerActivity['achievement_reward'])
            ? $playerActivity['achievement_reward']
            : array();
        
        // 5. 检查是否已领取
        if (!empty($progressRewards[$progressId])) {
            E(Constant_Status::ACTIVITY_REWARD_RECEIVED);
        }
        
        // 6. 检查是否满足领取条件
        $needNum = (int)($progressInfo['need_num'] ?? $progressInfo['cond_num'] ?? 0);
        if ($playerNum < $needNum) {
            E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
        }
        
        // 7. 发放奖励
        $rewardDetailId = (int)($progressInfo['reward_detail_id'] ?? 0);
        if (empty($rewardDetailId)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        
        $rewardDetail = Static_Data::getRewardDetailInfo($rewardDetailId);
        if (empty($rewardDetail['awards'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        
        $exchange = array();
        tt_reward_to_exchange($rewardDetail['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);
        
        // 8. 更新 Redis 记录（与 getActivitySprintIndex 读取侧保持一致）
        $progressRewards[$progressId] = tt_time();
        $expireTime = $activityInfo['reward_end_time'] + 86400 * 7;
        Redis('ActivityResourceScore')->setPlayerActivityResScore(
            $this->uid,
            $activityDetailRow['activity_id'],
            $activityDetailRow['batch_no'],
            array('achievement_reward' => json_encode($progressRewards)),
            $expireTime
        );
        
        // 清理活动红点
        M('User_Activity')->triggerFlag($activityInfo['type'], $activityInfo['id'], $activityInfo['pid'], $activityInfo['group']);
        
        return array(
            'exchange' => $exchangeResult,
        );
    }
    
    /**
     * 达人冲刺活动红点
     */
    public function flagActivitySprint($activityId) {
        $type = Constant_Param::ACTIVITY_TYPE_SPRINT;
        $activityInfo = M('User_Activity')->checkValidActivity($activityId, $type);
        if (empty($activityInfo)) {
            return 0;
        }
        $args = json_decode($activityInfo['arg'] ?? '', true);
        $rankActivityId = !empty($args['rank_activity_id']) ? (int)$args['rank_activity_id'] : 0;

        $activityGroup = 0;
        $detailFlag = $this->getActivityFlag($activityId, $activityGroup, 0);
        
        // 读取进度节点，判断是否有可领取的奖励
        $detailMap = Static_Data::activityAchievementProgressList($activityId);
        if (empty($detailMap)) {
            return $detailFlag ? 1 : 0;
        }
        
        // 与 getActivitySprintIndex 保持一致：从 rankActivityId 取 detail 读玩家积分进度
        $activityIds = Static_Data::getActivityDetailList($rankActivityId);
        if (empty($activityIds)) {
            return $detailFlag ? 1 : 0;
        }
        $activityDetailRow = current($activityIds);
        $activityDetailRow = Static_Data::getActivityDetailInfo($activityDetailRow['id']);
        
        $playerActivity = Redis('ActivityResourceScore')->getPlayerActivityResScore(
            $this->uid,
            $activityDetailRow['activity_id'],
            $activityDetailRow['batch_no'],
            array('amount_list', 'score', 'achievement_reward')
        );
        $playerNum = (int)($playerActivity['amount_list'][$activityDetailRow['id']] ?? 0);

        $progressRewards = array();
        if (!empty($playerActivity['achievement_reward'])) {
            $raw = $playerActivity['achievement_reward'];
            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $raw = $decoded;
                } else {
                    $unserialized = @unserialize($raw);
                    if (is_array($unserialized)) {
                        $raw = $unserialized;
                    }
                }
            }
            if (is_array($raw)) {
                $progressRewards = $raw;
            }
        }
        
        // 遍历所有进度节点，判断是否有可领取的
        $hasRed = 0;
        foreach ($detailMap as $progress => $ids) {
            foreach ($ids as $id) {
                $detailInfo = (array)Static_Data::activityAchievementProgressById($id);
                if (empty($detailInfo['state']) || (int)($detailInfo['reward_detail_id'] ?? 0) == 0) continue;
                $needNum = (int)($detailInfo['need_num'] ?? $detailInfo['cond_num'] ?? 0);
                $rewardTime = !empty($progressRewards[$id]) ? (int)$progressRewards[$id] : 0;
                if ($playerNum >= $needNum && !$rewardTime) {
                    $hasRed = 1;
                    break 2;
                }
            }
        }
        
        return ($hasRed || $detailFlag) ? 1 : 0;
    }

}
