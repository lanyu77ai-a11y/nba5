<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:TeamSkin.php
 * 摘    要: 球队皮肤逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/06/29
 */

class Model_User_TeamSkin extends Model_User_Base{


    /** @var Model_Redis_TeamSkin $redis */
    private $redis;

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('TeamSkin');
    }

    /**
     * @desc 获取登陆返回数据
     * @param $player
     * @return array
     * @throws Exception
     */
    public function getLoginTeamSkinList(&$player){
        //获取球队皮肤信息
        $playerTeamSkinInfo = $this->redis->getPlayerTeamSkinInfo($this->uid);
        $playerTeamSkinInfo['is_open_rand'] = !empty($playerTeamSkinInfo['is_open_rand']) ? $playerTeamSkinInfo['is_open_rand'] : 0;
        $playerTeamSkinInfo['used_team_skin_id'] = !empty($playerTeamSkinInfo['used_team_skin_id']) ? $playerTeamSkinInfo['used_team_skin_id'] : 0;
        $playerTeamSkinInfo['last_rank_time'] = !empty($playerTeamSkinInfo['last_rank_time']) ? $playerTeamSkinInfo['last_rank_time'] : 0;

        //获取玩家已拥有的皮肤
        $playerTeamSkinList = $this->redis->getPlayerTeamSkinList($this->uid);

        if (empty($playerTeamSkinInfo['used_team_skin_id']) && !empty($player['team_id'])){
            $staticTeamSkinList = Static_Data::getTeamSkinDefaultListByTeamId($player['team_id']);

            if (!empty($staticTeamSkinList[0]['id'])){
                $playerTeamSkinInfo['used_team_skin_id'] = $teamSkinId = $staticTeamSkinList[0]['id'];
                //保存球队皮肤信息
                $this->redis->setPlayerTeamSkinInfo($this->uid, array('used_team_skin_id' => $teamSkinId), $this->playerExpireTime);

                //没有该皮肤
                if (empty($playerTeamSkinList) || !in_array($teamSkinId, $playerTeamSkinList)){
                    //--1.设置玩家球队皮肤信息
                    $this->redis->setPlayerTeamSkinDetailInfo($this->uid, $teamSkinId, array('create_time' => tt_time()), $this->playerExpireTime);

                    //--2.添加玩家球队皮肤详细ID列表
                    $this->redis->addPlayerTeamSkinList($this->uid, $teamSkinId, $this->playerExpireTime);

                    //--3.成就--球队皮肤
                    M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_TEAM_SKIN);

                    //根据id获取球队皮肤详情
                    $staticTeamSkinInfo = Static_Data::getTeamSkinInfo($teamSkinId);
                    if (!empty($staticTeamSkinInfo['person_num'])){
                        //--4.成就--球队皮肤(封面人数)
                        M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_TEAM_SKIN, $staticTeamSkinInfo['person_num']);
                    }
                }
                $playerTeamSkinList[] = $teamSkinId;
            }
        }

        //开启了随机球队皮肤。则当日未随机，则随机一次
        $day = strtotime(date('Ymd'));
        if (!empty($playerTeamSkinInfo['is_open_rand']) && $playerTeamSkinInfo['last_rank_time'] <= $day){
            if (!empty($playerTeamSkinList)){
                $randKey = array_rand($playerTeamSkinList);
                $playerTeamSkinInfo['used_team_skin_id'] = $teamSkinId = $playerTeamSkinList[$randKey];
                //保存球队皮肤信息
                $this->redis->setPlayerTeamSkinInfo($this->uid, array('used_team_skin_id' => $teamSkinId, 'last_rank_time' => tt_time()), $this->playerExpireTime);
            }
        }

        return array('info' => $playerTeamSkinInfo, 'list' => $playerTeamSkinList);
    }

    /**
     * @desc 购买球队皮肤
     * @param $teamSkinId
     * @return mixed
     * @throws Exception
     */
    public function buyTeamSkin($teamSkinId){
        $this->addLock();

        //已经拥有的球队皮肤不允许购买
        $playerTeamSkinDetailInfo = $this->redis->getPlayerTeamSkinDetailInfo($this->uid, $teamSkinId);
        if (!empty($playerTeamSkinDetailInfo)){
            E(Constant_Status::TEAM_SKIN_ALREADY_HAS);
        }

        //根据id获取球队皮肤详情
        $staticTeamSkinInfo = Static_Data::getTeamSkinInfo($teamSkinId);
        if (empty($staticTeamSkinInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $currTime = tt_time();
        //有效期验证(开始时间)
        if (!empty($staticTeamSkinInfo['start_time']) && $staticTeamSkinInfo['start_time'] > $currTime){
            E(Constant_Status::TEAM_SKIN_TIME_NOT_START);
        }

        //有效期验证(结束时间)
        if (!empty($staticTeamSkinInfo['end_time']) && $staticTeamSkinInfo['end_time'] < $currTime){
            E(Constant_Status::TEAM_SKIN_TIME_IS_OVER);
        }

        //是否可允许购买
        if (empty($staticTeamSkinInfo['is_allow_buy'])){
            E(Constant_Status::TEAM_SKIN_NOT_ALLOW_BUY);
        }

        //消耗资源
        $exchange = array();
        tt_cost_to_exchange(array(array($staticTeamSkinInfo['cost_type'] , 0 , $staticTeamSkinInfo['cost_num'])), $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //--1.设置玩家球队皮肤信息
        $this->redis->setPlayerTeamSkinDetailInfo($this->uid, $teamSkinId, array('create_time' => tt_time()), $this->playerExpireTime);

        //--2.添加玩家球队皮肤详细ID列表
        $this->redis->addPlayerTeamSkinList($this->uid, $teamSkinId, $this->playerExpireTime);

        //--3.成就--球队皮肤
        M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_TEAM_SKIN);

        if (!empty($staticTeamSkinInfo['person_num'])){
            //--4.成就--球队皮肤(封面人数)
            M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_TEAM_SKIN, $staticTeamSkinInfo['person_num']);
        }

        //活跃任务次数统计
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_BUY_TEAM_SKIN_TIMES => 1,
        ], $this->uid, tt_time(), array(), tt_monday_date_format());

        $result = array(
            'exchange'   => $exchangeResult
        );

        return $result;
    }


    /**
     * @desc 使用球队皮肤
     * @param $teamSkinId
     * @return mixed
     * @throws Exception
     */
    public function useTeamSkin($teamSkinId){
        $this->addLock();

        //根据id获取球队皮肤详情
        $staticTeamSkinInfo = Static_Data::getTeamSkinInfo($teamSkinId);
        if (empty($staticTeamSkinInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //是否拥有此皮肤
        $playerTeamSkinDetailInfo = $this->redis->getPlayerTeamSkinDetailInfo($this->uid, $teamSkinId);

        if (empty($playerTeamSkinDetailInfo)){
            E(Constant_Status::TEAM_SKIN_NOT_HAS);
        }

        //获取球队皮肤信息
        $playerTeamSkinInfo = $this->redis->getPlayerTeamSkinInfo($this->uid);

        //是否为使用中的皮肤
        if (!empty($playerTeamSkinInfo['used_team_skin_id']) && $playerTeamSkinInfo['used_team_skin_id'] == $teamSkinId){
            E(Constant_Status::TEAM_SKIN_IS_USED);
        }

        //保存球队皮肤信息
        $this->redis->setPlayerTeamSkinInfo($this->uid, array('used_team_skin_id' => $teamSkinId), $this->playerExpireTime);

        //默认皮肤
        if (empty($playerTeamSkinDetailInfo) && !empty($staticTeamSkinInfo['is_default'])){
            //--1.设置玩家球队皮肤信息
            $this->redis->setPlayerTeamSkinDetailInfo($this->uid, $teamSkinId, array('create_time' => tt_time()), $this->playerExpireTime);

            //--2.添加玩家球队皮肤详细ID列表
            $this->redis->addPlayerTeamSkinList($this->uid, $teamSkinId, $this->playerExpireTime);

            //--3.成就--球队皮肤
            M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_TEAM_SKIN);

            //根据id获取球队皮肤详情
            $staticTeamSkinInfo = Static_Data::getTeamSkinInfo($teamSkinId);
            if (!empty($staticTeamSkinInfo['person_num'])){
                //--4.成就--球队皮肤(封面人数)
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_TEAM_SKIN, $staticTeamSkinInfo['person_num']);
            }
        }

        return true;
    }

    /**
     * @desc 随机球队皮肤开关
     * @param $isOpenRand
     * @return mixed
     * @throws Exception
     */
    public function randSwitch($isOpenRand){
        $this->addLock();

        //保存球队皮肤信息
        $this->redis->setPlayerTeamSkinInfo($this->uid, array('is_open_rand' => $isOpenRand), $this->playerExpireTime);

        return true;
    }

    /**
     * @desc 添加球队皮肤
     * @param $teamSkinId
     * @throws Exception
     */
    public function addTeamSkin($teamSkinId){
        //是否拥有此皮肤
        $playerTeamSkinDetailInfo = $this->redis->getPlayerTeamSkinDetailInfo($this->uid, $teamSkinId);

        if (empty($playerTeamSkinDetailInfo)){
            //--1.设置玩家球队皮肤信息
            $this->redis->setPlayerTeamSkinDetailInfo($this->uid, $teamSkinId, array('create_time' => tt_time()), $this->playerExpireTime);

            //--2.添加玩家球队皮肤详细ID列表
            $this->redis->addPlayerTeamSkinList($this->uid, $teamSkinId, $this->playerExpireTime);

            //--3.成就--球队皮肤
            M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_TEAM_SKIN);

            //根据id获取球队皮肤详情
            $staticTeamSkinInfo = Static_Data::getTeamSkinInfo($teamSkinId);
            if (!empty($staticTeamSkinInfo['person_num'])){
                //--4.成就--球队皮肤(封面人数)
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_TEAM_SKIN, $staticTeamSkinInfo['person_num']);
            }

            //--5.通知
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['team_skin' => array('list' => [$teamSkinId])], [$this->uid]);
        }
    }
}
