<?php

/**
 * Copyright (c) 2020,大事科技
 * 文件名称:HashidsCore.php
 * 摘    要: 数字加密解密服务
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2020/4/22
 */
require_once VENDOR_PATH . 'autoload.php';
use Hashids\Hashids;
class HashidsCore {

    private $hashidsObj = null;

    public function __construct($config = array()){
        if (empty($hashidsObj)){
            $this->hashidsObj = new Hashids($config['key'], $config['len'], $config['alphabet']);
        }
    }

    /**
     * @desc 数字加密
     * @param $id
     * @return string
     */
    public function encodeNum($id){
        return $this->hashidsObj->encode($id);
    }

    /**
     * @desc 解密为数字
     * @param $idStr
     * @return int
     */
    public function decodeNum($idStr){
        $res = $this->hashidsObj->decode($idStr);
        return !empty($res[0]) ? $res[0] : 0;
    }

    /**
     * @desc 解密为数字
     * @param $idStr
     * @return array
     */
    public function decodeNumMore($idStr){
        return $this->hashidsObj->decode($idStr);
    }


    /**
     * @desc 字符串加密
     * @param $id
     * @return string
     */
    public function encodeStr($id){
        return $this->hashidsObj->encodeHex($id);
    }

    /**
     * @desc 解密字符串
     * @param $idStr
     * @return int
     */
    public function decodeStr($idStr){
        return $this->hashidsObj->decodeHex($idStr);
    }

    /**
     * 销毁
     */
    public function destroy() {
        if (!empty($this->hashidsObj) && is_object($this->hashidsObj)) {
            $this->hashidsObj = null;
        }
    }
}