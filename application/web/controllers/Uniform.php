<?php
//球衣
class UniformController extends Parent_Controller_UserCommon {

    /**
     * 赛季列表
     */
    public function getSeasonListAction(){
        $result = M("User_Uniform")->getSeasonList();
        $this->response($result);
    }


    /**
     * 单个主题娃娃机首页
     * @throws Exception
     */
    public function themeIndexAction(){
        $themeId = $this->post("theme_id", 0);
        if(!tt_is_int($themeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Uniform")->themeIndex($themeId);
        $this->response($result);
    }

    /**
     * 抽球衣碎片
     * @throws Exception
     */
    public function openThemeAction(){
        $themeId = $this->post("theme_id", 0);
        $count = $this->post("count", 0);
        if(!tt_is_int($themeId) || !tt_is_int($count)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Uniform")->openTheme($themeId, $count);
        $this->response($result);
    }

    /**
     * 获取赛季球衣列表
     */
    public function getSeasonUniformListAction(){
        $seasonId = $this->post("season_id", 0);
        if(!tt_is_int($seasonId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Uniform")->getSeasonUniformList($seasonId);
        $this->response($result);
    }

    /**
     * 单个球衣详情
     * @throws Exception
     */
    public function uniformDetailAction(){
        $uniformId = $this->post("uniform_id", 0);
        if(!tt_is_int($uniformId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Uniform")->uniformDetail($uniformId);
        $this->response($result);
    }

    /**
     * 单个球衣升星
     * @throws Exception
     */
    public function setUniformStarAction(){
        $uniformId = $this->post("uniform_id", 0);
        if(!tt_is_int($uniformId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Uniform")->setUniformStar($uniformId);
        $this->response($result);
    }

    /**
     * 领取升星奖励
     * @throws Exception
     */
    public function receiveUniformStarAction(){
        $uniformId = $this->post("uniform_id", 0);

        if(!tt_is_int($uniformId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Uniform")->receiveUniformStar($uniformId);
        $this->response($result);
    }

    /**
     * 单个赛季羁绊列表
     */
    public function yokeListAction(){
        $seasonId = $this->post("season_id", 0);
        if(!tt_is_int($seasonId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Uniform")->yokeList($seasonId);
        $this->response($result);
    }

    /**
     * 赛季同类型羁绊奖励列表
     * @throws Exception
     */
    public function typeYokeListAction(){
        $seasonId = $this->post("season_id", 0);
        $type = $this->post("type", 0);
        if(!tt_is_int($seasonId) || !tt_is_int($type)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Uniform")->typeYokeList($seasonId, $type);
        $this->response($result);
    }

    /**
     * 羁绊领奖
     * @throws Exception
     */
    public function receiveYokeAction(){
        $seasonId = $this->post("season_id", 0);
        $type = $this->post("type", 0);
        $star = $this->post("star", 0);
        if(!tt_is_int($seasonId) || !tt_is_int($type) ){
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_Uniform")->receiveYoke($seasonId, $type, $star);
        $this->response($result);
    }

    /**
     * 获取球衣buff列表
     */
    public function getBuffIdListAction(){
        $result = M("User_Uniform")->getUniformBuffIds();
        $this->response($result);
    }

    /**
     * 礼包列表
     * @throws Exception
     */
    public function giftListAction(){
        $result = M("User_CardStore")->giftList(0 , 1);
        $this->response($result);
    }

    /**
     * 购买礼包
     * @throws Exception
     */
    public function buyGiftAction(){
        $id = (int)$this->post("id",0);
        if (empty($id) || !tt_is_int($id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = M("User_CardStore")->buyGift($id);
        $this->response($result);
    }


}
