<?php
/**
 * Session管理,目前已不再使用
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/7/7
 * Time: 10:49
 */

/*'SESSION_MEMCACHE' => array(
    'prefix' => 'sess_',    //前缀
    'expire' => 72000,      //有效期
    //集群服务器
    'servers' => array(
        array(
            'host' => '10.103.252.77',
            'port' => 11211,
            'weight' => 1,
        ),
    )
),*/

abstract class DriverSession {
    // memcache连接对象
    /** @var Parent_Memcache_Base $memcache */
    private $memcache;

    // SESSION有效时间
    private $expire;

    public function execute () {
        $this->init();
        session_set_save_handler(
            array(&$this,"open"),
            array(&$this,"close"),
            array(&$this,"read"),
            array(&$this,"write"),
            array(&$this,"destroy"),
            array(&$this,"gc")
        );
        if (!isset($_SESSION))
            session_start();
    }

    /**
     * session 初始化
     */
    private function init() {
        $this->expire = C('SESSION_MEMCACHE.expire') ? C('SESSION_MEMCACHE.expire') : ini_get('session.gc_maxlifetime');
        $this->memcache = SingletonCore::getSingleton('Parent_Memcache_Base', C('SESSION_MEMCACHE'));
    }

    //打开Session
    public function open($path, $name) {
        return true;
    }

    /**
     * @return mixed
     */
    public function close() {
        return $this->memcache->destroy();
    }

    /**
     * @param $id
     * @return string
     */
    public function read($id) {
        $id = C('SESSION_MEMCACHE.prefix') . $id;
        $data = $this->memcache->get($id);
        return $data ? $data : '';
    }

    //写入session
    public function write($id, $data) {
        $id = C('SESSION_MEMCACHE.prefix') . $id;
        return $this->memcache->set($id, $data, $this->expire);
    }

    //销毁SESSION
    public function destroy($id) {
        $id = C('SESSION_MEMCACHE.prefix') . $id;
        return $this->memcache->delete($id);
    }

    /**
     * 垃圾回收，memcache不需要
     * @param $maxLifeTime
     * @return bool
     */
    public function gc ($maxLifeTime) {
        return true;
    }
}