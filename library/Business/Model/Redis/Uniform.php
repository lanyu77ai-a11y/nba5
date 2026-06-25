<?php
//球衣
class Model_Redis_Uniform extends Model_Redis_Base {
    //玩家球衣总信息(reload)
    const TABLE_PLAYER_UNIFORM_DETAIL = 'player_uniform_detail';

    //玩家球衣信息(reload)
    const TABLE_PLAYER_UNIFORM = 'player_uniform';

    //玩家球衣集合(reload)
    const TABLE_PLAYER_UNIFORM_LIST = 'player_uniform_list';

    //玩家球衣主题卡包信息(reload)
    const TABLE_PLAYER_UNIFORM_THEME = 'player_uniform_theme';

    //玩家球衣羁绊领奖记录(reload)
    const PLAYER_UNIFORM_YOKE = 'player_uniform_yoke';


    //获取玩家球衣总信息
    public function getPlayerUniformDetail($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM_DETAIL, $playerId));
        $result = $this->getInfoByKey($key, $fields);
        foreach (array('gift_list') as $field){
            if(isset($fields[$field]) || isset($result[$field])){
                $result[$field] = !empty($result[$field])?json_decode($result[$field], true):array();
            }
        }
        return $result;
    }


    //设置玩家球衣总信息
    public function setPlayerUniformDetail($playerId, $data, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM_DETAIL, $playerId));
        $this->redis->hMSet($key, $data);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }


    //获取玩家球衣信息
    public function getPlayerUniformInfo($playerId, $staticUniformId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM, $playerId, $staticUniformId));
        $result = $this->getInfoByKey($key, $fields);
        foreach (array('star_reward_list') as $field){
            if(isset($fields[$field]) || isset($result[$field])){
                $result[$field] = !empty($result[$field])?json_decode($result[$field], true):array();
            }
        }
        return $result;
    }

    //批量获取玩家球衣信息
    public function pGetPlayerUniformInfo($playerId, $staticUniformIds, $fields){
        $keys = [];
        foreach ($staticUniformIds as $staticUniformId) {
            $keys[] = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM, $playerId, $staticUniformId));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    //设置玩家球衣信息
    public function setPlayerUniformInfo($playerId, $staticUniformId, $data, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM, $playerId, $staticUniformId));
        if(isset($data['piece_num'])){
            unset($data['piece_num']);
        }
        if(!empty($data)){
            $this->redis->hMSet($key, $data);
            if($expireTime > 0){
                $this->redis->expireAt($key, $expireTime);
            }
        }
    }

    //设置玩家球衣碎片数量++
    public function hincrPlayerUniformPieceNum($playerId, $staticUniformId, $pieceNum, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM, $playerId, $staticUniformId));
        $this->redis->hIncrBy($key, 'piece_num', $pieceNum);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }


        /**
     * 玩家球衣碎片列表++
     * @param $playerId
     * @param $staticUniformId
     * @param $expireTime
     */
    public function addPlayerUniformPieceList($playerId, $staticUniformId, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM_LIST, $playerId));
        $this->redis->sAdd($key, $staticUniformId);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //设置玩家球衣信息(从mysql重新载入用)
    public function reloadPlayerUniformInfo($playerId, $staticUniformId, $data, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM, $playerId, $staticUniformId));
        $this->redis->hMSet($key, $data);
        if($expireTime > 0){
            $this->redis->expireAt($key, $expireTime);
        }
    }


    //获取玩家球衣主题卡包信息
    public function getPlayerUniformTheme($playerId, $uniformThemeId, $fields = array()){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM_THEME, $playerId, $uniformThemeId));
        $result = $this->getInfoByKey($key, $fields);
        return $result;
    }

    //设置玩家球衣主题卡包信息
    public function setPlayerUniformTheme($playerId, $uniformThemeId, $data, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM_THEME, $playerId, $uniformThemeId));
        $this->redis->hMSet($key, $data);
        if($expireTime > 0) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //设置玩家球衣主题卡包字段++
    public function hincrPlayerUniformTheme($playerId, $uniformThemeId, $field, $addNum, $expireTime){
        $key = tt_create_rkey(array(self::TABLE_PLAYER_UNIFORM_THEME, $playerId, $uniformThemeId));
        $this->redis->hIncrBy($key, $field, $addNum);
        if($expireTime > 0) {
            $this->redis->expireAt($key, $expireTime);
        }
    }


    //保存赛季羁绊领奖记录
    public function setPlayerUniformYoke($playerId, $seasonId, $type, $fields, $expireTime = 0){
        $key = tt_create_rkey(array(self::PLAYER_UNIFORM_YOKE, $playerId, $seasonId, $type));
        $this->redis->hMSet($key , $fields);
        if($expireTime > 0) {
            $this->redis->expireAt($key, $expireTime);
        }
    }

    //获取赛季羁绊领奖记录
    public function getPlayerUniformYoke($playerId, $seasonId, $type, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_UNIFORM_YOKE, $playerId, $seasonId, $type));
        $result = $this->getInfoByKey($key, $fields);
        foreach (array('reward_list') as $field){
            if(isset($fields[$field]) || isset($result[$field])){
                $result[$field] = !empty($result[$field])?json_decode($result[$field], true):array();
            }
        }
        return $result;
    }

    //批量获取赛季羁绊领奖记录
    public function pGetPlayerUniformYoke($playerId, $seasonId, $types, $fields){
        $keys = [];
        foreach ($types as $type) {
            $keys[] =  tt_create_rkey(array(self::PLAYER_UNIFORM_YOKE, $playerId, $seasonId, $type));
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

}
