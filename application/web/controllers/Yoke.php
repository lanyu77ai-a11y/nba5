<?php

class YokeController extends Parent_Controller_UserCommon {
    /** @var Model_User_PlayerYoke $model */
    private $_model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init() {
        parent::init();
        $this->_model = M("User_PlayerYoke");
    }


    /**
     * @desc 获取所有羁绊
     * @throws Exception
     */
    public function getAllYokeListAction() {
        $isRecommend =  (int)$this->get('is_recommend', 0);
        $num =  (int)$this->get('num', 0);
        $teamId =  (int)$this->get('team_id', 0);
        $offset = (int)$this->get('offset', 0);
        $limit = (int)$this->get('limit', 20);
        $result =$this->_model->getAllYokeList($isRecommend, $num, $teamId, $offset, $limit);
        $this->response($result);
    }

    /**
     * @desc 玩家阵容羁绊详情
     * @throws Exception
     */
    public function getPlayerYokeDetailAction() {
        $lineupId =  $this->get('lineup_id');
        if(empty($lineupId) || !tt_is_int($lineupId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->getPlayerYokeDetail($lineupId);
        $this->response($result);
    }

    /**
     * @desc 羁绊详情
     * @throws Exception
     */
    public function getYokeDetailAction() {
        $yokeId = $this->get('yoke_id');
        $lineupId =  (int)$this->get('lineup_id', 0);
        if(empty($yokeId) || !tt_is_int($yokeId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->getYokeDetail($yokeId, $lineupId);
        $this->response($result);
    }

    /**
     * @desc 阵容羁绊列表
     * @throws Exception
     */
    public function getPlayerLineupYokeListAction() {
        $lineupId =  $this->get('lineup_id');
        if(empty($lineupId) || !tt_is_int($lineupId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->getPlayerLineupYokeList($lineupId);
        $this->response($result);
    }

    /**
     * @desc 保存羁绊
     * @throws Exception
     */
    public function setPlayerLineupYokeAction() {
        $lineupId = (int)$this->post('lineup_id');
        $yokeIds = $this->post('yoke_ids');
        if(empty($lineupId) || !tt_is_int($lineupId)){
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($yokeIds)) {
            $yokeIds = array();
        }
        $result =$this->_model->setPlayerLineupYoke($lineupId, $yokeIds);
        $this->response($result);
    }

    /**
     * 获取卡牌羁绊详情
     */
    public function getPlayerCardsYokeAction(){
        $playerCardId =  $this->get('player_card_id');
        if(empty($playerCardId) || !tt_is_int($playerCardId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->getPlayerCardsYoke($playerCardId);
        $this->response($result);
    }

    /**
     * 根据球员PID获取今天卡列表
     * @throws Exception
     */
    public function getCardListAction(){
        $templateMemberId =  $this->get('template_member_id');
        if(empty($templateMemberId) || !tt_is_int($templateMemberId)){
            E(Constant_Status::PARAM_ERROR);
        }
        $result =$this->_model->getCardList($templateMemberId);
        $this->response($result);
    }
}