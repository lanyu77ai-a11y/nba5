<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:CoachCardGroup.php
 * 摘    要: 图鉴层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2024/7/3
 */

class Model_User_CoachCardGroup extends Model_User_Base {


    /** @var Model_Redis_CoachCardGroup $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('CoachCardGroup');
    }

    /**
     * @desc 添加卡牌图鉴
     * @param $staticCardId int  卡牌id
     * @param $num          int  本次新增数量
     * @return bool
     * @throws Exception
     */
    public function addCardGroup($staticCardId, $num=1){
        //设置玩家卡牌图鉴信息
        $updatePlayerCardGroupData = array('num' => $num);

        //--2.添加玩家卡牌图鉴列表
        $this->redis->addPlayerCoachCardGroupList($this->uid, $staticCardId, $this->playerExpireTime);

        $playerCardGroupInfo = $this->redis->getPlayerCoachCardGroupInfo($this->uid, $staticCardId);
        //第一次新增
        if (empty($playerCardGroupInfo)){
            $updatePlayerCardGroupData['create_time'] = tt_time();

            $staticCardInfo = Static_Data::getCoachCardInfo($staticCardId);
            if (!empty($staticCardInfo)){
                //成就--品质
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_COACH_CARD_QUALITY_NUM, $staticCardInfo['quality']);
                //添加卡牌进入卡册触发
                M('User_CoachCardBook')->triggerAddCoachCardBook($this->uid, $staticCardId);
                //获得卡牌
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_COACH_CARD_QUALITY_TIMES => 1,
                ], $this->uid, tt_time(), [
                    Constant_Param::ACTIVITY_COACH_CARD_QUALITY_TIMES => $staticCardInfo['quality'],
                ], tt_monday_date_format());
            }
        }

        //设置玩家卡牌图鉴信息
        $this->redis->setPlayerCoachCardGroupInfo($this->uid, $staticCardId, $updatePlayerCardGroupData, $this->playerExpireTime);

        //触发红点(卡册触发里面有红点触发 triggerAddCoachCardBook)
        if (!empty($playerCardGroupInfo)){
            //更新卡册红点
            //M('User_Flag')->triggerFlag($this->uid, 'cardBook');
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
        $playerCardGroupList = $this->redis->getPlayerCoachCardGroupList($this->uid);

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
        $playerCardGroupList = $this->redis->getPlayerCoachCardGroupList($this->uid);

        if (!empty($playerCardGroupList)){
            foreach ($playerCardGroupList as $staticCardId){
                $staticCardInfo = Static_Data::getCoachCardInfo($staticCardId);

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

