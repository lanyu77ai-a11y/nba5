<?php

/**
 * @Notes:球馆
 * @Interface StadiumController
 * @author: Lvzhaoxing
 * @Time: 2023/5/8   16:20
 */
class StadiumController extends Parent_Controller_UserCommon {

    /**
     * [buildIndexAction 球馆建设主页]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/19   18:29
     */
    public function indexAction(){
        $result = M('User_Stadium')->index();
        $this->response($result);
    }

    /**
     * [buffListAction 玩家球馆加成]
     * @Author: Lvzhaoxing
     * @Time: 2023/6/5   17:35
     */
    public function buffListAction(){
        $stadiumId = $this->post('stadium_id', 0);
        if(empty($stadiumId)){
            $stadiumId = 2;
        }
        $type = $this->post('type', 0);
        if(empty($type)){
            $type = 1;
        }
        $result = M('User_Stadium')->buffList($stadiumId, $type);
        $this->response($result);
    }

    /**
     * [operateAction 经营]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/23   10:47
     */
    public function operateAction(){
        $result = M('User_Stadium')->getOperate();
        $this->response($result);
    }

    /**
     * [yesterdayOperateAction 昨日营收明细]
     * @Author: Lvzhaoxing
     * @Time: 2023/10/19   11:15
     */
    public function yesterdayOperateAction(){
        $result = M('User_Stadium')->getYesterdayOperate();
        $this->response($result);
    }

    /**
     * [standBuildIndexAction 看台建设主页]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/8   16:21
     */
    public function standBuildIndexAction(){
        $stadiumId = (int)$this->post('stadium_id', 0);
        $type = (int)$this->post('type', 0);
        if(empty($stadiumId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }

        $result = M('User_Stadium')->getStandBuildList($stadiumId, $type);
        $this->response($result);
    }

    /**
     * [standBuildInfoAction 获取建设球场看台详情]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/8   17:33
     */
    public function standBuildInfoAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 1);
        if(empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->getStandBuildInfo($stadiumAreaId);
        $this->response($result);
    }

