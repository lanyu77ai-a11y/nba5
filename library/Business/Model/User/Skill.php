<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Skill.php
 * 摘    要: 技能逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/08/26
 */

class Model_User_Skill extends Model_User_Base {

    /** @var Model_Redis_Skill $redis */
    private $redis;

    const SKILL_BAR_MAX_NUM = 4;//获取技能栏最大数量

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Skill');
    }

    /**
     * @desc 登陆返回玩家技能列表
     * @return array
     */
    public function getLoginData(){
        $list = array();

        $playerSkillList = $this->redis->getPlayerSkillList($this->uid);
        if (!empty($playerSkillList)){
            foreach ($playerSkillList as $playerSkillId){
                $playerSkillInfo = $this->redis->getPlayerSkillInfo($playerSkillId);
                $list[] = array(
                    'id'              => $playerSkillId,
                    'skill_id'        => $playerSkillInfo['skill_id'],
                    'cards_id'        => !empty($playerSkillInfo['cards_id']) ? $playerSkillInfo['cards_id'] : 0,
                    'sub_buff_ids'    => !empty($playerSkillInfo['sub_buff_ids']) ? json_decode($playerSkillInfo['sub_buff_ids'], true) : '',
                    'intensify_level' => !empty($playerSkillInfo['intensify_level']) ? $playerSkillInfo['intensify_level'] : 0,
                    'intensify_exp'   => !empty($playerSkillInfo['intensify_exp']) ? $playerSkillInfo['intensify_exp'] : 0,
                    'advance_level'   => !empty($playerSkillInfo['advance_level']) ? $playerSkillInfo['advance_level'] : 0,
                    'create_time'     => !empty($playerSkillInfo['create_time']) ? $playerSkillInfo['create_time'] : 0,
                );
            }
        }

        return array('list' => $list);
    }

    /**
     * @desc 添加技能
     * @param $staticSkillId    int 静态库技能ID
     * @param $num              int 添加数量
     * @return array
     * @throws Exception
     */
    public function addSkill($staticSkillId, $num){
        $subBuffRes = array();

        $list = array();
        //获取技能信息
        $staticSkillInfo = Static_Data::getSkillInfo($staticSkillId);
        if (!empty($staticSkillInfo['state'])){

            for($no = 1; $no <= $num; $no++){
                $playerSkillData = array(
                    'player_id'   => $this->uid,
                    'skill_id'    => $staticSkillId,
                    'state'       => 1,
                    'create_time' => tt_time(),
                );

                $subBuffIds = $this->_genSubBuff($staticSkillInfo['quality']);
                if (!empty($subBuffIds)){
                    $playerSkillData['sub_buff_ids'] = json_encode($subBuffIds);
                    $subBuffRes[]['skill_sub_buff_list'] = $subBuffIds;
                }

                //获取新的玩家技能id
                $playerSkillId = $this->redis->getNewPlayerSkillId();

                //--1.设置玩家技能信息
                $this->redis->setPlayerSkillInfo($playerSkillId, $playerSkillData, $this->playerExpireTime);
                //--2.添加玩家技能列表
                $this->redis->addPlayerSkillList($this->uid, $playerSkillId, $staticSkillId, $this->playerExpireTime);


                $list[$playerSkillId] = array(
                    'id'              => $playerSkillId,
                    'skill_id'        => $playerSkillData['skill_id'],
                    'cards_id'        => 0,
                    'sub_buff_ids'    => $subBuffIds,
                    'intensify_level' => 0,
                    'intensify_exp'   => 0,
                    'advance_level'   => 0,
                    'create_time'     => $playerSkillData['create_time'],
                );
            }

            //获得技能
            M('Common_Tracer')->activity([
                Constant_Param::ACTIVITY_GAIN_SKILL => $num,
            ], $this->uid, tt_time(), [
                Constant_Param::ACTIVITY_GAIN_SKILL => $staticSkillInfo['quality'],
            ]);

            //--3.通知技能
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['skill' => array('list' => $list)], [$this->uid]);

        }

        return $subBuffRes;
    }

    /**
     * @desc 生成副属性
     * @param $quality
     * @return array
     * @throws Exception
     */
    private function _genSubBuff($quality){
        $subBuffIds = array();
        //获取技能品质信息
        $staticSkillQualityInfo = Static_Data::getSkillQualityInfo($quality);
        //随出副属性数量
        if (!empty($staticSkillQualityInfo['state']) && !empty($staticSkillQualityInfo['sub_attr_num'])) {
            $subAttrNumArr = json_decode($staticSkillQualityInfo['sub_attr_num'], true);
            //权重数组
            $subBuffWeightArr = array();
            //主键id对应的buff_id
            $subBuffIdArr = array();
            //获取技能副属性buff列表
            $staticSkillSubBuffList = Static_Data::getSkillSubBuffListByQuality($quality);
            if (!empty($staticSkillSubBuffList)) {
                foreach ($staticSkillSubBuffList as $staticSkillSubBuffRow) {
                    $subBuffWeightArr[$staticSkillSubBuffRow['id']] = $staticSkillSubBuffRow['weight'];
                    $subBuffIdArr[$staticSkillSubBuffRow['id']]     = $staticSkillSubBuffRow['buff_id'];
                }
            }

            if (!empty($subAttrNumArr)) {
                //副属性数量
                $subAttrNum = tt_random_by_weight($subAttrNumArr);
                //随机副属性buff
                if (!empty($subAttrNum) && !empty($subBuffWeightArr)) {
                    for ($i = 1; $i <= $subAttrNum; $i++) {
                        $subBuffId = tt_random_by_weight($subBuffWeightArr);
                        //buff
                        $subBuffIds[] = $subBuffIdArr[$subBuffId];
                    }
                }
            }
        }

        return $subBuffIds;
    }

    /**
     * @desc 进阶
     * @param $skillId
     * @return array
     * @throws Exception
     */
    public function advance($skillId){
        $this->addLock();

        //验证玩家技能数据有效性
        $playerSkillInfo = $this->_checkPlayerSkill($skillId);

        //进阶等级
        $playerSkillInfo['advance_level'] = !empty($playerSkillInfo['advance_level']) ? $playerSkillInfo['advance_level'] : 0;

        //是否已经是最大进阶等级
        $staticSkillAdvanceMaxLevelInfo = Static_Data::getSkillAdvanceMaxLevelInfo($playerSkillInfo['skill_id']);
        if ($playerSkillInfo['advance_level'] >= $staticSkillAdvanceMaxLevelInfo['level']){
            E(Constant_Status::CARD_SKILL_ADVANCE_IS_MAX);
        }

        //下一阶段等级
        $nextAdvanceLevel = $playerSkillInfo['advance_level'] + 1;
        //获取消耗资源信息
        $staticSkillAdvanceInfo = Static_Data::getSkillAdvanceInfo($playerSkillInfo['skill_id'], $nextAdvanceLevel);

        if (empty($staticSkillAdvanceInfo['state'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //--1.消耗资源
        $exchange = $exchangeRes = array();
        $costArr = array();
        if (!empty($staticSkillAdvanceInfo['cost_num'])) {
            $costArr[] = array($staticSkillAdvanceInfo['cost_type'], 0, $staticSkillAdvanceInfo['cost_num']);
        }
        if (!empty($staticSkillAdvanceInfo['cost_type2']) && !empty($staticSkillAdvanceInfo['cost_num2'])) {
            $costArr[] = array($staticSkillAdvanceInfo['cost_type2'], $staticSkillAdvanceInfo['cost_item_id2'], $staticSkillAdvanceInfo['cost_num2']);
        }
        if (!empty($costArr)) {
            tt_cost_to_exchange($costArr, $exchange);
            $exchangeRes = M('User_Player')->exchange($exchange);
        }

        //--2.修改进阶等级
        $this->redis->setPlayerSkillInfo($skillId, array('advance_level' => $nextAdvanceLevel), $this->playerExpireTime);

        //--3.更新玩家卡牌战力
        if (!empty($playerSkillInfo['cards_id'])){
            $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerSkillInfo['cards_id'], array('lease_state', 'lease_player_id'));
            //卡牌租借中，不能进行任何操作
            if(!empty($playerCardsInfo['lease_state']) || !empty($playerCardsInfo['lease_player_id'])){
                E(Constant_Status::PLAYER_CARDS_IS_LEASEING);
            }
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerSkillInfo['cards_id']));
        }

        $result = array(
            'id'              => $skillId,
            'skill_id'        => $playerSkillInfo['skill_id'],
            'cards_id'        => !empty($playerSkillInfo['cards_id']) ? $playerSkillInfo['cards_id'] : 0,
            'sub_buff_ids'    => !empty($playerSkillInfo['sub_buff_ids']) ? json_decode($playerSkillInfo['sub_buff_ids'], true) : [],
            'intensify_level' => !empty($playerSkillInfo['intensify_level']) ? $playerSkillInfo['intensify_level'] : 0,
            'intensify_exp'   => !empty($playerSkillInfo['intensify_exp']) ? $playerSkillInfo['intensify_exp'] : 0,
            'advance_level'   => $nextAdvanceLevel,
            'create_time'     => !empty($playerSkillInfo['create_time']) ? $playerSkillInfo['create_time'] : 0,
            'exchange'        => $exchangeRes
        );

        $notifyList[$skillId] = array(
            'id'              => $skillId,
            'skill_id'        => $playerSkillInfo['skill_id'],
            'cards_id'        => !empty($playerSkillInfo['cards_id']) ? $playerSkillInfo['cards_id'] : 0,
            'sub_buff_ids'    => !empty($playerSkillInfo['sub_buff_ids']) ? json_decode($playerSkillInfo['sub_buff_ids'], true) : '',
            'intensify_level' => !empty($playerSkillInfo['intensify_level']) ? $playerSkillInfo['intensify_level'] : 0,
            'intensify_exp'   => !empty($playerSkillInfo['intensify_exp']) ? $playerSkillInfo['intensify_exp'] : 0,
            'advance_level'   => $nextAdvanceLevel,
            'create_time'     => !empty($playerSkillInfo['create_time']) ? $playerSkillInfo['create_time'] : 0,
        );

        //--3.通知技能
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['skill' => array('list' => $notifyList)], [$this->uid]);

        return $result;
    }

    /**
     * @desc [已废弃] 装备（旧版，无页签解锁校验）
     * @param $cardsId          int 玩家卡牌id
     * @param $skillBarNo       int 玩家卡牌技能栏位置
     * @param $playerSkillId    int 玩家技能ID
     * @return array|int
     * @throws Exception
     */
    public function equipLegacy($cardsId, $skillBarNo, $playerSkillId){
        $this->addLock();

        //检查&&获取玩家卡牌信息
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($cardsId);

        //获取技能栏最大数量
        $maxSkillBarNum = $this->getMaxSkillBarNum();

        //验证技能栏号
        if ($skillBarNo > $maxSkillBarNum){
            E(Constant_Status::CARD_SKILL_BAR_NO_ERROR);
        }

        //验证玩家技能数据有效性
        $playerSkillInfo = $this->_checkPlayerSkill($playerSkillId);

        //检测技能栏位置和对应卡牌位置
        $this->_checkSkillPos($playerCardInfo['card_id'], $playerSkillInfo['skill_id'], $skillBarNo);

        //技能是否已被装备(需要卸下)
        if (!empty($playerSkillInfo['cards_id'])){
            $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerSkillInfo['cards_id'], array('lease_state', 'lease_player_id'));
            //卡牌租借中，不能进行任何操作
            if(!empty($playerCardsInfo['lease_state']) || !empty($playerCardsInfo['lease_player_id'])){
                E(Constant_Status::PLAYER_CARDS_IS_LEASEING);
            }
            //获取玩家卡牌技能信息
            $replacePlayerCardsSkillInfo = $this->redis->getPlayerCardsSkillInfo($playerSkillInfo['cards_id']);
            if (empty($replacePlayerCardsSkillInfo)){
                E(Constant_Status::CARD_SKILL_EQUIP_EMPTY);
            }

            //卸下技能
            for ($i = 1; $i <= $maxSkillBarNum; $i++) {
                $key = 'skill_bar_'.$i;
                if (!empty($replacePlayerCardsSkillInfo[$key]) && $replacePlayerCardsSkillInfo[$key] == $playerSkillId){
                    $this->redis->setPlayerCardsSkillInfo($playerSkillInfo['cards_id'], array($key => 0), $this->playerExpireTime);
                    //--2.更新玩家卡牌战力
                    Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerSkillInfo['cards_id']));
                    break;
                }
            }
        }

        //当前卡牌技能栏是否有技能(有的话，需要卸下)
        $playerCardsSkillInfo = $this->redis->getPlayerCardsSkillInfo($cardsId);
        if (!empty($playerCardsSkillInfo['skill_bar_'.$skillBarNo])){
            $this->redis->setPlayerSkillInfo($playerCardsSkillInfo['skill_bar_'.$skillBarNo], array('cards_id' => 0), $this->playerExpireTime);
        }

        //--1.更新技能绑定的卡牌ID
        $this->redis->setPlayerSkillInfo($playerSkillId, array('cards_id' => $cardsId), $this->playerExpireTime);

        //--2.设置玩家卡牌技能信息
        $this->redis->setPlayerCardsSkillInfo($cardsId, array('skill_bar_'.$skillBarNo => $playerSkillId, 'state' => 1, 'player_id' => $this->uid), $this->playerExpireTime);


        //--3.更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($cardsId));

        return true;
    }

    /**
     * @desc [已废弃] 一键装备（旧版，无页签解锁校验）
     * @param $cardsId      int 玩家卡牌id
     * @param $skillBars    array 技能栏的玩家技能ids
     * @return array
     * @throws Exception
     */
    public function oneKeyEquipLegacy($cardsId, $skillBars){
        $this->addLock();

        //检查&&获取玩家卡牌信息
        $playerCardInfo = M('User_Cards')->checkGetPlayerCard($cardsId);

        //获取玩家卡牌技能信息
        $playerCardsSkillInfo = $this->redis->getPlayerCardsSkillInfo($cardsId);


        //获取技能栏最大数量
        $maxSkillBarNum = $this->getMaxSkillBarNum();
        //要更新的卡牌技能数据
        $updatePlayerCardsSkillData = array();
        //技能栏是否有技能
        for ($i = 1; $i <= $maxSkillBarNum; $i++) {
            $key = 'skill_bar_'.$i;
            if (!empty($skillBars[$i])){
                //验证玩家技能数据有效性
                $playerSkillInfo = $this->_checkPlayerSkill($skillBars[$i]);
                //是否已被装备
                if (!empty($playerSkillInfo['cards_id'])){
                    E(Constant_Status::CARD_SKILL_HAS_EQUIP);
                }
                //检测技能栏位置和对应卡牌位置
                $this->_checkSkillPos($playerCardInfo['card_id'], $playerSkillInfo['skill_id'], $i);

                //设置技能栏对应的技能id
                $updatePlayerCardsSkillData[$key] = $skillBars[$i];
                //设置技能绑定的卡牌ID
                $this->redis->setPlayerSkillInfo($skillBars[$i], array('cards_id' => $cardsId), $this->playerExpireTime);

                //如果原位置有技能则需要卸下
                if (!empty($playerCardsSkillInfo['skill_bar_'.$i])){
                    //技能绑定的卡牌ID设为空
                    $this->redis->setPlayerSkillInfo($playerCardsSkillInfo['skill_bar_'.$i], array('cards_id' => 0), $this->playerExpireTime);
                }
            }
        }

        //没有技能
        if (empty($updatePlayerCardsSkillData)){
            E(Constant_Status::CARD_SKILL_EQUIP_DATA_EMPTY);
        }

        $updatePlayerCardsSkillData['state'] = 1;
        $updatePlayerCardsSkillData['player_id'] = $this->uid;
        //--1.设置玩家卡牌技能信息
        $this->redis->setPlayerCardsSkillInfo($cardsId, $updatePlayerCardsSkillData, $this->playerExpireTime);

        //--2.更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($cardsId));

        $result = array(
            'player_cards_skill'   => $updatePlayerCardsSkillData
        );

        return $result;
    }

    /**
     * 获取球员技能页签解锁信息
     *
     * @param $cardsId int 玩家卡牌id
     * @return array{
     *     cards_id:int,
     *     is_unlock:int,
     *     can_switch:int,
     *     can_equip:int,
     *     player_level:int,
     *     unlock_level:int
     * }
     * @throws Exception
     */
    public function getSkillTabInfo($cardsId) {
        M('User_Cards')->checkGetPlayerCard($cardsId);

        $unlockInfo = $this->_getNewSkillUnlockInfo();
        return array(
            'cards_id'     => (int)$cardsId,
            'is_unlock'    => $unlockInfo['is_unlock'],
            'can_switch'   => $unlockInfo['is_unlock'],
            'can_equip'    => $unlockInfo['is_unlock'],
            'player_level' => $unlockInfo['player_level'],
            'unlock_level' => $unlockInfo['unlock_level'],
        );
    }

    /**
     * 装备技能（先校验技能页签球队等级解锁）
     *
     * @param $cardsId int 玩家卡牌id
     * @param $skillBarNo int 技能栏位，从1开始
     * @param $playerSkillId int 玩家技能id
     * @return array|bool|int
     * @throws Exception
     */
    public function equip($cardsId, $skillBarNo, $playerSkillId) {
        $this->_checkNewSkillUnlock();
        return $this->equipLegacy($cardsId, $skillBarNo, $playerSkillId);
    }

    /**
     * 一键装备技能（先校验技能页签球队等级解锁）
     *
     * @param $cardsId int 玩家卡牌id
     * @param $skillBars array 技能栏位对应的玩家技能id
     * @return array
     * @throws Exception
     */
    public function oneKeyEquip($cardsId, $skillBars) {
        $this->_checkNewSkillUnlock();
        return $this->oneKeyEquipLegacy($cardsId, $skillBars);
    }

    /**
     * @desc 卸下
     * @param $cardsId      int 玩家卡牌id
     * @param $skillBarNo   int 玩家卡牌技能栏位置
     * @return array
     * @throws Exception
     */
    public function remove($cardsId, $skillBarNo){
        $this->addLock();

        //检查&&获取玩家卡牌信息
        M('User_Cards')->checkGetPlayerCard($cardsId);

        //获取技能栏最大数量
        $maxSkillBarNum = $this->getMaxSkillBarNum();

        //验证技能栏号
        if ($skillBarNo > $maxSkillBarNum){
            E(Constant_Status::CARD_SKILL_BAR_NO_ERROR);
        }

        //获取玩家卡牌技能信息
        $playerCardsSkillInfo = $this->redis->getPlayerCardsSkillInfo($cardsId);
        if (empty($playerCardsSkillInfo) || empty($playerCardsSkillInfo['skill_bar_'.$skillBarNo])){
            E(Constant_Status::CARD_SKILL_EQUIP_EMPTY);
        }

        //卡牌装备的技能设为空
        $updatePlayerCardsSkillData['skill_bar_'.$skillBarNo] = 0;
        //--1.技能绑定的卡牌ID设为空
        $this->redis->setPlayerSkillInfo($playerCardsSkillInfo['skill_bar_'.$skillBarNo], array('cards_id' => 0), $this->playerExpireTime);

        //--2.设置玩家卡牌技能信息
        $this->redis->setPlayerCardsSkillInfo($cardsId, $updatePlayerCardsSkillData, $this->playerExpireTime);

        //--3.更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($cardsId));

        $result = array(
            'player_cards_skill'   => $updatePlayerCardsSkillData
        );

        return $result;
    }

    /**
     * @desc 一键卸下
     * @param $cardsId int 玩家卡牌id
     * @return array
     * @throws Exception
     */
    public function oneKeyRemove($cardsId){
        $this->addLock();

        //检查&&获取玩家卡牌信息
        M('User_Cards')->checkGetPlayerCard($cardsId);

        //获取玩家卡牌技能信息
        $playerCardsSkillInfo = $this->redis->getPlayerCardsSkillInfo($cardsId);
        if (empty($playerCardsSkillInfo)){
            E(Constant_Status::CARD_SKILL_EQUIP_EMPTY);
        }

        //获取技能栏最大数量
        $maxSkillBarNum = $this->getMaxSkillBarNum();
        //要更新的卡牌技能数据
        $updatePlayerCardsSkillData = array();
        //技能栏是否有技能
        for ($i = 1; $i <= $maxSkillBarNum; $i++) {
            $key = 'skill_bar_'.$i;
            if (!empty($playerCardsSkillInfo[$key])){
                //卡牌装备的技能设为空
                $updatePlayerCardsSkillData[$key] = 0;
                //技能绑定的卡牌ID设为空
                $this->redis->setPlayerSkillInfo($playerCardsSkillInfo[$key], array('cards_id' => 0), $this->playerExpireTime);
            }
        }

        //没有技能
        if (empty($updatePlayerCardsSkillData)){
            E(Constant_Status::CARD_SKILL_EQUIP_EMPTY);
        }

        //--1.设置玩家卡牌技能信息
        $this->redis->setPlayerCardsSkillInfo($cardsId, $updatePlayerCardsSkillData, $this->playerExpireTime);

        //--2.更新玩家卡牌战力
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($cardsId));

        $result = array(
            'player_cards_skill'   => $updatePlayerCardsSkillData
        );

        return $result;
    }

    /**
     * @desc 获取技能栏最大数量
     */
    public function getMaxSkillBarNum(){
        return self::SKILL_BAR_MAX_NUM;
    }

    /**
     * [新需求] 检查球员技能系统是否达到球队等级解锁条件
     * 未解锁时抛 FUNCTION_CLOSED，供新装备接口阻断操作。
     *
     * @return bool
     * @throws Exception
     */
    private function _checkNewSkillUnlock() {
        $unlockInfo = $this->_getNewSkillUnlockInfo();
        if (empty($unlockInfo['is_unlock'])) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        return true;
    }

    /**
     * [新需求] 获取球员技能系统球队等级解锁信息
     * 配置优先级：
     * 1. functions 表 identify=skill 且 type=球队等级时，使用 type_param
     * 2. 参数 687 中的 skill_unlock_level / unlock_level
     * 3. 未配置时默认 0，不阻断旧数据测试
     *
     * @return array{
     *     is_unlock:int,
     *     player_level:int,
     *     unlock_level:int
     * }
     * @throws Exception
     */
    private function _getNewSkillUnlockInfo() {
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('level'));
        $playerLevel = (int)$playerInfo['level'];
        $unlockLevel = 0;

        $staticFunction = Static_Data::getFunctionInfo(Model_User_Function::SWITCH_SKILL);
        if (!empty($staticFunction['state'])
            && (int)$staticFunction['type'] == Model_User_Function::TYPE_LEVEL
            && !empty($staticFunction['type_param'])) {
            $unlockLevel = (int)$staticFunction['type_param'];
        }

        if ($unlockLevel <= 0) {
            $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SKILL, true);
            if (!empty($paraArr['skill_unlock_level'])) {
                $unlockLevel = (int)$paraArr['skill_unlock_level'];
            } elseif (!empty($paraArr['unlock_level'])) {
                $unlockLevel = (int)$paraArr['unlock_level'];
            }
        }

        return array(
            'is_unlock'    => $unlockLevel <= 0 || $playerLevel >= $unlockLevel ? 1 : 0,
            'player_level' => $playerLevel,
            'unlock_level' => $unlockLevel,
        );
    }

    /**
     * @desc 验证玩家技能数据有效性
     * @param $skillId
     * @return array|bool|int|string
     * @throws Exception
     */
    private function _checkPlayerSkill($skillId){
        //获取玩家技能信息
        $playerSkillInfo = $this->redis->getPlayerSkillInfo($skillId);
        //技能是否存在
        if (empty($playerSkillInfo) || empty($playerSkillInfo['state']) || empty($playerSkillInfo['skill_id'])){
            E(Constant_Status::CARD_SKILL_NOT_EXISTS);
        }

        //技能是否为当前玩家数据
        if ($playerSkillInfo['player_id'] != $this->uid){
            E(Constant_Status::CARD_SKILL_IS_NOT_SELF);
        }

        return $playerSkillInfo;
    }

    /**
     * @desc 检测技能栏位置和对应卡牌位置
     * @param $staticCardId     int 静态卡牌ID
     * @param $staticSkillId    int 静态技能ID
     * @param $skillBarNo       int 技能栏号
     * @return bool
     * @throws Exception
     */
    private function _checkSkillPos($staticCardId, $staticSkillId, $skillBarNo){
        //获取技能信息
        $staticSkillInfo = Static_Data::getSkillInfo($staticSkillId);
        if (empty($staticSkillInfo['state'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取卡牌信息
        $staticCardInfo = Static_Data::getCardInfo($staticCardId);
        if (empty($staticCardInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //技能位置是否匹配
        if ($staticSkillInfo['skill_bar'] != $skillBarNo){
            E(Constant_Status::CARD_SKILL_BAR_ERROR);
        }

        if (empty($staticSkillInfo['card_position'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        //技能卡牌位置是否匹配
        $staticSkillInfo['card_position'] = json_decode($staticSkillInfo['card_position'], true);
        if (!in_array($staticCardInfo['position'], $staticSkillInfo['card_position']) && !in_array($staticCardInfo['pos_options'], $staticSkillInfo['card_position'])){
            E(Constant_Status::CARD_SKILL_CARD_POS_IS_ERROR);
        }

        return true;
    }

    /**
     * @desc 强化
     * @param $skillId              int     要强化的玩家技能id
     * @param $materialsSkillIds    array   玩家材料技能id
     * @return array
     * @throws Exception
     */
    public function intensify($skillId, $materialsSkillIds){
        $this->addLock();

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SKILL, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //验证玩家技能数据有效性
        $playerSkillInfo = $this->_checkPlayerSkill($skillId);

        //强化等级
        $playerSkillInfo['intensify_level'] = !empty($playerSkillInfo['intensify_level']) ? $playerSkillInfo['intensify_level'] : 0;
        //强化经验
        $playerSkillInfo['intensify_exp'] = !empty($playerSkillInfo['intensify_exp']) ? $playerSkillInfo['intensify_exp'] : 0;

        //是否已经是最大进阶等级
        $staticSkillIntensifyMaxLevelInfo = Static_Data::getSkillIntensifyMaxLevelInfo($playerSkillInfo['skill_id']);
        if ($playerSkillInfo['intensify_level'] >= $staticSkillIntensifyMaxLevelInfo['level']){
            E(Constant_Status::CARD_SKILL_INTENSIFY_IS_MAX);
        }

        //本次可添加最大经验
        $allowAddMaxExp = $staticSkillIntensifyMaxLevelInfo['exp'] - $playerSkillInfo['intensify_exp'];

        $now = tt_time();

        $totalAddExp = 0;
        //计算材料技能的所有经验
        foreach ($materialsSkillIds as $materialsSkillId){
            //验证玩家技能数据有效性
            $materialsPlayerSkillInfo = $this->_checkPlayerSkill($materialsSkillId);
            //是否已被装备
            if (!empty($materialsPlayerSkillInfo['cards_id'])){
                E(Constant_Status::CARD_SKILL_HAS_EQUIP);
            }

            $staticSkillInfo = Static_Data::getSkillInfo($materialsPlayerSkillInfo['skill_id']);
            if (empty($staticSkillInfo['state'])){
                E(Constant_Status::CONFIG_ERROR);
            }

            $staticSkillQualityInfo = Static_Data::getSkillQualityInfo($staticSkillInfo['quality']);
            if (empty($staticSkillQualityInfo['state'])){
                E(Constant_Status::CONFIG_ERROR);
            }

            //白板经验
            if (!empty($staticSkillQualityInfo['whiteboard_exp'])){
                $totalAddExp += $staticSkillQualityInfo['whiteboard_exp'];
            }

            //强化经验
            if (!empty($materialsPlayerSkillInfo['intensify_exp'])){
                $totalAddExp += $materialsPlayerSkillInfo['intensify_exp'];
            }

            //进阶经验
            if (!empty($materialsPlayerSkillInfo['advance_level']) && !empty($staticSkillQualityInfo['advance_exp'])){
                $totalAddExp += $materialsPlayerSkillInfo['advance_level']*$staticSkillQualityInfo['advance_exp'];
            }

            //--1.更改回收状态
            $this->redis->setPlayerSkillInfo($materialsSkillId, array('swallow_player_skill_id' => $skillId, 'swallow_time' => $now, 'state' => 0), $this->playerExpireTime);

            //--2.删除技能
            $this->redis->delPlayerSkillInfo($materialsSkillId);

            //--3.删除玩家技能列表
            $this->redis->remPlayerSkillList($this->uid, $materialsSkillId);

            //达到上限后，不再操作
            if ($totalAddExp >= $allowAddMaxExp){
                break;
            }
        }

        //经验是否为空
        if (empty($totalAddExp)){
            E(Constant_Status::PARAM_ERROR);
        }

        //达到上限后，不再操作
        if ($totalAddExp >= $allowAddMaxExp){
            $totalAddExp = $allowAddMaxExp;
        }

        //新的强化经验
        $newIntensifyExp = $playerSkillInfo['intensify_exp'] + $totalAddExp;

        //获取强化等级
        $newIntensifyLevel = $this->_getIntensifyLevel($playerSkillInfo['skill_id'], $newIntensifyExp);

        //--4.修改强化等级经验
        $this->redis->setPlayerSkillInfo($skillId, array('intensify_level' => $newIntensifyLevel, 'intensify_exp' => $newIntensifyExp), $this->playerExpireTime);

        //--5.资源消耗
        $exchange = $exchangeRes = array();
        //消耗金币数量按照经验的比例
        tt_cost_to_exchange(array(array($paraArr['intensify_cost_type'], 0,  $totalAddExp * $paraArr['intensify_cost_ratio'])), $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        //--6.更新玩家卡牌战力
        if (!empty($playerSkillInfo['cards_id'])){
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($playerSkillInfo['cards_id']));
        }

        $result = array(
            'id'              => $skillId,
            'intensify_level' => $newIntensifyLevel,
            'intensify_exp'   => $newIntensifyExp,
            'exchange'        => $exchangeRes
        );

        $notifyList[$skillId] = array(
            'id'              => $skillId,
            'skill_id'        => $playerSkillInfo['skill_id'],
            'cards_id'        => !empty($playerSkillInfo['cards_id']) ? $playerSkillInfo['cards_id'] : 0,
            'sub_buff_ids'    => !empty($playerSkillInfo['sub_buff_ids']) ? json_decode($playerSkillInfo['sub_buff_ids'], true) : '',
            'intensify_level' => $newIntensifyLevel,
            'intensify_exp'   => $newIntensifyExp,
            'advance_level'   => !empty($playerSkillInfo['advance_level']) ? $playerSkillInfo['advance_level'] : 0,
            'create_time'     => !empty($playerSkillInfo['create_time']) ? $playerSkillInfo['create_time'] : 0,
        );

        //--3.通知技能
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['skill' => array('list' => $notifyList)], [$this->uid]);

        return $result;
    }

    /**
     * @desc 获取强化等级
     * @param $staticSkillId int 静态技能ID
     * @param $exp int 经验
     * @return int
     * @throws Exception
     */
    private function _getIntensifyLevel($staticSkillId, $exp){
        $currLevel = 0;

        $staticSkillIntensifyMaxLevelInfo = Static_Data::getSkillIntensifyMaxLevelInfo($staticSkillId);

        for ($level = 1; $level <= $staticSkillIntensifyMaxLevelInfo['level']; $level++){
            $staticSkillIntensifyInfo = Static_Data::getSkillIntensifyInfo($staticSkillId, $level);

            if (empty($staticSkillIntensifyInfo['state'])){
                continue;
            }

            if ($exp >= $staticSkillIntensifyInfo['exp'] && $currLevel < $staticSkillIntensifyInfo['level']){
                $currLevel = $level;
            }

        }

        return $currLevel;
    }

    /**
     * @desc 获取卡牌技能buff列表
     * @param $cardsId
     * @return array
     * @throws Exception
     */
    public function getCardsSkillBuffList($cardsId){
        $buffList = array();

        $playerCardsSkillInfo = $this->redis->getPlayerCardsSkillInfo($cardsId);
        if (!empty($playerCardsSkillInfo)){
            //获取技能栏最大数量
            $maxSkillBarNum = $this->getMaxSkillBarNum();

            //技能栏是否有技能
            for ($i = 1; $i <= $maxSkillBarNum; $i++) {
                $key = 'skill_bar_'.$i;
                if (!empty($playerCardsSkillInfo[$key])){
                    $skillId = $playerCardsSkillInfo[$key];
                    //获取玩家技能信息
                    $playerSkillInfo = $this->redis->getPlayerSkillInfo($skillId);
                    //技能是否存在
                    if (empty($playerSkillInfo) || empty($playerSkillInfo['state']) || empty($playerSkillInfo['skill_id'])){
                        continue;
                    }

                    $staticSkillInfo = Static_Data::getSkillInfo($playerSkillInfo['skill_id']);
                    if (empty($staticSkillInfo['state'])){
                        continue;
                    }

                    //副属性
                    if (!empty($playerSkillInfo['sub_buff_ids'])){
                        $subBuffIds = json_decode($playerSkillInfo['sub_buff_ids'], true);
                        $buffList = array_merge($buffList, $subBuffIds);
                    }

                    //强化buff
                    if (!empty($playerSkillInfo['intensify_level'])){
                        $staticSkillIntensifyInfo = Static_Data::getSkillIntensifyInfo($playerSkillInfo['skill_id'], $playerSkillInfo['intensify_level']);
                        if (!empty($staticSkillIntensifyInfo['state']) && !empty($staticSkillIntensifyInfo['buff_id'])){
                            $buffList[] = $staticSkillIntensifyInfo['buff_id'];
                        }
                    }else{
                        //主属性
                        if (!empty($staticSkillInfo['host_buff_id'])){
                            $buffList[] = $staticSkillInfo['host_buff_id'];
                        }
                    }

                    //进阶buff
                    if (!empty($playerSkillInfo['advance_level'])){
                        $staticSkillAdvanceInfo = Static_Data::getSkillAdvanceInfo($playerSkillInfo['skill_id'], $playerSkillInfo['advance_level']);
                        if (!empty($staticSkillAdvanceInfo['state']) && !empty($staticSkillAdvanceInfo['buff_id'])){
                            $buffList[] = $staticSkillAdvanceInfo['buff_id'];
                        }
                    }
                }
            }
        }

        return $buffList;
    }

    /**
     * @desc 检测卡牌是否有装备的技能
     * @param $cardsId
     * @return int
     */
    public function checkCardsHasSkill($cardsId){
        $hasSkill = 0;

        $playerCardsSkillInfo = $this->redis->getPlayerCardsSkillInfo($cardsId);
        if (!empty($playerCardsSkillInfo)){
            //获取技能栏最大数量
            $maxSkillBarNum = $this->getMaxSkillBarNum();

            //技能栏是否有技能
            for ($i = 1; $i <= $maxSkillBarNum; $i++) {
                $key = 'skill_bar_'.$i;
                if (!empty($playerCardsSkillInfo[$key])){
                    $hasSkill = 1;
                    break;
                }
            }
        }

        return $hasSkill;
    }

    /**
     * 批量获取卡牌技能
     * @param $cardsIds
     * @return array
     */
    public function getCardsList($cardsIds) {
        $maxSkillBarNum = $this->getMaxSkillBarNum();
        $fields = [];
        for ($i = 1; $i <= $maxSkillBarNum; $i++) {
            $fields[] = 'skill_bar_'.$i;
        }
        $playerSkillList = [];
        $playerSkillIds = [];
        $playerCardsSkillInfos = Redis('Skill')->getPlayerCardsSkillInfos($cardsIds, $fields);
        foreach ($playerCardsSkillInfos as $k => $playerCardsSkillInfo) {
            foreach ($fields as $field) {
                if ($playerCardsSkillInfo[$field]) {
                    $playerSkillIds[] = $playerCardsSkillInfo[$field];
                    $playerSkillList[$playerCardsSkillInfo[$field]] = [$cardsIds[$k], $field];
                }
            }
        }

        $cardsSkillList = [];
        if ($playerSkillIds) {
            $playerSkillInfos = Redis('Skill')->getPlayerSkillInfos($playerSkillIds, ['skill_id', 'sub_buff_ids', 'intensify_level', 'advance_level']);
            foreach ($playerSkillInfos as $k2 => $playerSkillInfo) {
                list($cardsId, $key) = $playerSkillList[$playerSkillIds[$k2]];
                $cardsSkillList[$cardsId][$key] = array(
                    'id'              => $playerSkillIds[$k2],
                    'skill_id'        => $playerSkillInfo['skill_id'],
                    'sub_buff_ids'    => !empty($playerSkillInfo['sub_buff_ids']) ? json_decode($playerSkillInfo['sub_buff_ids'], true) : [],
                    'intensify_level' => !empty($playerSkillInfo['intensify_level']) ? $playerSkillInfo['intensify_level'] : 0,
                    'advance_level'   => !empty($playerSkillInfo['advance_level']) ? $playerSkillInfo['advance_level'] : 0,
                );
            }
        }

        return $cardsSkillList;
    }

    /**
     * 获取单个卡牌技能
     * @param $playerCardsId
     * @param $playerCardsInfo
     */
    public function getCardsInfo($playerCardsId, &$playerCardsInfo) {
        $playerCardsInfo['skill'] = [];
        $cardsSkillList = $this->getCardsList([$playerCardsId]);
        if (!empty($cardsSkillList[$playerCardsId])) {
            $playerCardsInfo['skill'] = $cardsSkillList[$playerCardsId];
        }
    }
}

