<?php
class Model_Reload_Skill extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        /** @var Model_Redis_Skill $redisSkill */
        $redisSkill = Redis('Skill');

        //玩家技能列表
        $key = tt_create_rkey(array(Model_Redis_Skill::PLAYER_SKILL_LIST_KEY, $playerId));
        $this->redis->expireAt($key, $expireTime);

        //获取玩家技能列表
        $playerSkillList = $redisSkill->getPlayerSkillList($playerId);
        if (!empty($playerSkillList)){
            foreach ($playerSkillList as $playerSkillId){
                //玩家技能表
                $key = tt_create_rkey(array(Model_Redis_Skill::PLAYER_SKILL_KEY, $playerSkillId));
                $this->redis->expireAt($key, $expireTime);

                //获取玩家技能信息
                $playerSkillInfo = $redisSkill->getPlayerSkillInfo($playerSkillId);
                if (!empty($playerSkillInfo['cards_id'])){
                    //玩家卡牌技能表
                    $key = tt_create_rkey(array(Model_Redis_Skill::PLAYER_CARDS_SKILL_KEY, $playerSkillInfo['cards_id']));
                    $this->redis->expireAt($key, $expireTime);
                }
            }
        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        /** @var Model_Redis_Skill $redisSkill */
        $redisSkill = Redis('Skill');

        //玩家技能表
        $start = 0;
        while (true) {
            $playerSkillList = Dao("Game_PlayerSkill")->query('player_id = ? and state = ? ', array($playerId, 1), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerSkillList)) {
                break;
            }

            foreach ($playerSkillList as $row){
                if(empty($row['id'])) {
                    continue;
                }

                //设置玩家技能信息
                $redisSkill->setPlayerSkillInfo($row['id'], $row, $expireTime);
                //添加玩家技能列表
                $redisSkill->addPlayerSkillList($playerId, $row['id'], $row['skill_id'], $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家卡牌技能表
        $start = 0;
        while (true) {
            $playerCardsSkillList = Dao("Game_PlayerCardsSkill")->query('player_id = ? and state = ? ', array($playerId, 1), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerCardsSkillList)) {
                break;
            }

            foreach ($playerCardsSkillList as $row){
                if(empty($row['id'])) {
                    continue;
                }

                //设置玩家技能信息
                $redisSkill->setPlayerCardsSkillInfo($row['id'], $row, $expireTime);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }
    }
}