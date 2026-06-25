<?php
class Model_Redis_Platform extends Model_Redis_Base {

    /**
     * 图像验证码
     */
    const PLAYER_VERIFY_CODE = 'player_verify_code';

    /**
     * 手机号发送频次
     */
    const PLAYER_MOBILE_EX = 'player_mobile_ex';


    /**
     * 电信订单号
     */
    const PLAYER_DIANXIN_ORDER = 'player_dianxin_order';

    /**
     * 电信待发货订单号
     */
    const PLAYER_DIANXIN_WAIT_ORDER_LIST = 'player_dianxin_order_wait_list';

    /**
     * 电信订单号 =>我方id
     */
    const PLAYER_DIANXIN_ORDER_MY_ID = 'player_dianxin_order_my_id';


    /**
     * [getVerifyCode 获取图形验证码]
     * @param $mobile
     * @return array|bool|int|string
     * @Author: Lvzhaoxing
     * @Time: 2023/5/30   19:37
     */
    public function getVerifyCode($mobile){
        $key = tt_create_rkey([self::PLAYER_VERIFY_CODE, $mobile]);
        return $this->getInfoByKey($key, ['code'], true)['code'];
    }

    /**
     * [setVerifyCode 设置图形验证码]
     * @param $code
     * @param $mobile
     * @Author: Lvzhaoxing
     * @Time: 2023/5/30   19:37
     */
    public function setVerifyCode($code, $mobile){
        $key = tt_create_rkey([self::PLAYER_VERIFY_CODE, $mobile]);
        $this->solidRedis->hMSet($key, ['code'=>$code]);
        $this->solidRedis->expire($key, 180);
    }

    /**
     * [delVerifyCode 删除图形验证码]
     * @param $mobile
     * @Author: Lvzhaoxing
     * @Time: 2023/5/30   19:38
     */
    public function delVerifyCode($mobile){
        $key = tt_create_rkey([self::PLAYER_VERIFY_CODE, $mobile]);
        $this->solidRedis->delete($key);
    }

    /**
     * [setMobileEx 设置手机号验证码发送频次]
     * @param $mobile
     * @Author: Lvzhaoxing
     * @Time: 2023/6/5   15:35
     */
    public function setMobileEx($mobile){
        $key = tt_create_rkey([self::PLAYER_MOBILE_EX, $mobile]);
        $this->solidRedis->set($key, 1);
        $this->solidRedis->expire($key, Model_Platform::$mobileCodeEx);
    }

    /**
     * [getMobileEx 获取手机号验证码发送]
     * @param $mobile
     * @return array|bool|string
     * @Author: Lvzhaoxing
     * @Time: 2023/6/5   15:40
     */
    public function getMobileEx($mobile){
        $key = tt_create_rkey([self::PLAYER_MOBILE_EX, $mobile]);
        return $this->solidRedis->get($key);
    }

    public function getNewDianxinOrderId() {
        return $this->getCreateId(self::PLAYER_DIANXIN_ORDER);
    }

    /**
     * 获取电信订单号
     * @param $dianxinOrderId
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerDianXinOrder($myOrderId,$fields=[]) {
        $key = tt_create_rkey(array(self::PLAYER_DIANXIN_ORDER , $myOrderId));
        $result =  $this->getInfoByKey($key, $fields);
        return $result;
    }

    /**
     * 保存电信订单号
     * @param $dianxinOrderId
     * @param $fields
     */
    public function setPlayerDianXinOrder($myOrderId, $fields){
        $key = tt_create_rkey(array(self::PLAYER_DIANXIN_ORDER , $myOrderId));
        $this->redis->hMset($key, $fields);
        $this->redis->expire($key, 86400 * 62);
    }

    /**
     * 单个手机待处理订单号++
     * @param $mobile
     * @param $dianxinOrderId
     */
    public function addMobileDianXinOrderWaitList($mobile, $waitStr){
        $key = tt_create_rkey(array(self::PLAYER_DIANXIN_WAIT_ORDER_LIST, $mobile));
        $this->redis->sAdd($key, $waitStr);
        $this->redis->expire($key, 86400 * 62);
    }

    /**
     * 获取单个手机待处理订单号列表
     * @param $mobile
     * @param $dianxinOrderId
     * @return array
     */
    public function getMobileDianXinOrderWaitList($mobile){
        $key = tt_create_rkey(array(self::PLAYER_DIANXIN_WAIT_ORDER_LIST, $mobile));
        $result = $this->redis->sMembers($key);
        return $result;
    }

    /**
     * 待处理订单号--
     * @param $mobile
     * @param $dianxinOrderId
     */
    public function remMobileDianXinOrderWaitList($mobile, $waitStr){
        $key = tt_create_rkey(array(self::PLAYER_DIANXIN_WAIT_ORDER_LIST, $mobile));
        $this->redis->sRem($key, $waitStr);
    }

    //电信订单号=>游戏内订单号
    public function setDianXinOrderId($dianxinOrderId, $myOrderId){
        $key = tt_create_rkey(array(self::PLAYER_DIANXIN_ORDER_MY_ID, $dianxinOrderId));
        $this->redis->set($key, $myOrderId);
        $this->redis->expire($key, 86400 * 62);
    }

    //获取游戏内订单号
    public function getDianXinMyOrderId($dianxinOrderId){
        $key = tt_create_rkey(array(self::PLAYER_DIANXIN_ORDER_MY_ID, $dianxinOrderId));
        $myOrderId = $this->redis->get($key);
        return $myOrderId;
    }



}