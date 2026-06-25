<?php

class Static_Redis {
    //主库类型
    const MASTER_TYPE = 1;

    //从库类型
    const SLAVE_TYPE = 2;

    /**
     * 主库连接
     * @var Redis
     */
    protected $masterLink = null;

    /**
     * redis配置
     * @var array
     */
    private $config = array();

    private $slaveKeys = array();

    /**
     * redis从库连接
     * @var Redis
     */
    protected $slaveLink = null;

    /**
     * @param $config
     */
    public function __construct($config) {
        $this->config = $config;
        $this->slaveKeys = array_keys($config['SLAVES']);
    }

    /**
     * 连接Redis
     * @param int $type
     * @param int $pos
     * @return bool
     * @throws Exception
     */
    protected function initConnect($type, $pos = 0) {
        switch($type) {
            case self::MASTER_TYPE:
                if ($this->masterLink !== null) {
                    return true;
                }
                $this->masterLink = $this->connect($this->config['MASTER']);
                break;
            default:
                if($this->slaveLink !== null) {
                    return true;
                }
                $this->slaveLink = $this->connect($this->config['SLAVES'][$pos]);
                break;
        }
    }

    /**
     * 连接数据库
     * @param $config
     * @return Redis
     * @throws Exception
     */
    protected function connect($config) {
        $link = new Redis();
        $try = 3;
        $success = false;
        while($try > 0) {
            try {
                if (!empty($config['persistent'])) {
                    $link->pconnect($config['host'], $config['port']);
                } else {
                    $link->connect($config['host'], $config['port']);
                }

                if($link->select($config['database'])) {
                    $success = true;
                    break;
                }
                else {
                    $link->close();
                    usleep(50000);
                }
            }
            catch(Exception $e){
                E($e->getCode(), date('Y-m-d H:i:s', tt_time()) . ' ' . $e->getMessage());
            }

            $try--;
        }

        if(empty($success)) {
            E(Constant_Status::CONFIG_ERROR, date('Y-m-d H:i:s', tt_time()) . " Redis connect failed");
        }

        return $link;
    }

    /**
     * 调用魔术方法（集中了写操作的方法）
     * @param string $method
     * @param array $args
     * @return Redis
     * @throws Exception
     */
    public function __call($method, $args) {
        $this->initConnect(self::MASTER_TYPE);
        return call_user_func_array(array($this->masterLink, $method), $args);
    }

    /**
     * @param string $key
     * @param bool $decode
     * @return bool|string|array
     * @throws Exception
     */
    public function get($key, $decode = false) {
        $link = $this->getCommonSlaveLink($key);
        $result = $link->get($key);
        if($decode) {
            if($result) {
                $result = json_decode($result, true);
            }
            else {
                $result = array();
            }
        }
        return $result;
    }

    /**
     * @param $key
     * @param $value
     * @param bool $encode
     * @return bool
     * @throws Exception
     */
    public function set($key, $value, $encode = false) {
        $this->initConnect(self::MASTER_TYPE);
        if($encode) {
            $value = json_encode($value);
        }
        return $this->masterLink->set($key, $value);
    }

    /**
     * @param $key
     * @param $value
     * @return bool
     * @throws Exception
     */
    public function hMSet($key, $value) {
        $this->initConnect(self::MASTER_TYPE);
        return $this->masterLink->hMset($key, $value);
    }

    /**
     * @param string $key
     * @return array|bool|int|string
     * @throws Exception
     */
    public function hGetAll($key) {
        $link = $this->getCommonSlaveLink($key);
        return $link->hGetAll($key);
    }

    /**
     * @param string $key
     * @param array $hashKeys
     * @return array|bool|int|string
     * @throws Exception
     */
    public function hMGet($key, $hashKeys) {
        $link = $this->getCommonSlaveLink($key);
        return $link->hMGet($key, $hashKeys);
    }

    /**
     * @param string $key
     * @param float $score
     * @param int $member
     * @return array|bool|int|string
     * @throws Exception
     */
    public function zAdd($key, $score, $member){
        $this->initConnect(self::MASTER_TYPE);
        return $this->masterLink->zAdd($key, $score, $member);
    }

    /**
     * @param string $key
     * @param int $member
     * @return array|bool|int|string
     * @throws Exception
     */
    public function zScore($key, $member){
        $link = $this->getCommonSlaveLink($key);
        return $link->zScore($key, $member);
    }

    /**
     * 根据key获取从库连接句柄
     * @param $key
     * @return Redis
     * @throws Exception
     */
    private function getCommonSlaveLink($key) {
        $pos = array_rand($this->slaveKeys);
        $this->initConnect(self::SLAVE_TYPE, $pos);
        return $this->slaveLink;
    }

    /**
     * 销毁
     */
    public function destroy() {
        if($this->masterLink) {
            $this->masterLink->close();
            $this->masterLink = null;
        }

        if($this->slaveLink) {
            $this->slaveLink->close();
            $this->slaveLink = null;
        }
    }
}