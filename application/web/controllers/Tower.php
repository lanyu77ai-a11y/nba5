<?php
// 巅峰之路
class TowerController extends Parent_Controller_UserCommon {

    /**
     * 关卡列表
     */
    public function getTowerListAction(){
        $result = M("User_Tower")->getTowerList();
        $this->response($result);
    }

    /**
     * 获取关卡详情
     */
    public function getTowerInfoAction(){
        $towerId = $this->get("tower_id");
        if (empty($towerId) || !tt_is_int($towerId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Tower")->getTowerInfo($towerId);
        $this->response($result);
    }

    /**
     * 挑战关卡
     */
    public function towerFightAction(){
        $towerId = $this->post("tower_id");
        if (empty($towerId) || !tt_is_int($towerId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Tower")->towerFight($towerId);
        $this->response($result);
    }

    /**
     * 关卡扫荡
     */
    public function towerSweptAction(){
        $result = M("User_Tower")->towerSwept();
        $this->response($result);
    }

    /**
     * 扫荡奖励列表
     */
    public function sweptTowerRewardAction(){
        $result = M("User_Tower")->sweptTowerReward();
        $this->response($result);
    }

    /**
     * 获取关卡列表
     * @throws Exception
     */
    public function getTowerTypeListAction(){
        $towerId = $this->post("tower_id");
        if (empty($towerId) || !tt_is_int($towerId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Tower")->getTowerTypeList($towerId);
        $this->response($result);
    }

    /**
     * 随机的爬塔buff列表
     * @throws Exception
     */
    public function getRandomBuffListAction(){
        $floor = $this->get("floor");
        if (!tt_is_int($floor)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Tower")->getRandomBuffList($floor);
        $this->response($result);
    }

    /**
     * 选择buff
     * @throws Exception
     */
    public function selectTowerBuffAction(){
        $towerBuffId = $this->post("tower_buff_id");
        $floor = (int)$this->post("floor");
        if (empty($towerBuffId) || !tt_is_int($towerBuffId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Tower")->selectTowerBuff($towerBuffId, $floor);
        $this->response($result);
    }

    /**
     * 获取玩家选择的buff列表详情
     */
    public function getTowerBuffListAction() {
        $result = M("User_Tower")->getTowerBuffList();
        $this->response($result);
    }

    /**
     * 排行
     */
    public function towerRankListAction() {
        $result = M("User_Tower")->towerRankList();
        $this->response($result);
    }

    /**
     * 通行证
     */
    public function getTowerPassportListAction() {
        $result = M("User_Tower")->getTowerPassportList();
        $this->response($result);
    }

    /**
     * 通行证
     */
    public function receiveTowerPassportRewardAction() {
        $result = M("User_Tower")->receiveTowerPassportReward();
        $this->response($result);
    }

    /**
     * 购买特别通行证
     * @throws Exception
     */
    public function buyTowerPassportAction(){
        $extra = array(
            'channel' => $this->post("channel", ''),
            'mode' => $this->post("mode", ''),
            'uri' => $this->post("redirect_web_uri", ''),
            'platform' => $this->post('platform', ''),
            'tx_extra' => $this->post('extra', ''),
        );

        $result = M("User_Tower")->buyTowerPassport($extra);
        $this->response($result);
    }

    /**
     * 章节奖励列表
     */
    public function towerChapterRewardListAction() {
        $result = M("User_Tower")->towerChapterRewardList();
        $this->response($result);
    }

    /**
     * 领取章节奖励
     */
    public function receiveTowerChapterRewardAction() {
        $chapterId = $this->post("chapter_id");
        if (empty($chapterId) || !tt_is_int($chapterId)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Tower")->receiveTowerChapterReward($chapterId);
        $this->response($result);
    }

    /**
     * 可选buff列表
     * @return void
     */
    public function getTowerFloorBuffListAction() {
        $result = M("User_Tower")->getTowerFloorBuffList();
        $this->response($result);
    }

    /**
     * 一键选择所有Buff
     */
    public function autoSelectTowerBuffAction() {
        $result = M("User_Tower")->autoSelectTowerBuff();
        $this->response($result);
    }
}
