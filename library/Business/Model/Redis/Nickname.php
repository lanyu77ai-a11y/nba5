<?php

class Model_Redis_Nickname extends Model_Redis_Base {
    /**
     * 昵称列表
     */
    const NICKNAME_LIST = 'nickname_list';

    const TABLE_NICKNAME = 'nickname';

    public function add($nickname) {
        $key = tt_create_rkey([self::NICKNAME_LIST]);
        $this->solidRedis->sAdd($key, $nickname);
    }

    public function del($nickname) {
        $key = tt_create_rkey([self::NICKNAME_LIST]);
        $this->solidRedis->sRem($key, $nickname);
    }

    public function exists($nickname) {
        $key = tt_create_rkey([self::NICKNAME_LIST]);
        return $this->solidRedis->sIsMember($key, $nickname);
    }

    public function rand() {
        $key = tt_create_rkey([self::NICKNAME_LIST]);
        return $this->solidRedis->sRandMember($key, 1);
    }

    /**
     * @param $id
     * @param $hashKeys
     * @return void
     */
    public function set($id, $hashKeys) {
        $key = tt_create_rkey([self::TABLE_NICKNAME, $id]);
        $this->solidRedis->hMSet($key, $hashKeys);
        //入库之后删除该数据
        $this->solidRedis->delete($key);
    }
}
