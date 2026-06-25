<?php
class Model_Redis_Server extends Model_Redis_Base
{
    const NEW_SEVER_LIST = 'NEW_SERVER_LIST';

    public function getNewServerList()
    {
        $key = tt_create_rkey([self::NEW_SEVER_LIST]);
        return $this->crossRedis->get($key, true);
    }
}
