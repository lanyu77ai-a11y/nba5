<?php

class Model_Admin_PlayerExtra  extends Model_User_Base{
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){

    }

    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @param    [type]       $row  [空则是推送新增]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id'];
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($id, ['vip_custom_service']);
        if(!empty((int)$playerExtraInfo['vip_custom_service'])){
            E(-500, '此玩家已审核');
        }
        M('User_Player')->setPlayerId($id);
        $data = [
            'game_id' => C('APP_INFO.game_id'),
            'channel' => $this->channel,
        ];
        $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
        $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/getCustomService', $data);
        $result = json_decode($result , true);
        $flag = 0;
        if(isset($result['status']) && $result['status'] == 0 && !empty($result['result'])){
            $playerInfo = Redis('Player')->getPlayerById($this->uid, array('vip'));
            $playerVip = (int)$playerInfo['vip'];
            if($playerVip >= $result['result']['vip']) {
                $flag = 1;
            }
        }
        if(empty($flag)) {
            E(-500, '不满足VIP条件');
        }
        Redis('PlayerExtra')->savePlayerExtra($this->uid, ['vip_custom_service'=>1], $this->playerExpireTime);
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['player_extra' => ['vip_custom_service' => 1]], [$this->uid]);
        //更新红点
        M('User_Flag')->triggerSetFlag(array('vip_custom_service' => 1));
        return ['id'=>$id];
    }
    /**
     * @param $type
     * @param $key
     */
    public function cache($type, $key) {
        $redis = null;

        switch ($type) {
            case 5:
                $redis = new Static_Redis(C('REDIS.STATIC_CROSS'));
                break;
            case 4:
                $redis = RDB(C('REDIS.CROSS'));
                break;
            case 3:
                $redis = new Static_Redis(C('STATIC_REDIS'));
                break;
            case 2:
                $redis = RDB(C('SOLID_REDIS'));
                break;
            default:
                $redis = RDB();
                break;
        }

        $result = array(
            'type' => '',
            'result' => '',
        );

        if (stripos($key, "ttl ") !== false) {
            list(, $key) = explode(" ", $key, 2);
            $result["result"] = $redis->ttl($key);
            $result["type"] = 'ttl';
            return $result;
        } else if (stripos($key, "hget ") !== false) {
            list(, $key, $hashField) = explode(" ", $key);
        } else if(stripos($key, "queue ") !== false){//队列长度
            list(, $key) = explode(" ", $key, 2);
            $result["result"] = $redis->lLen($key);
            $result["type"] = 'len';
            return $result;
        }

        $args = explode(' ', $key);
        if(count($args) <= 1) {
            $type = $redis->type($key);
            switch ($type) {
                case Redis::REDIS_STRING:
                    $result["result"] = $redis->get($key);
                    $result["type"] = 'string';
                    break;
                case Redis::REDIS_LIST:
                    $result["result"] = $redis->lrange($key, 0, -1);
                    $result["type"] = 'list';
                    break;
                case Redis::REDIS_ZSET:
                    $result["result"] = $redis->zRevRange($key, 0, -1, true);
                    $result["type"] = 'zlist';
                    break;
                case Redis::REDIS_HASH:
                    if (empty($hashField)) {
                        $result["result"] = $redis->hGetAll($key);
                    } else {
                        $result["result"] = $redis->hGet($key, $hashField);
                    }
                    $result["type"] = 'hash';
                    break;
                case Redis::REDIS_SET:
                    $result["result"] = $redis->sMembers($key);
                    $result["type"] = 'set';
                    break;
                default:
                    if($key == 'info') {
                        $result["result"] = $redis->info();
                    } else {
                        $result["result"] = "没有此类型数据";
                    }
            }
        } else {
            if(stripos($key, 'programmer') === 0) {
                $return = $redis->programmer($key);
                if(!empty($return)) {
                    $result["result"] = "执行成功";
                } else {
                    $result["result"] = "执行失败";
                }
            } elseif (stripos($key, 'login') === 0) {
                if($type != 1) {
                    $result["result"] = "选择库不对";
                    return $result;
                }
                $playerId = (int)trim(str_replace('login ', '', $key));
                $playerInfo = Redis('Player')->getPlayerById($playerId);
                if(!$playerInfo) {
                    $result["result"] = "玩家不存在";
                    return $result;
                }

                $loadType = 2;
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_RELOAD, $playerId, 'reloadPlayer', ['player_id' => $playerId, 'load_type' => $loadType]);

                $expireTime = tt_time() + C('TOKEN_EXPIRE');
                $saveTokenInfo = [
                    'expire_time' => $expireTime,
                ];
                Redis('Player')->setUserCodeInfo($playerInfo['user_code'], $saveTokenInfo);
                Redis()->commitMulti();
                $result["result"] = "执行成功";
            } else {
                $func = array_shift($args);
                if(method_exists($redis, $func)) {
                    $result['result'] = call_user_func_array(array($this, $func), $args);
                } else {
                    $result["result"] = "没有此类型数据";
                }
            }
        }
        return $result;
    }



    /**
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($id){

    }
}