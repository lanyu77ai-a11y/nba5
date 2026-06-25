<?php

/**
 * 新版征程 Journey
 */
class Model_User_Journey extends Model_User_Base
{

    /** @var Model_Redis_Journey $redis */
    private $redis;

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('Journey');
    }

    // ==================== 征程主界面 ====================

    /**
     * 征程主界面
     * @return array
     * @throws Exception
     */
    public function getJourneyList()
    {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $playerJourney = $this->redis->getPlayerJourney($this->uid, ['last_level_id', 'last_chapter_id']);
        $lastLevelId = (int)$playerJourney['last_level_id'];

        $chapterList = Static_Data::getJourneyChapterList();
        $chapterResult = [];
        $currentChapterId = 0;
        $currentLevelId = 0;

        foreach ($chapterList as $chapterRow) {
            $levelList = Static_Data::getJourneyLevelList($chapterRow['id']);
            $minLevelId = (int)current($levelList)['id'];
            $maxLevelId = (int)end($levelList)['id'];

            $isUnlock = 0;
            if (empty($chapterRow['unlock_need_level_id'])) {
                $isUnlock = 1;
            } elseif ($lastLevelId >= (int)$chapterRow['unlock_need_level_id']) {
                $isUnlock = 1;
            }

            if ($isUnlock && empty($currentChapterId)) {
                $currentChapterId = (int)$chapterRow['id'];
            }

            $chapterResult[] = [
                'chapter_id'    => (int)$chapterRow['id'],
                'chapter_name'  => $chapterRow['chapter_name'],
                'chapter_type'  => (int)$chapterRow['chapter_type'],
                'chapter_num'   => (int)$chapterRow['chapter_num'],
                'is_unlock'     => $isUnlock,
                'min_level_id'  => $minLevelId,
                'max_level_id'  => $maxLevelId,
            ];
        }

        if ($lastLevelId > 0) {
            $currentLevelId = $lastLevelId + 1;
        } else {
            $firstChapter = current($chapterList);
            var_dump($firstChapter);exit;
            $levelList = Static_Data::getJourneyLevelList($firstChapter['id']);
            $firstLevel = current($levelList);
            $currentLevelId = (int)$firstLevel['id'];
        }

        $journeyParam = Static_Data::getJourneyParam();
        $energyType = !empty($journeyParam['energy_type'])
            ? (int)$journeyParam['energy_type'] : Constant_Param::RESOURCE_TYPE_STAGE_TRAIN_ENERGY;
        $energy = M('User_Player')->getResources($this->uid, $energyType);

        return [
            'chapter_list'       => $chapterResult,
            'current_chapter_id' => $currentChapterId,
            'current_level_id'   => $currentLevelId,
            'energy'             => (int)$energy,
        ];
    }

    // ==================== 关卡详情 ====================

    /**
     * 关卡详情
     * @param $levelId
     * @return array
     * @throws Exception
     */
    public function getLevelInfo($levelId)
    {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $levelRow = Static_Data::getJourneyLevelInfo($levelId);
        if (empty($levelRow['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerJourney = $this->redis->getPlayerJourney($this->uid, ['last_level_id']);
        $lastLevelId = (int)$playerJourney['last_level_id'];

        $isPassed = ($levelId <= $lastLevelId) ? 1 : 0;
        $isLock = ($levelId == $lastLevelId + 1) ? 1 : 0;
        if ($lastLevelId == 0 && $levelId == 1) {
            $isLock = 1;
        }

        $lineupModel = M('User_Lineup');
        $npcLineupInfo = $lineupModel->getNPCLineup(
            (int)$levelRow['npc_id'],
            [],
            (int)$levelRow['npc_float_attr_num']
        );

        $rewardInfo = [];
        if (!empty($levelRow['reward_detail_id'])) {
            $rewardRow = Static_Data::getRewardDetailInfo($levelRow['reward_detail_id']);
            if (!empty($rewardRow['awards'])) {
                $rewardInfo = tt_get_view_rewards($rewardRow['awards']);
            }
        }

        $journeyParam = Static_Data::getJourneyParam();
        $consumption = [];
        if (!empty($journeyParam['energy_type']) && !empty($journeyParam['energy_num'])) {
            $consumption[] = [
                'type' => (int)$journeyParam['energy_type'],
                'num'  => (int)$journeyParam['energy_num'],
            ];
        }

        return [
            'level_id'    => (int)$levelId,
            'chapter_id'  => (int)$levelRow['chapter_id'],
            'level_num'   => (int)$levelRow['level_num'],
            'npc_info'    => [
                'npc_lineup_info'  => $npcLineupInfo,
                'recommended_power' => (int)($npcLineupInfo['ability'] ?? 0),
            ],
            'reward_info'  => $rewardInfo,
            'consumption'  => $consumption,
            'is_passed'    => $isPassed,
            'is_lock'      => $isLock,
        ];
    }

    // ==================== 挑战关卡 ====================

    /**
     * 挑战关卡
     * @param $levelId
     * @return array
     * @throws Exception
     */
    public function levelFight($levelId)
    {
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $levelRow = Static_Data::getJourneyLevelInfo($levelId);
        if (empty($levelRow['state'])) {
            E(Constant_Status::PARAM_ERROR);
        }

        $playerJourney = $this->redis->getPlayerJourney($this->uid, ['last_level_id', 'last_chapter_id']);
        $lastLevelId = (int)$playerJourney['last_level_id'];

        if ($levelId <= $lastLevelId) {
            E(Constant_Status::STAGE_HAS_FIGHT);
        }
        if ($levelId != $lastLevelId + 1 && $lastLevelId != 0) {
            E(Constant_Status::MUST_REFRESH);
        }
        if ($lastLevelId == 0 && $levelId != 1) {
            E(Constant_Status::MUST_REFRESH);
        }

        $journeyParam = Static_Data::getJourneyParam();
        $energyType = !empty($journeyParam['energy_type'])
            ? (int)$journeyParam['energy_type'] : Constant_Param::RESOURCE_TYPE_STAGE_TRAIN_ENERGY;
        $energyNum = !empty($journeyParam['energy_num']) ? (int)$journeyParam['energy_num'] : 10;

        $exchangeCost = [
            ['type' => $energyType, 'num' => -$energyNum],
        ];
        M('User_Player')->exchange($exchangeCost);

        $staticNpcInfo = Static_Data::getNpcInfo((int)$levelRow['npc_id']);
        if (empty($staticNpcInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $lineupInfo = M('User_Lineup')->checkLineup(Model_User_Lineup::LINEUP_TYPE_SEASON);
        $lineupId = $lineupInfo['lineup_id'];

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');

        $showHost = $fightModel->showNpcInfo(
            (int)$levelRow['npc_id'],
            (int)$staticNpcInfo['team_id'],
            ['float_attr_num' => (int)$levelRow['npc_float_attr_num']]
        );

        $showGuest = $fightModel->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);

        $fightResult = $fightModel->fight(
            Model_User_Fight::FIGHT_TYPE_STAGE,
            0,
            [0, (int)$levelRow['npc_id']],
            [$lineupId, 0],
            $showHost,
            $showGuest,
            false,
            0
        );

        if (!isset($fightResult['status']) || $fightResult['status'] != 1) {
            E(Constant_Status::FIGHT_FAIL);
        }

        $matchInfo = [
            'report_id'      => $fightResult['match_live']['report_id'],
            'host_score'     => $fightResult['match_live']['host_score'],
            'guest_score'    => $fightResult['match_live']['guest_score'],
            'host_ability'   => $fightResult['host_team']['show_team']['team_ability'],
            'guest_ability'  => $fightResult['guest_team']['show_team']['team_ability'],
            'host_player'    => $showHost,
            'guest_player'   => $showGuest,
        ];

        $isWin = ($fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score']) ? 1 : 0;
        $exchangeRes = [];
        $nowTime = tt_time();

        if ($isWin) {
            $firstPassReward = [];
            if (!empty($levelRow['reward_detail_id'])) {
                $rewardRow = Static_Data::getRewardDetailInfo($levelRow['reward_detail_id']);
                if (!empty($rewardRow['awards'])) {
                    tt_reward_to_exchange($rewardRow['awards'], $firstPassReward);
                }
            }

            $journeyData = [
                'last_level_id'   => $levelId,
                'last_chapter_id' => (int)$levelRow['chapter_id'],
                'update_time'     => $nowTime,
            ];
            $this->redis->setPlayerJourney($this->uid, $journeyData, $this->playerExpireTime);

            $this->redis->setLevelReward(
                $this->uid,
                $levelId,
                ['create_time' => $nowTime],
                $this->playerExpireTime
            );

            $exchangeRes = M('User_Player')->exchange($firstPassReward);

            M('User_Flag')->triggerFlag($this->uid, 'journey');
        }

        M('Common_Tracer')->trace(
            Model_Common_Tracer::STAGE_FIGHT,
            $this->uid,
            $levelId,
            0,
            [$isWin]
        );

        return [
            'is_win'     => $isWin,
            'exchange'   => $exchangeRes,
            'match_info' => $matchInfo,
        ];
    }

    // ==================== 红点 ====================

    /**
     * 红点（心跳触发）
     * @return array
     * @throws Exception
     */
    public function queueJourney()
    {
        $flagList = ['journey' => 0];

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            return $flagList;
        }

        $playerJourney = $this->redis->getPlayerJourney($this->uid, ['last_level_id']);
        $lastLevelId = (int)$playerJourney['last_level_id'];

        $nextLevelId = $lastLevelId + 1;
        $nextLevelInfo = Static_Data::getJourneyLevelInfo($nextLevelId);
        if (!empty($nextLevelInfo['state'])) {
            $flagList['journey'] = 1;
        } else {
            $chapterList = Static_Data::getJourneyChapterList();
            foreach ($chapterList as $chapterRow) {
                if (!empty($chapterRow['unlock_need_level_id'])
                    && $lastLevelId >= (int)$chapterRow['unlock_need_level_id']) {
                    $levelList = Static_Data::getJourneyLevelList($chapterRow['id']);
                    $firstLevel = current($levelList);
                    if (!empty($firstLevel['state'])
                        && $lastLevelId < (int)$firstLevel['id']) {
                        $flagList['journey'] = 1;
                        break;
                    }
                }
            }
        }

        Redis('Flag')->setPlayerFlag($this->uid, ['journey' => $flagList['journey']], $this->playerExpireTime);
        return $flagList;
    }

    /**
     * 更新红点（Flag队列回调）
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag($data = [])
    {
        $flagNum = 0;

        if (M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            $playerJourney = $this->redis->getPlayerJourney($this->uid, ['last_level_id']);
            $lastLevelId = (int)$playerJourney['last_level_id'];

            $nextLevelId = $lastLevelId + 1;
            $nextLevelInfo = Static_Data::getJourneyLevelInfo($nextLevelId);
            if (!empty($nextLevelInfo['state'])) {
                $flagNum = 1;
            } else {
                $chapterList = Static_Data::getJourneyChapterList();
                foreach ($chapterList as $chapterRow) {
                    if (!empty($chapterRow['unlock_need_level_id'])
                        && $lastLevelId >= (int)$chapterRow['unlock_need_level_id']) {
                        $levelList = Static_Data::getJourneyLevelList($chapterRow['id']);
                        $firstLevel = current($levelList);
                        if (!empty($firstLevel['state'])
                            && $lastLevelId < (int)$firstLevel['id']) {
                            $flagNum = 1;
                            break;
                        }
                    }
                }
            }
        }

        Redis('Flag')->setPlayerFlag($this->uid, ['journey' => $flagNum], $this->playerExpireTime);
        Redis()->commitMulti();

        return [
            'journey' => $flagNum,
        ];
    }

}
