<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Lineup.php
 * 摘    要: 布阵控制器
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/5/22
 */


class LineupController extends Parent_Controller_UserCommon {
    /** @var Model_User_Lineup  */
    private $_model;
    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_Lineup");
    }

    /**
     * @desc 获取玩家阵容信息
     * @throws Exception
     */
    public function getLineupInfoAction(){
        $lineupId = (int)$this->get('lineup_id',0);

        if(!tt_is_int($lineupId) || $lineupId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getLineupInfo($lineupId);
        $this->response($result);
    }

    /**
     * @desc 查看他人阵容信息
     * @throws Exception
     */
    public function getOtherLineupInfoAction(){
        $lineupId = (int)$this->get('lineup_id',0);

        if(!tt_is_int($lineupId) || $lineupId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getOtherLineupInfo($lineupId);
        $this->response($result);
    }

    /**
     * @desc 根据类型获取玩家阵容(没有则创建，有则返回阵容)
     * @throws Exception
     */
    public function getLineupByTypeAction(){
        $lineupId = (int)$this->post('lineup_id',0);
        $lineupType = (int)$this->post('type',0);
        $subtype = (int)$this->post('subtype',0);
        $activityId = (int)$this->post('activity_id',0);

        if (empty($lineupId) && empty($lineupType)){
            E(Constant_Status::PARAM_ERROR);
        }

        //限时联赛阵容id不能为空
        if($lineupType == Model_User_Lineup::LINEUP_TYPE_DEADLINE_SEASON && empty($lineupId)){
            E(Constant_Status::DEADLINE_LEAGUE_LINEUP_NOT_CREATE);
        }

        //普通竞技场，3v3的sub_type只能是0
        if(in_array($lineupType, [Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS, Model_User_Lineup::LINEUP_TYPE_PINNACLE_SPORTS_3V3])){
            $subtype = 0;
        }

        $result = $this->_model->getLineupByType($lineupId, $lineupType, $subtype, $activityId);
        $this->response($result);
    }

    /**
     * @desc 根据类型获取玩家阵容列表
     * @throws Exception
     */
    public function getLineupListByTypeAction(){
        $lineupType = (int)$this->get('type',0);

        if(!tt_is_int($lineupType) || $lineupType <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getLineupListByType($lineupType);
        $this->response($result);
    }

    /*
     * 购买赛季阵容扩展
     */
    public function buyLineupPosAction(){
        //$lineupType = $this->post('type', 0);
        $lineupType = 1;//目前只有赛季阵容
        $result = $this->_model->buyLineupPos($lineupType);
        $this->response($result);
    }

    /**
     * @desc 多位置布阵
     * @throws Exception
     */
    public function lineupMoreAction(){
        $lineupId          = $this->post('lineup_id', 0);//阵容id
        $playerCardsIdList = $this->post('player_cards_list', 0);//要上阵的玩家卡牌ids
        $matchTimes        = $this->post('match_times', [1=>36, 2=>36, 3=>36, 4=>36, 5=>36, 6=>12, 7=>12, 8=>12, 9=>12, 10=>12]);//要上阵的玩家卡牌id
        $activityId = (int)$this->post('activity_id',0);//活动ID
        $playerCoachCardsIdList = $this->post('player_coach_cards_list', 0);//要上阵的玩家教练卡牌ids

        if(!tt_is_int($lineupId) || $lineupId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        if (empty($playerCardsIdList) || !is_array($playerCardsIdList)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->lineupMore($lineupId, $playerCardsIdList, $matchTimes, $activityId, $playerCoachCardsIdList);
        $this->response($result);
    }

    /**
     * @desc 更新上场时间
     * @throws Exception
     */
    public function updateMatchTimeAction(){
        $lineupId = $this->post('lineup_id',0);//阵容id
        $matchTimes = $this->post('match_times','');//要上阵的玩家卡牌id
        if(!tt_is_int($lineupId) || $lineupId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }
        if (empty($matchTimes) || !is_array($matchTimes)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->_model->updateMatchTime($lineupId, $matchTimes);

        $this->response($result);
    }

    /**
     * @desc 更新战力（默认布阵走队列更新，需要及时返回更新则前端调用此方法）
     * @throws Exception
     */
    public function updateLineupAbilityAction(){
        $lineupId = (int)$this->post('lineup_id',0);

        if(!tt_is_int($lineupId) || $lineupId <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->updateLineupAbility($lineupId);
        $this->response($result);
    }

    /**
     * @desc 阵容切换
     * @throws Exception
     */
    public function lineupSwitchAction(){
        $targetLineupType    = (int)$this->post('target_lineup_type', 0);//目标阵容类型
        $seasonLineupSubtype = (int)$this->post('season_lineup_subtype', 0);//赛季阵容子类型

        if((!empty($seasonLineupSubtype) && !tt_is_int($seasonLineupSubtype)) || !tt_is_int($targetLineupType) || $targetLineupType <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->lineupSwitch($seasonLineupSubtype, $targetLineupType);
        $this->response($result);
    }

    /**
     * @desc 获取同步阵容列表
     * @throws Exception
     */
    public function getSyncLineupListAction() {
        $sourceLineupType          = (int)$this->get('source_lineup_type', 0);//源阵容类型

        if(!tt_is_int($sourceLineupType) || $sourceLineupType <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->getSyncLineupList($sourceLineupType);
        $this->response($result);
    }

    /**
     * @desc 同步阵容
     * @throws Exception
     */
    public function syncLineupAction() {
        $sourceLineupType = (int)$this->post('source_lineup_type', 0);//源阵容类型
        $types            = $this->post('types', '');//阵容类型

        if (empty($types) || !is_array($types) || !tt_is_int($sourceLineupType) || $sourceLineupType <= 0){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = $this->_model->syncLineup($sourceLineupType, $types);
        $this->response($result);
    }
}