    /**
     * [seatBuildIndexAction 座椅建设主页]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/8   16:21
     */
    public function seatBuildIndexAction(){
        $stadiumId = (int)$this->post('stadium_id', 0);
        $type = (int)$this->post('type', 0);
        if(empty($stadiumId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->getSeatBuildList($stadiumId, $type);
        $this->response($result);
    }

    /**
     * [seatBuildInfoAction 座椅建设详情]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/8   17:33
     */
    public function seatBuildInfoAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 1);
        if(empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->getSeatBuildInfo($stadiumAreaId);
        $this->response($result);
    }

    /**
     * [screenBuildIndexAction 大屏建设主页]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   13:48
     */
    public function screenBuildIndexAction(){
        $stadiumId = (int)$this->post('stadium_id', 0);
        $type = (int)$this->post('type', 0);
        if(empty($stadiumId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->getScreenBuildInfo($stadiumId, $type);
        $this->response($result);
    }


    /**
     * [screenBuildInfoAction 大屏建设详情]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   15:27
     */
    public function screenBuildInfoAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 0);
        if(empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->screenBuildInfo($stadiumAreaId);
        $this->response($result);
    }


    /**
     * [floorBuildInfoAction 地板建设主页]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   20:41
     */
    public function floorBuildIndexAction(){
        $stadiumId = (int)$this->post('stadium_id', 0);
        $floorType = (int)$this->post('floor_type', 0);
        if(empty($stadiumId) || empty($floorType)){
            E(Constant_Status::PARAM_ERROR);
        }
        $type = 2;
        $result = M('User_Stadium')->floorBuildInfo($stadiumId, $type, $floorType);
        $this->response($result);
    }

    /**
     * [floorBuyAction 购买地板]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/21   20:41
     */
    public function floorBuyAction(){
        $floorId = (int)$this->post('floor_id', 0);
        if(empty($floorId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->buyFloor($floorId);
        $this->response($result);
    }

    /**
     * [useFloorAction 使用地板]
     * @Author: Lvzhaoxing
     * @Time: 2023/12/25   13:08
     */
    public function useFloorAction(){
        $floorId = (int)$this->post('floor_id', 0);
        if(empty($floorId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->useFloor($floorId);
        $this->response($result);
    }

    /**
     * [floorAchievementAction 地板成就列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/4/7   14:20
     */
    public function floorAchievementAction(){
        $result = M('User_Stadium')->floorAchievement();
        $this->response($result);
    }

    /**
     * [receiveFloorAchievementAction 领取地板成就]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/4/7   15:50
     */
    public function receiveFloorAchievementAction(){
        $achievementId = (int)$this->post('achievement_id', 0);
        if(empty($achievementId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->receiveFloorAchievement($achievementId);
        $this->response($result);
    }

    /**
     * [floorExpAction 地板经验]
     * @Author: Lvzhaoxing
     * @Time: 2024/10/14   18:23
     */
    public function floorExpAction(){
        $result = M('User_Stadium')->floorExpIndex();
        $this->response($result);
    }

    /**
     * [floorExpBuffIndexAction 地板经验buff明细,用于剔除红点]
     * @Author: Lvzhaoxing
     * @Time: 2024/10/15   15:10
     */
    public function floorExpBuffIndexAction(){
        $result = M('User_Stadium')->floorExpBuffIndex();
        $this->response($result);
    }

    /**
     * [changingRoomBuildIndexAction 更衣室建设主页]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/12   13:56
     */
    public function changingRoomBuildIndexAction(){
        $stadiumId = (int)$this->post('stadium_id', 0);
        $type = 3;
        if(empty($stadiumId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->changingRoomBuildInfo($stadiumId, $type);
        $this->response($result);
    }


    /**
     * [shopCounterAction 商店柜台列表]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/12   14:38
     */
    public function shopCounterAction(){
        $result = M('User_Stadium')->shopCounterList();
        $this->response($result);
    }

    /**
     * [counterLevelAction 柜台升级条件]
     * @Author: Lvzhaoxing
     * @Time: 2024/3/19   19:08
     */
    public function counterLevelAction(){
        $result = M('User_Stadium')->counterLevel();
        $this->response($result);
    }

    /**
     * [shopListAction 商品列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   13:28
     */
    public function shopListAction(){
        $result = M('User_Stadium')->shopList();
        $this->response($result);
    }

    /**
     * [shopStockAction 商品进货操作]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/3/15   18:12
     */
    public function shopStockAction(){
        $shopJson = $this->post('shop_json', []);//商品ID:数量
        //$shopJson = json_decode($shopJson, true);
        if(empty($shopJson)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->shopStock($shopJson);
        $this->response($result);
    }


    /**
     * [getShopYesterdayRevenueAction 球馆商店昨日营收]
     * @Author: Lvzhaoxing
     * @Time: 2024/3/19   13:12
     */
    public function getShopYesterdayRevenueAction(){
        $batch = (int)$this->post('batch', 0);
        if(empty($batch)){
            $batch = date('Ymd', strtotime('-1 day'));
        }
        $result = M('User_Stadium')->getShopYesterdayRevenue($batch);
        $this->response($result);
    }

    /**
     * [restaurantBuildIndexAction 餐厅建设主页]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/12   14:38
     */
    public function restaurantBuildIndexAction(){
        $stadiumId = (int)$this->post('stadium_id', 0);
        $type = (int)$this->post('type', 0);
        if(empty($stadiumId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->restaurantBuildInfo($stadiumId, $type);
        $this->response($result);
    }


    /**
     * [mascotBuildIndexAction 吉祥物建设]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/15   10:24
     */
    public function mascotBuildIndexAction(){
        $stadiumId = (int)$this->post('stadium_id', 0);
        $type = (int)$this->post('type', 0);
        if(empty($stadiumId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->mascotBuildInfo($stadiumId, $type);
        $this->response($result);
    }


    /**
     * [dJBuildIndexAction DJ建设]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/15   19:25
     */
    public function dJBuildIndexAction(){
        $stadiumId = (int)$this->post('stadium_id', 0);
        $type = (int)$this->post('type', 0);
        if(empty($stadiumId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->dJBuildInfo($stadiumId, $type);
        $this->response($result);
    }

    /**
     * [cheerLeadingBuildIndexAction 啦啦队建设]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/16   15:18
     */
    public function cheerLeadingBuildIndexAction(){
        $stadiumId = (int)$this->post('stadium_id', 0);
        $type = (int)$this->post('type', 0);
        if(empty($stadiumId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->cheerLeadingBuildInfo($stadiumId, $type);
        $this->response($result);
    }

    /**
     * [courtShipBuildListAction 广告招商建设列表]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/16   20:28
     */
    public function courtShipBuildListAction(){
        $stadiumId = (int)$this->post('stadium_id', 0);
        $type = (int)$this->post('type', 1);
        if(empty($stadiumId) || empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->courtShipBuildList($stadiumId, $type);
        $this->response($result);
    }

    /**
     * [courtShipBuildInfoAction 招商建设建造详情]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/5/11   15:27
     */
    public function courtShipBuildInfoAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 0);
        if(empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->courtShipBuildInfo($stadiumAreaId);
        $this->response($result);
    }

    /**
     * [createAdvertiserAction 生成广告商报价]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/13   15:13
     */
    public function createAdvertiserAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 0);
        if(empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->createAdvertiser($stadiumAreaId);
        $this->response($result);
    }

    /**
     * [getAdvertiserAction 获取广告商报价]
     * @Author: Lvzhaoxing
     * @Time: 2023/9/13   20:21
     */
    public function getAdvertiserAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 0);
        if(empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->getAdvertiser($stadiumAreaId);
        $this->response($result);
    }

    /**
     * [courtShipSigingAction 招商广告签约]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/17   15:51
     */
    public function courtShipSigingAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 0);
        $adId = (int)$this->post('ad_id', 0);
        if(empty($adId) || empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->courtShipSiging($stadiumAreaId, $adId);
        $this->response($result);
    }



    /**
     * [buildingAction 统一建造]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/9   11:52
     */
    public function buildingAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 0);
        if(empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->building($stadiumAreaId);
        $this->response($result);
    }

    /**
     * [revBuildingAction 统一加速]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/10   16:34
     */
    public function revBuildingAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 0);
        if(empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->revBuilding($stadiumAreaId);
        $this->response($result);
    }

    /**
     * [cancelBuildingAction 统一取消建设]
     * @Author: Lvzhaoxing
     * @Time: 2023/5/10   20:40
     */
    public function cancelBuildingAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 1);
        if(empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->cancelBuilding($stadiumAreaId);
        $this->response($result);
    }


    /**
     * [useProgressResAction 使用资源进度]
     * @Author: Lvzhaoxing
     * @Time: 2023/11/14   11:03
     */
    public function useProgressResAction(){
        $stadiumAreaId = (int)$this->post('stadium_area_id', 1);
        $resourceType = (int)$this->post('resource_type', 0);//使用的资源type/ 0一键使用
        if(empty($stadiumAreaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->useProgressRes($stadiumAreaId, $resourceType);
        $this->response($result);
    }

    /**
     * [getMatchInfoAction 获取比赛信息]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/9/14   19:59
     */
    public function getMatchInfoAction(){
        $matchId = (int)$this->post('match_id', 0);
        if(empty($matchId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->getMatchInfo($matchId);
        $this->response($result);
    }

    /**
     * [getPeriodMatchInfo 获取每日比赛信息]
     * @Author: Lvzhaoxing
     * @Time: 2023/10/17   16:43
     */
    public function getPeriodMatchInfoAction(){
        $period = (int)$this->post('period', 0);
        if(empty($period)){
            $period = date('Ymd',tt_today_zero()-1);
        }
        $result = M('User_Stadium')->getPeriodMatchInfo($period);
        $this->response($result);
    }

    /**
     * [getRecruitTypeListAction 获取招聘类型列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/7/30   17:42
     */
    public function getRecruitTypeListAction(){
        $result = M('User_Stadium')->getRecruitTypeList();
        $this->response($result);
    }

    /**
     * [pubRecruitAction 发布招聘]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   14:04
     */
    public function pubRecruitAction(){
        $recruitId = (int)$this->post('id', 0);
        if(empty($recruitId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->pubRecruit($recruitId);
        $this->response($result);
    }

    /**
     * [cancelRecruitAction 取消招聘]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   13:32
     */
    public function cancelRecruitAction(){
        $id = (int)$this->post('id', 0);
        if(empty($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->cancelRecruit($id);
        $this->response($result);
    }

    /**
     * [revRecruitAction 加速招聘]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/6   17:28
     */
    public function revRecruitAction(){
        $recruitId = (int)$this->post('id', 0);
        if(empty($recruitId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->revRecruit($recruitId);
        $this->response($result);
    }

    /**
     * [recruitPeopleListAction 获取应聘名单]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   14:09
     */
    public function recruitPeopleListAction(){
        $id = (int)$this->post('id', 0);
        if(empty($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->recruitPeopleList($id);
        $this->response($result);
    }

    /**
     * [overrecruitSignAction 结束本期招聘签约]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/1   15:46
     */
    public function overRecruitSignAction(){
        $id = (int)$this->post('id', 0);
        if(empty($id)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->overRecruitSign($id);
        $this->response($result);
    }

    /**
     * [recruitSignAction 招聘签约]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   10:20
     */
    public function recruitSignAction(){
        $peopleId = (int)$this->post('people_id', 0);
        $seasonNum = (int)$this->post('season_num', 0);
        if(empty($peopleId) || !in_array($seasonNum, [1,2])){//2个赛季
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->recruitSign($peopleId, $seasonNum);
        $this->response($result);
    }


    /**
     * [recruitPeopleReplaceAction 签约替换名单]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/2   10:37
     */
    public function recruitPeopleReplaceAction(){
        $signPeopleId = (int)$this->post('new_people_id', 0);
        $replacedPeopleId = (int)$this->post('old_people_id', 0);
        if(empty($signPeopleId) || empty($replacedPeopleId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->recruitPeopleReplace($signPeopleId, $replacedPeopleId);
        $this->response($result);
    }

    /**
     * [staffListAction 员工列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/5   12:00
     */
    public function staffListAction(){
        $type = (int)$this->post('type', 0);//1经理 2啦啦队
        if(empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->staffList($type);
        $this->response($result);
    }

    /**
     * [reSignAction 工作人员续约]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/7   15:28
     */
    public function reSignAction(){
        $peopleId = (int)$this->post('people_id', 0);
        $seasonNum = (int)$this->post('season_num', 0);
        if(empty($peopleId) || empty($seasonNum) || !in_array($seasonNum, [1,2])){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->reSign($peopleId,$seasonNum);
        $this->response($result);
    }

    /**
     * [promotionAction 工作人员升职]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/7   15:53
     */
    public function promotionAction(){
        $peopleId = (int)$this->post('people_id', 0);
        if(empty($peopleId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->promotion($peopleId);
        $this->response($result);
    }

    /**
     * [unlockLevelAction 升级前所需材料及解锁条件]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/12   10:48
     */
    public function unlockLevelAction(){
        $areaId = (int)$this->post('area_id', 0);
        if(empty($areaId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->unlockLevel($areaId);
        $this->response($result);
    }

    /**
     * [candidateListAction 候选人员列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/20   17:44
     */
    public function candidateListAction(){
        $type = (int)$this->post('type', 0);//1经理 2啦啦队
        if(empty($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->candidateList($type);
        $this->response($result);
    }

    /**
     * [dismissPeopleAction 解雇]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2024/8/20   20:31
     */
    public function dismissPeopleAction(){
        $peopleId = (int)$this->post('people_id', 0);
        if(empty($peopleId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->dismissPeople($peopleId);
        $this->response($result);
    }

    /**
     * [candidateSignAction 候选人直接转正]
     * 如果转正坑位已满，需要根据sign_type调用替换接口
     * @Author: Lvzhaoxing
     * @Time: 2024/8/21   13:43
     */
    public function candidateSignAction(){
        $peopleId = (int)$this->post('people_id', 0);
        if(empty($peopleId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->candidateSign($peopleId);
        $this->response($result);
    }

    /**
     * [getEventListAction 获取玩家事件列表]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/30   17:01
     */
    public function getEventListAction(){
        $result = M('User_Stadium')->getEventList();
        $this->response($result);
    }

    /**
     * [linkEventRewardAction 领取事件奖励]
     * @Author: Lvzhaoxing
     * @Time: 2024/8/30   17:31
     */
    public function linkEventRewardAction(){
        $eventId = (int)$this->post('event_id', 0);
        if(empty($eventId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M('User_Stadium')->linkEventReward($eventId);
        $this->response($result);
    }
}