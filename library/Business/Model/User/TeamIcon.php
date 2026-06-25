<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:TeamIcon.php
 * 摘    要: 球队图标逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/7/7
 */

class Model_User_TeamIcon extends Model_User_Base{


    /** @var Model_Redis_TeamIcon $redis */
    private $redis;

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('TeamIcon');
    }

    /**
     * @desc 获取登陆返回数据
     * @param $player
     * @return array
     * @throws Exception
     */
    public function getLoginTeamIconList(&$player){
        //获取玩家已拥有的图标
        $playerTeamIconList = $this->redis->getPlayerTeamIconList($this->uid);

        if (empty($player['team_icon_id']) && !empty($player['team_id'])){
            $staticTeamIconList = Static_Data::getTeamIconDefaultListByTeamId($player['team_id']);

            if (!empty($staticTeamIconList[0]['id'])){
                $teamIconId = $staticTeamIconList[0]['id'];
                //保存球队图标信息
                Redis('Player')->save($this->uid, array('team_icon_id' => $teamIconId));
                $player['team_icon_id'] = $teamIconId;

                //没有该图标
                if (empty($playerTeamIconList) || !in_array($teamIconId, $playerTeamIconList)){
                    //--1.设置玩家球队图标信息
                    $this->redis->setPlayerTeamIconDetailInfo($this->uid, $teamIconId, array('team_id' => $player['team_id'],'create_time' => tt_time()), $this->playerExpireTime);

                    //--2.添加玩家球队图标详细ID列表
                    $this->redis->addPlayerTeamIconList($this->uid, $teamIconId, $this->playerExpireTime);
                }
                $playerTeamIconList[] = $teamIconId;
            }
        }

        return array('list' => $playerTeamIconList);
    }

    /**
     * @desc 更换球队图标
     * @param $teamIconId
     * @param bool $addLock
     * @return array
     * @throws Exception
     */
    public function changeTeamIcon($teamIconId, $addLock = true){
        if ($addLock) {
            $this->addLock();
        }

        //根据id获取球队图标详情
        $staticTeamIconInfo = Static_Data::getTeamIconInfo($teamIconId);
        if (empty($staticTeamIconInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['douyin_simulate_free_team']);
        //获取玩家球队
        $playerInfo = Redis('Player')->getPlayerById($this->uid, array('team_id','server_id'));

        $exchangeResult = array();

        //已经拥有的球队图标不需要再花钱
        $playerTeamIconDetailInfo = $this->redis->getPlayerTeamIconDetailInfo($this->uid, $teamIconId);
        if (empty($playerTeamIconDetailInfo)){
            if (!empty($playerInfo['team_id']) && empty($playerExtraInfo['douyin_simulate_free_team'])) {
                //--1.消耗资源
                $exchange = array();
                tt_cost_to_exchange(array(array($staticTeamIconInfo['cost_type'], 0, $staticTeamIconInfo['cost_num'])), $exchange);
                $exchangeResult = M('User_Player')->exchange($exchange);
            }

            //--2.设置玩家球队图标信息
            $this->redis->setPlayerTeamIconDetailInfo($this->uid, $teamIconId, array('team_id' => $staticTeamIconInfo['team_id'],'create_time' => tt_time()), $this->playerExpireTime);

            //--3.添加玩家球队图标详细ID列表
            $this->redis->addPlayerTeamIconList($this->uid, $teamIconId, $this->playerExpireTime);
        }

        //--4.设置为新的球队和图标
        Redis('Player')->save($this->uid, array('team_id' => $staticTeamIconInfo['team_id'], 'team_icon_id' => $teamIconId));

        //--5.更换默认球队皮肤
        $teamSkinId  = 0;
        $staticTeamSkinList = Static_Data::getTeamSkinDefaultListByTeamId($staticTeamIconInfo['team_id']);

        //抖音获客免费更好球队标记结束
        Redis('PlayerExtra')->savePlayerExtra($this->uid, ['douyin_simulate_free_team'=>0], $this->playerExpireTime);

        //解锁球队地板
        //判断服务器模式
        $staticServer = Static_Data::getServerInfo($playerInfo['server_id']);
        M('User_Stadium')->unlockFloor([Model_User_Stadium::FLOOR_TEAM=>$staticTeamIconInfo['team_id']]);

        if (!empty($staticTeamSkinList[0]['id'])){
            //获取玩家已拥有的皮肤
            $playerTeamSkinList = Redis('TeamSkin')->getPlayerTeamSkinList($this->uid);

            $teamSkinId = $staticTeamSkinList[0]['id'];
            //保存球队皮肤信息
            Redis('TeamSkin')->setPlayerTeamSkinInfo($this->uid, array('used_team_skin_id' => $teamSkinId), $this->playerExpireTime);

            //没有该皮肤
            if (empty($playerTeamSkinList) || !in_array($teamSkinId, $playerTeamSkinList)){
                //--1.设置玩家球队皮肤信息
                Redis('TeamSkin')->setPlayerTeamSkinDetailInfo($this->uid, $teamSkinId, array('create_time' => tt_time()), $this->playerExpireTime);

                //--2.添加玩家球队皮肤详细ID列表
                Redis('TeamSkin')->addPlayerTeamSkinList($this->uid, $teamSkinId, $this->playerExpireTime);

                //--3.成就--球队皮肤
                M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_TEAM_SKIN);

                //根据id获取球队皮肤详情
                $staticTeamSkinInfo = Static_Data::getTeamSkinInfo($teamSkinId);
                if (!empty($staticTeamSkinInfo['person_num'])){
                    //--4.成就--球队皮肤(封面人数)
                    M('User_Achievement')->triggerAddAchievement($this->uid, Model_User_Achievement::SUBTYPE_TEAM_SKIN, $staticTeamSkinInfo['person_num']);
                }
            }
        }

        //球队战力榜单
        if(!empty($playerInfo['team_id']) && $playerInfo['team_id'] != $staticTeamIconInfo['team_id']) {
            //历史球队战力
            $ability = Redis('Player')->getPlayerAbilityByTeamScore($this->serverId, $this->uid, $staticTeamIconInfo['team_id']);
            //删除历史球队战力数据
            Redis('Player')->remPlayerAbilityByTeam($this->serverId, $this->uid, $staticTeamIconInfo['team_id']);
            //添加球队战力集合
            if(!empty($ability)) {
                Redis('Player')->addPlayerAbilityByTeam($this->serverId, $this->uid, $staticTeamIconInfo['team_id'], $ability);
            }
        }
        //更新玩家跨服信息
        M("User_Nation")->updateCenetrPlayerInfo(array('team_id' => $staticTeamIconInfo['team_id'], 'team_icon_id' => $teamIconId));
        $result = array(
            'exchange'     => $exchangeResult,
            'team_skin_id' => $teamSkinId
        );

        return $result;
    }
}
