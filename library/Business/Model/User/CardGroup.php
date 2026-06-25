<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:CardGroup.php
 * 摘    要: 图鉴层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/05/30
 */

class Model_User_CardGroup extends Model_User_Base {


    /** @var Model_Redis_CardGroup $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('CardGroup');
    }

    /**
     * @desc 添加卡牌图鉴
     * @param $staticCardId int  卡牌id
     * @param $num          int  本次新增数量
     * @param $isTriggerCardBook int 是否触发卡册红点 0:不触发 1:触发
     * @return bool
     * @throws Exception
     */
    public function addCardGroup($staticCardId, $num=1, $isTriggerCardBook=1){
        //设置玩家卡牌图鉴信息
        $updatePlayerCardGroupData = array('num' => $num);

        //--2.添加玩家卡牌图鉴列表
        $this->redis->addPlayerCardGroupList($this->uid, $staticCardId, $this->playerExpireTime);

        $playerCardGroupInfo = $this->redis->getPlayerCardGroupInfo($this->uid, $staticCardId);
        //第一次新增
        if (empty($playerCardGroupInfo)){
            $updatePlayerCardGroupData['create_time'] = tt_time();

            $staticCardInfo = Static_Data::getCardInfo($staticCardId);
            if (!empty($staticCardInfo)){
                //成就--品质
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_CARD_QUALITY_NUM, $staticCardInfo['quality']);
                //成就--球队
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_CARD_TEAM_NUM, $staticCardInfo['team_id']);
                //添加卡牌进入卡册触发
                M('User_CardBook')->triggerAddCardBook($this->uid, $staticCardId);
                //获得卡牌
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_CARD_QUALITY_TIMES => 1,
                ], $this->uid, tt_time(), [
                    Constant_Param::ACTIVITY_CARD_QUALITY_TIMES => $staticCardInfo['quality'],
                ], tt_monday_date_format());
            }
        }

        //设置玩家卡牌图鉴信息
        $this->redis->setPlayerCardGroupInfo($this->uid, $staticCardId, $updatePlayerCardGroupData, $this->playerExpireTime);

        //触发红点(卡册触发里面有红点触发 triggerAddCardBook)
        if (!empty($playerCardGroupInfo) && $isTriggerCardBook){
            //更新卡册红点
            M('User_Flag')->triggerFlag($this->uid, 'cardBook');
        }

        return true;
    }

    /**
     * @desc 检测是否拥有过卡牌
     * @param $staticCardIds int|array 静态卡牌id
     * @return array
     */
    public function checkHasCardGroup($staticCardIds){
        if (!is_array($staticCardIds)){
            $staticCardIds = array($staticCardIds);
        }

        //玩家图鉴
        $playerCardGroupList = $this->redis->getPlayerCardGroupList($this->uid);

        $hasArr = $unHasArr = array();

        foreach ($staticCardIds as $staticCardId){
            if (in_array($staticCardId, $playerCardGroupList)){
                $hasArr[] = $staticCardId;
            }else{
                $unHasArr[] = $staticCardId;
            }
        }

        return array('has_list' => $hasArr, 'un_has_list' => $unHasArr);
    }

    /**
     * @desc 获取品质卡牌数量
     * @return array
     * @throws Exception
     */
    public function getQualityCardNum(){
        $res = array();
        //玩家图鉴
        $playerCardGroupList = $this->redis->getPlayerCardGroupList($this->uid);

        if (!empty($playerCardGroupList)){
            foreach ($playerCardGroupList as $staticCardId){
                $staticCardInfo = Static_Data::getCardInfo($staticCardId);

                if (empty($res[$staticCardInfo['quality']])){
                    $res[$staticCardInfo['quality']] = 1;
                }else{
                    $res[$staticCardInfo['quality']]++;
                }
            }
        }

        return $res;
    }
}

