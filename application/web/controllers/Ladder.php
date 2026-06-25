<?php

/**
 * 天梯赛控制器
 * 
 * @desc 处理天梯赛相关HTTP请求
 */
class LadderController extends Parent_Controller_UserCommon
{
    /** @var Model_User_Ladder  */
    private $model;

    /**
     * 初始化函数
     * 构造函数完成时调用
     */
    public function init()
    {
        parent::init();
        $this->model = M("User_Ladder");
    }

    public function getLadderSeasonAction()
    {
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_LADDER)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $season = $this->model->getPlayerLadderSeasonInfo();
        $this->response($season);
    }

    public function getOpponentsAction()
    {
        $isRefresh = (int)$this->get('isRefresh', 1);
        $opponents = $this->model->generateOpponents($isRefresh);
        $this->response($opponents);
    }

    /**
     * 发起挑战
     */
    public function challengeAction()
    {
        $opponentRank = (int)$this->post('rank', 0);
        if (empty($opponentRank)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->model->challenge($opponentRank);
        $this->response($result);
    }


    /**
     * 天梯赛首页
     */
    public function homeAction()
    {
        $result = $this->model->getHome();
        $this->response($result);
    }

    /**
     * 获取当前赛季的所有周期
     * 
     * 返回从赛季开始到当前日期的所有每日周期列表
     */
    public function getSeasonPeoridsAction()
    {
        $periods = $this->model->getBatchPeriods();
        $this->response($periods);
    }


    /**
     * 获取历史战报数据
     * 
     * 根据指定的周期（period，默认为当天）查询该周期内的所有比赛记录
     * 
     * @param string $period 周期标识，格式为Ymd（如20260414），默认为当天
     * @return array 返回指定周期内的战报数据列表
     */
    public function getHistoryReportAction()
    {
        $period = $this->get('period', date('Ymd'));
        $result = $this->model->getPlayerBatchReportList($period);
        $this->response($result);
    }

    public function getRankListAction()
    {
        $page = (int)$this->get('page', 0);
        $limit = (int)$this->get('limit', 100);

        $this->response([
            'opponents' => $this->model->getOpponentByPage($page, $limit),
            'player_season_info' => $this->model->getPlayerLadderSeasonInfo(),
        ]);
    }

    public function buyChallengeTicketAction()
    {
        $num = (int)$this->post('num', 0);
        if (empty($num)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $result = $this->model->buyChallengeTicket($num);
        $this->response($result);
    }

    public function getRankRewardListAction()
    {
        $type = (int)$this->get('type', Constant_Param::RANK_REWARD_TYPE_LADDER_DAY);
        $rewards = $this->model->getRankRewardList($type);
        $this->response($rewards);
    }

    public function receiveRankRewardsAction()
    {
        $type = (int)$this->post('type', 0);
        $reward_detail_id = (int)$this->post('reward_detail_id', 0);
        if (empty($type)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if ($type == Constant_Param::RANK_REWARD_TYPE_LADDER_HISTORY && empty($reward_detail_id)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $rewards = $this->model->receiveRankRewards($type, $reward_detail_id);
        $this->response($rewards);
    }
}
