<?php
class LvzxController extends Parent_Controller_UserCommon {
    /** @var Model_User_Rank $model */
    private $_model;

    public function init()
    {
        parent::init();
        $playerId = 7;
        M('User_Player')->setPlayerId($playerId);
    }

    public function indexAction(){
        $result = [];
        //我的所有卡牌
        //$result = M('User_Cards')->getCardList();

        //更新战力
        //M('User_Cards')->queueUpdatePlayerCardAbility("558");

        //发放资源
        /*$resource = [[100, 50101, 1]];
        $exchange = [];
        tt_reward_to_exchange($resource, $exchange);
        M('User_Player')->exchange($exchange, 1);*/

        //征程恢复体力
        //M('User_Stage')->restorePower();

        //更新战力
        //M('User_Cards')->queueUpPlayerCardAbility("558");

        //测试战力计算
        /*$lineupCards = M('User_Lineup')->getLineupCards(12, Model_User_Cards::CARD_ATTR);
        M('User_Lineup')->getLineupCardsAbilityAttr($lineupCards);*/

        //密训成就
        $data = json_decode('{"player_id":"7","subtype":5501,"condition1":0,"condition2":0,"param":{"num":"2"}}', true);
        $result = M('User_Achievement')->queueAddAchievement(7, 5501, 0,0,["num"=>2]);
        Redis()->commitMulti();
        print_r($result);
    }
}
