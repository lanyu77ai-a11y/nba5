<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Stage.php
 * 摘    要: 关卡逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/6/7
 */

class Model_User_Stage extends Model_User_Base {

    /** @var Model_Redis_Stage $redis */
    private $redis;

    //静态数据
    public $staticConditionList = array();

    //静态-掉落数据
    public $staticStageDropList = array();

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Stage');
    }

    /**
     * @desc 登陆返回玩家技能信息
     * @return array
     */
    public function getLoginData(){
        $data = array('is_on_hook_hour' => 0);
        //挂机红点
        $currTime = tt_time();
        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        if (!empty($playerStageInfo['on_hook_period'])){
            //超过10分的挂机奖励未领取
            if ($currTime - $playerStageInfo['on_hook_period'] >= 3600){
                $data['is_on_hook_hour'] = 1;
            }
        }

        return $data;
    }

    /**
     * @desc 获取章节列表
     * @throws Exception
     * @return array
     */
    public function getChapterList(){

        //获取最大章节
        $chapterMax = Static_Data::getStageChapterMax();
        if(empty($chapterMax['id'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $chapterMaxId = $chapterMax['id'];

        $staticChapterList = Static_Data::getStageChapterList();
        $minChapter = current($staticChapterList);

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $playerStageInfo['last_chapter_id'] = !empty($playerStageInfo['last_chapter_id']) ? $playerStageInfo['last_chapter_id'] : 0;
        if (empty($playerStageInfo['curr_chapter_id'])){
            $playerStageInfo['curr_chapter_id'] = $minChapter['id'];
        }

        if ($playerStageInfo['last_chapter_id'] == $chapterMaxId){
            $playerStageInfo['curr_chapter_id'] = $chapterMaxId;
        }

        $chapterList = array();
        $staticChapterList = Static_Data::getStageChapterList();

        if (!empty($staticChapterList)){
            foreach ($staticChapterList as $staticChapterRow){
                $staticStageChapterInfo = Static_Data::getStageChapterInfo($staticChapterRow['id']);

                unset($staticStageChapterInfo['state']);

                $staticStageChapterInfo['chapter_status'] = 0;
                //已通关
                if ($playerStageInfo['curr_chapter_id'] > $staticChapterRow['id']){
                    $staticStageChapterInfo['chapter_status'] = 2;
                }elseif ($playerStageInfo['curr_chapter_id'] == $staticChapterRow['id']){
                    $staticStageChapterInfo['chapter_status'] = 1;

                    if ($playerStageInfo['last_chapter_id'] == $chapterMaxId){
                        //是否有奖励未领取
                        $returnTaskInfo = $this->getTaskList(1, 0, 0);
                        //奖励已领完
                        if (empty($returnTaskInfo) || $returnTaskInfo['reward_status'] != 1){
                            $staticStageChapterInfo['chapter_status'] = 2;
                        }
                    }
                }
                $chapterList[] = $staticStageChapterInfo;
            }
        }

        return array(
            'chapter_list'      => $chapterList,
            'player_stage_info' => array('curr_chapter_id' => $playerStageInfo['curr_chapter_id'])
        );
    }

    /**
     * @desc 获取章节信息
     * @param int $chapterId
     * @throws Exception
     * @return array
     */
    public function getChapterInfo($chapterId){
        $staticStageChapterInfo = Static_Data::getStageChapterInfo($chapterId);
        if (empty($staticStageChapterInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取配置信息
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);

        //上一章节掉落
        $prevDropRes = array();

        $prevChapterId = $chapterId - 1;
        if (!empty($prevChapterId)){
            $staticPrevStageChapterInfo = Static_Data::getStageChapterInfo($prevChapterId);
            if (!empty($staticPrevStageChapterInfo)){
                //获取最大关卡
                $prevStageMaxInfo = Static_Data::getStageMax($prevChapterId);
                //获取当前章节最大关卡信息
                $staticPrevStageInfo = Static_Data::getStageInfo($prevStageMaxInfo['id']);
                //上一章节掉落
                if (!empty($staticPrevStageInfo['drop_list'])){
                    $dropList = json_decode($staticPrevStageInfo['drop_list'], true);
                    if (!empty($dropList)){
                        foreach ($dropList as $dropId => $weight){
                            //获取关卡掉落信息
                            $dropInfo = Static_Data::getStageDropInfo($dropId);
                            if (!empty($dropInfo['reward_detail_id'])){
                                $reward =  Static_Data::getRewardDetailInfo($dropInfo['reward_detail_id']);
                                if(isset($reward['awards']) && $reward['awards']) {
                                    $rewardInfo = tt_get_view_rewards($reward['awards']);
                                    $prevDropRes[$dropId] = array('weight' => $weight, 'reward_info' => $rewardInfo);
                                }
                            }
                        }
                    }
                }
            }
        }

        //获取最大关卡
        $stageMaxInfo = Static_Data::getStageMax($chapterId);
        //获取当前章节最大关卡信息
        $staticStageInfo = Static_Data::getStageInfo($stageMaxInfo['id']);
        //当前章节固定挂机信息
        $regularRewardInfo = array();
        if (!empty($staticStageInfo['reward_detail_id'])){
            $reward =  Static_Data::getRewardDetailInfo($staticStageInfo['on_hook_reward_detail_id']);
            if(isset($reward['awards']) && $reward['awards']) {
                $regularRewardInfo = tt_get_view_rewards($reward['awards']);
                if (!empty($regularRewardInfo)){
                    foreach ($regularRewardInfo as &$rewardRow){
                        $rewardRow['award_num'] *= intval(60/$config['settlement_seconds']);
                    }
                }
            }
        }
        //当前章节掉落信息
        $dropRes = array();
        if (!empty($staticStageInfo['drop_list'])){
            $dropList = json_decode($staticStageInfo['drop_list'], true);
            if (!empty($dropList)){
                foreach ($dropList as $dropId => $weight){
                    //获取关卡掉落信息
                    $dropInfo = Static_Data::getStageDropInfo($dropId);
                    if (!empty($dropInfo['reward_detail_id'])){
                        $reward =  Static_Data::getRewardDetailInfo($dropInfo['reward_detail_id']);
                        if(isset($reward['awards']) && $reward['awards']) {
                            $rewardInfo = tt_get_view_rewards($reward['awards']);

                            $dropRes[] = array(
                                'is_new'       => (empty($prevDropRes[$dropId]) && !empty($staticPrevStageChapterInfo)) ? 1 : 0,
                                'weight_trend' => (!empty($prevDropRes[$dropId]['weight']) && $weight > $prevDropRes[$dropId]['weight']) ? 1 : 0,
                                'reward_info'  => $rewardInfo
                            );
                        }
                    }
                }
            }
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $playerStageInfo['last_chapter_id'] = !empty($playerStageInfo['last_chapter_id']) ? $playerStageInfo['last_chapter_id'] : 0;

        return array(
            'chapter_info'      => $staticStageChapterInfo,
            'reward_info'       => $regularRewardInfo,
            'drop_list'         => $dropRes,
            'player_stage_info' => array('last_chapter_id' => $playerStageInfo['last_chapter_id'])
        );
    }

    /**
     * @desc 获取关卡列表
     * @param int $chapterId
     * @throws Exception
     * @return array
     */
    public function getStageList($chapterId=0){
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);

        //获取玩家关卡信息
        $staticChapterList = Static_Data::getStageChapterList();
        $minChapter = current($staticChapterList);
        if(empty($minChapter['id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $playerStageInfo['curr_chapter_id'] = !empty($playerStageInfo['curr_chapter_id']) ? $playerStageInfo['curr_chapter_id'] : $minChapter['id'];

        if (empty($chapterId)){
            $chapterId = $playerStageInfo['curr_chapter_id'];
        }
        $staticStageList = Static_Data::getStageList($chapterId);
        $minStage = current($staticStageList);
        if(empty($minStage['id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerStageInfo['curr_stage_id'] = !empty($playerStageInfo['curr_stage_id']) ? $playerStageInfo['curr_stage_id'] : $minStage['id'];
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;

        //非当前章节不可查看
        if ($chapterId != $playerStageInfo['curr_chapter_id']){
            E(Constant_Status::STAGE_CHAPTER_IS_NOT_SAME);
        }

        //根据id获取关卡章节详情
        $staticStageChapterInfo = Static_Data::getStageChapterInfo($chapterId);
        if (empty($staticStageChapterInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }


        //获取最大章节
        $chapterMax = Static_Data::getStageChapterMax();
        $chapterMaxId = $chapterMax['id'];

        //最大关卡信息
        $maxStageInfo = array('max_stage_id' => 0, 'max_stage_no' => 0);

        $stageList = array();
        if (!empty($staticStageList)){
            foreach ($staticStageList as $staticStageRow){
                $staticStageInfo = Static_Data::getStageInfo($staticStageRow['id']);
                //通关状态 0:未解锁 1:当前关卡 2：已通关
                $staticStageInfo['stage_status'] = 0;
                //已通关
                if ($playerStageInfo['last_stage_id'] >= $staticStageInfo['id']){
                    $staticStageInfo['stage_status'] = 2;
                }else{
                    if ($playerStageInfo['curr_stage_id'] == $staticStageRow['id']){
                        $staticStageInfo['stage_status'] = 1;
                    }
                }
                $maxStageInfo['max_stage_id'] = $staticStageInfo['max_stage_id'];
                $maxStageInfo['max_stage_no'] = $staticStageInfo['max_stage_no'];

                $staticNpcInfo = Static_Data::getNpcInfo($staticStageInfo['npc_id']);
                $staticStageInfo['team_id'] = !empty($staticNpcInfo['team_id']) ? $staticNpcInfo['team_id'] : 0;

                $stageList[] = array(
                    'id'           => $staticStageInfo['id'],
                    'stage_type'   => $staticStageInfo['stage_type'],
                    'stage_no'     => $staticStageInfo['stage_no'],
                    'intro'        => $staticStageInfo['intro'],
                    'stage_status' => $staticStageInfo['stage_status'],
                    'team_id'      => $staticStageInfo['team_id'],
                );
            }
        }

        //获取任务列表
        $taskInfo = $this->getTaskList(1);

        $lineupId = M("User_Lineup")->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (empty($lineupId)){
            E(Constant_Status::FANTASY_TEAM_NOT_EXISTS);
        }

        $staticStageChapterInfo['chapter_max_id'] = $chapterMaxId;

        $flagInfo = array();
        //挂机红点
        $currTime = tt_time();
        //获取玩家关卡信息
        if (!empty($playerStageInfo['on_hook_period'])){
            //超过10分的挂机奖励未领取
            if ($currTime - $playerStageInfo['on_hook_period'] >= 600){
                $flagInfo['on_hook'] = 1;
            }
        }

        //快速训练
        if (!empty($flag)){
            //获取期次日期
            $period = $this->_getPeriod($config);

            if (empty($playerStageInfo['fast_train_period']) || $playerStageInfo['fast_train_period'] != $period || empty($playerStageInfo['fast_train_period'])){
                $flagInfo['fast_train'] = 1;
            }
        }


        return array(
            'stage_list'      => $stageList,
            'chapter_info'    => $staticStageChapterInfo,
            'stage_max_info'  => $maxStageInfo,
            'task_info'       => $taskInfo,
            'flag_info'       => $flagInfo,
            'cost_item_info'  => tt_get_view_rewards($config['fight_cost']),
        );
    }

    /**
     * @desc 获取关卡信息
     * @param int $stageId
     * @throws Exception
     * @return array
     */
    public function getStageInfo($stageId){
        $staticStageInfo = Static_Data::getStageInfo($stageId);
        if (empty($staticStageInfo['npc_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }


        //获取玩家关卡信息
        $staticChapterList = Static_Data::getStageChapterList();
        $minChapter = current($staticChapterList);
        if(empty($minChapter['id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $staticStageList = Static_Data::getStageList($minChapter['id']);
        $minStage = current($staticStageList);
        if(empty($minStage['id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $playerStageInfo['curr_chapter_id'] = !empty($playerStageInfo['curr_chapter_id']) ? $playerStageInfo['curr_chapter_id'] : $minChapter['id'];
        $playerStageInfo['curr_stage_id'] = !empty($playerStageInfo['curr_stage_id']) ? $playerStageInfo['curr_stage_id'] : $minStage['id'];
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;

        //非当前关卡不可查看
        if ($stageId != $playerStageInfo['curr_stage_id']){
            E(Constant_Status::STAGE_IS_NOT_SAME);
        }

        $rewardInfo = array();
        if (!empty($staticStageInfo['reward_detail_id'])){
            $reward =  Static_Data::getRewardDetailInfo($staticStageInfo['reward_detail_id']);
            if(isset($reward['awards']) && $reward['awards']) {
                $rewardInfo = tt_get_view_rewards($reward['awards']);
            }
        }

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');
        //获取npc阵容信息
        $npcLineupInfo = $lineupModel->getNPCLineup($staticStageInfo['npc_id'], [], $staticStageInfo['npc_float_attr_num']);


        return array(
            'npc_lineup_info'     => $npcLineupInfo,
            'reward_info'         => $rewardInfo,
            'stage_info'          => $staticStageInfo,
        );
    }

    /**
     * @desc 关卡战斗
     * @param int $stageId
     * @throws Exception
     * @return array
     */
    public function stageFight($stageId){
        //加锁
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);
        if(empty($config['fight_cost'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //当前关卡静态数据
        $staticStageInfo = Static_Data::getStageInfo($stageId);
        if (empty($staticStageInfo['npc_id']) || empty($staticStageInfo['chapter_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $staticChapterList = Static_Data::getStageChapterList();
        $minChapter = current($staticChapterList);
        if(empty($minChapter['id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $staticStageList = Static_Data::getStageList($minChapter['id']);
        $minStage = current($staticStageList);
        if(empty($minStage['id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $playerStageInfo['curr_chapter_id'] = !empty($playerStageInfo['curr_chapter_id']) ? $playerStageInfo['curr_chapter_id'] : $minChapter['id'];
        $playerStageInfo['curr_stage_id'] = !empty($playerStageInfo['curr_stage_id']) ? $playerStageInfo['curr_stage_id'] : $minStage['id'];
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;
        $playerStageInfo['curr_fail_num'] = !empty($playerStageInfo['curr_fail_num']) ? $playerStageInfo['curr_fail_num'] : 0;
        $playerStageInfo['last_chapter_id'] = !empty($playerStageInfo['last_chapter_id']) ? $playerStageInfo['last_chapter_id'] : 0;

        //非当前关卡不可战斗
        if ($stageId != $playerStageInfo['curr_stage_id']){
            E(Constant_Status::STAGE_IS_NOT_SAME);
        }

        //已战斗过
        if ($stageId == $playerStageInfo['last_stage_id']){
            E(Constant_Status::STAGE_HAS_FIGHT);
        }


        //根据id获取关卡章节详情
        $staticStageChapterInfo = Static_Data::getStageChapterInfo($staticStageInfo['chapter_id']);
        if (empty($staticStageChapterInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');


        $lineupType = Model_User_Lineup::LINEUP_TYPE_SEASON;
        //npc
        $staticNpcInfo = Static_Data::getNpcInfo($staticStageInfo['npc_id']);
        $showHost = $fightModel->showNpcInfo($staticStageInfo['npc_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $staticStageInfo['npc_float_attr_num']]);

        //玩家关卡阵容检测
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, $lineupType);
        if (empty($lineupId)){
            E(Constant_Status::STAGE_LINEUP_EMPTY);
        }
        //检测阵容是否完整
        M('User_Lineup')->checkLineup($lineupType);
        $showGuest = $fightModel->showPlayerInfo($this->uid, $lineupType, Model_User_Lineup::LINEUP_SUBTYPE_COMMON);

        //战斗
        $protectParam = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_FIGHT_PROTECT, true);
        $protectInfo = array();
        if(!empty($protectParam[Model_User_Fight::FIGHT_TYPE_STAGE])){
            //第一章前N关，保护玩家N场
            if($staticStageInfo['chapter_id'] <= $protectParam[Model_User_Fight::FIGHT_TYPE_STAGE]['chapter'] && $staticStageInfo['stage_no'] <= $protectParam[Model_User_Fight::FIGHT_TYPE_STAGE]['no']){
                //保护主场玩家
                $protectNum = $protectParam[Model_User_Fight::FIGHT_TYPE_STAGE]['num'];
                //征程第一场，保护玩家100场
                if($staticStageInfo['chapter_id'] == 1 && $staticStageInfo['stage_no'] == 1){
                    $protectNum = 100;
                }
                $protectInfo = array(
                    //0=不保护 1=保护主队 2=保护客队
                    'protect_side'=>2,
                    'protect_num'=>$protectNum,
                );
            }
        }

        $fightResult = $fightModel->fight(Model_User_Fight::FIGHT_TYPE_STAGE, 0, [0, $staticStageInfo['npc_id']], [$lineupId, 0], $showHost, $showGuest, false, 0, $protectInfo);
        //战斗失败
        if (!isset($fightResult['status']) || $fightResult['status'] != 1){
            E(Constant_Status::FIGHT_FAIL);
        }

        $matchInfo = array(
            'report_id'     => $fightResult['match_live']['report_id'],
            'host_score'    => $fightResult['match_live']['host_score'],
            'guest_score'   => $fightResult['match_live']['guest_score'],
            'host_ability'  => $fightResult['host_team']['show_team']['team_ability'],
            'guest_ability' => $fightResult['guest_team']['show_team']['team_ability'],
            'host_player'   => $showHost,
            'guest_player'  => $showGuest,
        );

        //是否获胜
        $isWin = ($fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score']) ? 1 : 0;

        $currTime = tt_time();
        $exchangeRes = array();
        $triggerGift = false;
        if ($isWin){
            //下一关信息
            $staticNextStageInfo = Static_Data::getStageInfo($staticStageInfo['next_id']);
            $currStageId = !empty($staticNextStageInfo) ? $staticNextStageInfo['id'] : $staticStageInfo['id'];
            $currChapterId = !empty($staticNextStageInfo) ? $staticNextStageInfo['chapter_id'] : $staticStageInfo['chapter_id'];

            //--1.更新最后一次通关关卡id
            $updateStageInfo = array('last_stage_id' => $stageId, 'curr_fail_num' => 0);

            //章节通关后，更新最后通关章节
            if ($stageId == $staticStageInfo['max_stage_id']){
                $updateStageInfo['last_chapter_id'] = $staticStageChapterInfo['id'];
            }

            //如果是当前章节的最后一关，则需要验证是否有奖励未领取
            if ($currChapterId == $staticStageInfo['chapter_id']){
                $updateStageInfo['curr_stage_id'] = $currStageId;
                $updateStageInfo['curr_chapter_id'] = $currChapterId;
            }else{
                //是否有奖励未领取
                $returnTaskInfo = $this->getTaskList(1, 1);
                //奖励已领完
                if (empty($returnTaskInfo) || $returnTaskInfo['reward_status'] != 1){
                    $updateStageInfo['curr_stage_id'] = $currStageId;
                    $updateStageInfo['curr_chapter_id'] = $currChapterId;
                }
            }
            //--2.关卡奖励
            $exchange = array();
            if (!empty($staticStageInfo['reward_detail_id'])){
                $reward =  Static_Data::getRewardDetailInfo($staticStageInfo['reward_detail_id']);
                if(isset($reward['awards']) && $reward['awards']) {
                    tt_reward_to_exchange($reward['awards'], $exchange);
                }
            }
            //--3.扣体力
            tt_cost_to_exchange($config['fight_cost'], $exchange);

            //--3.设置玩家关卡章节信息
            $this->redis->setPlayerStageChapterInfo($this->uid, $staticStageInfo['chapter_id'], array('fight_stage_num' => $staticStageInfo['stage_no']), $this->playerExpireTime);

            //发奖励
            $exchangeRes = M('User_Player')->exchange($exchange);

            //达到开启挂机关卡
            if (!empty($config['on_hook_stage_id']) && $stageId >= $config['on_hook_stage_id']){
                //开启挂机
                $onHookPeriod = !empty($playerStageInfo['on_hook_period']) ? $playerStageInfo['on_hook_period'] : $currTime;
                //添加玩家关卡挂机列表
                $this->redis->addPlayerStageOnHookList($this->uid, $onHookPeriod, $stageId, $currTime, $this->playerExpireTime);
                //设置玩家关卡挂机信息
                $this->redis->setPlayerStageOnHookInfo($this->uid, $currTime, array('stage_id' => $stageId), 10);
                //删除玩家关卡挂机信息
                //$this->redis->delPlayerStageOnHookInfo($this->uid, $currTime);

                if (empty($playerStageInfo['on_hook_period'])){
                    $updateStageInfo['on_hook_period'] = $onHookPeriod;
                }
            }
            $newLastChapterId = $playerStageInfo['last_chapter_id'];
            //关卡最近通关章节更新，检查更新基金红点
            if(!empty($updateStageInfo['last_chapter_id']) && $updateStageInfo['last_chapter_id'] > $playerStageInfo['last_chapter_id']){
                M('User_Flag')->triggerFlag($this->uid, 'activityFund');
                $newLastChapterId = $updateStageInfo['last_chapter_id'];
            }
            $this->redis->setPlayerStageInfo($this->uid, $updateStageInfo, $this->playerExpireTime);
            //活动
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_STAGE_REFER => 1,
            ], $this->uid, $currTime, [
                Constant_Param::ACTIVITY_STAGE_REFER => $stageId,
            ]);
            //记录成就点数(闯关)
            M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_STAGE, $staticStageInfo['chapter_id'], 0, array('num' => $staticStageInfo['stage_no']));
            //推送
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['stage' => array('stage_id' => $stageId, 'chapter_id' => $newLastChapterId)], [$this->uid]);

            //获取最大关卡
            $stageMaxInfo = Static_Data::getStageMax($staticStageInfo['chapter_id']);
            //当前章节最后一关
            if ($stageId == $stageMaxInfo['id']){
                //获取全服最大通关章节id
                $stageChapterMax = $this->redis->getStageChapterMax();
                $stageChapterMax = !empty($stageChapterMax) ? $stageChapterMax : 0;

                if ($staticStageInfo['chapter_id'] > $stageChapterMax){
                    //触发更新全服通关最高章节ID
                    $this->triggerUpdateStageChapterMax($staticStageInfo['chapter_id']);
                }
            }
            //开启球馆
            $stadiumRow = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_STADIUM);
            $switchOpenLevel = !empty($stadiumRow) && !empty($stadiumRow['state']) && $stadiumRow['type_param'] ? $stadiumRow['type_param'] : 0;
            if(!empty($switchOpenLevel)){
                //球馆初始化
                if($switchOpenLevel == $stageId){
                    M("User_Stadium")->registerInitStadium();
                }
            }

            //新功能列表
            $staticFuncList = Static_Data::getTypeFunctionList(Model_User_Function::TYPE_STAGE);
            if (isset($staticFuncList[$stageId])) {
                M('User_Player')->openFuncs($staticFuncList[$stageId], true);
            }
            //更新个人Boss红点
            M('User_Flag')->triggerFlag($this->uid, 'bossPersonal');
            //检查触发礼包
            $triggerGift = M('User_ActivityTriggerGift')->checkAddTypeTriggerGift(Model_User_ActivityTriggerGift::TRIGGER_TYPE_STAGE, $stageId, 0);

            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'stage');
            //更新通行证活动红点
            M('User_ActivityStagePassport')->triggerActivityStagePassport($stageId);
        }else{
            //失败
            $this->redis->setPlayerStageInfo($this->uid, array('curr_fail_num' => $playerStageInfo['curr_fail_num'] + 1), $this->playerExpireTime);
        }
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_STAGE_FIGHT_TIMES => 1,
        ], $this->uid, $currTime);
        //游戏行为上报：征程每挑战5次
        M('User_Home')->alipayGameActionSubmit($this->uid,  "mzlyx_game_pass_every_5", 1);
        //挑战日志
        M('Common_Tracer')->trace(Model_Common_Tracer::STAGE_FIGHT, $this->uid, 1, $stageId, array($isWin ?? 0));
        return array(
            'exchange'   => $exchangeRes,
            'match_info' => $matchInfo,
            'fight' =>$protectInfo,
            'trigger_gift'=>$triggerGift,
        );
    }

    /*
     * 扫荡
     */
    public function sweepStage(){
        //加锁
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);
        if(empty($config['fight_cost'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $staticChapterList = Static_Data::getStageChapterList();
        $minChapter = current($staticChapterList);
        if(empty($minChapter['id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $staticStageList = Static_Data::getStageList($minChapter['id']);
        $minStage = current($staticStageList);
        if(empty($minStage['id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $playerStageInfo['curr_chapter_id'] = !empty($playerStageInfo['curr_chapter_id']) ? $playerStageInfo['curr_chapter_id'] : $minChapter['id'];
        $playerStageInfo['curr_stage_id'] = !empty($playerStageInfo['curr_stage_id']) ? $playerStageInfo['curr_stage_id'] : $minStage['id'];
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;
        $playerStageInfo['curr_fail_num'] = !empty($playerStageInfo['curr_fail_num']) ? $playerStageInfo['curr_fail_num'] : 0;
        $playerStageInfo['last_chapter_id'] = !empty($playerStageInfo['last_chapter_id']) ? $playerStageInfo['last_chapter_id'] : 0;

        //首关不行
        if (empty($playerStageInfo['last_stage_id'])){
            E(Constant_Status::STAGE_FIGHT_PRE_ERROR);
        }

        $preStageRow = Static_Data::getStageInfo($playerStageInfo['last_stage_id']);

        //根据id获取关卡章节详情
        $staticStageChapterInfo = Static_Data::getStageChapterInfo($preStageRow['chapter_id']);
        if (empty($staticStageChapterInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //给奖励
        $exchange = [];
        if(!empty($preStageRow['sweep_reward_detail_id'])){
            $rewardRow = Static_Data::getRewardDetailInfo($preStageRow['sweep_reward_detail_id']);
            tt_reward_to_exchange($rewardRow['awards'], $exchange);
        }
        //扣体力
        tt_cost_to_exchange($config['fight_cost'], $exchange);
        $exchangeRes = [];
        if(!empty($exchange)){
            $exchangeRes = M('User_Player')->exchange($exchange);
        }
        return array(
            'exchange'   => $exchangeRes,
        );
    }

    /**
     * [restorePower 体力恢复]
     */
    public function restorePower(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE)) {
            return false;
        }

        $now = tt_time();
        //参数配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);
        if (empty($config)){
            return false;
        }

        //恢复锁
        $lockResult = $this->addLock('STAGE_RESTORE_POWER' . $this->uid);
        if(!$lockResult) {
            return false;
        }

        //计算体力上限
        list($power, $monthCardInfo) = $this->getPowerMax();
        $costItemId = $config['fight_cost'][0][1];
        $playerItemNum = M('User_PlayerBag')->getItemNum($costItemId);
        $data = [];
        if($playerItemNum >= $power){
            $data['restore_time'] = $now;
        }else{//未满，恢复
            $playerSecretInfo = $this->redis->getPlayerStageInfo($this->uid, ['restore_time']);
            //计算可以加多少体力
            $time = $config['power_restore_time'];
            if(!empty($monthCardInfo)){//存在月卡，可以时间打折
                $time = $time*$config['month_multiple'];
            }
            if($time <= 0){
                $time = 1;
            }

            $restorePower = intval(($now - (int)$playerSecretInfo['restore_time'])/$time);
            //剩余多少秒
            $leaveTime = ($now - (int)$playerSecretInfo['restore_time']) % $time;

            $data['restore_time'] = $now - $leaveTime;
            if(($restorePower+$playerItemNum) > $power){//体力上限
                $restorePower = $power-$playerItemNum;
                $data['restore_time'] = $now;
            }
            //恢复的体力
            $exchange = [];
            tt_reward_to_exchange([[100, $costItemId, $restorePower]], $exchange);
            M('User_Player')->exchange($exchange);
        }
        //体力恢复时间
        $this->redis->setPlayerStageInfo($this->uid, $data, $this->playerExpireTime);
        return $data['restore_time'];
    }

    /**
     * [getPowerMax 获取体力上限]
     * @Time: 2025/3/8   15:55
     */
    public function getPowerMax($bol=false){
        $now = tt_time();

        //月卡体力上限加成
        $monthCardList = Static_Data::getMonthCardList(Model_User_MonthCard::STAGE_MONTH_CARD_TYPE);
        $monthCardRow = current($monthCardList);//只能有一个
        if(empty($monthCardRow)){
            if(!$bol){
                return $bol;
            }
            E(Constant_Status::CONFIG_ERROR);
        }
        $playerMonthCardInfo = Redis('MonthCard')->getPlayerMonthCard($this->uid, $monthCardRow['id'], ['end_time']);
        $endTime = (int)$playerMonthCardInfo['end_time'];
        //VIP体力
        $playerInfo = M('User_Player')->getPlayerInfo(['vip']);
        $power = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_STAGE_POWER, (int)$playerInfo['vip']);

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);
        $tmpMonthCardRow = [];
        if($endTime > $now){//已买且未过期
            $tmpMonthCardRow = $monthCardRow;
        }

        //总体力上限，已购买月卡信息
        return [$power, $tmpMonthCardRow];
    }

    /**
     * @desc 获取任务列表
     * @param $isReturnFlag     int 是否只返回领奖状态 1:返回领奖信息(未达标也返回) 2:只返回可领奖标识
     * @param $isWin            int 是否当前获胜（需要新增胜利次数后计算领奖状态）
     * @param $excludeTaskId    int 排除任务id
     * @throws Exception
     * @return array|int
     */
    public function getTaskList($isReturnFlag=0, $isWin=0, $excludeTaskId=0){
        //获取玩家关卡信息
        $staticChapterList = Static_Data::getStageChapterList();
        $minChapter = current($staticChapterList);
        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $chapterId = !empty($playerStageInfo['curr_chapter_id']) ? $playerStageInfo['curr_chapter_id'] : $minChapter['id'];

        //获取玩家关卡章节信息
        $playerStageChapterInfo = $this->redis->getPlayerStageChapterInfo($this->uid, $chapterId);
        $playerStageChapterInfo['fight_stage_num'] = !empty($playerStageChapterInfo['fight_stage_num']) ? $playerStageChapterInfo['fight_stage_num'] : 0;

        //需要新增胜利次数后计算领奖状态
        if (!empty($isWin)){
            $playerStageChapterInfo['fight_stage_num']++;
        }

        //获取关卡章节任务列表
        $staticTaskList = Static_Data::getStageChapterTaskList($chapterId);

        $list = array();
        $returnTaskInfo = array();
        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $staticTaskRow){
                if (!empty($excludeTaskId) && $excludeTaskId == $staticTaskRow['id']){
                    continue;
                }
                //根据id获取关卡章节任务详情
                $staticTaskInfo = Static_Data::getStageChapterTaskInfo($staticTaskRow['id']);

                $rewardList = array();
                if (!empty($staticTaskInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                //获取玩家关卡章节任务奖励信息
                $playerStageTaskRewardInfo = $this->redis->getPlayerStageTaskRewardInfo($this->uid, $staticTaskRow['id']);

                $staticTaskInfo['player_fight_stage_num'] = $playerStageChapterInfo['fight_stage_num'];
                //reward_status 0:不可领取 1:可领取 2:已领取
                $staticTaskInfo['reward_status'] = 0;
                //不可领取排序第2
                $staticTaskInfo['reward_sort'] = 2;
                if ($playerStageChapterInfo['fight_stage_num'] >= $staticTaskInfo['condition_num']){
                    $staticTaskInfo['reward_status'] = 1;
                    //可领奖排序最高
                    $staticTaskInfo['reward_sort'] = 3;
                    if (!empty($playerStageTaskRewardInfo['gain_reward_time'])){
                        $staticTaskInfo['reward_status'] = 2;
                        //已领取排序最低
                        $staticTaskInfo['reward_sort'] = 1;
                    }
                }

                //返回领奖状态
                if (!empty($isReturnFlag)){
                    if ($isReturnFlag == 1){
                        if ($staticTaskInfo['reward_status'] == 1){
                            return $staticTaskInfo;
                        }
                        if (empty($returnTaskInfo) && empty($staticTaskInfo['reward_status'])){
                            $returnTaskInfo = $staticTaskInfo;
                        }
                    }else{
                        if ($staticTaskInfo['reward_status'] == 1){
                            return 1;
                        }
                    }
                }

                $staticTaskInfo['reward_list'] = $rewardList;
                unset($staticTaskInfo['state']);
                $list[] = $staticTaskInfo;
            }
        }

        //返回领奖状态
        if (!empty($isReturnFlag)){
            if ($isReturnFlag == 1){
                return $returnTaskInfo;
            }else{
                return 0;
            }
        }

        //排序
        if(!empty($list)){
            array_multisort(array_column($list, 'reward_sort'), SORT_ASC , $list);
        }

        return array(
            'task_list'            => $list
        );
    }

    /**
     * @desc 领取任务奖励
     * @param $taskId int 任务id
     * @return mixed
     * @throws Exception
     */
    public function gainTaskReward($taskId){
        $this->addLock();

        //获取任务信息
        $staticTaskInfo = Static_Data::getStageChapterTaskInfo($taskId);
        if (empty($staticTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取玩家关卡章节任务奖励信息
        $playerStageTaskRewardInfo = $this->redis->getPlayerStageTaskRewardInfo($this->uid, $taskId);

        //是否已领奖
        if (!empty($playerStageTaskRewardInfo['gain_reward_time'])){
            E(Constant_Status::STAGE_REWARD_HAS_GIAN);
        }

        //获取玩家关卡章节信息
        $playerStageChapterInfo = $this->redis->getPlayerStageChapterInfo($this->uid, $staticTaskInfo['chapter_id']);
        $playerStageChapterInfo['fight_stage_num'] = !empty($playerStageChapterInfo['fight_stage_num']) ? $playerStageChapterInfo['fight_stage_num'] : 0;

        //是否满足条件
        if ($playerStageChapterInfo['fight_stage_num'] < $staticTaskInfo['condition_num']){
            E(Constant_Status::STAGE_CONDITION_NUM_NOT_ENOUGH);
        }

        //--1.设置玩家成就领奖信息
        $this->redis->setPlayerStageTaskRewardInfo($this->uid, $taskId, array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);


        //如果是当前章节最后一关，且奖励都领取完毕，则进入下一个章节
        //--获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $playerStageInfo['curr_stage_id'] = !empty($playerStageInfo['curr_stage_id']) ? $playerStageInfo['curr_stage_id'] : 1;
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;

        //是否为新的章节
        $isNewChapter = 0;

        //当前关信息
        if ($playerStageInfo['curr_stage_id'] == $playerStageInfo['last_stage_id']){
            $staticStageInfo = Static_Data::getStageInfo($playerStageInfo['curr_stage_id']);
            if (!empty($staticStageInfo['next_id'])){
                //下一关信息
                $staticNextStageInfo = Static_Data::getStageInfo($staticStageInfo['next_id']);
                //下一关是新的章节
                if (!empty($staticNextStageInfo) && $staticStageInfo['chapter_id'] != $staticNextStageInfo['chapter_id']){
                    $returnTaskInfo = $this->getTaskList(1, 0, $taskId);
                    //奖励已领完
                    if (empty($returnTaskInfo) || $returnTaskInfo['reward_status'] != 1){
                        $updateStageInfo['curr_stage_id'] = $staticNextStageInfo['id'];
                        $updateStageInfo['curr_chapter_id'] = $staticNextStageInfo['chapter_id'];
                        //设置玩家关卡信息
                        $this->redis->setPlayerStageInfo($this->uid, $updateStageInfo, $this->playerExpireTime);
                        //推送
                        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['stage' => array('stage_id' => $playerStageInfo['last_stage_id'],'chapter_id' => $staticStageInfo['chapter_id'])], [$this->uid]);
                        $isNewChapter = 1;
                    }
                }
            }
        }

        M('User_Flag')->triggerFlag($this->uid, 'stage');

        $result = array(
            'exchange'       => $exchangeRes,
            'is_new_chapter' => $isNewChapter,
        );

        return $result;
    }

    /**
     * @desc 一键领取任务奖励
     * @return array
     * @throws Exception
     */
    public function oneKeyTaskReward(){
        $this->addLock();

        $staticChapterList = Static_Data::getStageChapterList();
        $minChapter = current($staticChapterList);

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $chapterId = !empty($playerStageInfo['curr_chapter_id']) ? $playerStageInfo['curr_chapter_id'] : $minChapter['id'];
        $playerStageInfo['curr_stage_id'] = !empty($playerStageInfo['curr_stage_id']) ? $playerStageInfo['curr_stage_id'] : 1;
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;

        //获取玩家关卡章节信息
        $playerStageChapterInfo = $this->redis->getPlayerStageChapterInfo($this->uid, $chapterId);
        $playerStageChapterInfo['fight_stage_num'] = !empty($playerStageChapterInfo['fight_stage_num']) ? $playerStageChapterInfo['fight_stage_num'] : 0;

        //获取关卡章节任务列表
        $staticTaskList = Static_Data::getStageChapterTaskList($chapterId);

        $exchange = array();

        if (!empty($staticTaskList)){
            foreach ($staticTaskList as $staticTaskRow){
                //根据id获取关卡章节任务详情
                $staticTaskInfo = Static_Data::getStageChapterTaskInfo($staticTaskRow['id']);

                //获取玩家关卡章节任务奖励信息
                $playerStageTaskRewardInfo = $this->redis->getPlayerStageTaskRewardInfo($this->uid, $staticTaskRow['id']);

                if (empty($playerStageTaskRewardInfo['gain_reward_time']) && $playerStageChapterInfo['fight_stage_num'] >= $staticTaskInfo['condition_num']){
                    if (!empty($staticTaskInfo['reward_detail_id'])){
                        //获取奖励奖品
                        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
                        if (!empty($rewardDetailInfo)){
                            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                            //--1.设置玩家成就领奖信息
                            $this->redis->setPlayerStageTaskRewardInfo($this->uid, $staticTaskRow['id'], array('gain_reward_time' => tt_time()), $this->playerExpireTime);
                        }
                    }
                }
            }
        }

        //是否为新的章节
        $isNewChapter = 0;

        //--2.领取奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        //--3.如果是当前章节最后一关，且奖励都领取完毕，则进入下一个章节
        if ($playerStageInfo['curr_stage_id'] == $playerStageInfo['last_stage_id']){
            //当前关信息
            $staticStageInfo = Static_Data::getStageInfo($playerStageInfo['curr_stage_id']);
            if (!empty($staticStageInfo['next_id'])){
                //下一关信息
                $staticNextStageInfo = Static_Data::getStageInfo($staticStageInfo['next_id']);
                //下一关是新的章节
                if (!empty($staticNextStageInfo) && $staticStageInfo['chapter_id'] != $staticNextStageInfo['chapter_id']){
                    $updateStageInfo['curr_stage_id'] = $staticNextStageInfo['id'];
                    $updateStageInfo['curr_chapter_id'] = $staticNextStageInfo['chapter_id'];
                    //设置玩家关卡信息
                    $this->redis->setPlayerStageInfo($this->uid, $updateStageInfo, $this->playerExpireTime);

                    //推送
                    M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['stage' => array('stage_id' => $playerStageInfo['last_stage_id'], 'chapter_id' => $staticStageInfo['chapter_id'])], [$this->uid]);

                    $isNewChapter = 1;
                }
            }
        }

        //--4.更新红点
        M('User_Flag')->triggerFlag($this->uid, 'stage');


        $result = array(
            'exchange'       => $exchangeRes,
            'is_new_chapter' => $isNewChapter,
        );

        return $result;
    }

    /**
     * @desc 获取挂机信息
     * @throws Exception
     */
    public function getOnHookInfo(){
        $this->addLock();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);
        if (empty($config['settlement_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;

        //是否可挂机
        if (empty($playerStageInfo['last_stage_id']) || $playerStageInfo['last_stage_id'] < $config['on_hook_stage_id']){
            E(Constant_Status::STAGE_ON_HOOK_STAGE_NOT_ENOUGH);
        }

        //能领取的奖励
        $canGainRewardList = array();

        $currTime = tt_time();

        //最后一次有结算时间
        $lastStartTime = !empty($playerStageInfo['on_hook_last_time']) ? $playerStageInfo['on_hook_last_time'] : 0;
        //本次总计算次数
        $totalTimes = 0;

        //奖励
        $onHookRewardList = array();

        //当前已挂机，但未领取的时间
        $onHookTime = 0;

        //挂机时间上限
        $onHookMaxTime = $this->getOnHookMaxTime($config);

        if (!empty($playerStageInfo['on_hook_period'])){
            if (($currTime - $playerStageInfo['on_hook_period']) > $onHookMaxTime){
                $endTime = $playerStageInfo['on_hook_period'] + $onHookMaxTime;
            }else{
                $endTime = $currTime;
            }

            //当前已挂机，但未领取的时间
            $onHookTime = $endTime - $playerStageInfo['on_hook_period'];

            $playerStageOnHookList = $this->redis->getPlayerStageOnHookList($this->uid, $playerStageInfo['on_hook_period']);
            if (!empty($playerStageOnHookList)){

                $onHookTimeList = array_keys($playerStageOnHookList);
                sort($onHookTimeList);

                foreach ($onHookTimeList as $index => $onHookStartTime){
                    //结束时间
                    if (!empty($onHookTimeList[$index+1])){
                        $currEndTime = $onHookTimeList[$index+1] - 1;
                        //超过上限
                        if ($currEndTime > $endTime){
                            $currEndTime = $endTime;
                        }
                    }else{
                        $currEndTime = $endTime;
                    }

                    //如果上一个关卡不足12秒，则开始时间以上一个关卡的开始时间算
                    $startTime = !empty($lastStartTime) ? $lastStartTime : $onHookStartTime;

                    $subTime = $currEndTime - $startTime;
                    if ($subTime >= $config['settlement_seconds']){
                        //余数
                        $remainderTime = $subTime % $config['settlement_seconds'];

                        if ($remainderTime){
                            $subTime -= $remainderTime;
                            if (!empty($onHookTimeList[$index+1])){
                                $lastStartTime = $currEndTime - $remainderTime;
                            }
                        }else{
                            $lastStartTime = 0;
                        }

                        $times = intval($subTime/$config['settlement_seconds']);

                        $canGainRewardList[] = array('stage_id' => $playerStageOnHookList[$onHookStartTime], 'num' => $times, 'drop_num' => $times);
                        $totalTimes += $times;
                    }else{
                        if (empty($lastStartTime)){
                            $lastStartTime = $onHookStartTime;
                        }
                    }
                }
            }

            //本次计算截止时间
            if (!empty($playerStageInfo['on_hook_last_time'])){
                $lastTotalStartTime = $playerStageInfo['on_hook_last_time'];
            }else{
                $lastTotalStartTime = $playerStageInfo['on_hook_period'];
            }

            $hookCurrEndTime = $lastTotalStartTime + $config['settlement_seconds'] * $totalTimes;

            //获取关卡掉落类型列表
            $staticDropTypeList = Static_Data::getStageDropTypeList();

            $playerDropTypeList = array();

            //掉落类型剩余次数
            foreach ($staticDropTypeList as $staticDropTypeRow){
                $playerDropTypeInfo = $this->redis->getPlayerStageDropTypeInfo($this->uid, $staticDropTypeRow['type']);
                //上限
                $playerDropTypeInfo['start_time'] = !empty($playerDropTypeInfo['start_time']) ? $playerDropTypeInfo['start_time'] : $playerStageInfo['on_hook_period'];
                $playerDropTypeInfo['num']        = !empty($playerDropTypeInfo['num']) ? $playerDropTypeInfo['num'] : 0;

                $playerDropTypeInfo['remain_num'] = 0;

                $staticDropLimitInfo = Static_Data::getStageDropLimitInfoByType($staticDropTypeRow['type']);
                if (!empty($staticDropLimitInfo['cycle'])){
                    $playerDropTypeInfo['remain_num'] = ceil(($hookCurrEndTime - $playerDropTypeInfo['start_time'])/$staticDropLimitInfo['cycle']) * $staticDropLimitInfo['max_num'] - $playerDropTypeInfo['num'];
                }
                //负数保护
                if($playerDropTypeInfo['remain_num'] < 0){
                    $playerDropTypeInfo['remain_num'] = 0;
                }

                $playerDropTypeList[$staticDropTypeRow['type']] = $playerDropTypeInfo;
            }

            if (!empty($playerStageInfo['on_hook_reward'])){
                $onHookRewardList = json_decode($playerStageInfo['on_hook_reward'], true);
            }

            if(!empty($canGainRewardList)){
                $playerStageDropTypeData = array();

                foreach ($canGainRewardList as $v){
                    $staticStageInfo = Static_Data::getStageInfo($v['stage_id']);

                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageInfo['on_hook_reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        //根据倍数量计算获得的奖励数量(包含小数) 进一取整
                        if (!empty($rewardDetailInfo['awards'])){
                            foreach ($rewardDetailInfo['awards'] as &$awardValue){
                                $awardValue['2'] = ceil($awardValue['2'] * $v['num']);
                            }
                        }
                        $onHookRewardList[] = $rewardDetailInfo['awards'];
                    }

                    if ($v['drop_num'] > 0 && !empty($staticStageInfo['drop_list'])){
                        for ($i = 1; $i <= $v['drop_num']; $i++) {
                            $dropList = json_decode($staticStageInfo['drop_list'], true);
                            $chosenDropId = $this->_getDropWeight($dropList, $playerDropTypeList);

                            if (!empty($this->staticStageDropList[$chosenDropId]['reward_detail_id'])){
                                //获取奖励奖品
                                $dropRewardDetailInfo = Static_Data::getRewardDetailInfo($this->staticStageDropList[$chosenDropId]['reward_detail_id']);
                                if (!empty($dropRewardDetailInfo['awards'])){
                                    $onHookRewardList[] = $dropRewardDetailInfo['awards'];
                                    //设置玩家关卡掉落类型信息
                                    if (empty($playerStageDropTypeData[$this->staticStageDropList[$chosenDropId]['type']])){
                                        $playerStageDropTypeData[$this->staticStageDropList[$chosenDropId]['type']] = 1;
                                    }else{
                                        $playerStageDropTypeData[$this->staticStageDropList[$chosenDropId]['type']] += 1;
                                    }
                                }
                            }
                        }
                    }
                }

                if (!empty($playerStageDropTypeData)){
                    foreach ($playerStageDropTypeData as $type => $num){
                        $this->redis->setPlayerStageDropTypeInfo($this->uid, $type, array('start_time' => $currTime, 'num' => $num), $this->playerExpireTime);
                    }
                }
            }

            //最后一次结算时间&最后一次普通奖励&最后一次掉落奖励
            if (!empty($playerStageInfo['on_hook_period'])){
                $this->redis->setPlayerStageInfo($this->uid, array('on_hook_last_time' => $hookCurrEndTime, 'on_hook_reward' => json_encode($onHookRewardList)), $this->playerExpireTime);
            }
        }

        //奖励
        $onHookRewardListView = (!empty($onHookRewardList)) ? tt_view_total_rewards($onHookRewardList) : array();

        $rewardList = array();
        $staticStageInfo = Static_Data::getStageInfo($playerStageInfo['last_stage_id']);
        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageInfo['on_hook_reward_detail_id']);
        if (!empty($rewardDetailInfo)){
            $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
            if (!empty($rewardList)){
                foreach ($rewardList as &$rewardRow){
                    $rewardRow['award_num'] *= intval(60/$config['settlement_seconds']);
                }
            }
        }

        return array(
            'reward_list'         => $rewardList,
            'on_hook_reward_list' => $onHookRewardListView,
            'on_hook_time'        => $onHookTime,
            'on_hook_max_time'    => $onHookMaxTime,
        );
    }

    /**
     * @desc 领取挂机奖励
     * @return mixed
     * @throws Exception
     */
    public function gainOnHookReward(){
        $this->addLock();

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);

        //没有可领取挂机奖励
        if (empty($playerStageInfo['on_hook_reward'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $playerStageInfo['on_hook_reward'] = json_decode($playerStageInfo['on_hook_reward'], true);

        if (empty($playerStageInfo['on_hook_reward']) || !is_array($playerStageInfo['on_hook_reward'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }
        //--1.领取奖励
        $exchange = array();
        foreach ($playerStageInfo['on_hook_reward'] as $awards){
            tt_reward_to_exchange($awards, $exchange);
        }
        $exchangeRes = M('User_Player')->exchange($exchange);

        $currTime = tt_time();
        //--2.设置玩家关卡信息(重置上一次奖励信息)
        $onHookPeriod = $currTime;
        $stageId = $playerStageInfo['last_stage_id'];
        //添加玩家关卡挂机列表
        $this->redis->addPlayerStageOnHookList($this->uid, $onHookPeriod, $stageId, $currTime, $this->playerExpireTime);
        //设置玩家关卡挂机信息
        $this->redis->setPlayerStageOnHookInfo($this->uid, $onHookPeriod, array('stage_id' => $stageId), 10);
        //删除玩家关卡挂机信息
        //$this->redis->delPlayerStageOnHookInfo($this->uid, $onHookPeriod);
        //设置玩家关卡信息
        $this->redis->setPlayerStageInfo($this->uid, array('on_hook_period' => $currTime, 'on_hook_last_time' => 0, 'on_hook_reward' => 0), $this->playerExpireTime);

        //删除上一期数据
        if (!empty($playerStageInfo['on_hook_period'])){
            //添加玩家关卡挂机列表
            $this->redis->delPlayerStageOnHookList($this->uid, $playerStageInfo['on_hook_period']);
        }

        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_STAGE_HOOK_REWARD_TIMES => 1,
        ], $this->uid, tt_time(), array(), tt_monday_date_format());

        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('channel', 'sub_from'));
        if(strpos($playerInfo['sub_from'], 'linking_douyin') !== false){//抖音=1 ，微信=1
            //删除玩家订阅已推送列表
            Redis('Player')->remPlayerDouyinSentList(date('Ymd'), 2,Model_User_Player::SUBSCRIPTION_STAGE_ON_HOOK, $this->uid);
        }else{
            //删除玩家订阅已推送列表
            Redis('Player')->remPlayerSentList(date('Ymd'), Model_User_Player::SUBSCRIPTION_STAGE_ON_HOOK, $this->uid);
        }

        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'stage');

        return $result;
    }

    /**
     * @desc 获取最大挂机时间
     * @param $config
     * @return float|int
     */
    public function getOnHookMaxTime($config){
        //获取玩家当前等级
        $player = Redis('Player')->getPlayerById($this->uid, ['id', 'level', 'vip']);

        $config['on_hook_max_hour'] += M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_STAGE_ON_HOOK_MAX_HOUR, $player['vip']);

        return $config['on_hook_max_hour'] * 3600;
    }

    /**
     * @desc 获取掉落数据
     * @param $dropList
     * @param $playerDropTypeList
     * @return int|string
     * @throws Exception
     */
    private function _getDropWeight($dropList, &$playerDropTypeList){
        $chosenDropId = 0;
        $weightList = array();

        if (!empty($dropList)){
            foreach ($dropList as $dropId => $weight){

                if (empty($this->staticStageDropList[$dropId])){
                    $staticDropInfo = $this->staticStageDropList[$dropId] = Static_Data::getStageDropInfo($dropId);
                }else{
                    $staticDropInfo = $this->staticStageDropList[$dropId];
                }

                if (!empty($staticDropInfo)){
                    //有剩余次数
                    if (!empty($playerDropTypeList[$staticDropInfo['type']]['remain_num']) && $playerDropTypeList[$staticDropInfo['type']]['remain_num'] > 0){
                        $weightList[$dropId] = $weight;
                    }
                }
            }
        }

        if (!empty($weightList)){
            $chosenDropId = tt_random_by_weight($weightList);
            //剩余的数值-1
            if (!empty($playerDropTypeList[$this->staticStageDropList[$chosenDropId]['type']]['remain_num']) &&  $playerDropTypeList[$this->staticStageDropList[$chosenDropId]['type']]['remain_num'] > 0){
                $playerDropTypeList[$this->staticStageDropList[$chosenDropId]['type']]['remain_num']--;
            }
        }

        return $chosenDropId;
    }

    /**
     * @desc 获取快速训练信息
     * @throws Exception
     */
    public function getFastTrainInfo(){
        $this->addLock();
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);
        if (empty($config['fast_train_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        //获取期次日期
        $period = $this->_getPeriod($config);
        //获取玩家快速训练次数
        list($remainFastTrainNum, $currNum) = $this->_getFastTrainNumInfo($playerStageInfo, $period);
        //获取快速训练消耗信息
        $costInfo = $this->_getFastTrainCostInfo($currNum);

        return array(
            'config'                => array('fast_train_seconds' => $config['fast_train_seconds']),
            'remain_fast_train_num' => $remainFastTrainNum,
            'reset_time'            => strtotime($period . " {$config["fast_train_reset_hour"]}:00:00"),
            'cost_info'             => $costInfo,
        );
    }

    /**
     * @desc 获取期次日期
     * @param $config array 重置时间的配置
     * @return string 日期
     */
    private function _getPeriod($config){
        $periodTime = $now = tt_time();
        $resetTime = tt_str_to_time(tt_build_date("Y-m-d {$config["fast_train_reset_hour"]}:00:00", $now));
        //每日日期判断,如果当前时间大于重置时间，但是小于24点,则返回第二天的日期
        $tomorrow = strtotime(tt_build_date('Y-m-d',strtotime("+1 day")));
        if ($now >= $resetTime && $now < $tomorrow){
            $periodTime = $tomorrow;
        }
        return date('Ymd', $periodTime);
    }

    /**
     * @desc 获取玩家快速训练次数
     * @param $playerStageInfo
     * @param $period
     * @return array
     */
    private function _getFastTrainNumInfo($playerStageInfo, $period){

        //获取玩家当前等级
        $player = Redis('Player')->getPlayerById($this->uid, ['id', 'level', 'vip']);
        //获取玩家等级静态信息
        $staticLevelInfo = Static_Data::getLevelById($player['level']);
        $fastTrainNum = $staticLevelInfo['stage_fast_train_num'];
        $fastTrainNum += M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_STAGE_FAST_TRAIN_TIMES, $player['vip']);

        //是否有广告剩余次数
        list($adStageFastTrainNum, $adHasFreeNum, $adStageFastTrainUsedNum) = $this->_getAdFreeNum($this->uid, date("Ymd"));
        $fastTrainNum += $adStageFastTrainNum;

        //本关卡当日是否还可战斗
        if (!empty($playerStageInfo['fast_train_period']) && $playerStageInfo['fast_train_period'] == $period){
            $remainFastTrainNum = $fastTrainNum - $playerStageInfo['fast_train_used_num'] + $adStageFastTrainUsedNum;
            $currNum = $playerStageInfo['fast_train_used_num'] + 1;//当前次数
        }else{
            $remainFastTrainNum = $fastTrainNum + $adStageFastTrainUsedNum;;
            $currNum = 1;//当前次数
        }
        //广告
        if ($currNum != 1){
            if ($adHasFreeNum > 0){
                $currNum = 1;
            }
        }
        return array($remainFastTrainNum, $currNum);
    }

    /**
     * @desc 获取快速训练消耗信息
     * @param $num
     * @return array
     * @throws Exception
     */
    private function _getFastTrainCostInfo($num){
        $costInfo = array();
        $fastTrainList = Static_Data::getStageFastTrainList();

        foreach ($fastTrainList as $row){
            if ($num >= $row['num']){
                $costInfo = $row;
            }
        }

        return $costInfo;
    }


    /**
     * @desc 领取快速训练奖励
     * @return mixed
     * @throws Exception
     */
    public function gainFastTrainReward(){
        $this->addLock();

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);
        if (empty($config['fast_train_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);

        //关卡是否满足
        if (empty($playerStageInfo['last_stage_id']) || $playerStageInfo['last_stage_id'] < $config['on_hook_stage_id']){
            E(Constant_Status::STAGE_ON_HOOK_STAGE_NOT_ENOUGH);
        }

        //获取期次日期
        $period = $this->_getPeriod($config);
        //获取玩家快速训练次数
        list($remainFastTrainNum, $currNum) = $this->_getFastTrainNumInfo($playerStageInfo, $period);

        if (empty($remainFastTrainNum)){
            E(Constant_Status::STAGE_FAST_TRAIN_NUM_NOT_ENOUGH);
        }

        //获取快速训练消耗信息
        $costInfo = $this->_getFastTrainCostInfo($currNum);

        //扣除玩家资源
        $exchange = array();
        if (!empty($costInfo['cost_type']) && !empty($costInfo['cost_num'])){
            tt_cost_to_exchange(array(array($costInfo['cost_type'] , 0 , $costInfo['cost_num'])), $exchange);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);

        //获取关卡掉落类型列表
        $staticDropTypeList = Static_Data::getStageDropTypeList();

        $playerDropTypeList = array();

        $currTime = tt_time();
        //掉落类型剩余次数
        foreach ($staticDropTypeList as $staticDropTypeRow){
            $playerDropTypeInfo = $this->redis->getPlayerStageDropTypeInfo($this->uid, $staticDropTypeRow['type']);
            //上限
            $playerDropTypeInfo['start_time'] = !empty($playerDropTypeInfo['start_time']) ? $playerDropTypeInfo['start_time'] : 0;
            $playerDropTypeInfo['num']        = !empty($playerDropTypeInfo['num']) ? $playerDropTypeInfo['num'] : 0;

            $playerDropTypeInfo['remain_num'] = 0;

            $staticDropLimitInfo = array();
            if (!empty($staticDropLimitInfo['cycle'])){
                $playerDropTypeInfo['remain_num'] = intval(($currTime - $playerDropTypeInfo['start_time'])/$staticDropLimitInfo['cycle']) - $playerDropTypeInfo['num'];
            }

            if($playerDropTypeInfo['remain_num'] < 0){
                $playerDropTypeInfo['remain_num'] = 0;
            }

            $playerDropTypeList[$staticDropTypeRow['type']] = $playerDropTypeInfo;
        }

        $times = intval($config['fast_train_seconds']/$config['settlement_seconds']);
        //可领奖信息
        $canGainRewardInfo = array('stage_id' => $playerStageInfo['last_stage_id'], 'num' => $times, 'drop_num' => $times);

        $onHookRewardList = array();
        $staticStageInfo = Static_Data::getStageInfo($canGainRewardInfo['stage_id']);

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageInfo['on_hook_reward_detail_id']);
        if (!empty($rewardDetailInfo)){
            //根据倍数量计算获得的奖励数量(包含小数) 进一取整
            if (!empty($rewardDetailInfo['awards'])){
                foreach ($rewardDetailInfo['awards'] as &$awardValue){
                    //快速训练不发球队经验
                    if ($awardValue[0] == Constant_Param::RESOURCE_TYPE_EXP){
                        $awardValue['2'] = 0;
                    }else{
                        $awardValue['2'] = ceil($awardValue['2'] * $canGainRewardInfo['num']);
                    }
                }
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            }
        }

        if ($canGainRewardInfo['drop_num'] > 0 && !empty($staticStageInfo['drop_list'])){
            for ($i = 1; $i <= $canGainRewardInfo['drop_num']; $i++) {
                $dropList = json_decode($staticStageInfo['drop_list'], true);
                $chosenDropId = $this->_getDropWeight($dropList, $playerDropTypeList);

                if (!empty($this->staticStageDropList[$chosenDropId]['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($this->staticStageDropList[$chosenDropId]['reward_detail_id']);
                    foreach ($rewardDetailInfo['awards'] as &$dropAwardValue){
                        //快速训练不发球队经验
                        if ($dropAwardValue[0] == Constant_Param::RESOURCE_TYPE_EXP){
                            $dropAwardValue['2'] = 0;
                        }
                    }

                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                    //设置玩家关卡掉落类型信息
                    $this->redis->setPlayerStageDropTypeInfo($this->uid, $this->staticStageDropList[$chosenDropId]['type'], array('start_time' => $currTime, 'num' => 1), $this->playerExpireTime);
                }
            }
        }

        $exchangeResult = M('User_Player')->exchange($exchange);

        //快速消耗次数+1
        $today = date("Ymd");
        //是否有广告剩余次数
        list($adStageFastTrainNum, $adHasFreeNum, $adStageFastTrainUsedNum) = $this->_getAdFreeNum($this->uid, $today);
        if ($adHasFreeNum > 0){
            Redis('PlayerExtra')->hIncrByPlayerDate($this->uid, $today, ['ad_stage_fast_train_used_num' => 1]);
        }else{
            //快速消耗次数+1
            $this->redis->setPlayerStageInfo($this->uid, array('fast_train_period' => $period, 'fast_train_used_num' => $currNum), $this->playerExpireTime);
        }

        //活跃任务次数统计
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_STAGE_FAST_REWARD_TIMES => 1,
        ], $this->uid, tt_time(), array(), tt_monday_date_format());

        $result = array(
            'exchange'   => $exchangeResult,
        );

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'stage');

        return $result;
    }


    /**
     * @desc 获取buff
     * @param $playerId
     * @return array
     * @throws Exception
     */
    public function getBuffList($playerId){
        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($playerId);
        $playerStageInfo['curr_chapter_id'] = !empty($playerStageInfo['curr_chapter_id']) ? $playerStageInfo['curr_chapter_id'] : 1;
        $playerStageInfo['curr_stage_id'] = !empty($playerStageInfo['curr_stage_id']) ? $playerStageInfo['curr_stage_id'] : 1;
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;
        $playerStageInfo['curr_fail_num'] = !empty($playerStageInfo['curr_fail_num']) ? $playerStageInfo['curr_fail_num'] : 0;

        //衰减
        //全服---
        $maxChapterBuffId = 0;
        $maxChapterId = $this->redis->getStageChapterMax();
        if (!empty($maxChapterId) && $maxChapterId > $playerStageInfo['curr_chapter_id']){
            $subNum = $maxChapterId - $playerStageInfo['curr_chapter_id'];
            $staticDecayMaxChapterList = Static_Data::getStageDecayMaxChapterList();
            if (!empty($staticDecayMaxChapterList)){
                foreach ($staticDecayMaxChapterList as $row){
                    if ($subNum >= $row['num'] && $playerStageInfo['curr_fail_num'] >= $row['fail_num']){
                        $maxChapterBuffId = $row['buff_id'];
                        break;
                    }
                }
            }
        }

        $buffId = 0;
        $staticMaxChapterBuffInfo = array();
        if (!empty($maxChapterBuffId)){
            $staticMaxChapterBuffInfo = Static_Data::getBuffInfo($maxChapterBuffId);
            $buffId = $maxChapterBuffId;
        }

        //失败次数
        $failBuffId = 0;
        if (!empty($playerStageInfo['curr_fail_num'])){
            $staticStageDecayFailList = Static_Data::getStageDecayFailList($playerStageInfo['curr_chapter_id']);
            if (!empty($staticStageDecayFailList)){
                foreach ($staticStageDecayFailList as $row){
                    if ($playerStageInfo['curr_fail_num'] >= $row['num']){
                        $failBuffId = $row['buff_id'];
                        break;
                    }
                }
            }
        }

        if (!empty($failBuffId)){
            $staticFailBuffInfo = Static_Data::getBuffInfo($failBuffId);
            if (empty($buffId)){
                $buffId = $failBuffId;
            }else{
                //取衰减比例更高的值
                if ($staticFailBuffInfo['three_points'] >= $staticMaxChapterBuffInfo['three_points']){
                    $buffId = $failBuffId;
                }else{
                    $buffId = $maxChapterBuffId;
                }
            }
        }

        return !empty($buffId) ? [$buffId] : [];
    }

    /**
     * @desc 对比挂机奖励
     * @throws Exception
     */
    public function contrastOnHookReward(){
        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;
        $playerStageInfo['curr_chapter_id'] = !empty($playerStageInfo['curr_chapter_id']) ? $playerStageInfo['curr_chapter_id'] : 1;

        $rewardList = $dropRewardList = $nextRewardList = $nextDropRewardList = array();


        $rewardTypeNumArr = array();
        if (!empty($playerStageInfo['last_stage_id'])){
            $staticStageInfo = Static_Data::getStageInfo($playerStageInfo['last_stage_id']);

            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageInfo['on_hook_reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);

                if (!empty($rewardList)){
                    foreach ($rewardList as $rewardRow){
                        $rewardTypeNumArr[$rewardRow['award_type']] = $rewardRow['award_num'];
                    }
                }
            }

            $dropList = json_decode($staticStageInfo['drop_list'], true);
            if (!empty($dropList)){
                foreach ($dropList as $dropId => $weight){
                    $staticStageDropInfo = Static_Data::getStageDropInfo($dropId);
                    if (!empty($staticStageDropInfo['reward_detail_id'])){
                        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageDropInfo['reward_detail_id']);
                        if (!empty($rewardDetailInfo)){
                            $dropRewardViewList = tt_get_view_rewards($rewardDetailInfo['awards']);
                            $dropRewardList[] = array(
                                'reward_info'  => $dropRewardViewList
                            );
                        }
                    }
                }
            }
        }

        //下一章节最大关卡
        $staticNextStageChapterInfo = Static_Data::getStageChapterInfo($playerStageInfo['curr_chapter_id'] + 1);
        if (!empty($staticNextStageChapterInfo)){
            //获取最大关卡
            $nextStageMaxInfo = Static_Data::getStageMax($playerStageInfo['curr_chapter_id'] + 1);
            if (!empty($nextStageMaxInfo['id'])){
                //获取章节最大关卡信息
                $staticNextStageInfo = Static_Data::getStageInfo($nextStageMaxInfo['id']);

                //获取奖励奖品
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticNextStageInfo['on_hook_reward_detail_id']);
                if (!empty($rewardDetailInfo)){
                    $nextRewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
                    if (!empty($nextRewardList)){
                        foreach ($nextRewardList as &$nextRewardRow){
                            $nextRewardRow['is_new'] = (empty($rewardTypeNumArr[$nextRewardRow['award_type']])) ? 1 : 0;
                            $nextRewardRow['is_up'] = (!empty($rewardTypeNumArr[$nextRewardRow['award_type']]) && $nextRewardRow['award_num'] > $rewardTypeNumArr[$nextRewardRow['award_type']]) ? 1 : 0;
                        }
                    }
                }

                //上一章节掉落
                if (!empty($staticNextStageInfo['drop_list'])){
                    $dropNextList = json_decode($staticNextStageInfo['drop_list'], true);
                    if (!empty($dropNextList)){
                        foreach ($dropNextList as $dropId => $weight){
                            //获取关卡掉落信息
                            $staticStageDropInfo = Static_Data::getStageDropInfo($dropId);
                            if (!empty($staticStageDropInfo['reward_detail_id'])){
                                $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageDropInfo['reward_detail_id']);
                                if (!empty($rewardDetailInfo)){
                                    $dropRewardViewList = tt_get_view_rewards($rewardDetailInfo['awards']);

                                    $nextDropRewardList[] = array(
                                        'is_new'       => (empty($dropList[$dropId])) ? 1 : 0,
                                        'weight_trend' => (!empty($dropList[$dropId]) && $weight > $dropList[$dropId]) ? 1 : 0,
                                        'reward_info'  => $dropRewardViewList
                                    );
                                }
                            }
                        }
                    }
                }
            }
        }

        return array(
            'reward_list'           => $rewardList,
            'drop_reward_list'      => $dropRewardList,
            'next_reward_list'      => $nextRewardList,
            'next_drop_reward_list' => $nextDropRewardList,
        );
    }

    /**
     * @desc 使用挂机奖励道具
     * @param $itemId
     * @param $playerId
     * @param $num
     * @param $exchange
     * @throws Exception
     */
    public function useItemStageOnHook($itemId, $playerId, $num, &$exchange){
        $staticItemInfo = Static_Data::getItemInfo($itemId);
        if (empty($staticItemInfo['args'])){
            E(Constant_Status::PARAM_ERROR);
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);
        if (empty($config['settlement_seconds'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($playerId);
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;

        //是否可挂机
        if (empty($playerStageInfo['last_stage_id']) || $playerStageInfo['last_stage_id'] < $config['on_hook_stage_id']){
            E(Constant_Status::STAGE_ON_HOOK_STAGE_NOT_ENOUGH);
        }

        $staticStageInfo = Static_Data::getStageInfo($playerStageInfo['last_stage_id']);
        if (empty($staticStageInfo)){
            E(Constant_Status::PARAM_ERROR);
        }

        list($hour, $resourceTypeStr) = explode('|', $staticItemInfo['args']);
        $resourceTypeArr = explode(',', $resourceTypeStr);

        if (empty($hour) || empty($resourceTypeArr)){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageInfo['on_hook_reward_detail_id']);
        if (!empty($rewardDetailInfo)){

            if (!empty($rewardDetailInfo['awards'])){
                foreach ($rewardDetailInfo['awards'] as $awardValue){
                    if (in_array($awardValue[0], $resourceTypeArr)){
                        $awardNum = intval(($hour * 3600)/$config['settlement_seconds']) * $awardValue[2] * $num;
                        tt_reward_to_exchange(array(array($awardValue[0], 0, $awardNum)), $exchange);
                    }
                }
            }
        }
    }

    /**
     * @desc 更新红点
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $data = array('on_hook' => 0, 'fast_train' => 0, 'task' => 0, 'passport' => 0,'train_upgrade' => 0, 'train_task' => 0, 'train_score' => 0, 'box' => 0);

        //挂机红点
        $currTime = tt_time();
        //获取玩家关卡信息
        $playerStageInfo = $this->redis->getPlayerStageInfo($this->uid);
        $playerStageInfo['last_stage_id'] = !empty($playerStageInfo['last_stage_id']) ? $playerStageInfo['last_stage_id'] : 0;
        if (!empty($playerStageInfo['on_hook_period'])){
            //超过10分的挂机奖励未领取
            if ($currTime - $playerStageInfo['on_hook_period'] >= 600){
                $data['on_hook'] = 1;
            }
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE, true);
        //是否可挂机
        if (!empty($playerStageInfo['last_stage_id']) && $playerStageInfo['last_stage_id'] >= $config['on_hook_stage_id']){
            //获取期次日期
            $period = $this->_getPeriod($config);

            if (empty($playerStageInfo['fast_train_period']) || $playerStageInfo['fast_train_period'] != $period || empty($playerStageInfo['fast_train_period'])){
                $data['fast_train'] = 1;
            }else{
                //是否有广告剩余次数
                $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_STAGE);
                if (!empty($unWatchNum)){
                    $data['fast_train'] = 1;
                }else{
                    $today = date("Ymd");
                    list($adStageFastTrainNum, $adHasFreeNum, $adStageFastTrainUsedNum) = $this->_getAdFreeNum($this->uid, $today);
                    if ($adHasFreeNum > 0){
                        $data['fast_train'] = 1;
                    }
                }
            }
        }

        //章节任务奖励
        $data['task'] = $this->getTaskList(2);

        //训练赛
        if (M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

            //等级
            $playerStageTrainInfo['level'] = !empty($playerStageTrainInfo['level']) ? $playerStageTrainInfo['level'] : 1;
            $playerStageTrainInfo['curr_stage_train_id'] = !empty($playerStageTrainInfo['curr_stage_train_id']) ? $playerStageTrainInfo['curr_stage_train_id'] : 1;
            $playerStageTrainInfo['last_stage_train_id'] = !empty($playerStageTrainInfo['last_stage_train_id']) ? $playerStageTrainInfo['last_stage_train_id'] : 0;
            $playerStageTrainInfo['curr_box_task_id'] = !empty($playerStageTrainInfo['curr_box_task_id']) ? $playerStageTrainInfo['curr_box_task_id'] : 0;
            $playerStageTrainInfo['curr_box_score'] = !empty($playerStageTrainInfo['curr_box_score']) ? $playerStageTrainInfo['curr_box_score'] : 0;

            if ($playerStageTrainInfo['curr_stage_train_id'] == $playerStageTrainInfo['last_stage_train_id'] && empty($playerStageTrainInfo['train_upgrade_view_time'])){
                //是否有下一等级
                $nextLevel = $playerStageTrainInfo['level'] + 1;
                $staticNextStageTrainLevelInfo = Static_Data::getStageTrainLevelInfo($nextLevel);
                if (!empty($staticNextStageTrainLevelInfo)){
                    $data['train_upgrade'] = 1;
                }
            }

            //训练任务奖励
            $data['train_task'] = $this->getTrainStageTaskList(1);

            //训练包积分奖励
            if (!empty($playerStageTrainInfo['curr_box_task_id'])){
                //获取任务信息
                $staticStageTrainBoxTaskInfo = Static_Data::getStageTrainBoxTaskInfo($playerStageTrainInfo['curr_box_task_id']);
                if (!empty($staticStageTrainBoxTaskInfo['reward_detail_id']) && $playerStageTrainInfo['curr_box_score'] >= $staticStageTrainBoxTaskInfo['condition_num']){
                    $data['train_score'] = 1;
                }
            }

            $itemIdList = Static_Data::getStageTrainItemList();
            if (!empty($itemIdList)){
                foreach ($itemIdList as $itemId){
                    $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $itemId, ['num']);
                    if (!empty($bagInfo['num'])){
                        $data['box'] = 1;
                        break;
                    }
                }
            }
        }

        M('User_Flag')->setPlayerFlag(['stage' => $data]);

        Redis()->commitMulti();

        return array('stage' => $data);
    }

    /**
     * @desc 触发更新全服通关最高章节ID
     * @param $chapterId int 章节ID
     */
    public function triggerUpdateStageChapterMax($chapterId){
        $data = array(
            'chapter_id'  => $chapterId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, 0, 'updateStageChapterMax', $data);
    }

    /**
     * @desc 更新全服通关最高章节ID
     * @param $chapterId
     */
    public function queueUpdateStageChapterMax($chapterId){
        $stageChapterMax = $this->redis->getStageChapterMax();
        if ($chapterId > $stageChapterMax){
            $this->redis->setStageChapterMax($chapterId);
            Redis()->commitMulti();
        }
    }

    /**
     * @desc 获取训练赛首页信息
     * @return array
     * @throws Exception
     */
    public function getTrainIndexInfo(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        if (empty($playerStageTrainInfo['level']) || empty($playerStageTrainInfo['curr_box_task_id'])){
            //加锁
            $this->addLock();

            if (empty($playerStageTrainInfo['level'])){
                $updateStageInfo['level'] = 1;
            }
            //当前积分任务ID
            if (empty($playerStageTrainInfo['curr_box_task_id'])){
                $boxTaskId = $this->_randBoxTaskId();
                if (!empty($boxTaskId)){
                    $updateStageInfo['curr_box_task_id'] = $boxTaskId;
                }
            }

            if (!empty($updateStageInfo)){
                $this->redis->setPlayerStageTrainInfo($this->uid, $updateStageInfo, $this->playerExpireTime);
            }
        }

        //等级
        $playerStageTrainInfo['level'] = !empty($playerStageTrainInfo['level']) ? $playerStageTrainInfo['level'] : 1;
        $playerStageTrainInfo['curr_stage_train_id'] = !empty($playerStageTrainInfo['curr_stage_train_id']) ? $playerStageTrainInfo['curr_stage_train_id'] : 1;
        $playerStageTrainInfo['last_stage_train_id'] = !empty($playerStageTrainInfo['last_stage_train_id']) ? $playerStageTrainInfo['last_stage_train_id'] : 0;
        //免费次数
        $playerStageTrainInfo['free_last_day'] = !empty($playerStageTrainInfo['free_last_day']) ? $playerStageTrainInfo['free_last_day'] : 0;
        $playerStageTrainInfo['free_last_day_num'] = !empty($playerStageTrainInfo['free_last_day_num']) ? $playerStageTrainInfo['free_last_day_num'] : 0;
        //购买精力
        $playerStageTrainInfo['buy_energy_last_day'] = !empty($playerStageTrainInfo['buy_energy_last_day']) ? $playerStageTrainInfo['buy_energy_last_day'] : 0;
        $playerStageTrainInfo['buy_energy_last_day_num'] = !empty($playerStageTrainInfo['buy_energy_last_day_num']) ? $playerStageTrainInfo['buy_energy_last_day_num'] : 0;

        //当前换卡等级
        $staticCurrStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['curr_stage_train_id']);
        $playerStageTrainInfo['curr_stage_level'] = $staticCurrStageTrainInfo['level'];

        //最后一次通关关卡号
        $playerStageTrainInfo['last_stage_no'] = 0;
        if (!empty($playerStageTrainInfo['last_stage_train_id'])){
            $staticStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['last_stage_train_id']);
            if ($staticStageTrainInfo['level'] == $playerStageTrainInfo['curr_stage_level']){
                $playerStageTrainInfo['last_stage_no'] = $staticStageTrainInfo['stage_no'];
            }
        }

        //获取征程训练同等级最大关卡信息
        $staticStageTrainMaxStageInfo = Static_Data::getStageTrainMaxStageInfo($playerStageTrainInfo['curr_stage_level']);
        $playerStageTrainInfo['max_stage_no'] = intval($staticStageTrainMaxStageInfo['stage_no']);

        //剩余可使用免费次数
        $freeNumInfo = $this->_getFreeNumInfo($playerStageTrainInfo['free_last_day'], $playerStageTrainInfo['free_last_day_num']);

        //关卡信息
        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        $staticStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['curr_stage_train_id']);

        //获取npc阵容信息
        $npcLineupInfo = $lineupModel->getNPCLineup($staticStageTrainInfo['npc_id'], [], $staticStageTrainInfo['npc_float_attr_num']);
        $staticStageTrainInfo['ability'] = $npcLineupInfo['ability'];

        $staticNpcInfo = Static_Data::getNpcInfo($staticStageTrainInfo['npc_id']);
        $staticStageTrainInfo['team_id'] = !empty($staticNpcInfo['team_id']) ? $staticNpcInfo['team_id'] : 0;

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE_TRAIN, true);

        //玩家阵容
        $lineupId = $lineupModel->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        $ability = 0;
        if(!empty($lineupId)) {
            $lineup = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
            $ability = $lineup['ability'] ?: 0;
        }

        //获取玩家阵容十维属性总和
        $lineupTotalAttrRes = $lineupModel->getLineupTotalAttr($lineupId);

        $isRolling = 0;

        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level', 'vip'));

        //获取征程训练最大等级信息
        $staticStageTrainMaxLevelInfo = Static_Data::getStageTrainMaxLevelInfo();

        //是否可以开启征程训练赛碾压
        $isAbleRolling = ($playerInfo['vip'] >= $config['rolling_vip']) ? 1 : 0;

        //是否满足碾压条件，战力大于当前级别的最后一关的指定值
        if ($isAbleRolling){
            if ($staticStageTrainMaxLevelInfo['id'] == $playerStageTrainInfo['curr_stage_level'] && !empty($playerStageTrainInfo['last_stage_no']) && $playerStageTrainInfo['last_stage_no'] == $playerStageTrainInfo['max_stage_no']){
                $isRolling = 0;
            }else{
                if ($staticStageTrainMaxStageInfo['id'] != $staticStageTrainInfo['id']){
                    $maxNpcLineupInfo = $lineupModel->getNPCLineup($staticStageTrainMaxStageInfo['npc_id'], [], $staticStageTrainMaxStageInfo['npc_float_attr_num']);
                }else{
                    $maxNpcLineupInfo = $npcLineupInfo;
                }

                //战力是否满足
                if ($ability - $maxNpcLineupInfo['ability'] >= $config['grind_ability_num']){
                    //十维属性是否满足
                    if ($lineupTotalAttrRes['total_num'] >= $staticStageTrainInfo['cond_ten_dimensions']){
                        $isRolling = 1;
                    }
                }
            }
        }

        //获取训练赛扫荡精力次数信息
        $buyEnergyNumInfo = $this->_getBuyEnergyNumInfo($playerStageTrainInfo['buy_energy_last_day'], $playerStageTrainInfo['buy_energy_last_day_num'], $config);

        //次数
        $fightTimesInfo = $this->getTrainFightTimesInfo($this->uid);

        return array(
            'player_train_info'  => $playerStageTrainInfo,
            'npc_info'           => $staticStageTrainInfo,
            'free_info'          => $freeNumInfo,
            'player_lineup_info' => array('ability' => $ability, 'is_rolling' => $isRolling, 'lineup_total_attr_num' => $lineupTotalAttrRes['total_num']),
            'buy_energy_info'    => $buyEnergyNumInfo,
            'config_info'        => array('grind_ability_num' => $config['grind_ability_num'], 'rolling_vip' => $config['rolling_vip'], 'buy_energy_cost_diamond_num' => $config['buy_energy_cost_diamond_num'], 'sweep_train_level' => $config['sweep_train_level']),
            'max_level'          => $staticStageTrainMaxLevelInfo['id'],
            'fight_times_info'   => $fightTimesInfo,
        );
    }

    /**
     * @desc 获取训练赛扫荡免费次数
     * @param $freeLastDay
     * @param $freeLastDayNum
     * @return array
     * @throws Exception
     */
    private function _getFreeNumInfo($freeLastDay, $freeLastDayNum){
        //已使用免费次数
        $freeUseNum = 0;

        $date = date('Ymd');
        //已使用免费次数
        if (!empty($freeLastDay) && $freeLastDay == $date){
            $freeUseNum = !empty($freeLastDayNum) ? $freeLastDayNum : 0;
        }

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE_TRAIN, true);

        //剩余可使用免费次数
        $freeHasNum = ($config['free_day_max_num'] - $freeUseNum) > 0 ? $config['free_day_max_num'] - $freeUseNum : 0;

        return array('free_has_num' => $freeHasNum, 'free_used_num' => $freeUseNum, 'free_day_max_num' => $config['free_day_max_num']);
    }

    /**
     * @desc 获取训练赛关卡信息
     * @throws Exception
     * @return array
     */
    public function getTrainStageInfo(){

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //等级
        $playerStageTrainInfo['level'] = !empty($playerStageTrainInfo['level']) ? $playerStageTrainInfo['level'] : 1;
        $playerStageTrainInfo['curr_stage_train_id'] = !empty($playerStageTrainInfo['curr_stage_train_id']) ? $playerStageTrainInfo['curr_stage_train_id'] : 1;

        $staticStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['curr_stage_train_id']);
        if (empty($staticStageTrainInfo['npc_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $rewardInfo = array();
        if (!empty($staticStageTrainInfo['reward_detail_id'])){
            $reward =  Static_Data::getRewardDetailInfo($staticStageTrainInfo['reward_detail_id']);
            if(isset($reward['awards']) && $reward['awards']) {
                $rewardInfo = tt_get_view_rewards($reward['awards']);
            }
        }

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //获取npc阵容信息
        $npcLineupInfo = $lineupModel->getNPCLineup($staticStageTrainInfo['npc_id'], [], $staticStageTrainInfo['npc_float_attr_num']);

        return array(
            'npc_lineup_info'     => $npcLineupInfo,
            'reward_info'         => $rewardInfo,
            'stage_info'          => $staticStageTrainInfo,
        );
    }

    /**
     * @desc 训练赛关卡战斗
     * @throws Exception
     * @return array
     */
    public function trainStageFight(){
        //加锁
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //等级
        $playerStageTrainInfo['curr_stage_train_id'] = !empty($playerStageTrainInfo['curr_stage_train_id']) ? $playerStageTrainInfo['curr_stage_train_id'] : 1;
        $playerStageTrainInfo['last_stage_train_id'] = !empty($playerStageTrainInfo['last_stage_train_id']) ? $playerStageTrainInfo['last_stage_train_id'] : 0;

        $stageId = $playerStageTrainInfo['curr_stage_train_id'];
        //已战斗过
        if ($stageId == $playerStageTrainInfo['last_stage_train_id']){
            E(Constant_Status::STAGE_HAS_FIGHT);
        }

        //今日关卡战斗次数验证
        $fightTimesInfo = $this->getTrainFightTimesInfo($this->uid);
        if ($fightTimesInfo['remain_num'] <= 0){
            E(Constant_Status::STAGE_TRAIN_FIGHT_NUM_NOT_ENOUGH);
        }

        //当前关卡静态数据
        $staticStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['curr_stage_train_id']);
        if (empty($staticStageTrainInfo['npc_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //玩家关卡阵容检测
        $lineupId = $lineupModel->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (empty($lineupId)){
            E(Constant_Status::STAGE_LINEUP_EMPTY);
        }

        //检测阵容是否完整
        $lineupModel->checkLineup(Model_User_Lineup::LINEUP_TYPE_SEASON);

        //十维属性是否满足
        $lineupTotalAttrRes = $lineupModel->getLineupTotalAttr($lineupId);
        $lineupTotalAttrNum = $lineupTotalAttrRes['total_num'];
        if ($lineupTotalAttrNum < $staticStageTrainInfo['cond_ten_dimensions']){
            E(Constant_Status::STAGE_TRAIN_UPGRADE_ATTR_NOT_ENOUGH);
        }

        /** @var Model_User_Fight $fightModel */
        $fightModel = M('User_Fight');

        $showGuest = $fightModel->showPlayerInfo($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_SUBTYPE_COMMON);

        //npc
        $staticNpcInfo = Static_Data::getNpcInfo($staticStageTrainInfo['npc_id']);
        $showHost = $fightModel->showNpcInfo($staticStageTrainInfo['npc_id'], $staticNpcInfo['team_id'], ['float_attr_num' => $staticStageTrainInfo['npc_float_attr_num']]);

        //战斗
        $fightResult = $fightModel->fight(Model_User_Fight::FIGHT_TYPE_STAGE, 0, [0, $staticStageTrainInfo['npc_id']], [$lineupId, 0], $showHost, $showGuest);

        //战斗失败
        if (!isset($fightResult['status']) || $fightResult['status'] != 1){
            E(Constant_Status::FIGHT_FAIL);
        }

        $matchInfo = array(
            'report_id'     => $fightResult['match_live']['report_id'],
            'host_score'    => $fightResult['match_live']['host_score'],
            'guest_score'   => $fightResult['match_live']['guest_score'],
            'host_ability'  => $fightResult['host_team']['show_team']['team_ability'],
            'guest_ability' => $fightResult['guest_team']['show_team']['team_ability'],
            'host_player'   => $showHost,
            'guest_player'  => $showGuest,
        );

        //是否获胜
        $isWin = ($fightResult['match_live']['guest_score'] > $fightResult['match_live']['host_score']) ? 1 : 0;

        $exchangeRes = array();
        if ($isWin){
            //下一关信息
            $staticNextStageInfo = Static_Data::getStageTrainInfo($staticStageTrainInfo['next_id']);
            $currStageId = !empty($staticNextStageInfo) ? $staticNextStageInfo['id'] : $staticStageTrainInfo['id'];

            //--1.更新最后一次通关关卡id
            $updateStageInfo = array('last_stage_train_id' => $stageId, 'curr_stage_train_id' => $currStageId);

            //--2.关卡奖励
            $exchange = array();
            if (!empty($staticStageTrainInfo['reward_detail_id'])){
                $reward =  Static_Data::getRewardDetailInfo($staticStageTrainInfo['reward_detail_id']);
                if(isset($reward['awards']) && $reward['awards']) {
                    tt_reward_to_exchange($reward['awards'], $exchange);
                }
            }

            //发奖励
            $exchangeRes = M('User_Player')->exchange($exchange);

            $this->redis->setPlayerStageTrainInfo($this->uid, $updateStageInfo, $this->playerExpireTime);
        }

        $date = date('Ymd');
        //计数
        Redis('PlayerExtra')->setPlayerDate($this->uid, $date, ['stage_train_fight_times' => $fightTimesInfo['used_num'] + 1]);

        //挑战日志
        M('Common_Tracer')->trace(Model_Common_Tracer::TRAIN_STAGE_FIGHT, $this->uid, 1, $stageId, array($isWin ?? 0, 1));

        //更新红点
        //M('User_Flag')->triggerFlag($this->uid, 'stage');

        return array(
            'exchange'   => $exchangeRes,
            'match_info' => $matchInfo,
            'stage_info' => array('stage_no' => $staticStageTrainInfo['stage_no'], 'level' => $staticStageTrainInfo['level']),
        );
    }

    /**
     * @desc 训练赛等级扫荡
     * @param int $num      扫荡次数
     * @param int $type     扫荡类型 1:免费 2:使用精力
     * @throws Exception
     * @return array
     */
    public function trainStageSweep($num, $type){
        //加锁
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //等级
        $playerStageTrainInfo['level'] = !empty($playerStageTrainInfo['level']) ? $playerStageTrainInfo['level'] : 1;
        //免费次数
        $playerStageTrainInfo['free_last_day'] = !empty($playerStageTrainInfo['free_last_day']) ? $playerStageTrainInfo['free_last_day'] : 0;
        $playerStageTrainInfo['free_last_day_num'] = !empty($playerStageTrainInfo['free_last_day_num']) ? $playerStageTrainInfo['free_last_day_num'] : 0;


        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE_TRAIN, true);
        if ($playerStageTrainInfo['level'] < $config['sweep_train_level']){
            E(Constant_Status::STAGE_TRAIN_SWEEP_LEVEL_NOT_ENOUGH);
        }

        //当前训练等级静态数据
        $staticStageTrainLevelInfo = Static_Data::getStageTrainLevelInfo($playerStageTrainInfo['level']);
        if (empty($staticStageTrainLevelInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //扫荡奖励
        if (empty($staticStageTrainLevelInfo['sweep_reward_detail_id']) || empty($staticStageTrainLevelInfo['train_drop_id'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //剩余可使用免费次数
        $freeNumInfo = $this->_getFreeNumInfo($playerStageTrainInfo['free_last_day'], $playerStageTrainInfo['free_last_day_num']);

        $date = date('Ymd');

        $exchange = array();
        $updatePlayerStageTrainInfo = array();
        //免费类型
        if ($type == 1){
            //免费次数是否足够
            if ($freeNumInfo['free_has_num'] < $num){
                E(Constant_Status::STAGE_TRAIN_FREE_NUM_NOT_ENOUGH);
            }
            $updatePlayerStageTrainInfo = array('free_last_day' => $date, 'free_last_day_num' => $freeNumInfo['free_used_num'] + $num);

        }else{//使用资源
            //有免费次数，则扫荡类型必须为免费
            if (!empty($freeNumInfo['free_has_num'])){
                E(Constant_Status::STAGE_TRAIN_MUST_FREE);
            }

            //精力
            $playerResource = M("User_Resource")->getAllResource(array('stage_train_energy'));

            if ($playerResource['stage_train_energy'] < $num){
                $flipResource = tt_hash_flip_resource();
                $resource = 'stage_train_energy';

                $staticResource = Static_Data::getResourceDes($flipResource[$resource]);
                M('Common_ErrorResult')->setErrorResult([$staticResource['name'] ?? $resource]);
                E(Constant_Status::COMMON_RESOURCE_NOT_ENOUGH);
            }

            tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_STAGE_TRAIN_ENERGY, 0, $num)), $exchange);
        }

        //--2.扫荡奖励
        $sweepReward =  Static_Data::getRewardDetailInfo($staticStageTrainLevelInfo['sweep_reward_detail_id']);
        if(isset($sweepReward['awards']) && $sweepReward['awards']) {
            tt_reward_to_exchange($sweepReward['awards'], $exchange, $num);
        }

        //获取征程训练掉落包信息
        $staticStageTrainDropInfo = Static_Data::getStageTrainDropInfo($staticStageTrainLevelInfo['train_drop_id']);

        $weightList = array();
        for($i=1;$i<=5;$i++){
            if (!empty($staticStageTrainDropInfo['reward_detail_id'.$i.'_weight'])){
                $weightList[$staticStageTrainDropInfo['reward_detail_id'.$i]] = $staticStageTrainDropInfo['reward_detail_id'.$i.'_weight'];
            }
        }

        $rewardList = array();
        //扫荡
        for($currNum = 1; $currNum <= $num; $currNum++){
            //扫荡奖励
            $rewardList[] = $sweepReward['awards'];

            //掉落奖励
            $chosenRewardDetailId = tt_random_by_weight($weightList);
            $reward =  Static_Data::getRewardDetailInfo($chosenRewardDetailId);
            if(isset($reward['awards']) && $reward['awards']) {
                tt_reward_to_exchange($reward['awards'], $exchange);
                $rewardList[] = $reward['awards'];
            }
        }

        //发奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        //--1.更新消耗数据
        if (!empty($updatePlayerStageTrainInfo)){
            $this->redis->setPlayerStageTrainInfo($this->uid, $updatePlayerStageTrainInfo, $this->playerExpireTime);
        }

        //--2.扫荡次数累加
        $this->redis->hIncrByPlayerStageTrainInfo($this->uid, array('sweep_num' => $num), $this->playerExpireTime);

        //扫荡日志
        M('Common_Tracer')->trace(Model_Common_Tracer::TRAIN_STAGE_SWEEP, $this->uid, $num, $playerStageTrainInfo['level'], array($type));

        //更新红点
        //M('User_Flag')->triggerFlag($this->uid, 'stage');

        return array(
            'exchange'    => $exchangeRes,
            //'reward_list' => tt_view_total_rewards($rewardList),
        );
    }


    /**
     * @desc 训练赛关卡碾压
     * @throws Exception
     * @return array
     */
    public function trainStageRolling(){
        //加锁
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level', 'vip'));

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE_TRAIN, true);

        //是否可以开启征程训练赛碾压
        $isAbleRolling = ($playerInfo['vip'] >= $config['rolling_vip']) ? 1 : 0;

        if (empty($isAbleRolling)){
            E(Constant_Status::STAGE_TRAIN_ROLLING_VIP_NOT_ENOUGH);
        }

        //今日关卡战斗次数验证
        $fightTimesInfo = $this->getTrainFightTimesInfo($this->uid);
        if ($fightTimesInfo['remain_num'] <= 0){
            E(Constant_Status::STAGE_TRAIN_FIGHT_NUM_NOT_ENOUGH);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //等级
        $playerStageTrainInfo['curr_stage_train_id'] = !empty($playerStageTrainInfo['curr_stage_train_id']) ? $playerStageTrainInfo['curr_stage_train_id'] : 1;
        $playerStageTrainInfo['last_stage_train_id'] = !empty($playerStageTrainInfo['last_stage_train_id']) ? $playerStageTrainInfo['last_stage_train_id'] : 0;

        //获取当前拉练关卡信息
        $currStaticStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['curr_stage_train_id']);
        if (empty($currStaticStageTrainInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取征程训练同等级最大关卡信息
        $staticStageTrainMaxStageInfo = Static_Data::getStageTrainMaxStageInfo($currStaticStageTrainInfo['level']);

        //碾压到当前关卡等级的最大关卡需要的战斗次数
        $needFightTimes = ($staticStageTrainMaxStageInfo['stage_no'] - $currStaticStageTrainInfo['stage_no']) + 1;
        if ($needFightTimes <= 0){
            E(Constant_Status::CONFIG_ERROR);
        }

        //次数不足。则碾压到最大次数
        if ($fightTimesInfo['remain_num'] < $needFightTimes){
            //能够打到的关卡号
            $stageNo = $currStaticStageTrainInfo['stage_no'] + $fightTimesInfo['remain_num'] - 1;
            //获取此关的关卡ID
            $staticStageTrainInfoByLevelStageNo = Static_Data::getStageTrainInfoByLevelStageNo($currStaticStageTrainInfo['level'], $stageNo);
            if (empty($staticStageTrainInfoByLevelStageNo['id'])){
                E(Constant_Status::CONFIG_ERROR);
            }
            //获取此关的关卡信息
            $staticStageTrainMaxStageInfo = Static_Data::getStageTrainInfo($staticStageTrainInfoByLevelStageNo['id']);
        }

        //当前等级最后一个关卡已经被战胜或碾压过，则不可碾压
        if ($playerStageTrainInfo['last_stage_train_id'] >= $staticStageTrainMaxStageInfo['id']){
            E(Constant_Status::STAGE_TRAIN_ROLLING_NO);
        }

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //玩家阵容
        $lineupId = $lineupModel->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        $ability = 0;
        if(!empty($lineupId)) {
            $lineup = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
            $ability = $lineup['ability'] ?: 0;
        }

        $maxNpcLineupInfo = $lineupModel->getNPCLineup($staticStageTrainMaxStageInfo['npc_id'], [], $staticStageTrainMaxStageInfo['npc_float_attr_num']);

        //战力是否满足
        if ($ability - $maxNpcLineupInfo['ability'] < $config['grind_ability_num']){
            E(Constant_Status::STAGE_TRAIN_ROLLING_ABILITY_NOT_ENOUGH);
        }

        //十维属性是否满足(碾压有战力判断，不需要十维)
        /*$lineupTotalAttrRes = $lineupModel->getLineupTotalAttr($lineupId);
        $lineupTotalAttrNum = $lineupTotalAttrRes['total_num'];
        if ($lineupTotalAttrNum < $staticStageTrainMaxStageInfo['cond_ten_dimensions']){
            E(Constant_Status::STAGE_TRAIN_UPGRADE_ATTR_NOT_ENOUGH);
        }*/

        $num = 0;
        //关卡奖励
        $exchange = array();
        for($stageId = $playerStageTrainInfo['curr_stage_train_id']; $stageId <= $staticStageTrainMaxStageInfo['id']; $stageId++){
            //获取征程训练信息
            $staticStageTrainInfo = Static_Data::getStageTrainInfo($stageId);
            if (empty($staticStageTrainInfo)){
                E(Constant_Status::CONFIG_ERROR);
            }

            //奖励
            if (!empty($staticStageTrainInfo['reward_detail_id'])){
                $reward =  Static_Data::getRewardDetailInfo($staticStageTrainInfo['reward_detail_id']);
                if(isset($reward['awards']) && $reward['awards']) {
                    tt_reward_to_exchange($reward['awards'], $exchange);
                }
            }
            $num++;
        }

        //--1.发奖励
        $exchangeRes = M('User_Player')->exchange($exchange);


        //下一关信息
        $staticNextStageInfo = Static_Data::getStageTrainInfo($staticStageTrainMaxStageInfo['next_id']);
        $currStageId = !empty($staticNextStageInfo) ? $staticNextStageInfo['id'] : $staticStageTrainMaxStageInfo['id'];

        //--2.更新最后一次通关关卡id
        $updateStageInfo = array('last_stage_train_id' => $staticStageTrainMaxStageInfo['id'], 'curr_stage_train_id' => $currStageId);
        $this->redis->setPlayerStageTrainInfo($this->uid, $updateStageInfo, $this->playerExpireTime);

        $date = date('Ymd');
        //计数
        Redis('PlayerExtra')->setPlayerDate($this->uid, $date, ['stage_train_fight_times' => $fightTimesInfo['used_num'] + $num]);

        //挑战日志
        M('Common_Tracer')->trace(Model_Common_Tracer::TRAIN_STAGE_ROLLING, $this->uid, $num, $currStaticStageTrainInfo['level']);

        //更新红点
        //M('User_Flag')->triggerFlag($this->uid, 'stage');

        return array(
            'exchange'   => $exchangeRes,
        );
    }

    /**
     * @desc 获取训练赛任务列表
     * @param $isReturnFlag    int 是否只返回领奖状态
     * @return array|int
     * @throws Exception
     */
    public function getTrainStageTaskList($isReturnFlag=0){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $list = array();

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //等级
        $playerStageTrainInfo['level']               = !empty($playerStageTrainInfo['level']) ? $playerStageTrainInfo['level'] : 1;
        $playerStageTrainInfo['curr_stage_train_id'] = !empty($playerStageTrainInfo['curr_stage_train_id']) ? $playerStageTrainInfo['curr_stage_train_id'] : 1;
        $playerStageTrainInfo['last_stage_train_id'] = !empty($playerStageTrainInfo['last_stage_train_id']) ? $playerStageTrainInfo['last_stage_train_id'] : 0;
        $playerStageTrainInfo['sweep_num']           = !empty($playerStageTrainInfo['sweep_num']) ? $playerStageTrainInfo['sweep_num'] : 0;
        $playerStageTrainInfo['buy_energy_num']      = !empty($playerStageTrainInfo['buy_energy_num']) ? $playerStageTrainInfo['buy_energy_num'] : 0;

        //当前换卡等级
        $staticCurrStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['curr_stage_train_id']);
        $playerStageTrainInfo['curr_stage_level'] = $staticCurrStageTrainInfo['level'];

        //最后通关关卡号
        $playerStageTrainInfo['last_stage_no'] = 0;
        if (!empty($playerStageTrainInfo['last_stage_train_id'])){
            $staticStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['last_stage_train_id']);
            if ($staticStageTrainInfo['level'] == $playerStageTrainInfo['curr_stage_level']){
                $playerStageTrainInfo['last_stage_no'] = $staticStageTrainInfo['stage_no'];
            }
        }

        $isReturnReward = empty($isReturnFlag) ? 1 : 0;

        $stageTrainTaskTypeList = Static_Data::getStageTrainTaskTypeList();

        if (!empty($stageTrainTaskTypeList)){
            foreach ($stageTrainTaskTypeList as $stageTrainTaskTypeRow){

                $staticStageTrainTaskList = Static_Data::getStageTrainTaskListByType($stageTrainTaskTypeRow['type']);
                if (!empty($staticStageTrainTaskList)){
                    foreach ($staticStageTrainTaskList as $key => $staticStageTrainTaskRow){

                        //获取征程训练任务信息
                        $staticStageTrainTaskInfo = Static_Data::getStageTrainTaskInfo($staticStageTrainTaskRow['id']);
                        if (empty($staticStageTrainTaskInfo)){
                            continue;
                        }

                        //获取玩家征程训练任务奖励信息
                        $playerStageTrainTaskRewardInfo = $this->redis->getPlayerStageTrainTaskRewardInfo($this->uid, $staticStageTrainTaskInfo['id']);

                        //最后一条无论是否领奖都显示
                        if ($key == (count($staticStageTrainTaskList) - 1) && empty($isReturnFlag)){
                            $list[] = $this->_formatTrainStageTaskInfo($staticStageTrainTaskInfo, $playerStageTrainInfo, $playerStageTrainTaskRewardInfo, $isReturnReward);
                            break;
                        }

                        //已领取的不显示
                        if (!empty($playerStageTrainTaskRewardInfo['gain_reward_time'])){
                            continue;
                        }

                        //未达成或者已达成未领奖则显示此数据
                        $formatTrainStageTaskInfo = $this->_formatTrainStageTaskInfo($staticStageTrainTaskInfo, $playerStageTrainInfo, $playerStageTrainTaskRewardInfo);

                        if (!empty($isReturnFlag) && $formatTrainStageTaskInfo['reward_status'] == 1){
                            return 1;
                        }

                        //此类型没有可领奖数据
                        if (!empty($isReturnFlag) && $formatTrainStageTaskInfo['reward_status'] == 0){
                            break;
                        }

                        if ($formatTrainStageTaskInfo['reward_status'] != 2){
                            $list[] = $formatTrainStageTaskInfo;
                            break;
                        }
                    }
                }
            }
        }

        if (!empty($isReturnFlag)){
            return 0;
        }

        return array('list' => $list);
    }


    /**
     * @desc 格式化成就任务信息
     * @param $staticTaskInfo        array 静态成就任务数据
     * @param $playerStageTrainInfo  array 玩家数据
     * @param $playerTaskRewardInfo  array 玩家任务领奖信息
     * @param $isReturnReward        int   是否返回奖励
     * @return array
     * @throws Exception
     */
    private function _formatTrainStageTaskInfo($staticTaskInfo, $playerStageTrainInfo, $playerTaskRewardInfo, $isReturnReward=1){
        $rewardList = array();
        if (!empty($staticTaskInfo['reward_detail_id']) && !empty($isReturnReward)){
            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
        }

        //reward_status 0:不可领取 1:可领取 2:已领取
        $rewardStatus = 0;

        $hasNum = 0;
        $conditionNum = 0;

        //1:指定等级的关卡 2:指定等级 3:指定等级所有关卡 4:指定累计扫荡次数 5:购买行动力
        switch ($staticTaskInfo['type']){
            //指定等级的关卡
            case 1:
                if ($playerStageTrainInfo['curr_stage_level'] > $staticTaskInfo['level'] || ($playerStageTrainInfo['curr_stage_level'] == $staticTaskInfo['level'] && $playerStageTrainInfo['last_stage_no'] >= $staticTaskInfo['condition_num'])){
                    $rewardStatus = 1;
                    if (!empty($playerTaskRewardInfo['gain_reward_time'])){
                        $rewardStatus = 2;
                    }
                }

                if ($playerStageTrainInfo['curr_stage_level'] > $staticTaskInfo['level']){
                    //获取征程训练同等级最大关卡信息
                    $staticStageTrainMaxStageInfo = Static_Data::getStageTrainMaxStageInfo($staticTaskInfo['level']);
                    $hasNum = $staticStageTrainMaxStageInfo['stage_no'];
                }elseif($playerStageTrainInfo['curr_stage_level'] == $staticTaskInfo['level']){
                    $hasNum = $playerStageTrainInfo['last_stage_no'];
                }else{
                    $hasNum = 0;
                }

                $conditionNum = $staticTaskInfo['condition_num'];
                break;
            //指定等级
            case 2:
                if ($playerStageTrainInfo['level'] >= $staticTaskInfo['level']){
                    $rewardStatus = 1;
                    if (!empty($playerTaskRewardInfo['gain_reward_time'])){
                        $rewardStatus = 2;
                    }
                }

                $hasNum = $playerStageTrainInfo['level'];
                $conditionNum = $staticTaskInfo['level'];
                break;
            //指定等级所有关卡
            case 3:
                //获取征程训练同等级最大关卡信息
                $staticStageTrainMaxStageInfo = Static_Data::getStageTrainMaxStageInfo($staticTaskInfo['level']);

                if ($playerStageTrainInfo['curr_stage_level'] > $staticTaskInfo['level'] || ($playerStageTrainInfo['curr_stage_level'] == $staticTaskInfo['level'] && $playerStageTrainInfo['last_stage_no'] >= $staticStageTrainMaxStageInfo['stage_no'])){
                    $rewardStatus = 1;
                    if (!empty($playerTaskRewardInfo['gain_reward_time'])){
                        $rewardStatus = 2;
                    }
                }

                if ($playerStageTrainInfo['curr_stage_level'] > $staticTaskInfo['level']){
                    $hasNum = $staticStageTrainMaxStageInfo['stage_no'];
                }elseif($playerStageTrainInfo['curr_stage_level'] == $staticTaskInfo['level']){
                    $hasNum = $playerStageTrainInfo['last_stage_no'];
                }else{
                    $hasNum = 0;
                }

                $conditionNum = $staticStageTrainMaxStageInfo['stage_no'];
                break;
            //指定累计扫荡次数
            case 4:
                if ($playerStageTrainInfo['sweep_num'] >= $staticTaskInfo['condition_num']){
                    $rewardStatus = 1;
                    if (!empty($playerTaskRewardInfo['gain_reward_time'])){
                        $rewardStatus = 2;
                    }
                }

                $hasNum = $playerStageTrainInfo['sweep_num'];
                $conditionNum = $staticTaskInfo['condition_num'];
                break;
            //购买行动力
            case 5:
                if ($playerStageTrainInfo['buy_energy_num'] >= $staticTaskInfo['condition_num']){
                    $rewardStatus = 1;
                    if (!empty($playerTaskRewardInfo['gain_reward_time'])){
                        $rewardStatus = 2;
                    }
                }

                $hasNum = $playerStageTrainInfo['buy_energy_num'];
                $conditionNum = $staticTaskInfo['condition_num'];
                break;
        }


        return array(
            'task_id'             => $staticTaskInfo['id'],
            'has_num'             => $hasNum,
            'condition_num'       => $conditionNum,
            'title'               => $staticTaskInfo['title'],
            'reward_status'       => $rewardStatus,
            'reward_list'         => $rewardList,
        );
    }

    /**
     * @desc 领取训练赛任务奖励
     * @param $taskId
     * @return mixed
     * @throws Exception
     */
    public function gainTrainStageTaskReward($taskId){
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取任务信息
        $staticStageTrainTaskInfo = Static_Data::getStageTrainTaskInfo($taskId);
        if (empty($staticStageTrainTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticStageTrainTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageTrainTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取玩家征程训练任务奖励信息
        $playerStageTrainTaskRewardInfo = $this->redis->getPlayerStageTrainTaskRewardInfo($this->uid, $staticStageTrainTaskInfo['id']);

        //是否已领奖
        if (!empty($playerStageTrainTaskRewardInfo['gain_reward_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);
        //等级
        $playerStageTrainInfo['level']               = !empty($playerStageTrainInfo['level']) ? $playerStageTrainInfo['level'] : 1;
        $playerStageTrainInfo['curr_stage_train_id'] = !empty($playerStageTrainInfo['curr_stage_train_id']) ? $playerStageTrainInfo['curr_stage_train_id'] : 1;
        $playerStageTrainInfo['last_stage_train_id'] = !empty($playerStageTrainInfo['last_stage_train_id']) ? $playerStageTrainInfo['last_stage_train_id'] : 0;
        $playerStageTrainInfo['sweep_num']           = !empty($playerStageTrainInfo['sweep_num']) ? $playerStageTrainInfo['sweep_num'] : 0;
        $playerStageTrainInfo['buy_energy_num']      = !empty($playerStageTrainInfo['buy_energy_num']) ? $playerStageTrainInfo['buy_energy_num'] : 0;

        //当前换卡等级
        $staticCurrStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['curr_stage_train_id']);
        $playerStageTrainInfo['curr_stage_level'] = $staticCurrStageTrainInfo['level'];

        $playerStageTrainInfo['last_stage_no'] = 0;
        if (!empty($playerStageTrainInfo['last_stage_train_id'])){
            $staticStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['last_stage_train_id']);
            if ($staticStageTrainInfo['level'] == $playerStageTrainInfo['curr_stage_level']){
                $playerStageTrainInfo['last_stage_no'] = $staticStageTrainInfo['stage_no'];
            }
        }

        //未达成或者已达成未领奖则显示此数据
        $formatTrainStageTaskInfo = $this->_formatTrainStageTaskInfo($staticStageTrainTaskInfo, $playerStageTrainInfo, $playerStageTrainTaskRewardInfo);
        if ($formatTrainStageTaskInfo['reward_status'] != 1){
            E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
        }

        $nowTime = tt_time();
        //--1.设置玩家成就领奖信息
        $this->redis->setPlayerStageTrainTaskRewardInfo($this->uid, $taskId, array('gain_reward_time' => $nowTime), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        //更新红点
        //M('User_Flag')->triggerFlag($this->uid, 'stage');

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 一键领取训练赛任务奖励
     * @throws Exception
     */
    public function oneKeyTrainStageTaskReward(){
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //等级
        $playerStageTrainInfo['level']               = !empty($playerStageTrainInfo['level']) ? $playerStageTrainInfo['level'] : 1;
        $playerStageTrainInfo['curr_stage_train_id'] = !empty($playerStageTrainInfo['curr_stage_train_id']) ? $playerStageTrainInfo['curr_stage_train_id'] : 1;
        $playerStageTrainInfo['last_stage_train_id'] = !empty($playerStageTrainInfo['last_stage_train_id']) ? $playerStageTrainInfo['last_stage_train_id'] : 0;
        $playerStageTrainInfo['sweep_num']           = !empty($playerStageTrainInfo['sweep_num']) ? $playerStageTrainInfo['sweep_num'] : 0;
        $playerStageTrainInfo['buy_energy_num']      = !empty($playerStageTrainInfo['buy_energy_num']) ? $playerStageTrainInfo['buy_energy_num'] : 0;

        //当前换卡等级
        $staticCurrStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['curr_stage_train_id']);
        $playerStageTrainInfo['curr_stage_level'] = $staticCurrStageTrainInfo['level'];

        //最后通关关卡号
        $playerStageTrainInfo['last_stage_no'] = 0;
        if (!empty($playerStageTrainInfo['last_stage_train_id'])){
            $staticStageTrainInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['last_stage_train_id']);
            if ($staticStageTrainInfo['level'] == $playerStageTrainInfo['curr_stage_level']){
                $playerStageTrainInfo['last_stage_no'] = $staticStageTrainInfo['stage_no'];
            }
        }

        $exchange = array();
        $nowTime = tt_time();

        $stageTrainTaskTypeList = Static_Data::getStageTrainTaskTypeList();

        if (!empty($stageTrainTaskTypeList)){
            foreach ($stageTrainTaskTypeList as $stageTrainTaskTypeRow){

                $staticStageTrainTaskList = Static_Data::getStageTrainTaskListByType($stageTrainTaskTypeRow['type']);
                if (!empty($staticStageTrainTaskList)){
                    foreach ($staticStageTrainTaskList as $key => $staticStageTrainTaskRow){

                        //获取征程训练任务信息
                        $staticStageTrainTaskInfo = Static_Data::getStageTrainTaskInfo($staticStageTrainTaskRow['id']);
                        if (empty($staticStageTrainTaskInfo)){
                            continue;
                        }

                        //获取玩家征程训练任务奖励信息
                        $playerStageTrainTaskRewardInfo = $this->redis->getPlayerStageTrainTaskRewardInfo($this->uid, $staticStageTrainTaskInfo['id']);

                        //已领取的不显示
                        if (!empty($playerStageTrainTaskRewardInfo['gain_reward_time'])){
                            continue;
                        }

                        //未达成或者已达成未领奖则显示此数据
                        $formatTrainStageTaskInfo = $this->_formatTrainStageTaskInfo($staticStageTrainTaskInfo, $playerStageTrainInfo, $playerStageTrainTaskRewardInfo, 0);

                        //不可领取(所有当前类型都跳出)
                        if (empty($formatTrainStageTaskInfo['reward_status'])){
                            break;
                        }

                        if ($formatTrainStageTaskInfo['reward_status'] == 1){
                            if (!empty($staticStageTrainTaskInfo['reward_detail_id'])){
                                //获取奖励奖品
                                $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageTrainTaskInfo['reward_detail_id']);
                                if (!empty($rewardDetailInfo)){
                                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                                    //--1.设置玩家成就领奖信息
                                    $this->redis->setPlayerStageTrainTaskRewardInfo($this->uid, $staticStageTrainTaskInfo['id'], array('gain_reward_time' => $nowTime), $this->playerExpireTime);
                                }
                            }
                        }

                    }
                }
            }
        }

        //--2.领取奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        //更新红点
        //M('User_Flag')->triggerFlag($this->uid, 'stage');

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 获取训练赛升级信息
     * @throws Exception
     * @return array
     */
    public function getStageUpgradeInfo(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //玩家关卡阵容检测
        $lineupId = $lineupModel->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (empty($lineupId)){
            E(Constant_Status::STAGE_LINEUP_EMPTY);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //等级
        $playerStageTrainInfo['level'] = !empty($playerStageTrainInfo['level']) ? $playerStageTrainInfo['level'] : 1;
        $playerStageTrainInfo['curr_stage_train_id'] = !empty($playerStageTrainInfo['curr_stage_train_id']) ? $playerStageTrainInfo['curr_stage_train_id'] : 1;
        $playerStageTrainInfo['last_stage_train_id'] = !empty($playerStageTrainInfo['last_stage_train_id']) ? $playerStageTrainInfo['last_stage_train_id'] : 0;

        //当前训练等级静态数据
        $staticStageTrainLevelInfo = Static_Data::getStageTrainLevelInfo($playerStageTrainInfo['level']);
        if (empty($staticStageTrainLevelInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //是否有下一等级
        $nextDropInfo = array();
        $nextLevel = $playerStageTrainInfo['level'] + 1;
        $staticNextStageTrainLevelInfo = Static_Data::getStageTrainLevelInfo($nextLevel);
        if (empty($staticNextStageTrainLevelInfo)){
            $nextLevel = $playerStageTrainInfo['level'];
        }else{
            //下一等级掉落包概率
            $staticNextStageTrainDropInfo = Static_Data::getStageTrainDropInfo($staticNextStageTrainLevelInfo['train_drop_id']);

            $nextDropInfo = array(
                'reward_detail_id1_probability' => !empty($staticNextStageTrainDropInfo['reward_detail_id1_probability']) ? $staticNextStageTrainDropInfo['reward_detail_id1_probability'] : 0,
                'reward_detail_id2_probability' => !empty($staticNextStageTrainDropInfo['reward_detail_id2_probability']) ? $staticNextStageTrainDropInfo['reward_detail_id2_probability'] : 0,
                'reward_detail_id3_probability' => !empty($staticNextStageTrainDropInfo['reward_detail_id3_probability']) ? $staticNextStageTrainDropInfo['reward_detail_id3_probability'] : 0,
                'reward_detail_id4_probability' => !empty($staticNextStageTrainDropInfo['reward_detail_id4_probability']) ? $staticNextStageTrainDropInfo['reward_detail_id4_probability'] : 0,
                'reward_detail_id5_probability' => !empty($staticNextStageTrainDropInfo['reward_detail_id5_probability']) ? $staticNextStageTrainDropInfo['reward_detail_id5_probability'] : 0,
            );

            //可升级红点设置查看时间
            /*if ($playerStageTrainInfo['curr_stage_train_id'] == $playerStageTrainInfo['last_stage_train_id'] && empty($playerStageTrainInfo['train_upgrade_view_time'])){
                $this->redis->setPlayerStageTrainInfo($this->uid, array('train_upgrade_view_time' => tt_time()), $this->playerExpireTime);
                //更新红点
                M('User_Flag')->triggerFlag($this->uid, 'stage');
            }*/
        }

        //已通关关卡信息
        $stageLevel = 0;
        if (!empty($playerStageTrainInfo['last_stage_train_id'])){
            $staticLastStageInfo = Static_Data::getStageTrainInfo($playerStageTrainInfo['last_stage_train_id']);

            $staticStageTrainMaxStageInfo = Static_Data::getStageTrainMaxStageInfo($staticLastStageInfo['level']);
            if ($staticLastStageInfo['stage_no'] >= $staticStageTrainMaxStageInfo['stage_no']){
                $stageLevel = $staticLastStageInfo['level'];
            }else{
                $stageLevel = ($staticLastStageInfo['level'] - 1) > 0 ? $staticLastStageInfo['level'] - 1 : 0;
            }
        }

        //升级关卡等级条件
        if (!empty($staticStageTrainLevelInfo['stage_train_id'])){
            $staticStageInfo = Static_Data::getStageTrainInfo($staticStageTrainLevelInfo['stage_train_id']);
        }

        //获取奖励奖品
        $rewardList = array();
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageTrainLevelInfo['reward_detail_id']);
        if (!empty($rewardDetailInfo)){
            $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);
        }

        $staticStageTrainLevelInfo['next_level'] = $nextLevel;

        //当前等级掉落包概率
        $staticStageTrainDropInfo = Static_Data::getStageTrainDropInfo($staticStageTrainLevelInfo['train_drop_id']);
        $currDropInfo = array(
            'reward_detail_id1_probability' => !empty($staticStageTrainDropInfo['reward_detail_id1_probability']) ? $staticStageTrainDropInfo['reward_detail_id1_probability'] : 0,
            'reward_detail_id2_probability' => !empty($staticStageTrainDropInfo['reward_detail_id2_probability']) ? $staticStageTrainDropInfo['reward_detail_id2_probability'] : 0,
            'reward_detail_id3_probability' => !empty($staticStageTrainDropInfo['reward_detail_id3_probability']) ? $staticStageTrainDropInfo['reward_detail_id3_probability'] : 0,
            'reward_detail_id4_probability' => !empty($staticStageTrainDropInfo['reward_detail_id4_probability']) ? $staticStageTrainDropInfo['reward_detail_id4_probability'] : 0,
            'reward_detail_id5_probability' => !empty($staticStageTrainDropInfo['reward_detail_id5_probability']) ? $staticStageTrainDropInfo['reward_detail_id5_probability'] : 0,
        );

        return array(
            'reward_list'          => $rewardList,
            'level_info'           => $staticStageTrainLevelInfo,
            'player_upgrade_info'  => array('level' => $playerStageTrainInfo['level'], 'stage_level' => $stageLevel),
            'drop_info'            => array('curr_drop_info' => $currDropInfo, 'next_drop_info' => $nextDropInfo),
            'condition_stage_info' => array(
                'stage_level' => !empty($staticStageInfo['level']) ? $staticStageInfo['level'] : 0,
            )
        );
    }

    /**
     * @desc 训练赛升级
     * @throws Exception
     * @return array
     */
    public function trainStageUpgrade(){
        //加锁
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        /** @var Model_User_Lineup $lineupModel */
        $lineupModel = M('User_Lineup');

        //玩家关卡阵容检测
        $lineupId = $lineupModel->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (empty($lineupId)){
            E(Constant_Status::STAGE_LINEUP_EMPTY);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //等级
        $playerStageTrainInfo['level']               = !empty($playerStageTrainInfo['level']) ? $playerStageTrainInfo['level'] : 1;
        $playerStageTrainInfo['last_stage_train_id'] = !empty($playerStageTrainInfo['last_stage_train_id']) ? $playerStageTrainInfo['last_stage_train_id'] : 0;

        if (empty($playerStageTrainInfo['last_stage_train_id'])){
            E(Constant_Status::STAGE_TRAIN_FIGHT_IS_NOT_FINISH);
        }

        //当前训练等级静态数据
        $staticStageTrainLevelInfo = Static_Data::getStageTrainLevelInfo($playerStageTrainInfo['level']);
        if (empty($staticStageTrainLevelInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //是否打过指定关卡ID
        if ($playerStageTrainInfo['last_stage_train_id'] < $staticStageTrainLevelInfo['stage_train_id']){
            E(Constant_Status::STAGE_TRAIN_FIGHT_IS_NOT_FINISH);
        }

        //是否有下一等级
        $nextLevel = $playerStageTrainInfo['level'] + 1;
        $staticNextStageTrainLevelInfo = Static_Data::getStageTrainLevelInfo($nextLevel);
        if (empty($staticNextStageTrainLevelInfo)){
            E(Constant_Status::STAGE_TRAIN_UPGRADE_LEVEL_MAX);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageTrainLevelInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $exchange = array();
        //消耗资源
        tt_cost_to_exchange(array(array($staticStageTrainLevelInfo['cost_type1'] , 0 , $staticStageTrainLevelInfo['cost_num1']), array($staticStageTrainLevelInfo['cost_type2'] , 0 , $staticStageTrainLevelInfo['cost_num2'])), $exchange);

        //获得升级奖励
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        //升级
        $this->redis->setPlayerStageTrainInfo($this->uid, array('level' => $nextLevel, 'train_upgrade_view_time' => 0), $this->playerExpireTime);

        //更新红点
        //M('User_Flag')->triggerFlag($this->uid, 'stage');

        return array(
            'exchange'        => $exchangeRes,
        );
    }

    /**
     * @desc 购买训练赛精力
     * @param int $num 扫荡次数
     * @throws Exception
     * @return array
     */
    public function buyStageTrainEnergy($num){
        //加锁
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //免费次数
        $playerStageTrainInfo['buy_energy_last_day'] = !empty($playerStageTrainInfo['buy_energy_last_day']) ? $playerStageTrainInfo['buy_energy_last_day'] : 0;
        $playerStageTrainInfo['buy_energy_last_day_num'] = !empty($playerStageTrainInfo['buy_energy_last_day_num']) ? $playerStageTrainInfo['buy_energy_last_day_num'] : 0;

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE_TRAIN, true);

        //获取训练赛扫荡精力次数信息
        $buyEnergyNumInfo = $this->_getBuyEnergyNumInfo($playerStageTrainInfo['buy_energy_last_day'], $playerStageTrainInfo['buy_energy_last_day_num'], $config);

        //剩余可购买次数不足
        if (empty($buyEnergyNumInfo['remain_buy_num']) || $buyEnergyNumInfo['remain_buy_num'] < $num){
            E(Constant_Status::STAGE_TRAIN_ENERGY_BUY_NUM_NOT_ENOUGH);
        }

        //--1.扣除玩家资源
        $exchange = array();
        tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_DIAMOND, 0 , $config['buy_energy_cost_diamond_num'] * $num)), $exchange);

        //--2.获得精力
        tt_reward_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_STAGE_TRAIN_ENERGY, 0, $num)), $exchange);

        $date = date('Ymd');

        $buyEnergyLastDayNum = $num;
        //--3.记录购买精力日期和次数
        if ($playerStageTrainInfo['buy_energy_last_day'] == $date){
            $buyEnergyLastDayNum += $playerStageTrainInfo['buy_energy_last_day_num'];
        }

        $this->redis->setPlayerStageTrainInfo($this->uid, array('buy_energy_last_day' => $date, 'buy_energy_last_day_num' => $buyEnergyLastDayNum), $this->playerExpireTime);

        //--4.累计购买次数累加
        $this->redis->hIncrByPlayerStageTrainInfo($this->uid, array('buy_energy_num' => $num), $this->playerExpireTime);

        //发奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        //更新红点
        //M('User_Flag')->triggerFlag($this->uid, 'stage');

        return array(
            'exchange'        => $exchangeRes,
        );
    }

    /**
     * @desc 获取训练赛扫荡精力次数信息
     * @param $buyEnergyLastDay
     * @param $buyEnergyLastDayNum
     * @param $config
     * @return array
     * @throws Exception
     */
    private function _getBuyEnergyNumInfo($buyEnergyLastDay, $buyEnergyLastDayNum, $config=array()){
        //已购买次数
        $hasBuyNum = 0;

        $date = date('Ymd');
        //已使用免费次数
        if (!empty($buyEnergyLastDay) && $buyEnergyLastDay == $date){
            $hasBuyNum = !empty($buyEnergyLastDayNum) ? $buyEnergyLastDayNum : 0;
        }

        $player = Redis('Player')->getPlayerById($this->uid, ['id', 'vip']);

        if (empty($config)){
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_STAGE_TRAIN, true);
        }

        $config['energy_buy_num_limit'] += M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_TRAIN_STAGE_ENERGY_BUY_NUM, $player['vip']);

        //剩余可购买次数
        $remainBuyNum = ($config['energy_buy_num_limit'] - $hasBuyNum) > 0 ? $config['energy_buy_num_limit'] - $hasBuyNum : 0;

        return array('remain_buy_num' => $remainBuyNum, 'has_buy_num' => $hasBuyNum, 'energy_buy_num_limit' => $config['energy_buy_num_limit']);
    }

    /**
     * @desc 获取征程训练赛宝箱
     * @return array|mixed|string
     * @throws Exception
     */
    public function getStageTrainItemList(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $itemIdList = Static_Data::getStageTrainItemList();

        $itemList = array();
        foreach ($itemIdList as $itemId){
            $itemInfo = Static_Data::getItemInfo($itemId);
            $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $itemId, ['num']);

            $ary = explode(':', $itemInfo['drop_ids']);
            $staticDropInfo = Static_Data::getDropInfo($ary[0]);
            $info = array('id' => $itemInfo['id'], 'name' => $itemInfo['name'], 'icon' => $itemInfo['icon'], 'intro' => $staticDropInfo['intro'], 'quality' => $itemInfo['quality']);

            $info['has_num'] = !empty($bagInfo['num']) ? $bagInfo['num'] : 0;

            //手气值
            $bingo = empty($ary[2]) ? 0 : $ary[2];
            //玩家手气值
            $playerBingoInfo = Redis('PlayerBag')->getDrop($this->uid, $ary[0], ['bingo']);

            $info['player_bingo'] = (int)$playerBingoInfo['bingo'];
            $info['bingo'] = (int)$bingo;

            $itemList[] = $info;
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //积分
        $playerStageTrainInfo['curr_box_score'] = !empty($playerStageTrainInfo['curr_box_score']) ? $playerStageTrainInfo['curr_box_score'] : 0;

        $playerStageTrainInfo['curr_box_task_id'] = !empty($playerStageTrainInfo['curr_box_task_id']) ? $playerStageTrainInfo['curr_box_task_id'] : 0;
        //当前积分任务ID
        if ($playerStageTrainInfo['curr_box_task_id'] <= 0){
            $this->addLock();

            $boxTaskId = $this->_randBoxTaskId();
            if (!empty($boxTaskId)){
                $updateStageInfo['curr_box_task_id'] = $playerStageTrainInfo['curr_box_task_id'] = $boxTaskId;
            }
        }

        if (!empty($updateStageInfo)){
            $this->redis->setPlayerStageTrainInfo($this->uid, $updateStageInfo, $this->playerExpireTime);
        }

        $staticStageTrainBoxTaskInfo = Static_Data::getStageTrainBoxTaskInfo($playerStageTrainInfo['curr_box_task_id']);

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageTrainBoxTaskInfo['reward_detail_id']);
        if (!empty($rewardDetailInfo)){
            $staticStageTrainBoxTaskInfo['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
        }

        return array('item_list' => $itemList, 'box_task_info' => array('condition_num' => $staticStageTrainBoxTaskInfo['condition_num'], 'curr_box_score' => $playerStageTrainInfo['curr_box_score'], 'reward_list' => $staticStageTrainBoxTaskInfo['reward_list']));
    }

    /**
     * @desc 设置积分
     * @param $staticItemInfo
     * @param $num
     * @return array
     * @throws Exception
     */
    public function setBoxScore($staticItemInfo, $num){
        $currAddScore = 0;
        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        //等级
        $playerStageTrainInfo['level'] = !empty($playerStageTrainInfo['level']) ? $playerStageTrainInfo['level'] : 1;

        //积分
        $playerStageTrainInfo['curr_box_score'] = !empty($playerStageTrainInfo['curr_box_score']) ? $playerStageTrainInfo['curr_box_score'] : 0;

        if (!empty($staticItemInfo['extra']) && is_numeric($staticItemInfo['extra'])){
            $currAddScore = $staticItemInfo['extra'] * $num;
            //设置当前积分
            $this->redis->setPlayerStageTrainInfo($this->uid, array('curr_box_score' => $playerStageTrainInfo['curr_box_score'] + $currAddScore), $this->playerExpireTime);
            //累计积分累加
            $this->redis->hIncrByPlayerStageTrainInfo($this->uid, array('total_box_score' => $currAddScore), $this->playerExpireTime);
        }

        //当前训练等级静态数据
        $staticStageTrainLevelInfo = Static_Data::getStageTrainLevelInfo($playerStageTrainInfo['level']);

        return array($currAddScore, $staticStageTrainLevelInfo['append_ratio']);
    }

    /**
     * @desc 随机训练宝箱任务
     * @return int|string
     * @throws Exception
     */
    private function _randBoxTaskId(){
        $weightList = array();

        //获取征程训练宝箱任务列表
        $stageTrainBoxTaskList = Static_Data::getStageTrainBoxTaskList();
        if (!empty($stageTrainBoxTaskList)){
            foreach ($stageTrainBoxTaskList as $stageTrainBoxTaskRow){
                $staticStageTrainBoxTaskInfo = Static_Data::getStageTrainBoxTaskInfo($stageTrainBoxTaskRow['id']);

                $weightList[$staticStageTrainBoxTaskInfo['id']] = $staticStageTrainBoxTaskInfo['weight'];
            }
        }

        $chosenId = tt_random_by_weight($weightList);
        if ($chosenId <= 0){
            E(Constant_Status::CONFIG_ERROR);
        }

        return $chosenId;
    }

    /**
     * @desc 领取训练赛宝箱任务奖励
     * @return mixed
     * @throws Exception
     */
    public function gainTrainStageTaskBoxReward(){
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_STAGE_TRAIN)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取玩家征程训练信息
        $playerStageTrainInfo = $this->redis->getPlayerStageTrainInfo($this->uid);

        $playerStageTrainInfo['curr_box_task_id'] = !empty($playerStageTrainInfo['curr_box_task_id']) ? $playerStageTrainInfo['curr_box_task_id'] : 0;
        $playerStageTrainInfo['curr_box_score'] = !empty($playerStageTrainInfo['curr_box_score']) ? $playerStageTrainInfo['curr_box_score'] : 0;

        if (empty($playerStageTrainInfo['curr_box_task_id'])){
            E(Constant_Status::PARAM_ERROR);
        }

        $exchange = array();
        $nowTime = tt_time();

        $currBoxTaskId = $playerStageTrainInfo['curr_box_task_id'];
        $currBoxScore = $playerStageTrainInfo['curr_box_score'];

        while(true){
            if (empty($currBoxTaskId)){
                break;
            }
            //获取任务信息
            $staticStageTrainBoxTaskInfo = Static_Data::getStageTrainBoxTaskInfo($currBoxTaskId);
            if (empty($staticStageTrainBoxTaskInfo)){
                break;
            }

            if (empty($staticStageTrainBoxTaskInfo['reward_detail_id'])){
                break;
            }

            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticStageTrainBoxTaskInfo['reward_detail_id']);
            if (empty($rewardDetailInfo)){
                break;
            }

            //积分是否足够
            if ($currBoxScore < $staticStageTrainBoxTaskInfo['condition_num']){
                break;
            }

            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);

            //--1.设置玩家成就领奖信息
            $this->redis->setPlayerStageTrainBoxRewardInfo($this->uid, $currBoxTaskId, array('gain_reward_time' => $nowTime), $this->playerExpireTime);

            //--2.领奖次数设置
            $this->redis->hIncrByPlayerStageTrainBoxRewardInfo($this->uid, $currBoxTaskId, array('num' => 1), $this->playerExpireTime);

            //积分扣减
            $currBoxScore -= $staticStageTrainBoxTaskInfo['condition_num'];
            //随机下一个任务
            $currBoxTaskId = $this->_randBoxTaskId();
        }

        //--3.玩家当前积分扣减
        $this->redis->setPlayerStageTrainInfo($this->uid, array('curr_box_score' => $currBoxScore, 'curr_box_task_id' => $currBoxTaskId), $this->playerExpireTime);

        if (empty($exchange) || empty($currBoxTaskId)){
            E(Constant_Status::REWARD_CONDITION_NUM_NOT_ENOUGH);
        }
        //--4.领取奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        //更新红点
        //M('User_Flag')->triggerFlag($this->uid, 'stage');

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 获取试炼战斗次数信息
     * @param $playerId
     * @return array
     */
    public function getTrainFightTimesInfo($playerId){
        //次数
        $player = Redis('Player')->getPlayerById($playerId, ['id', 'vip']);
        $fightLimitNum = M('User_VipPrivilege')->vvip(Model_User_VipPrivilege::VIP_TYPE_STAGE_TRAIN_FIGHT, $player['vip']);

        //每人每日限制次数上限
        $date = date('Ymd');
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($playerId, $date, ['stage_train_fight_times']);
        $times = !empty($playerDateInfo['stage_train_fight_times']) ? $playerDateInfo['stage_train_fight_times'] : 0;

        $remainNum = ($fightLimitNum - $times) > 0 ? $fightLimitNum - $times : 0;

        return array(
            'limit_num'  => $fightLimitNum,
            'used_num'   => $times,
            'remain_num' => $remainNum
        );
    }


    /**
     * @desc 获取当日免费广告次数
     * @param $playerId
     * @param $date
     * @return int|mixed
     */
    private function _getAdFreeNum($playerId, $date){
        //广告免费次数
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($playerId, $date, ['ad_stage_fast_train_num', 'ad_stage_fast_train_used_num']);
        $playerDateInfo['ad_stage_fast_train_num'] = !empty($playerDateInfo['ad_stage_fast_train_num']) ? $playerDateInfo['ad_stage_fast_train_num'] : 0;
        $playerDateInfo['ad_stage_fast_train_used_num'] = !empty($playerDateInfo['ad_stage_fast_train_used_num']) ? $playerDateInfo['ad_stage_fast_train_used_num'] : 0;

        $adHasFreeNum = $playerDateInfo['ad_stage_fast_train_num'] - $playerDateInfo['ad_stage_fast_train_used_num'];
        $adHasFreeNum = ($adHasFreeNum >= 0) ? $adHasFreeNum : 0;

        return [$playerDateInfo['ad_stage_fast_train_num'], $adHasFreeNum, $playerDateInfo['ad_stage_fast_train_used_num']];
    }

    /**
     * @desc 增加广告免费次数
     * @param $num
     * @return true
     */
    public function addAdFreeNum($num){
        $date = date("Ymd");
        //广告免费次数
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['ad_stage_fast_train_num']);
        if (empty($playerDateInfo['ad_stage_fast_train_num'])){
            Redis('PlayerExtra')->hIncrByPlayerDate($this->uid, $date, ['ad_stage_fast_train_num' => $num]);
        }

        return true;
    }
}

